<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * 1.3: the projects of tickets (doc/projects.md). Merges the answers of the resolvers named in
 * [ProjectSettings] Resolvers[] (classes implementing ticketsystemProjectResolver). Without a resolver there are no
 * projects: every ticket has the project key '' and the policy limitation Scope "Project" reaches nothing.
 */
class ticketsystemProject
{
    /** @var ticketsystemProjectResolver[]|null */
    protected static $resolvers = null;
    /** @var array */
    protected static $cache = array();

    /** A project key, or '' when it is not one (pure). */
    public static function cleanKey( $key )
    {
        $key = strtolower( trim( (string)$key ) );
        return preg_match( '/^[a-z][a-z0-9_.:-]{0,31}$/', $key ) ? $key : '';
    }

    /**
     * The numbering of a project in a safe form (pure): prefix (letters and digits), format (always with %seq; %year
     * only if the resolver asked for it), digits (1 to 9), yearless (no %year: one counter for all years).
     *
     * @param array|null $numbering a resolver's numberingFor()
     * @return array|null
     */
    public static function cleanNumbering( $numbering )
    {
        if ( !is_array( $numbering ) || !isset( $numbering['prefix'] ) || trim( (string)$numbering['prefix'] ) === '' )
            return null;
        $prefix = ticketsystemNumber::cleanPrefix( $numbering['prefix'] );
        $format = isset( $numbering['format'] ) ? (string)$numbering['format'] : '';
        if ( strpos( $format, '%seq' ) === false || preg_match( '/[^A-Za-z0-9%_\/.-]/', $format ) )
            $format = '%prefix-%seq';
        $digits = isset( $numbering['digits'] ) ? max( 1, min( 9, (int)$numbering['digits'] ) ) : 1;
        return array( 'prefix' => $prefix, 'format' => $format, 'digits' => $digits, 'yearless' => strpos( $format, '%year' ) === false );
    }

    /**
     * Sets the resolvers (tests, or a caller that builds them itself); null reads the settings again.
     *
     * @param ticketsystemProjectResolver[]|null $resolvers
     */
    public static function setResolvers( ?array $resolvers )
    {
        self::$resolvers = $resolvers === null ? null : array_values( array_filter( $resolvers, function ( $r ) {
            return $r instanceof ticketsystemProjectResolver;
        } ) );
        self::$cache = array();
    }

    /** @return ticketsystemProjectResolver[] */
    public static function resolvers()
    {
        if ( self::$resolvers === null )
        {
            self::$resolvers = array();
            $names = class_exists( 'eZINI' ) ? (array)ticketsystemSettings::instance()->value( 'ProjectSettings', 'Resolvers', array() ) : array();
            foreach ( $names as $name )
            {
                $name = (string)$name;
                if ( $name !== '' && class_exists( $name ) && in_array( 'ticketsystemProjectResolver', class_implements( $name ), true ) )
                    self::$resolvers[] = new $name();
            }
        }
        return self::$resolvers;
    }

    /** Whether any resolver is there (projects are in use). */
    public static function enabled()
    {
        return count( self::resolvers() ) > 0;
    }

    /**
     * The project keys a user may use with a function, from every resolver, cleaned and without duplicates.
     *
     * @param int $userId
     * @param string $function read, reply or create
     * @return string[]
     */
    public static function keysFor( $userId, $function )
    {
        $function = in_array( $function, array( 'read', 'reply', 'create' ), true ) ? $function : 'read';
        $id = (int)$userId . ':' . $function;
        if ( !isset( self::$cache[$id] ) )
        {
            $keys = array();
            if ( (int)$userId > 0 )
                foreach ( self::resolvers() as $r )
                    foreach ( (array)$r->projectKeysFor( (int)$userId, $function ) as $k )
                        if ( ( $k = self::cleanKey( $k ) ) !== '' )
                            $keys[$k] = true;
            self::$cache[$id] = array_keys( $keys );
        }
        return self::$cache[$id];
    }

    /** Whether a user may open tickets in a project. */
    public static function mayCreate( $userId, $projectKey )
    {
        $projectKey = self::cleanKey( $projectKey );
        return $projectKey !== '' && in_array( $projectKey, self::keysFor( $userId, 'create' ), true );
    }

    /** The numbering of a project (the first resolver that knows it), or null. */
    public static function numberingFor( $projectKey )
    {
        $projectKey = self::cleanKey( $projectKey );
        if ( $projectKey === '' )
            return null;
        foreach ( self::resolvers() as $r )
            if ( ( $n = self::cleanNumbering( $r->numberingFor( $projectKey ) ) ) !== null )
                return $n;
        return null;
    }
}
