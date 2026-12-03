<?php
/**
 * The rules page, section transitions: who may change the rules, what a save stores, starting from and going back to
 * today's rules, stale rows, the form token and the audit lines.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';
require_once __DIR__ . '/ticketsystemRulesTestTrait.php';

class ticketsystemRecordingRulesAdmin extends ticketsystemRulesAdmin
{
    public $audits = array();

    protected function audit( array $attributes )
    {
        $this->audits[] = $attributes;
    }
}

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemRulesAdminTest extends ticketsystemDatabaseTestCase
{
    use ticketsystemRulesTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearRuleTables();
    }

    protected function tearDown(): void
    {
        ticketsystemRules::reset();
        parent::tearDown();
    }

    private function adminFor( eZUser $user ): ticketsystemRecordingRulesAdmin
    {
        $this->actAs( $user );
        return new ticketsystemRecordingRulesAdmin( new ticketsystemAccess( eZUser::fetch( (int)$user->attribute( 'contentobject_id' ) ) ) );
    }

    private function rows( array $conds = array() ): array
    {
        $out = array();
        foreach ( ticketsystemTransitionRule::fetchBy( $conds ) as $r )
            $out[] = $r->attribute( 'role_id' ) . '|' . $r->attribute( 'queue' ) . '|' . $r->attribute( 'from_status' ) . '|' . $r->attribute( 'to_status' );
        sort( $out );
        return $out;
    }

    private function roleId( eZRole $role ): int
    {
        return (int)$role->attribute( 'id' );
    }

    public function testStartFromTodaysRules()
    {
        $admin = $this->adminFor( $this->admin() );
        $r = $admin->handle( array( 'RulesSeed' => '1', 'RulesQueue' => 'billing' ), true );
        $this->assertTrue( $r['ok'], $r['message'] );
        $support = eZRole::fetchByName( ticketsystemInstaller::STAFF_ROLE );
        $customer = eZRole::fetchByName( ticketsystemInstaller::CUSTOMER_ROLE );
        $this->assertContains( $this->roleId( $support ), $admin->staffRoleIds() );
        $this->assertNotContains( $this->roleId( $customer ), $admin->staffRoleIds() );
        $this->assertContains( $this->roleId( $customer ), $admin->replyRoleIds() );
        $set = ticketsystemSettings::instance()->statusSet();
        $expected = array();
        foreach ( ticketsystemTransitionTable::seed( $set, $admin->staffRoleIds(), $admin->replyRoleIds(), 'billing' ) as $row )
            $expected[] = $row['role_id'] . '|billing|' . $row['from_status'] . '|' . $row['to_status'];
        sort( $expected );
        $this->assertSame( $expected, $this->rows() );
        $this->assertSame( array( 'billing' => true ), array_filter( $admin->governed() ) );
        foreach ( ticketsystemTransitionRule::fetchBy( array() ) as $row )
            $this->assertSame( self::ADMIN_ID, (int)$row->attribute( 'modified_by' ) );
        $this->assertCount( 1, $admin->audits );
        $this->assertSame( 'seed', $admin->audits[0]['Action'] );
        $this->assertSame( 'billing', $admin->audits[0]['Queue'] );
        $this->assertSame( 0, $admin->audits[0]['Rows before'] );
        $this->assertSame( count( $expected ), $admin->audits[0]['Rows after'] );
    }

    public function testSeedRefusesAQueueThatHasRows()
    {
        $role = $this->makeRole( 'sd' );
        $this->transitionRow( $role, 'billing', '*', 'closed' );
        $admin = $this->adminFor( $this->admin() );
        $r = $admin->seed( 'billing' );
        $this->assertFalse( $r['ok'] );
        $this->assertSame( array( $this->roleId( $role ) . '|billing|*|closed' ), $this->rows() );
        $this->assertSame( array(), $admin->audits );
    }

    public function testWithoutTheRulesFunction()
    {
        $staff = $this->staffUser( 'nr' );
        $this->assertFalse( ( new ticketsystemAccess( $staff ) )->may( 'rules' ) );
        $this->assertTrue( ( new ticketsystemAccess( $this->admin() ) )->may( 'rules' ) );
        $role = $this->makeRole( 'nr' );
        $this->transitionRow( $role, 'billing', '*', 'closed' );
        $admin = $this->adminFor( $staff );
        $this->assertFalse( $admin->mayEdit() );
        $before = $this->rows();
        $posts = array(
            array( 'RulesSave' => '1', 'RulesRole' => (string)$this->roleId( $role ), 'RulesQueue' => 'billing', 'Transition' => array( '*' => array( 'open' ) ) ),
            array( 'RulesSeed' => '1', 'RulesQueue' => 'technical' ),
            array( 'RulesReset' => '1', 'RulesResetConfirm' => '1', 'RulesQueue' => 'billing' ),
            array( 'RulesRemoveStale' => '1' ),
        );
        foreach ( $posts as $post )
        {
            $r = $admin->handle( $post, true );
            $this->assertFalse( $r['ok'], json_encode( $post ) );
            $this->assertSame( ticketsystemRulesAdmin::REFUSED, $r['message'] );
        }
        $this->assertFalse( $admin->saveTransitions( $this->roleId( $role ), 'billing', array() )['ok'] );
        $this->assertSame( $before, $this->rows() );
        $this->assertSame( array(), $admin->audits );
    }

    public function testBackToTodaysRules()
    {
        $role = $this->makeRole( 'bk' );
        $this->transitionRow( $role, 'billing', '*', 'closed' );
        $this->transitionRow( $role, 'billing', 'open', 'resolved' );
        $this->transitionRow( $role, 'technical', '*', 'closed' );
        $admin = $this->adminFor( $this->admin() );

        // without the confirmation nothing goes
        $r = $admin->handle( array( 'RulesReset' => '1', 'RulesQueue' => 'billing' ), true );
        $this->assertFalse( $r['ok'] );
        $this->assertCount( 3, $this->rows() );

        $r = $admin->handle( array( 'RulesReset' => '1', 'RulesResetConfirm' => '1', 'RulesQueue' => 'billing' ), true );
        $this->assertTrue( $r['ok'], $r['message'] );
        $this->assertSame( array( $this->roleId( $role ) . '|technical|*|closed' ), $this->rows() );
        $this->assertFalse( $admin->governed()['billing'] );
        $this->assertTrue( $admin->governed()['technical'] );
        $this->assertCount( 1, $admin->audits );
        $this->assertSame( 'reset', $admin->audits[0]['Action'] );
        $this->assertSame( 2, $admin->audits[0]['Rows before'] );
        $this->assertSame( 0, $admin->audits[0]['Rows after'] );

        // the queue follows today's rules again: staff set what the status set allows
        $t = $this->openTicket( $this->customer( 'bk' ), array( 'category' => 'billing' ) );
        $this->assertFalse( $this->serviceFor( $this->staffUser( 'bk' ) )->statusGoverned( $t ) );
        $this->assertTrue( $this->serviceFor( $this->staffUser( 'bk2' ) )->changeStatus( $t, 'set', 'on_hold' )['ok'] );
    }

    public function testExpiredFormTokenStoresNothing()
    {
        $role = $this->makeRole( 'tk' );
        $admin = $this->adminFor( $this->admin() );
        $posts = array(
            array( 'RulesSave' => '1', 'RulesRole' => (string)$this->roleId( $role ), 'RulesQueue' => 'billing', 'Transition' => array( '*' => array( 'open' ) ) ),
            array( 'RulesSeed' => '1', 'RulesQueue' => 'billing' ),
            array( 'RulesReset' => '1', 'RulesResetConfirm' => '1', 'RulesQueue' => 'technical' ),
            array( 'RulesRemoveStale' => '1' ),
        );
        $this->transitionRow( $role, 'technical', '*', 'closed' );
        $this->transitionRow( $role, 'technical', '*', 'gone_status' );
        foreach ( $posts as $post )
        {
            $r = $admin->handle( $post, false );
            $this->assertFalse( $r['ok'] );
            $this->assertSame( ticketsystemRulesAdmin::EXPIRED, $r['message'] );
        }
        $this->assertSame( array( $this->roleId( $role ) . '|technical|*|closed', $this->roleId( $role ) . '|technical|*|gone_status' ), $this->rows() );
        $this->assertSame( array(), $admin->audits );
    }

    public function testNoButtonDoesNothing()
    {
        $r = $this->adminFor( $this->admin() )->handle( array( 'RulesQueue' => 'billing' ), false );
        $this->assertNull( $r['ok'] );
    }

    public function testUnknownStatusRoleOrQueueRefused()
    {
        $role = $this->makeRole( 'uk' );
        $id = $this->roleId( $role );
        $admin = $this->adminFor( $this->admin() );
        $this->transitionRow( $role, 'billing', '*', 'closed' );
        $before = $this->rows();
        $cases = array(
            'unknown role' => array( 999999, 'billing', array( '*' => array( 'open' ) ), 'role' ),
            'unknown queue' => array( $id, 'nowhere', array( '*' => array( 'open' ) ), 'queue' ),
            'unknown target' => array( $id, 'billing', array( '*' => array( 'no_such_status' ) ), 'no_such_status' ),
            'unknown source' => array( $id, 'billing', array( 'no_such_status' => array( 'open' ) ), 'no_such_status' ),
            'wildcard target' => array( $id, 'billing', array( 'open' => array( '*' ) ), '*' ),
            'not a list' => array( $id, 'billing', array( 'open' => 'closed' ), 'open' ),
            'nested' => array( $id, 'billing', array( 'open' => array( array( 'closed' ) ) ), 'open' ),
        );
        foreach ( $cases as $label => $case )
        {
            list( $roleId, $queue, $pairs, $named ) = $case;
            $r = $admin->saveTransitions( $roleId, $queue, $pairs );
            $this->assertFalse( $r['ok'], $label );
            $this->assertNotSame( array(), $r['errors'], $label );
            $this->assertStringContainsString( $named, implode( ' ', $r['errors'] ), $label );
            $this->assertSame( $before, $this->rows(), $label );
        }
        // the same through the form: a role id that is not a number, a queue that is not a string
        foreach ( array( array( 'RulesRole' => 'x', 'RulesQueue' => 'billing' ), array( 'RulesRole' => (string)$id, 'RulesQueue' => array( 'billing' ) ),
                         array( 'RulesRole' => (string)$id, 'RulesQueue' => 'billing', 'Transition' => 'open' ) ) as $post )
        {
            $r = $admin->handle( $post + array( 'RulesSave' => '1' ), true );
            $this->assertFalse( $r['ok'], json_encode( $post ) );
        }
        $this->assertFalse( $admin->seed( 'nowhere' )['ok'] );
        $this->assertFalse( $admin->reset( 'nowhere', true )['ok'] );
        $this->assertSame( $before, $this->rows() );
        $this->assertSame( array(), $admin->audits );
    }

    public function testSaveReplacesOnlyThatRoleAndQueue()
    {
        $a = $this->makeRole( 'ra' );
        $b = $this->makeRole( 'rb' );
        $this->transitionRow( $a, 'billing', '*', 'closed' );
        $this->transitionRow( $a, 'technical', '*', 'closed' );
        $this->transitionRow( $b, 'billing', '*', 'closed' );
        $admin = $this->adminFor( $this->admin() );
        $r = $admin->handle( array( 'RulesSave' => '1', 'RulesRole' => (string)$this->roleId( $a ), 'RulesQueue' => 'billing',
                                    'Transition' => array( '*' => array( 'on_hold', 'on_hold' ), 'open' => array( 'resolved' ), 'resolved' => array( 'resolved' ) ) ), true );
        $this->assertTrue( $r['ok'], $r['message'] );
        $this->assertSame( $this->roleId( $a ), $r['role'] );
        $this->assertSame( 'billing', $r['queue'] );
        $expected = array(
            $this->roleId( $a ) . '|billing|*|on_hold', $this->roleId( $a ) . '|billing|open|resolved',
            $this->roleId( $a ) . '|technical|*|closed', $this->roleId( $b ) . '|billing|*|closed' );
        sort( $expected );
        $this->assertSame( $expected, $this->rows() );
        $this->assertSame( array( '*' => array( 'on_hold' ), 'open' => array( 'resolved' ) ), $admin->transitions( $this->roleId( $a ), 'billing' ) );
        $this->assertCount( 1, $admin->audits );
        $this->assertSame( 'save', $admin->audits[0]['Action'] );
        $this->assertSame( 'transitions', $admin->audits[0]['Section'] );
        $this->assertSame( $this->roleId( $a ), $admin->audits[0]['Role'] );
        $this->assertSame( 1, $admin->audits[0]['Rows before'] );
        $this->assertSame( 2, $admin->audits[0]['Rows after'] );

        // an empty matrix leaves the role nothing in the queue, which stays governed
        $this->assertTrue( $admin->saveTransitions( $this->roleId( $a ), 'billing', array() )['ok'] );
        $this->assertSame( array(), $admin->transitions( $this->roleId( $a ), 'billing' ) );
        $this->assertTrue( $admin->governed()['billing'] );
    }

    public function testEveryQueueRowsGovernEveryQueue()
    {
        $role = $this->makeRole( 'ev' );
        $admin = $this->adminFor( $this->admin() );
        $this->assertTrue( $admin->saveTransitions( $this->roleId( $role ), '*', array( '*' => array( 'closed' ) ) )['ok'] );
        $this->assertSame( array( $this->roleId( $role ) . '|*|*|closed' ), $this->rows() );
        foreach ( $admin->governed() as $queue => $governed )
            $this->assertTrue( $governed, $queue );
        $this->assertArrayHasKey( '*', $admin->queues() );
    }

    public function testStatusSetChangedListsStale()
    {
        $role = $this->makeRole( 'st' );
        $gone = $this->makeRole( 'gone' );
        $this->transitionRow( $role, 'billing', '*', 'closed' );
        $this->transitionRow( $role, 'billing', 'open', 'resolved' );
        $this->transitionRow( $role, 'billing', 'on_hold', 'closed' );
        $this->transitionRow( $role, 'billing', '*', 'waiting_staff' );
        $this->transitionRow( $role, 'no_such_queue', '*', 'closed' );
        $this->transitionRow( $gone, 'technical', '*', 'closed' );
        $goneId = $this->roleId( $gone );
        eZRole::removeRole( $goneId );

        $this->setIni( 'StatusSettings', 'StatusSet', 'original' );
        $admin = $this->adminFor( $this->admin() );
        $stale = array();
        foreach ( $admin->stale() as $row )
            $stale[] = $row['role_id'] . '|' . $row['queue'] . '|' . $row['from_status'] . '|' . $row['to_status'];
        sort( $stale );
        $expected = array( $this->roleId( $role ) . '|billing|on_hold|closed', $this->roleId( $role ) . '|billing|*|waiting_staff',
                           $this->roleId( $role ) . '|no_such_queue|*|closed', $goneId . '|technical|*|closed' );
        sort( $expected );
        $this->assertSame( $expected, $stale );
        foreach ( $admin->stale() as $row )
            $this->assertNotSame( '', $row['reason'] );

        // the stale rows allow nothing: in the old set's status "on_hold" the role may not close the ticket
        $set = ticketsystemSettings::instance()->statusSet();
        $table = new ticketsystemTransitionTable( $set, array_map( function ( $r ) { return $r->values(); }, ticketsystemTransitionRule::fetchBy( array() ) ) );
        $this->assertSame( array( 'closed' ), $table->targets( 'billing', 'new', array( $this->roleId( $role ) ) ) );

        $r = $admin->handle( array( 'RulesRemoveStale' => '1' ), true );
        $this->assertTrue( $r['ok'], $r['message'] );
        $this->assertSame( array( $this->roleId( $role ) . '|billing|*|closed', $this->roleId( $role ) . '|billing|open|resolved' ), $this->rows() );
        $this->assertSame( array(), $admin->stale() );
        $this->assertCount( 1, $admin->audits );
        $this->assertSame( 'remove-stale', $admin->audits[0]['Action'] );
        $this->assertSame( 4, $admin->audits[0]['Rows before'] );
        $this->assertSame( 0, $admin->audits[0]['Rows after'] );
    }

    public function testSaveRefusesStatusesOfAnotherSet()
    {
        $role = $this->makeRole( 'os' );
        $this->setIni( 'StatusSettings', 'StatusSet', 'original' );
        $r = $this->adminFor( $this->admin() )->saveTransitions( $this->roleId( $role ), 'billing', array( '*' => array( 'on_hold' ) ) );
        $this->assertFalse( $r['ok'] );
        $this->assertSame( array(), $this->rows() );
    }

    public function testInstallerDoesNotGrantRules()
    {
        foreach ( ticketsystemInstaller::roleDefinitions( 'site', 'admin' ) as $role => $policies )
            foreach ( $policies as $p )
                $this->assertFalse( $p[0] === 'ticketsystem' && in_array( $p[1], array( 'rules', '*' ), true ), $role );
        $this->assertFalse( ( new ticketsystemAccess( $this->staffUser( 'in' ) ) )->may( 'rules' ) );
        $this->assertFalse( ( new ticketsystemAccess( $this->customer( 'in' ) ) )->may( 'rules' ) );
    }

    public function testPageVariables()
    {
        $role = $this->makeRole( 'pv' );
        $this->transitionRow( $role, 'billing', 'open', 'resolved' );
        $admin = $this->adminFor( $this->admin() );
        $vars = $admin->pageVars( 'transitions', $this->roleId( $role ), 'billing' );
        $this->assertSame( 'transitions', $vars['section'] );
        $this->assertSame( $this->roleId( $role ), $vars['role'] );
        $this->assertSame( 'billing', $vars['queue'] );
        $this->assertArrayHasKey( $this->roleId( $role ), $vars['roles'] );
        $this->assertSame( array( 'open' => array( 'resolved' ) ), $vars['matrix'] );
        $this->assertSame( '*', $vars['sources'][0]['id'] );
        $this->assertTrue( $vars['governed']['billing'] );
        $this->assertTrue( $vars['may_edit'] );

        // unknown role or queue in the address: no matrix, no error
        $vars = $admin->pageVars( 'transitions', 999999, 'nowhere' );
        $this->assertSame( 0, $vars['role'] );
        $this->assertSame( '', $vars['queue'] );
        $this->assertSame( array(), $vars['matrix'] );
    }
}
