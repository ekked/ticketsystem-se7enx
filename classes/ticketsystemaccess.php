<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Who may do what with a ticket (doc/permissions.md). The policy functions of the module ticketsystem:
 *
 * - read, reply: limitation Scope = 1 Own (the tickets the user opened), 2 Account (every ticket of the user's
 *   account, ticketsystemAccount), 3 All (support staff); without a limitation: All;
 * - create: open a ticket; manage: staff (set any status, post as staff);
 * - use, deligate: the original functions of ticketsystem 1.x, kept for existing roles.
 *
 * Ticket objects live below user nodes in the Users section, so content/read does not reach them; the views of
 * the module read them for the user after these checks.
 */
class ticketsystemAccess
{
    const OWN = 1;
    const ACCOUNT = 2;
    const ALL = 3;
    /**
     * 1.3: Scope "Project" (doc/projects.md): the tickets of the projects the resolvers grant the user. It is not a
     * step on the Own < Account < All scale, so scopeOf() never counts it; projectScopeOf() and projectKeys() do.
     */
    const PROJECT = 4;

    /** @var eZUser */
    protected $user;
    /** @var ticketsystemAccount */
    protected $account;
    /** @var array */
    protected $cache = array();

    public function __construct( eZUser $user, ?ticketsystemAccount $account = null )
    {
        $this->user = $user;
        $this->account = $account ?: new ticketsystemAccount();
    }

    public function user()
    {
        return $this->user;
    }

    public function userId()
    {
        return (int)$this->user->attribute( 'contentobject_id' );
    }

    public function account()
    {
        return $this->account;
    }

    public function isSignedIn()
    {
        return $this->user->isRegistered();
    }

    /**
     * The widest scope a policy result grants (pure): 0 none, else OWN, ACCOUNT or ALL.
     *
     * @param array $result eZUser::hasAccessTo()
     */
    public static function scopeOf( array $result )
    {
        $word = isset( $result['accessWord'] ) ? $result['accessWord'] : 'no';
        if ( $word === 'yes' )
            return self::ALL;
        if ( $word !== 'limited' )
            return 0;
        $best = 0;
        foreach ( isset( $result['policies'] ) ? (array)$result['policies'] : array() as $limits )
        {
            if ( !isset( $limits['Scope'] ) )
                return self::ALL;
            foreach ( (array)$limits['Scope'] as $v )
            {
                // only Own, Account and All are steps of the scale; Project (4) and unknown values grant nothing here
                $v = (int)$v;
                if ( $v >= self::OWN && $v <= self::ALL )
                    $best = max( $best, $v );
            }
        }
        return $best;
    }

    /**
     * 1.3: whether a policy result grants Scope "Project" (pure). 'yes' (no limitation) is All already, so it does
     * not count here.
     *
     * @param array $result eZUser::hasAccessTo()
     */
    public static function projectScopeOf( array $result )
    {
        if ( !isset( $result['accessWord'] ) || $result['accessWord'] !== 'limited' )
            return false;
        foreach ( isset( $result['policies'] ) ? (array)$result['policies'] : array() as $limits )
            if ( isset( $limits['Scope'] ) && in_array( (string)self::PROJECT, array_map( 'strval', (array)$limits['Scope'] ), true ) )
                return true;
        return false;
    }

    /**
     * 1.3: the project keys whose tickets this user reaches with read or reply: the resolvers' projects, when a
     * policy of the function has Scope "Project"; none otherwise.
     *
     * @return string[]
     */
    public function projectKeys( $function )
    {
        $function = $function === 'reply' ? 'reply' : 'read';
        $id = 'projects:' . $function;
        if ( !isset( $this->cache[$id] ) )
            $this->cache[$id] = $this->isSignedIn() && self::projectScopeOf( $this->user->hasAccessTo( 'ticketsystem', $function ) )
                ? ticketsystemProject::keysFor( $this->userId(), $function ) : array();
        return $this->cache[$id];
    }

    /** The scope of read or reply for this user. */
    public function scope( $function )
    {
        if ( !isset( $this->cache[$function] ) )
            $this->cache[$function] = $this->isSignedIn() ? self::scopeOf( $this->user->hasAccessTo( 'ticketsystem', $function ) ) : 0;
        return $this->cache[$function];
    }

    public function may( $function )
    {
        if ( !$this->isSignedIn() )
            return false;
        $r = $this->user->hasAccessTo( 'ticketsystem', $function );
        return isset( $r['accessWord'] ) && $r['accessWord'] !== 'no';
    }

    public function isStaff()
    {
        return $this->may( 'manage' );
    }

