<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Every inbound mail once (doc/mail-in.md): the hash of its Message-ID, the ticket and user it was matched to and the
 * result (posted, opened, ignored, quarantined, bounced). The reason is in var/log/ticketsystem.log. Never an address
 * or a text.
 */
class ticketsystemMailInLog extends ticketsystemRow
{
    public static function definition()
    {
        return self::makeDefinition( 'ticketsystemMailInLog', 'ticketsystem_mailin', array( 'id' => 'int', 'message_key' => 'string', 'ticket_id' => 'int', 'user_id' => 'int', 'result' => 'string', 'created' => 'int' ) );
    }

    public static function seen( $messageKey )
    {
        return self::countBy( array( 'message_key' => (string)$messageKey ) ) > 0;
    }

    /**
     * Takes a mail before it is posted: false when it was handled or is being handled already, else a row with the
     * result "working" (the unique message key keeps a second one out). finish() records the result, release() gives
     * the mail back when its handling broke off, so the next run reads it again. A claim left "working" by a run that
     * was stopped without a chance to give it back is taken over after ticketsystemMailIn::STALE_CLAIM_SECONDS, so the
     * mail is not reported as a duplicate for ever.
     */
    public static function claim( $messageKey, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $rows = self::fetchBy( array( 'message_key' => (string)$messageKey ), null, 0, 1 );
        if ( $rows )
        {
            if ( !ticketsystemMailIn::isStaleClaim( $rows[0]->values(), $now ) )
                return false;
            $rows[0]->setAttribute( 'created', $now );
            $rows[0]->store();
            return true;
        }
        self::add( $messageKey, 0, 0, 'working' );
        return true;
    }

    /** The result of a mail: the claimed row gets it, else a new row. */
    public static function finish( $messageKey, $ticketId, $userId, $result )
    {
        $rows = self::fetchBy( array( 'message_key' => (string)$messageKey ), null, 0, 1 );
        if ( !$rows )
            return self::add( $messageKey, $ticketId, $userId, $result );
        $row = $rows[0];
        $row->setAttribute( 'ticket_id', (int)$ticketId );
        $row->setAttribute( 'user_id', (int)$userId );
        $row->setAttribute( 'result', (string)$result );
        $row->store();
        return $row;
    }

    /** Gives a claimed mail back (its handling broke off): only a row still "working" is removed. */
    public static function release( $messageKey )
    {
        foreach ( self::fetchBy( array( 'message_key' => (string)$messageKey, 'result' => 'working' ), null, 0, 1 ) as $row )
            $row->remove();
    }

    public static function add( $messageKey, $ticketId, $userId, $result )
    {
        $row = self::make( array( 'message_key' => (string)$messageKey, 'ticket_id' => (int)$ticketId, 'user_id' => (int)$userId,
                                  'result' => (string)$result, 'created' => time() ) );
        $row->store();
        return $row;
    }

    /** The latest rows, newest first (the staff page ticketsystem/mailin). */
    public static function latest( $limit = 25 )
    {
        return array_map( function ( $r ) { return $r->values(); }, self::fetchBy( array(), array( 'id' => 'desc' ), 0, (int)$limit ) );
    }
}
