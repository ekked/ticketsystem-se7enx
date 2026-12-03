<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Mail preferences of a user and the decision per mail: send at once, queue for a digest, or skip.
 * The decision functions are pure; the caller computes the facts (own post, required, involved).
 */
class ticketsystemNotify
{
    const SCOPES = array( 'all', 'involved', 'none' );
    const DELIVERIES = array( 'immediate', 'hourly', 'daily' );
    const ASSIGNMENT = array( 'enabled', 'disabled' );
    const SLA = array( 'all', 'breaches' );
    const DEFAULTS = array( 'scope' => 'all', 'delivery' => 'immediate', 'assignment' => 'enabled', 'sla' => 'all' );

    /**
     * The four keys, each missing or invalid value replaced by its default.
     *
     * @param array $pref
     * @return array
     */
    public static function clean( array $pref )
    {
        $lists = array( 'scope' => self::SCOPES, 'delivery' => self::DELIVERIES, 'assignment' => self::ASSIGNMENT, 'sla' => self::SLA );
        $out = array();
        foreach ( $lists as $key => $allowed )
            $out[$key] = isset( $pref[$key] ) && is_string( $pref[$key] ) && in_array( $pref[$key], $allowed, true ) ? $pref[$key] : self::DEFAULTS[$key];
        return $out;
    }

    /**
     * The preference of the settings block [NotificationProfile_<name>]; a missing block gives the defaults.
     *
     * @param ticketsystemSettings $s
     * @param string $name
     * @return array
     */
    public static function profile( ticketsystemSettings $s, $name )
    {
        $block = 'NotificationProfile_' . $name;
        return self::clean( array( 'scope' => $s->value( $block, 'Scope' ), 'delivery' => $s->value( $block, 'Delivery' ),
                                   'assignment' => $s->value( $block, 'Assignment' ), 'sla' => $s->value( $block, 'SLA' ) ) );
    }

    /**
     * The profile name of a user: the first role of the map (in its order) the user has, else by staff or customer.
     *
     * @param array $roleProfiles role name => profile name
     * @param array $roleNames roles of the user
     * @param bool $isStaff
     * @param string $staffProfile
     * @param string $customerProfile
     * @return string
     */
    public static function roleProfile( array $roleProfiles, array $roleNames, $isStaff, $staffProfile, $customerProfile )
    {
        foreach ( $roleProfiles as $role => $profile )
            if ( in_array( (string) $role, $roleNames, true ) )
                return (string) $profile;
        return $isStaff ? $staffProfile : $customerProfile;
    }

    /**
     * What to do with a post for one recipient.
     *
     * @param array $pref clean preference
     * @param array $facts own (recipient wrote the post), required (never filtered), involved
     * @return string send, digest or skip
     */
    public static function decidePost( array $pref, array $facts )
    {
        $pref = self::clean( $pref );
        if ( !empty( $facts['required'] ) )
            return 'send';
        if ( $pref['scope'] === 'none' )
            return 'skip';
        if ( $pref['scope'] === 'involved' && empty( $facts['involved'] ) )
            return 'skip';
        if ( !empty( $facts['own'] ) )
            return $pref['delivery'] === 'immediate' ? 'send' : 'skip';
        return $pref['delivery'] === 'immediate' ? 'send' : 'digest';
    }

    /**
     * What to do with an assignment notice or an SLA alert for one staff recipient; an alert is never queued.
     *
     * @param array $pref clean preference
     * @param string $event assignment or sla
     * @param int $level SLA level reached (ticketsystemSla::WARNED, BREACHED)
     * @param bool $manual escalation raised by hand
     * @return string send, digest or skip
     */
    public static function decideStaff( array $pref, $event, $level = 0, $manual = false )
    {
        $pref = self::clean( $pref );
        if ( $event === 'assignment' )
        {
            if ( $pref['assignment'] === 'disabled' )
                return 'skip';
            return $pref['delivery'] === 'immediate' ? 'send' : 'digest';
        }
        if ( $manual || $level >= ticketsystemSla::BREACHED )
            return 'send';
        return $pref['sla'] === 'breaches' ? 'skip' : 'send';
    }
}