    /**
     * What the policy ticketsystem/canned allows (pure): 'personal' (one's own canned replies) and/or 'shared' (the
     * ones of the whole team), by the limitation CannedScope (1 Personal, 2 Shared; none: both).
     *
     * @param array $result eZUser::hasAccessTo()
     * @return array personal => bool, shared => bool
     */
    public static function cannedScopesOf( array $result )
    {
        $word = isset( $result['accessWord'] ) ? $result['accessWord'] : 'no';
        $out = array( 'personal' => $word === 'yes', 'shared' => $word === 'yes' );
        if ( $word !== 'limited' )
            return $out;
        foreach ( isset( $result['policies'] ) ? (array)$result['policies'] : array() as $limits )
        {
            if ( !isset( $limits['CannedScope'] ) )
                return array( 'personal' => true, 'shared' => true );
            foreach ( (array)$limits['CannedScope'] as $v )
            {
                if ( (string)$v === '1' )
                    $out['personal'] = true;
                if ( (string)$v === '2' )
                    $out['shared'] = true;
            }
        }
        return $out;
    }

    /** The canned replies this user may keep: personal => bool, shared => bool (staff only). */
    public function cannedScopes()
    {
        if ( !isset( $this->cache['canned'] ) )
            $this->cache['canned'] = $this->isSignedIn() && $this->isStaff()
                ? self::cannedScopesOf( $this->user->hasAccessTo( 'ticketsystem', 'canned' ) )
                : array( 'personal' => false, 'shared' => false );
        return $this->cache['canned'];
    }

    /**
     * Whether a scope reaches a ticket (pure).
     *
     * @param string[] $projectKeys 1.3: the projects the user reaches by Scope "Project" (projectKeys())
     */
    public static function reaches( $scope, array $ticket, $userId, array $accountKeys, array $projectKeys = array() )
    {
        if ( $scope >= self::ALL )
            return true;
        $project = isset( $ticket['project_key'] ) ? (string)$ticket['project_key'] : '';
        if ( $project !== '' && in_array( $project, $projectKeys, true ) )
            return true;
        if ( $scope <= 0 )
            return false;
        if ( (int)$ticket['opener_id'] === (int)$userId )
            return true;
        return $scope >= self::ACCOUNT && in_array( (string)$ticket['account_key'], $accountKeys, true );
    }

    /** The values of a ticket the scope check needs. */
    protected static function facts( ticketsystemTicket $t )
    {
        return array( 'opener_id' => (int)$t->attribute( 'opener_id' ), 'account_key' => (string)$t->attribute( 'account_key' ),
                      'project_key' => $t->hasAttribute( 'project_key' ) ? (string)$t->attribute( 'project_key' ) : '' );
    }

    public function canRead( ticketsystemTicket $t )
    {
        return self::reaches( $this->scope( 'read' ), self::facts( $t ), $this->userId(), $this->keys(), $this->projectKeys( 'read' ) );
    }

    public function canReply( ticketsystemTicket $t )
    {
        return $this->canRead( $t ) && self::reaches( $this->scope( 'reply' ), self::facts( $t ), $this->userId(), $this->keys(), $this->projectKeys( 'reply' ) );
    }

    public function keys()
    {
        if ( !isset( $this->cache['keys'] ) )
            $this->cache['keys'] = $this->account->keysFor( $this->userId() );
        return $this->cache['keys'];
    }

    /**
     * The SQL condition of the tickets this user may read, or null for none. Every value is cast or escaped here.
     *
     * @param string[] $statuses only these statuses (empty: all)
     */
    public function listConditions( array $statuses = array() )
    {
        $scope = $this->scope( 'read' );
        $projects = $scope >= self::ALL ? array() : $this->projectKeys( 'read' );
        if ( $scope <= 0 && !$projects )
            return null;
        $db = eZDB::instance();
        $quote = function ( $s ) use ( $db ) { return "'" . $db->escapeString( (string)$s ) . "'"; };
        $parts = array();
        $reach = self::reachCondition( $scope, $this->userId(), $scope >= self::ACCOUNT ? $this->keys() : array(), $projects, $quote );
        if ( $reach !== '' )
            $parts[] = $reach;
        if ( $statuses )
            $parts[] = 'status IN (' . implode( ',', array_map( $quote, $statuses ) ) . ')';
        return $parts ? implode( ' AND ', $parts ) : '1=1';
    }

    /**
     * The SQL condition of the tickets a scope reaches (pure): '' for All, else an OR of the opener, the account keys
     * (Account) and the project keys (Project), every value cast or quoted by $quote.
     *
     * @param int $scope 0, OWN, ACCOUNT or ALL
     * @param callable $quote string => quoted SQL literal
     * @return string
     */
    public static function reachCondition( $scope, $userId, array $accountKeys, array $projectKeys, callable $quote )
    {
        if ( $scope >= self::ALL )
            return '';
        $or = array();
        if ( $scope > 0 )
        {
            $or[] = 'opener_id=' . (int)$userId;
            if ( $scope >= self::ACCOUNT && $accountKeys )
                $or[] = 'account_key IN (' . implode( ',', array_map( $quote, $accountKeys ) ) . ')';
        }
        if ( $projectKeys )
            $or[] = 'project_key IN (' . implode( ',', array_map( $quote, $projectKeys ) ) . ')';
        return $or ? '(' . implode( ' OR ', $or ) . ')' : '1=0';
    }
}
