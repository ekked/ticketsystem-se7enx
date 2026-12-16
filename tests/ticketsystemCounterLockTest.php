<?php
/**
 * Two replies at the same time keep both counts: the ticket's row is locked and read again inside the transaction
 * before post_count and attachment_count are raised (SELECT ... FOR UPDATE where the database has it).
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemCounterLockTest extends TestCase
{
    public function testTheLockQueryPerDatabase()
    {
        $this->assertSame( 'SELECT post_count, attachment_count, note_count FROM ticketsystem_ticket WHERE id = 42 FOR UPDATE',
                           ticketsystemService::counterLockSql( '42', 'mysql' ) );
        $this->assertStringEndsWith( ' FOR UPDATE', ticketsystemService::counterLockSql( 7, 'postgresql' ) );
        $this->assertStringEndsWith( 'WHERE id = 7', ticketsystemService::counterLockSql( 7, 'sqlite' ), 'SQLite locks the whole database in a write transaction' );
        $this->assertSame( '', ticketsystemService::counterLockSql( 7, 'mongodb' ), 'no row locks' );
    }

    public function testRepliesRaiseTheCountsUnderTheLock()
    {
        $src = file_get_contents( __DIR__ . '/../classes/ticketsystemservice.php' );
        $reply = substr( $src, strpos( $src, 'public function reply(' ) );
        $reply = substr( $reply, 0, strpos( $reply, "\n    }\n" ) );
        $begin = strpos( $reply, '$db->begin();' );
        $lock = strpos( $reply, 'self::lockCounters( $t );' );
        $count = strpos( $reply, "\$count = (int)\$t->attribute( 'post_count' ) + 1;" );
        $this->assertNotFalse( $lock );
        $this->assertTrue( $begin < $lock && $lock < $count, 'begin, lock and read again, then count' );
        $this->assertSame( 2, substr_count( $reply, 'self::lockCounters( $t );' ), 'the attachment count too' );
    }
}
