<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * The status transition and field rules that apply to the signed-in person: loads the rows of a queue (and of "*")
 * once per request and hands them to the pure rule classes. A missing rule table means no rules; a table that cannot
 * be read means null, and the caller must not change anything.
 */
class ticketsystemRules
{
    const READ_ERROR = 'The help desk rules could not be read; nothing was changed.';

    /** @var array rows by "table|queue" */
    protected static $cache = array();

    /** @var ticketsystemAccess */
    protected $access;
    /** @var ticketsystemSettings|null */
    protected $settings;
    /** @var int[]|null */
    protected $roleIds;
    /** @var bool */
    protected $failed = false;

    public function __construct( ticketsystemAccess $access, ?ticketsystemSettings $settings = null )
    {
        $this->access = $access;
        $this->settings = $settings;
    }

    /** Forgets the rows read so far. */
    public static function reset()
    {
        self::$cache = array();
    }

    /** @return int[] the ids of the roles of the person, directly and through groups */
    public function roleIds()
    {
        if ( $this->roleIds === null )
            $this->roleIds = array_values( array_unique( array_map( 'intval', (array)$this->access->user()->roleIDList() ) ) );
        return $this->roleIds;
    }

    /** Whether a rule table could not be read by this instance. */
    public function failed()
    {
        return $this->failed;
    }

    /** @return ticketsystemTransitionTable|null null when the rows could not be read */
    public function transitions( $queue )
    {
        $rows = $this->rows( 'ticketsystem_transition', 'role_id, queue, from_status, to_status', (string)$queue );
        if ( $rows === null )
            return null;
        $settings = $this->settings ?: ticketsystemSettings::instance();
        return new ticketsystemTransitionTable( $settings->statusSet(), $rows );
    }

    /** @return ticketsystemFieldRights|null null when the rows could not be read */
    public function fields( $queue )
    {
        $rows = $this->rows( 'ticketsystem_field_rule', 'role_id, queue, status, field_key, field_mode', (string)$queue );
        return $rows === null ? null : new ticketsystemFieldRights( $rows );
    }

    /** Runs the query; tests override it to count or to fail. @return array|null */
    protected function query( $sql )
    {
        return ticketsystemSchema::tryArrayQuery( eZDB::instance(), $sql );
    }

    /** The help desk tables that exist; empty when the catalog cannot be read. Tests override it. @return string[] */
    protected function existingTables( $db )
    {
        try
        {
            return (array)ticketsystemSchema::existingTables( $db );
        }
        catch ( Throwable $e )
        {
            return array();
        }
    }

    protected function rows( $table, $columns, $queue )
    {
        $key = $table . '|' . $queue;
        if ( isset( self::$cache[$key] ) )
            return self::$cache[$key];
        $db = eZDB::instance();
        $rows = $this->query( "SELECT $columns FROM $table WHERE queue IN ( '" . $db->escapeString( $queue ) . "', '*' )" );
        if ( $rows === null )
        {
            // Only a catalog that answers and lacks the table means "not installed yet", i.e. no rules.
            $existing = $this->existingTables( $db );
            if ( !$existing || in_array( $table, $existing, true ) )
            {
                $this->failed = true;
                eZDebug::writeError( "Could not read $table", 'ticketsystem' );
                return null;
            }
            $rows = array();
        }
        return self::$cache[$key] = $rows;
    }
}
