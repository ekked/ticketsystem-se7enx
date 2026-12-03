<?php
/**
 * The digest mail: one mail per user that is not part of any ticket conversation.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemDigestTest extends ticketsystemDatabaseTestCase
{
    public function testDigestMailCarriesNoReplyReference()
    {
        $this->setIni( 'MailInSettings', 'Enabled', 'enabled' );
        $this->setIni( 'MailInSettings', 'TokenSecret', 'digest-test-secret' );
        $customer = $this->customer();
        ticketsystemMailer::$capture = array();
        $mailer = new ticketsystemMailer();
        $r = $mailer->sendDigest( $customer, array( array( 'number' => 'T-1', 'subject' => 'Printer', 'status' => 'Open',
            'url' => 'https://example.invalid/ticketsystem/view/T-1', 'items' => array(
                array( 'kind' => 'post', 'author' => 'Ann', 'created' => '2026-06-01 10:00', 'text' => 'A reply.' ) ) ) ) );
        $this->assertSame( array( 'sent' => 0, 'captured' => 1, 'failed' => 0 ), $r );
        $this->assertCount( 1, ticketsystemMailer::$capture );
        $m = ticketsystemMailer::$capture[0];
        $this->assertSame( strtolower( $customer->attribute( 'email' ) ), $m['to'] );
        $this->assertSame( '', $m['reply_to'] );
        $this->assertMatchesRegularExpression( '/^<ticketsystem\.digest\.\d+\.[0-9a-f]{8}@/', $m['message_id'] );
        $this->assertSame( array(), ticketsystemReplyToken::find( array( $m['message_id'], $m['text'], $m['reply_to'] ), 'digest-test-secret' ) );
        $this->assertStringNotContainsString( ticketsystemReplyToken::MARKER, $m['text'] );
        $this->assertStringNotContainsString( ticketsystemReplyToken::MARKER, $m['html'] );
        // positive control: the same search finds a real reference signed with the same secret
        $real = ticketsystemReplyToken::reference( 'T-1', 7, 'digest-test-secret' );
        $this->assertCount( 1, ticketsystemReplyToken::find( array( $real ), 'digest-test-secret' ) );
    }
}
