<?php
/**
 * Closing a resolved ticket after the waiting time goes through the same status logic as every other change: the
 * status fields and the SLA's pause come from one rule (ticketsystemService::statusChanges()), the change is recorded
 * as a status event for the history and the reports, and it is written in a transaction.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemAutoCloseTest extends TestCase
{
    private function row( array $in = array() )
    {
        return $in + array( 'status' => 'resolved', 'resolved' => 1000, 'closed' => 0, 'paused_since' => 0, 'response_due' => 0,
                            'resolve_due' => 0, 'responded' => 0, 'sla_level' => '', 'priority' => 'medium', 'category' => 'general' );
    }

    public function testClosingAResolvedTicket()
    {
        $settings = new ticketsystemSettings( array() );
        $c = ticketsystemService::statusChanges( $this->row(), 'closed', 5000, $settings );
        $this->assertSame( 'closed', $c['status'] );
        $this->assertSame( 5000, $c['closed'] );
        $this->assertSame( 1000, $c['resolved'], 'the time it was resolved stays' );
        $this->assertSame( 5000, $c['paused_since'], 'a done ticket pauses its SLA' );
    }

    public function testResolvingAndReopeningAsBefore()
    {
        $settings = new ticketsystemSettings( array() );
        $r = ticketsystemService::statusChanges( $this->row( array( 'status' => 'open', 'resolved' => 0 ) ), 'resolved', 3000, $settings );
        $this->assertSame( array( 3000, 0 ), array( $r['resolved'], $r['closed'] ) );
        $o = ticketsystemService::statusChanges( $this->row( array( 'paused_since' => 2000 ) ), 'waiting_staff', 3000, $settings );
        $this->assertSame( array( 0, 0, 0 ), array( $o['resolved'], $o['closed'], $o['paused_since'] ) );
    }

    public function testAutoCloseUsesTheStatusLogic()
    {
        $src = file_get_contents( __DIR__ . '/../classes/ticketsystemservice.php' );
        $auto = substr( $src, strpos( $src, 'public static function autoClose(' ) );
        $auto = substr( $auto, 0, strpos( $auto, "\n    }\n" ) );
        $this->assertStringContainsString( 'self::statusChanges(', $auto );
        $this->assertStringContainsString( "self::event( \$t, 0, 'status', \$before, \$closed )", $auto );
        $this->assertLessThan( strpos( $auto, '$t->store();' ), strpos( $auto, '$db->begin();' ) );
        $this->assertGreaterThan( strpos( $auto, '$t->store();' ), strpos( $auto, '$db->commit();' ) );
        $this->assertStringNotContainsString( "setAttribute( 'status'", $auto, 'no status set by hand' );
        $apply = substr( $src, strpos( $src, 'protected function applyStatus(' ) );
        $apply = substr( $apply, 0, strpos( $apply, "\n    }\n" ) );
        $this->assertStringContainsString( 'self::statusChanges(', $apply, 'one rule for both' );
    }
}
