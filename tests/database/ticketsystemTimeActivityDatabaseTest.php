<?php
/**
 * Activities of time entries against a throwaway database.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemTimeActivityDatabaseTest extends ticketsystemDatabaseTestCase
{
    public function testInstallerAddsTheActivityColumnOnce()
    {
        $db = eZDB::instance();
        // an installation of an older release: no activity column, no index on it
        $db->query( 'ALTER TABLE ticketsystem_time DROP INDEX ticketsystem_time_activity' );
        $db->query( 'ALTER TABLE ticketsystem_time DROP COLUMN activity' );
        $this->assertFalse( ticketsystemSchema::hasColumn( $db, 'ticketsystem_time', 'activity' ) );

        // the dry run lists the addition and changes nothing
        $dry = new ticketsystemInstaller( true );
        $dry->tables();
        $wouldAdd = preg_grep( '/^WOULD .*table ticketsystem_time: add column activity/', $dry->lines );
        $this->assertNotEmpty( $wouldAdd, implode( "\n", $dry->lines ) );
        $this->assertFalse( ticketsystemSchema::hasColumn( $db, 'ticketsystem_time', 'activity' ) );

        // the real run adds the column and its index
        $real = new ticketsystemInstaller( false );
        $real->tables();
        $this->assertTrue( $real->ok, implode( "\n", $real->lines ) );
        $done = preg_grep( '/^DONE .*table ticketsystem_time: add column activity/', $real->lines );
        $this->assertNotEmpty( $done, implode( "\n", $real->lines ) );
        $this->assertTrue( ticketsystemSchema::hasColumn( $db, 'ticketsystem_time', 'activity' ) );
        $index = $db->arrayQuery( "SHOW INDEX FROM ticketsystem_time WHERE Key_name = 'ticketsystem_time_activity'" );
        $this->assertNotEmpty( $index );

        // a second run adds nothing
        $again = new ticketsystemInstaller( false );
        $again->tables();
        $this->assertTrue( $again->ok, implode( "\n", $again->lines ) );
        $this->assertStringNotContainsString( 'add column', implode( "\n", $again->lines ) );
    }
}
