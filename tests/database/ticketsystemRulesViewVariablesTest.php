<?php
/**
 * The variables the ticket view hands to its templates: today's values while no rule applies, only the allowed status
 * choices of a governed queue, and the mode of every field.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

require_once __DIR__ . '/ticketsystemDatabaseTestCase.php';
require_once __DIR__ . '/ticketsystemRulesTestTrait.php';

/** A service whose rules cannot be read. */
class ticketsystemViewVariablesUnreadableService extends ticketsystemService
{
    protected function rules(): ticketsystemRules
    {
        return new class( $this->access ) extends ticketsystemRules
        {
            protected function query( $sql )
            {
                return null;
            }
        };
    }
}

#[\PHPUnit\Framework\Attributes\Group( 'database' )]
class ticketsystemRulesViewVariablesTest extends ticketsystemDatabaseTestCase
{
    use ticketsystemRulesTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearRuleTables();
    }

    protected function tearDown(): void
    {
        $this->clearRuleTables();
        parent::tearDown();
    }

    private function ids( array $choices ): array
    {
        return array_column( $choices, 'id' );
    }

    public function testEmptyTablesGiveTodaysVariables()
    {
        $set = ticketsystemSettings::instance()->statusSet();
        $customer = $this->customer( 'ev' );
        $ticket = $this->openTicket( $customer, array( 'category' => 'technical' ) );

        $staffService = $this->serviceFor( $this->staffUser( 'ev' ) );
        $v = ticketsystemView::ruleVariables( $staffService, $ticket, '' );
        $today = array();
        foreach ( $set->staffChoices as $s )
            $today[] = array( 'id' => $s, 'label' => $set->label( $s ) );
        $this->assertSame( $today, $v['staff_choices'] );
        $this->assertSame( $today, $v['reply_choices'] );
        $this->assertSame( $set->role( 'StaffReply' ), $v['staff_default'] );
        $this->assertTrue( $v['may_set_status'] );
        $this->assertSame( $set->customerMayResolve( $ticket->attribute( 'status' ) ), $v['may_resolve'] );
        $this->assertSame( $set->customerMayReopen( $ticket->attribute( 'status' ) ), $v['may_reopen'] );
        $this->assertSame( array( 'priority' => 'editable', 'queue' => 'editable', 'assignee' => 'editable' ), $v['field_rights'] );

        $chosen = $set->staffChoices[0];
        $this->assertSame( $chosen, ticketsystemView::ruleVariables( $staffService, $ticket, $chosen )['staff_default'] );

        $own = $this->serviceFor( $customer );
        $c = ticketsystemView::ruleVariables( $own, $ticket, '' );
        $this->assertSame( array(), $c['staff_choices'] );
        $this->assertFalse( $c['may_set_status'] );
        $this->assertSame( $set->customerMayResolve( $ticket->attribute( 'status' ) ), $c['may_resolve'] );
        $this->assertSame( $set->customerMayReopen( $ticket->attribute( 'status' ) ), $c['may_reopen'] );
    }

    public function testStatusChoicesOfARole()
    {
        $first = $this->makeRole( 'first' );
        $this->transitionRow( $first, 'technical', 'open', 'waiting_customer' );
        $this->transitionRow( $first, 'technical', 'open', 'waiting_staff' );
        $ticket = $this->openTicket( $this->customer( 'sc' ), array( 'category' => 'technical' ) );
        $ticket->setAttribute( 'status', 'open' );
        $ticket->store();
        $ticket = ticketsystemTicket::fetch( (int)$ticket->attribute( 'id' ) );
        $agent = $this->staffUser( 'sc' );
        $this->giveRole( $first, $agent );

        $v = ticketsystemView::ruleVariables( $this->serviceFor( $agent ), $ticket, '' );
        $this->assertSame( array( 'open', 'waiting_customer', 'waiting_staff' ), $this->ids( $v['staff_choices'] ) );
        $this->assertTrue( $v['may_set_status'] );
        $this->assertFalse( $v['may_resolve'] );
        $this->assertFalse( $v['may_reopen'] );
        $reply = $this->ids( $v['reply_choices'] );
        $this->assertContains( 'waiting_customer', $reply );
        $this->assertContains( ticketsystemSettings::instance()->statusSet()->role( 'StaffReply' ), $reply );
        $this->assertNotContains( 'closed', $reply );
        // a status the role may not choose is not the default either
        $this->assertNotSame( 'closed', ticketsystemView::ruleVariables( $this->serviceFor( $agent ), $ticket, 'closed' )['staff_default'] );
    }

    public function testHiddenFieldIsMarkedHidden()
    {
        $role = $this->makeRole( 'fields' );
        $this->fieldRuleRow( $role, 'technical', '*', 'priority', 'hidden' );
        $this->fieldRuleRow( $role, 'technical', '*', 'queue', 'readonly' );
        $this->fieldRuleRow( $role, 'technical', '*', 'assignee', 'required' );
        $ticket = $this->openTicket( $this->customer( 'hf' ), array( 'category' => 'technical' ) );
        $agent = $this->staffUser( 'hf' );
        $this->giveRole( $role, $agent );

        $v = ticketsystemView::ruleVariables( $this->serviceFor( $agent ), $ticket, '' );
        $this->assertSame( 'hidden', $v['field_rights']['priority'] );
        $this->assertSame( 'readonly', $v['field_rights']['queue'] );
        $this->assertSame( 'required', $v['field_rights']['assignee'] );
        // field rules alone do not govern the statuses
        $this->assertTrue( $v['may_set_status'] );
    }

    public function testCustomerVariablesKeepTheReplyBasedButtons()
    {
        $set = ticketsystemSettings::instance()->statusSet();
        $customer = $this->customer( 'cb' );
        $ticket = $this->openTicket( $customer, array( 'category' => 'technical' ) );
        foreach ( array( 'open', 'resolved' ) as $status )
        {
            $ticket->setAttribute( 'status', $status );
            $ticket->store();
            $t = ticketsystemTicket::fetch( (int)$ticket->attribute( 'id' ) );
            $service = $this->serviceFor( $customer );
            $access = new ticketsystemAccess( eZUser::fetch( (int)$customer->attribute( 'contentobject_id' ) ) );
            $v = ticketsystemView::ruleVariables( $service, $t, '' );
            $this->assertSame( $access->canReply( $t ) && $set->customerMayResolve( $status ), $v['may_resolve'], $status );
            $this->assertSame( $access->canReply( $t ) && $set->customerMayReopen( $status ), $v['may_reopen'], $status );
            $this->assertFalse( $v['may_set_status'] );
        }
    }

    public function testUnreadableRulesOfferTheCurrentStatusOnly()
    {
        $ticket = $this->openTicket( $this->customer( 're' ), array( 'category' => 'technical' ) );
        // opening the ticket read the rules; the unreadable service must not find them in the request cache
        ticketsystemRules::reset();
        $this->actAs( $this->staffUser( 're' ) );
        $user = eZUser::currentUser();
        $service = new ticketsystemViewVariablesUnreadableService( new ticketsystemAccess( $user ) );
        $v = ticketsystemView::ruleVariables( $service, $ticket, '' );
        $this->assertSame( array( (string)$ticket->attribute( 'status' ) ), $this->ids( $v['staff_choices'] ) );
        $this->assertFalse( $v['may_set_status'] );
        $this->assertFalse( $v['may_resolve'] );
        $this->assertFalse( $v['may_reopen'] );
        $this->assertSame( array(), $v['reply_choices'] );
        foreach ( $v['field_rights'] as $mode )
            $this->assertSame( 'readonly', $mode );
    }

    public function testGovernedQueueWithoutAnAllowedTarget()
    {
        $other = $this->makeRole( 'other' );
        $this->transitionRow( $other, 'technical', 'open', 'waiting_customer' );
        $ticket = $this->openTicket( $this->customer( 'nt' ), array( 'category' => 'technical' ) );
        $ticket->setAttribute( 'status', 'open' );
        $ticket->store();
        $ticket = ticketsystemTicket::fetch( (int)$ticket->attribute( 'id' ) );
        // the staff member holds no role with a row, so the queue is governed and nothing is allowed
        $v = ticketsystemView::ruleVariables( $this->serviceFor( $this->staffUser( 'nt' ) ), $ticket, '' );
        $this->assertSame( array( 'open' ), $this->ids( $v['staff_choices'] ) );
        $this->assertFalse( $v['may_set_status'] );
    }
}
