<?php
/**
 * DB-less tests of the sharing rules of saved ticket views: policy levels, who sees, who keeps, visibility changes.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemSavedQueryTest extends TestCase
{
    const ALL = array( 'private' => true, 'group' => true, 'staff' => true );
    const NONE = array( 'private' => false, 'group' => false, 'staff' => false );
    const PRIVATE_ONLY = array( 'private' => true, 'group' => false, 'staff' => false );

    private function row( $owner, $visibility, $group = 0 )
    {
        return array( 'owner_id' => $owner, 'visibility' => $visibility, 'group_id' => $group );
    }

    private function limited( array ...$policies )
    {
        return array( 'accessWord' => 'limited', 'policies' => $policies );
    }

    public function testShareLevelsFromPolicies()
    {
        $this->assertSame( self::ALL, ticketsystemQuery::shareLevelsOf( array( 'accessWord' => 'yes' ) ) );
        $this->assertSame( self::NONE, ticketsystemQuery::shareLevelsOf( array( 'accessWord' => 'no' ) ) );
        $this->assertSame( self::NONE, ticketsystemQuery::shareLevelsOf( array() ) );
        $this->assertSame( self::PRIVATE_ONLY, ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( '1' ) ) ) ) );
        $this->assertSame( array( 'private' => true, 'group' => false, 'staff' => true ),
                           ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( '1', '3' ) ) ) ) );
        $this->assertSame( array( 'private' => false, 'group' => true, 'staff' => false ),
                           ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( 2 ) ) ) ) );
        // two policies add up
        $this->assertSame( array( 'private' => true, 'group' => true, 'staff' => false ),
                           ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( '1' ) ), array( 'QueryShare' => array( '2' ) ) ) ) );
        // a policy of the function without the limitation grants every level
        $this->assertSame( self::ALL, ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( '1' ) ), array() ) ) );
        // unknown values and an unknown access word grant nothing
        $this->assertSame( self::NONE, ticketsystemQuery::shareLevelsOf( $this->limited( array( 'QueryShare' => array( '4', 'x', '' ) ) ) ) );
        $this->assertSame( self::NONE, ticketsystemQuery::shareLevelsOf( array( 'accessWord' => 'maybe' ) ) );
    }

    public function testGroupViewIsSeenByStaffOfTheGroupOnly()
    {
        $view = $this->row( 5, 'group', 12 );
        $this->assertTrue( ticketsystemQuery::maySee( true, 7, array( 4, 12 ), $view ) );
        $this->assertTrue( ticketsystemQuery::maySee( true, 7, array( '12' ), $view ) );
        $this->assertFalse( ticketsystemQuery::maySee( true, 8, array( 13 ), $view ) );
        $this->assertFalse( ticketsystemQuery::maySee( false, 9, array( 12 ), $view ) );
        // a view for all staff: staff only
        $this->assertTrue( ticketsystemQuery::maySee( true, 8, array(), $this->row( 5, 'staff' ) ) );
        $this->assertFalse( ticketsystemQuery::maySee( false, 9, array( 12 ), $this->row( 5, 'staff' ) ) );
        // a group view without a group is seen by nobody but its owner
        $this->assertFalse( ticketsystemQuery::maySee( true, 7, array( 0 ), $this->row( 5, 'group', 0 ) ) );
        $this->assertTrue( ticketsystemQuery::maySee( true, 5, array(), $this->row( 5, 'group', 0 ) ) );
    }

    public function testPrivateViewOfAnotherUserIsNeitherSeenNorKept()
    {
        $view = $this->row( 5, 'private' );
        $this->assertTrue( ticketsystemQuery::maySee( true, 5, array(), $view ) );
        $this->assertFalse( ticketsystemQuery::maySee( true, 7, array( 12 ), $view ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, true, 7, array( 12 ), $view ) );
        // an unknown visibility is private to its owner
        $this->assertFalse( ticketsystemQuery::maySee( true, 7, array( 12 ), $this->row( 5, 'public', 12 ) ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, true, 7, array( 12 ), $this->row( 5, 'public', 12 ) ) );
        // no signed-in user, no owner
        $this->assertFalse( ticketsystemQuery::maySee( true, 0, array(), $this->row( 0, 'private' ) ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, true, 0, array(), $this->row( 0, 'private' ) ) );
    }

    public function testColleagueWithStaffLevelKeepsATeamView()
    {
        $team = $this->row( 5, 'staff' );
        $this->assertTrue( ticketsystemQuery::mayKeep( self::ALL, true, 7, array(), $team ) );
        $this->assertTrue( ticketsystemQuery::mayKeep( array( 'private' => false, 'group' => false, 'staff' => true ), true, 7, array(), $team ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::PRIVATE_ONLY, true, 7, array(), $team ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, false, 7, array(), $team ) );

        $group = $this->row( 5, 'group', 12 );
        $this->assertTrue( ticketsystemQuery::mayKeep( array( 'private' => true, 'group' => true, 'staff' => false ), true, 7, array( 12 ), $group ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, true, 7, array( 13 ), $group ), 'a group view the colleague does not see' );
        $this->assertFalse( ticketsystemQuery::mayKeep( array( 'private' => true, 'group' => false, 'staff' => true ), true, 7, array( 12 ), $group ) );
    }

    public function testOwnerKeepsOwnViewsWithAnyLevel()
    {
        foreach ( array( 'private', 'group', 'staff' ) as $v )
        {
            $this->assertTrue( ticketsystemQuery::mayKeep( self::PRIVATE_ONLY, true, 5, array(), $this->row( 5, $v, 12 ) ), $v );
            $this->assertFalse( ticketsystemQuery::mayKeep( self::NONE, true, 5, array(), $this->row( 5, $v, 12 ) ), $v );
        }
        $this->assertTrue( ticketsystemQuery::mayKeep( array( 'private' => false, 'group' => false, 'staff' => true ), true, 5, array(), $this->row( 5, 'private' ) ) );
    }

    public function testStaffWithoutTheRightToShareCannotShare()
    {
        $this->assertTrue( ticketsystemQuery::mayChangeVisibility( self::PRIVATE_ONLY, true, 'private', 'private' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::PRIVATE_ONLY, true, 'private', 'staff' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::PRIVATE_ONLY, true, 'private', 'group' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::PRIVATE_ONLY, true, 'staff', 'staff' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::PRIVATE_ONLY, true, 'staff', 'private' ), 'needs the level of the old visibility' );

        $groupOnly = array( 'private' => false, 'group' => true, 'staff' => false );
        $this->assertTrue( ticketsystemQuery::mayChangeVisibility( $groupOnly, true, 'private', 'group' ) );
        $this->assertTrue( ticketsystemQuery::mayChangeVisibility( $groupOnly, true, 'group', 'private' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( $groupOnly, true, 'group', 'staff' ) );

        $this->assertTrue( ticketsystemQuery::mayChangeVisibility( self::ALL, true, 'group', 'staff' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::NONE, true, 'private', 'private' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::ALL, true, 'private', 'public' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::ALL, true, '', 'private' ) );
    }

    public function testCustomerKeepsPrivateOnly()
    {
        $this->assertTrue( ticketsystemQuery::mayKeep( self::ALL, false, 9, array(), $this->row( 9, 'private' ) ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, false, 9, array(), $this->row( 9, 'staff' ) ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, false, 9, array( 12 ), $this->row( 9, 'group', 12 ) ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::NONE, false, 9, array(), $this->row( 9, 'private' ) ) );
        $this->assertTrue( ticketsystemQuery::mayChangeVisibility( self::ALL, false, 'private', 'private' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::ALL, false, 'private', 'staff' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::ALL, false, 'private', 'group' ) );
        $this->assertFalse( ticketsystemQuery::mayChangeVisibility( self::ALL, false, 'staff', 'private' ) );
    }

    public function testViewOfDeletedGroupIsSeenByItsOwnerOnly()
    {
        $view = $this->row( 5, 'group', 99 );
        $this->assertTrue( ticketsystemQuery::maySee( true, 5, array( 12 ), $view ) );
        $this->assertTrue( ticketsystemQuery::mayKeep( self::ALL, true, 5, array( 12 ), $view ) );
        $this->assertFalse( ticketsystemQuery::maySee( true, 7, array( 12, 13 ), $view ) );
        $this->assertFalse( ticketsystemQuery::mayKeep( self::ALL, true, 7, array( 12, 13 ), $view ) );
    }

    public function testVisibleConditionCastsGroupIds()
    {
        $sql = ticketsystemQuery::visibleCondition( true, 5, array( '3', 'x', '-4', 0, '3' ) );
        $this->assertStringContainsString( 'group_id IN (3)', $sql );
        $this->assertStringNotContainsString( 'x', str_replace( array( 'visibility' ), '', $sql ) );
        $this->assertStringContainsString( 'owner_id = 5', $sql );
        $this->assertStringContainsString( "visibility = 'staff'", $sql );

        // staff without a group: no group view of others
        $none = ticketsystemQuery::visibleCondition( true, 5, array() );
        $this->assertStringNotContainsString( 'group_id IN', $none );
        $this->assertStringContainsString( "visibility = 'staff'", $none );

        // non-staff: their own views only
        $this->assertSame( 'owner_id = 9', ticketsystemQuery::visibleCondition( false, '9abc', array( 3 ) ) );
        // nobody signed in: nothing
        $this->assertSame( '0=1', ticketsystemQuery::visibleCondition( true, 0, array( 3 ) ) );
    }
}
