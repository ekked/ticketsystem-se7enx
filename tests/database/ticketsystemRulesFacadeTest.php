<?php
/**
 * The rules facade: roles of the signed-in person, rows read once per request, missing tables and read errors.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';

class ticketsystemCountingRules extends ticketsystemRules
{
    public $queries = 0;
    public $fail = false;
    public $catalog = null;

    protected function existingTables( $db )
    {
        return $this->catalog === null ? parent::existingTables( $db ) : $this->catalog;
    }

    protected function query( $sql )
    {
        ++$this->queries;
        return $this->fail ? null : parent::query( $sql );
    }
}

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemRulesFacadeTest extends ticketsystemDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ticketsystemRules::reset();
    }

    protected function tearDown(): void
    {
        ticketsystemRules::reset();
        parent::tearDown();
    }

    public function testRolesOfUserAndOfGroupCount()
    {
        // the administrator account sits in the group "Administrator users"
        $userId = self::ADMIN_ID;
        $groups = eZUser::fetch( $userId )->groups();
        $this->assertNotEmpty( $groups );
        $groupId = (int)$groups[0];
        $a = new eZRole( array( 'name' => 'ts-role-a-' . bin2hex( random_bytes( 3 ) ) ) );
        $a->store();
        $b = new eZRole( array( 'name' => 'ts-role-b-' . bin2hex( random_bytes( 3 ) ) ) );
        $b->store();
        $a->assignToUser( $userId );
        $b->assignToUser( $groupId );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );

        $rules = new ticketsystemRules( new ticketsystemAccess( eZUser::fetch( $userId ) ) );
        $ids = $rules->roleIds();
        $this->assertContains( (int)$a->attribute( 'id' ), $ids );
        $this->assertContains( (int)$b->attribute( 'id' ), $ids );
        $this->assertSame( array_unique( $ids ), $ids );
        $a->removeUserAssignment( $userId );
        $b->removeUserAssignment( $groupId );
        eZRole::expireCache();
    }

    public function testMissingTablesMeanNoRules()
    {
        $db = eZDB::instance();
        $db->query( 'DROP TABLE ticketsystem_transition' );
        $db->query( 'DROP TABLE ticketsystem_field_rule' );
        try
        {
            $rules = new ticketsystemRules( new ticketsystemAccess( $this->admin() ) );
            $table = $rules->transitions( 'x' );
            $this->assertInstanceOf( ticketsystemTransitionTable::class, $table );
            $this->assertFalse( $table->governs( 'x' ) );
            $this->assertInstanceOf( ticketsystemFieldRights::class, $rules->fields( 'x' ) );
            $this->assertFalse( $rules->failed() );
        }
        finally
        {
            $installer = new ticketsystemInstaller( false );
            $installer->tables();
            $this->assertTrue( $installer->ok, implode( "\n", $installer->lines ) );
        }
    }

    public function testReadErrorFailsClosed()
    {
        $rules = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $rules->fail = true;
        $this->assertNull( $rules->transitions( 'x' ) );
        $this->assertNull( $rules->fields( 'x' ) );
        $this->assertTrue( $rules->failed() );
        $this->assertSame( 'The help desk rules could not be read; nothing was changed.', ticketsystemRules::READ_ERROR );
    }

    public function testRowsAreReadOncePerRequest()
    {
        $rules = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $rules->transitions( 'x' );
        $rules->transitions( 'x' );
        $this->assertSame( 1, $rules->queries );
        $other = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $other->transitions( 'x' );
        $this->assertSame( 0, $other->queries );
    }

    public function testResetClearsTheCache()
    {
        $rules = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $rules->transitions( 'x' );
        ticketsystemRules::reset();
        $rules->transitions( 'x' );
        $this->assertSame( 2, $rules->queries );
    }

    public function testUnreadableCatalogFailsClosed()
    {
        $rules = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $rules->fail = true;
        $rules->catalog = array();
        $this->assertNull( $rules->transitions( 'x' ) );
        $this->assertTrue( $rules->failed() );
    }

    public function testFailureIsNotCached()
    {
        $rules = new ticketsystemCountingRules( new ticketsystemAccess( $this->admin() ) );
        $rules->fail = true;
        $rules->transitions( 'x' );
        $rules->transitions( 'x' );
        $this->assertSame( 2, $rules->queries );
    }
}
