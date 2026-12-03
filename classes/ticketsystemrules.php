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

    /** The names of the built-in fields in messages. */
    const FIELD_NAMES = array( 'priority' => 'Priority', 'queue' => 'Queue', 'assignee' => 'Assignee' );

    /**
     * What the person may do with a built-in field of the ticket: the base right (everyone who reads the ticket sees
     * it, staff change it) narrowed by the rules of the ticket's queue.
     *
     * @param string $field priority, queue or assignee
     * @param string|null $status the status to ask for; null = the ticket's
     * @return array|null array( 'mode' => editable|readonly|hidden, 'required' => bool ); null when the rules could not be read
     */
    public function fieldRight( ticketsystemTicket $t, $field, $status = null )
    {
        if ( !$this->access->canRead( $t ) )
            return array( 'mode' => 'hidden', 'required' => false );
        $queue = (string)$t->attribute( 'category' );
        $rights = $this->fields( $queue );
        if ( $rights === null )
            return null;
        $status = $status === null ? (string)$t->attribute( 'status' ) : (string)$status;
        $rule = $rights->rule( $queue, $status, (string)$field, $this->roleIds() );
        return ticketsystemFieldRights::apply( $rule, true, $this->access->isStaff() );
    }

    /**
     * What the person may do with a field in a queue and status when there is no ticket yet (opening one): the base
     * right given by the caller narrowed by the rules.
     *
     * @param string $queue the queue the ticket goes into
     * @param string $status the status it starts in
     * @param string $field priority, queue, assignee or cf_<identifier>
     * @param bool $baseEditable whether the person may fill the field in without rules
     * @return array|null array( 'mode' => editable|readonly|hidden, 'required' => bool ); null when the rules could not be read
     */
    public function fieldRightIn( $queue, $status, $field, $baseEditable )
    {
        $rights = $this->fields( (string)$queue );
        if ( $rights === null )
            return null;
        $rule = $rights->rule( (string)$queue, (string)$status, (string)$field, $this->roleIds() );
        return ticketsystemFieldRights::apply( $rule, true, (bool)$baseEditable );
    }

    /**
     * The fields that are required for the person in a status and empty on the ticket.
     *
     * @return array|null field => message; null when the rules could not be read
     */
    public function missingRequired( ticketsystemTicket $t, $toStatus )
    {
        $set = ( $this->settings ?: ticketsystemSettings::instance() )->statusSet();
        $values = array( 'priority' => (string)$t->attribute( 'priority' ), 'queue' => (string)$t->attribute( 'category' ),
                         'assignee' => (int)$t->attribute( 'assignee_id' ) );
        $out = array();
        foreach ( $values as $field => $value )
        {
            $right = $this->fieldRight( $t, $field, $toStatus );
            if ( $right === null )
                return null;
            if ( $right['required'] && ticketsystemFieldRights::isEmpty( $value ) )
                $out[$field] = sprintf( '%s is required in the status %s.', self::FIELD_NAMES[$field], $set->label( $toStatus ) );
        }
        return $out;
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
