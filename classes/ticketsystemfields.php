<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Custom ticket fields for one reader: which fields the reader may fill in or see, the form rows, validation and
 * storage. The rules of the types are in ticketsystemFieldType; the rows are ticketsystemField and ticketsystemFieldValue.
 */
class ticketsystemFields
{
    /** @var ticketsystemAccess */
    protected $access;
    /** @var ticketsystemSettings */
    protected $settings;
    /** @var array|null user id => name of the staff members, read when a field needs it */
    protected $staff = null;

    public function __construct( ticketsystemAccess $access, ?ticketsystemSettings $settings = null )
    {
        $this->access = $access;
        $this->settings = $settings ?: ticketsystemSettings::instance();
    }

    /**
     * The fields the reader may fill in: for a new ticket (no $t) the fields of the queue; on a ticket the fields
     * the reader may change there. Customers never get staff-only or user fields.
     *
     * @return array[] field arrays (ticketsystemFieldType::withOptions())
     */
    public function editableFields( $category, ?ticketsystemTicket $t = null )
    {
        $staff = $this->access->isStaff();
        if ( $t !== null )
        {
            $allowed = $staff ? $this->access->canRead( $t )
                : $this->access->canReply( $t ) && !$this->settings->statusSet()->isClosed( $t->attribute( 'status' ) );
            if ( !$allowed )
                return array();
        }
        $out = array();
        foreach ( ticketsystemField::forQueue( (string)$category, $staff ) as $f )
        {
            if ( !$staff && $f->attribute( 'field_type' ) === 'user' )
                continue;
            $out[] = $f->asArray();
        }
        return $out;
    }

    /**
     * The fields whose values the reader may see: every field of the queue for staff, otherwise the ones that are
     * not staff-only.
     *
     * @return array[]
     */
    public function visibleFields( $category )
    {
        $out = array();
        foreach ( ticketsystemField::forQueue( (string)$category, $this->access->isStaff() ) as $f )
            $out[] = $f->asArray();
        return $out;
    }

    /**
     * What the form template renders, one row per editable field.
     *
     * @param array $posted identifier => posted input (wins over the stored value)
     * @param array $errors cf_<identifier> => message
     * @return array[]
     */
    public function formRows( $category, array $posted = array(), ?ticketsystemTicket $t = null, array $errors = array() )
    {
        $stored = $t !== null ? ticketsystemFieldValue::forTicket( $t->attribute( 'id' ) ) : array();
        $rows = array();
        foreach ( $this->editableFields( $category, $t ) as $f )
        {
            $id = $f['identifier'];
            $multi = $f['field_type'] === 'multichoice';
            if ( array_key_exists( $id, $posted ) )
            {
                $raw = $posted[$id];
                $value = $multi ? array_values( array_filter( (array)$raw, 'is_scalar' ) ) : ( is_scalar( $raw ) ? (string)$raw : '' );
            }
            else
            {
                $text = isset( $stored[(int)$f['id']] ) ? (string)$stored[(int)$f['id']]->attribute( 'value_text' ) : '';
                $value = $multi ? ( $text === '' ? array() : explode( '|', $text ) ) : $text;
            }
            $choices = array();
            foreach ( $f['options']['choices'] as $c )
            {
                if ( is_array( $c ) && isset( $c['key'] ) )
                    $choices[(string)$c['key']] = isset( $c['label'] ) ? (string)$c['label'] : (string)$c['key'];
            }
            $rows[] = array( 'identifier' => $id, 'input' => 'TicketField[' . $id . ']', 'name' => $f['name'], 'description' => $f['description'],
                'type' => $f['field_type'], 'required' => (int)$f['required'], 'staff_only' => (int)$f['staff_only'], 'choices' => $choices,
                'value' => $value, 'staff' => $f['field_type'] === 'user' ? $this->staffMembers() : array(),
                'error' => isset( $errors['cf_' . $id] ) ? (string)$errors['cf_' . $id] : '',
                'step' => $f['field_type'] === 'number' && $f['options']['decimals'] > 0 ? '0.' . str_repeat( '0', $f['options']['decimals'] - 1 ) . '1' : '1' );
        }
        return $rows;
    }

    /**
     * Validates what a form sent. Only fields the reader may fill in and that the form showed ($sent) are read; a
     * value for any other field is ignored.
     *
     * @param array $posted identifier => input
     * @param string[] $sent identifiers of the fields the form showed
     * @return array array( errors (cf_<identifier> => message), clean (field id => normalise() result plus field) )
     */
    public function validate( $category, array $posted, array $sent, ?ticketsystemTicket $t = null )
    {
        $errors = array();
        $clean = array();
        $context = array( 'sent' => true, 'textarea_max' => (int)$this->settings->value( 'FieldSettings', 'TextareaMaxLength', 5000 ) );
        foreach ( $this->editableFields( $category, $t ) as $f )
        {
            $id = $f['identifier'];
            if ( !in_array( $id, $sent, true ) )
                continue;
            if ( $f['field_type'] === 'user' )
                $context['staff'] = $this->staffMembers();
            $norm = ticketsystemFieldType::normalise( $f, isset( $posted[$id] ) ? $posted[$id] : '', $context );
            if ( $norm['error'] !== '' )
            {
                $errors['cf_' . $id] = $norm['error'];
                continue;
            }
            // an unchecked required checkbox counts as empty
            $blank = $norm['empty'] || ( $f['field_type'] === 'checkbox' && (int)$norm['value_int'] === 0 );
            if ( $blank && (int)$f['required'] )
            {
                $errors['cf_' . $id] = sprintf( 'Please fill in %s.', $f['name'] );
                continue;
            }
            $clean[(int)$f['id']] = $norm + array( 'field' => $f );
        }
        return array( $errors, $clean );
    }

    /**
     * Writes the values of a new ticket without history events.
     *
     * @param array $clean second result of validate()
     * @return int rows written
     */
    public function storeNew( ticketsystemTicket $t, array $clean, $actorId )
    {
        $n = 0;
        foreach ( $clean as $c )
        {
            if ( ticketsystemFieldValue::write( $t, $c['field'], $c, (int)$actorId, false ) )
                $n++;
        }
        return $n;
    }

    protected function staffMembers()
    {
        if ( $this->staff === null )
            $this->staff = ( new ticketsystemService( $this->access, $this->settings ) )->staffMembers();
        return $this->staff;
    }
}
