<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Saved ticket views (doc/permissions.md "Saved views"): who may keep, see, change and share a view.
 *
 * The policy function ticketsystem/query has the limitation QueryShare: 1 Private, 2 Group (shared with one user
 * group), 3 Staff (shared with all staff); without a limitation all three. A view is private, shared with a group or
 * shared with all staff; only staff (ticketsystem/manage) share, customers keep private views only. The static rules
 * are pure and fail closed: an unknown visibility, a missing user or a missing level grants nothing.
 */
class ticketsystemQuery
{
    const LEVELS = array( '1' => 'private', '2' => 'group', '3' => 'staff' );

    /** @var array user id => levels */
    protected static $levels = array();

    /**
     * The share levels a policy result grants (pure).
     *
     * @param array $result eZUser::hasAccessTo()
     * @return array private => bool, group => bool, staff => bool
     */
    public static function shareLevelsOf( array $result )
    {
        $word = isset( $result['accessWord'] ) ? $result['accessWord'] : 'no';
        $all = $word === 'yes';
        $out = array( 'private' => $all, 'group' => $all, 'staff' => $all );
        if ( $word !== 'limited' )
            return $out;
        foreach ( isset( $result['policies'] ) ? (array)$result['policies'] : array() as $limits )
        {
            if ( !isset( $limits['QueryShare'] ) )
                return array( 'private' => true, 'group' => true, 'staff' => true );
            foreach ( (array)$limits['QueryShare'] as $v )
                if ( is_scalar( $v ) && isset( self::LEVELS[(string)$v] ) )
                    $out[self::LEVELS[(string)$v]] = true;
        }
        return $out;
    }

    /** The share levels of this user: none when not signed in; cached per user id. */
    public static function levels( ticketsystemAccess $access )
    {
        $id = $access->userId();
        if ( !isset( self::$levels[$id] ) )
            self::$levels[$id] = $access->isSignedIn() && $id > 0
                ? self::shareLevelsOf( (array)$access->user()->hasAccessTo( 'ticketsystem', 'query' ) )
                : self::shareLevelsOf( array() );
        return self::$levels[$id];
    }

    /** Drops the cached levels (after a role change). */
    public static function forget()
    {
        self::$levels = array();
    }

    /**
     * Whether a reader sees a view (pure): their own, a group view of one of their groups (staff), a view for all
     * staff (staff). The caller checks that the reader holds ticketsystem/query.
     *
     * @param int[] $groupIds the reader's user group object ids (eZUser::groups(), groups above included)
     * @param array $row owner_id, visibility, group_id
     */
    public static function maySee( $isStaff, $userId, array $groupIds, array $row )
    {
        $userId = (int)$userId;
        if ( $userId <= 0 )
            return false;
        if ( (int)self::value( $row, 'owner_id' ) === $userId )
            return true;
        if ( !$isStaff )
            return false;
        $visibility = (string)self::value( $row, 'visibility' );
        if ( $visibility === 'staff' )
            return true;
        $group = (int)self::value( $row, 'group_id' );
        return $visibility === 'group' && $group > 0 && in_array( $group, self::ids( $groupIds ), true );
    }

    /**
     * Whether a user may store, change or delete a view as it is (pure). The owner may with any level, a customer
     * only a private view; another staff member only a shared view they see, when their levels include its visibility.
     *
     * @param array $levels shareLevelsOf()
     * @param array $row owner_id, visibility, group_id
     */
    public static function mayKeep( array $levels, $isStaff, $userId, array $groupIds, array $row )
    {
        $userId = (int)$userId;
        $visibility = (string)self::value( $row, 'visibility' );
        if ( $userId <= 0 || !self::any( $levels ) || !in_array( $visibility, array_values( self::LEVELS ), true ) )
            return false;
        if ( (int)self::value( $row, 'owner_id' ) === $userId )
            return $isStaff || $visibility === 'private';
        return $isStaff && $visibility !== 'private' && !empty( $levels[$visibility] )
            && self::maySee( $isStaff, $userId, $groupIds, $row );
    }

    /**
     * Whether a user may set a view from one visibility to another (pure; a new view comes from 'private'). Sharing
     * needs the level of the old and of the new visibility; private needs any level; customers keep private only.
     */
    public static function mayChangeVisibility( array $levels, $isStaff, $from, $to )
    {
        $valid = array_values( self::LEVELS );
        if ( !in_array( (string)$from, $valid, true ) || !in_array( (string)$to, $valid, true ) || !self::any( $levels ) )
            return false;
        if ( !$isStaff )
            return $from === 'private' && $to === 'private';
        foreach ( array( $from, $to ) as $v )
            if ( $v !== 'private' && empty( $levels[$v] ) )
                return false;
        return true;
    }

    /**
     * The SQL condition on ticketsystem_query for the views a reader sees (the same rule as maySee()).
     *
     * @param int[] $groupIds the reader's user group object ids
     */
    public static function visibleCondition( $isStaff, $userId, array $groupIds )
    {
        $userId = (int)$userId;
        if ( $userId <= 0 )
            return '0=1';
        $own = 'owner_id = ' . $userId;
        if ( !$isStaff )
            return $own;
        $parts = array( $own, "visibility = 'staff'" );
        $groups = self::ids( $groupIds );
        if ( $groups )
            $parts[] = "(visibility = 'group' AND " . ticketsystemReport::inList( 'group_id', $groups ) . ')';
        return '(' . implode( ' OR ', $parts ) . ')';
    }

    protected static function any( array $levels )
    {
        return !empty( $levels['private'] ) || !empty( $levels['group'] ) || !empty( $levels['staff'] );
    }

    /** Positive integer ids only; anything else is dropped. */
    protected static function ids( array $ids )
    {
        $out = array();
        foreach ( $ids as $id )
            if ( ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) && (int)$id > 0 )
                $out[(int)$id] = (int)$id;
        return array_values( $out );
    }

    protected static function value( array $row, $key )
    {
        return isset( $row[$key] ) ? $row[$key] : null;
    }
}
