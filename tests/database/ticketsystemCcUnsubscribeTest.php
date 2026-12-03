<?php
/**
 * CC copies carry the unsubscribe link and the one-click headers.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemCcUnsubscribeTest extends ticketsystemDatabaseTestCase
{
    private function ccCopy( string $address ): array
    {
        $customer = $this->customer();
        $this->actAs( $customer );
        $t = $this->openTicket( $customer );
        $this->actAs( $this->admin() );
        $r = ( new ticketsystemWatch( new ticketsystemAccess( $this->admin() ) ) )->addCc( $t, $address );
        $this->assertTrue( !empty( $r['ok'] ), json_encode( $r ) );
        ticketsystemMailer::$capture = array();
        $r = ( new ticketsystemService( new ticketsystemAccess( $this->admin() ) ) )->reply( $t, 'A reply.' );
        $this->assertTrue( !empty( $r['ok'] ), json_encode( $r ) );
        foreach ( (array)ticketsystemMailer::$capture as $mail )
            if ( $mail['to'] === $address )
                return array( $mail, $t );
        $this->fail( 'no copy captured for the CC address' );
    }

    public function testCapturedCcCopyHasUnsubscribeHeaders()
    {
        list( $mail, $t ) = $this->ccCopy( 'copy-reader@example.invalid' );
        $rows = ticketsystemWatch::ccRows( $t );
        $this->assertCount( 1, $rows );
        $secret = ( new ticketsystemMailer() )->secret();
        $this->assertNotSame( '', $secret );
        $token = ticketsystemCcUnsubscribe::token( (int)$rows[0]->attribute( 'id' ), 'copy-reader@example.invalid', $secret );
        $this->assertMatchesRegularExpression( '#/ticketsystem/unsubscribe/' . preg_quote( $token, '#' ) . '$#', trim( $mail['headers']['List-Unsubscribe'], '<>' ) );
        $this->assertSame( '<' . trim( $mail['headers']['List-Unsubscribe'], '<>' ) . '>', $mail['headers']['List-Unsubscribe'] );
        $this->assertSame( 'List-Unsubscribe=One-Click', $mail['headers']['List-Unsubscribe-Post'] );
        $this->assertStringContainsString( 'To stop the copies of this ticket: ', $mail['text'] );
        $this->assertStringContainsString( '/ticketsystem/unsubscribe/' . $token, $mail['text'] );
    }

    public function testUserMailCarriesNoUnsubscribeHeaders()
    {
        $customer = $this->customer();
        $this->actAs( $customer );
        $t = $this->openTicket( $customer );
        $this->actAs( $this->admin() );
        $this->assertTrue( !empty( ( new ticketsystemWatch( new ticketsystemAccess( $this->admin() ) ) )->addCc( $t, 'copy-reader@example.invalid' )['ok'] ) );
        ticketsystemMailer::$capture = array();
        ( new ticketsystemService( new ticketsystemAccess( $this->admin() ) ) )->reply( $t, 'A reply.' );
        $this->assertNotEmpty( ticketsystemMailer::$capture );
        $others = 0;
        foreach ( ticketsystemMailer::$capture as $mail )
        {
            if ( $mail['to'] === 'copy-reader@example.invalid' )
                continue;
            $others++;
            $this->assertSame( array(), $mail['headers'] );
        }
        $this->assertGreaterThan( 0, $others );
    }
}
