<?php
/**
 * The tables of the notification preferences, the digest and the unsubscribed CC addresses.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemNotifyDatabaseTest extends ticketsystemDatabaseTestCase
{
    const NEW_TABLES = array( 'ticketsystem_notify', 'ticketsystem_digest', 'ticketsystem_cc_refusal' );

    public function testInstallerCreatesTheNotificationTables()
    {
        $have = ticketsystemSchema::existingTables( eZDB::instance() );
        foreach ( self::NEW_TABLES as $table )
            $this->assertContains( $table, $have );

        $installer = new ticketsystemInstaller( true );
        $installer->tables();
        $text = implode( "\n", $installer->lines );
        foreach ( self::NEW_TABLES as $table )
        {
            $this->assertStringContainsString( "table $table exists", $text );
            $this->assertStringNotContainsString( "create table $table", $text );
        }

        $row = ticketsystemNotifyPref::make( array( 'user_id' => 14, 'post_scope' => 'involved', 'delivery' => 'daily',
                                                    'assign_notice' => 'disabled', 'sla_alerts' => 'breaches', 'modified' => 5 ) );
        $row->store();
        $back = ticketsystemNotifyPref::fetchBy( array( 'user_id' => 14 ) );
        $this->assertCount( 1, $back );
        $this->assertSame( 'daily', $back[0]->attribute( 'delivery' ) );
        $this->assertSame( 'breaches', $back[0]->attribute( 'sla_alerts' ) );

        $threw = false;
        try
        {
            ticketsystemNotifyPref::make( array( 'user_id' => 14, 'post_scope' => 'all' ) )->store();
        }
        catch ( \Throwable $e )
        {
            $threw = true;
        }
        $count = ticketsystemNotifyPref::fetchBy( array( 'user_id' => 14 ) );
        $this->assertTrue( $threw || count( $count ) === 1, 'a second row for one user is refused' );
        $this->assertCount( 1, $count );
    }

    public function testDigestAndRefusalRowsRoundTripAndAreUnique()
    {
        ticketsystemDigest::make( array( 'user_id' => 3, 'ticket_id' => 9, 'kind' => 'post', 'post_id' => 77, 'created' => 10 ) )->store();
        $rows = ticketsystemDigest::fetchBy( array( 'user_id' => 3 ) );
        $this->assertCount( 1, $rows );
        $this->assertSame( 0, (int)$rows[0]->attribute( 'sent' ) );
        $this->assertSame( '', $rows[0]->attribute( 'run_key' ) );
        try
        {
            ticketsystemDigest::make( array( 'user_id' => 3, 'ticket_id' => 9, 'kind' => 'post', 'post_id' => 77, 'created' => 11 ) )->store();
        }
        catch ( \Throwable $e )
        {
        }
        $this->assertCount( 1, ticketsystemDigest::fetchBy( array( 'user_id' => 3 ) ) );

        $hash = hash( 'sha256', 'someone@example.org' );
        ticketsystemCcRefusal::make( array( 'ticket_id' => 9, 'email_hash' => $hash, 'created' => 10 ) )->store();
        try
        {
            ticketsystemCcRefusal::make( array( 'ticket_id' => 9, 'email_hash' => $hash, 'created' => 11 ) )->store();
        }
        catch ( \Throwable $e )
        {
        }
        $this->assertCount( 1, ticketsystemCcRefusal::fetchBy( array( 'ticket_id' => 9 ) ) );
    }
}
