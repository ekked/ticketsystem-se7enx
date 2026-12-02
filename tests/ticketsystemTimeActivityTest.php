<?php
/**
 * DB-less tests of the activities of time entries: configuration, switch-off and the default per queue.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemTimeActivityTest extends TestCase
{
    protected function time( array $over = array() )
    {
        $time = array( 'Activities' => array( 'development' => 'Development', 'support' => 'Support', 'meeting' => 'Meeting', 'Bad Key' => 'x', '123' => 'x', 'Upper' => 'x' ),
                       'InactiveActivities' => array( 'meeting' ), 'DefaultActivity' => 'support',
                       'QueueActivities' => array( 'technical' => 'development' ) );
        return new ticketsystemTime( new ticketsystemSettings( array( 'TimeSettings' => $over + $time ) ) );
    }

    public function testActivitiesInOrderWithoutInvalidKeys()
    {
        $this->assertSame( array( 'development' => 'Development', 'support' => 'Support', 'meeting' => 'Meeting' ), $this->time()->activities() );
    }

    public function testActiveActivitiesLeaveSwitchedOffOut()
    {
        $this->assertSame( array( 'development', 'support' ), array_keys( $this->time()->activeActivities() ) );
    }

    public function testActivityNameFallsBackToIdentifier()
    {
        $t = $this->time();
        $this->assertSame( 'Meeting', $t->activityName( 'meeting' ) );
        $this->assertSame( 'travel', $t->activityName( 'travel' ) );
        $this->assertSame( '', $t->activityName( '' ) );
    }

    public function testQueueDefaultAndGeneralDefault()
    {
        $t = $this->time();
        $this->assertSame( 'development', $t->defaultActivity( 'technical' ) );
        $this->assertSame( 'support', $t->defaultActivity( 'billing' ) );
    }

    public function testDefaultSkipsUnknownAndInactive()
    {
        $this->assertSame( 'support', $this->time( array( 'QueueActivities' => array( 'technical' => 'meeting' ) ) )->defaultActivity( 'technical' ) );
        $this->assertSame( 'development', $this->time( array( 'DefaultActivity' => 'travel', 'QueueActivities' => array() ) )->defaultActivity( 'technical' ) );
    }

    public function testNoActivitiesConfigured()
    {
        $t = new ticketsystemTime( new ticketsystemSettings( array() ) );
        $this->assertSame( array(), $t->activities() );
        $this->assertSame( '', $t->defaultActivity( 'x' ) );
        $this->assertSame( array( '', '' ), $t->checkActivity( null, 'x' ) );
        $this->assertSame( array( 'This activity cannot be chosen.', '' ), $t->checkActivity( 'support', 'x' ) );
    }

    public function testCheckActivity()
    {
        $t = $this->time();
        $this->assertSame( array( '', 'development' ), $t->checkActivity( null, 'technical' ) );
        $this->assertSame( array( '', 'support' ), $t->checkActivity( '', 'billing' ) );
        $this->assertSame( array( '', 'support' ), $t->checkActivity( 'support', 'x' ) );
        foreach ( array( 'meeting', 'travel', "x' OR 1=1" ) as $bad )
            $this->assertSame( array( 'This activity cannot be chosen.', '' ), $t->checkActivity( $bad, 'x' ), $bad );
    }

    protected function billing( array $over )
    {
        return new ticketsystemTime( new ticketsystemSettings( array( 'TimeSettings' => $over ) ) );
    }

    public function testBillableModePerActivity()
    {
        $t = $this->billing( array( 'DefaultBillable' => 'always', 'ActivityBillable' => array( 'meeting' => 'never', 'support' => 'sometimes' ) ) );
        $this->assertSame( 'never', $t->billableMode( 'meeting' ) );
        $this->assertSame( 'always', $t->billableMode( 'development' ) );
        $this->assertSame( 'always', $t->billableMode( '' ) );
        $this->assertSame( 'always', $t->billableMode( 'support' ) );
        $this->assertSame( 'uncovered', $this->billing( array() )->billableMode( 'meeting' ) );
        $this->assertSame( 'uncovered', $this->billing( array( 'DefaultBillable' => 'x' ) )->billableMode( null ) );
    }

    public function testBillableFor()
    {
        $this->assertFalse( ticketsystemTime::billableFor( 'never', '' ) );
        $this->assertTrue( ticketsystemTime::billableFor( 'always', 'sla:gold' ) );
        $this->assertTrue( ticketsystemTime::billableFor( 'uncovered', '' ) );
        $this->assertFalse( ticketsystemTime::billableFor( 'uncovered', 'sla:gold' ) );
    }
}
