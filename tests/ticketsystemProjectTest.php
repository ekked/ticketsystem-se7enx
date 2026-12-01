<?php
/**
 * DB-less tests of the project dimension of 1.3 (doc/projects.md): Scope "Project" is never counted as All, the
 * project keys reach exactly their tickets, the list condition, project numbering without a year, the resolvers.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemProjectTestResolver implements ticketsystemProjectResolver
{
    public $grants = array();
    public $numbering = array();

    public function projectKeysFor( $userId, $function )
    {
        return isset( $this->grants[$userId][$function] ) ? $this->grants[$userId][$function] : array();
    }

    public function numberingFor( $projectKey )
    {
        return isset( $this->numbering[$projectKey] ) ? $this->numbering[$projectKey] : null;
    }
}

class ticketsystemProjectTest extends TestCase
{
    protected function tearDown(): void
    {
        ticketsystemProject::setResolvers( null );
    }

    protected function limited( array $scopes )
    {
        $policies = array();
        foreach ( $scopes as $s )
            $policies[] = array( 'Scope' => (array)$s );
        return array( 'accessWord' => 'limited', 'policies' => $policies );
    }

    public function testProjectScopeIsNeverAll()
    {
        // before 1.3 any value above 3 was clamped to All: a "Project" policy must not grant every ticket
        $this->assertSame( 0, ticketsystemAccess::scopeOf( $this->limited( array( '4' ) ) ) );
        $this->assertSame( 0, ticketsystemAccess::scopeOf( $this->limited( array( '9' ) ) ) );
        $this->assertSame( ticketsystemAccess::OWN, ticketsystemAccess::scopeOf( $this->limited( array( array( '1', '4' ) ) ) ) );
        $this->assertSame( ticketsystemAccess::ACCOUNT, ticketsystemAccess::scopeOf( $this->limited( array( '4', '2' ) ) ) );
        $this->assertSame( ticketsystemAccess::ALL, ticketsystemAccess::scopeOf( $this->limited( array( '3' ) ) ) );
    }

    public function testProjectScopeOf()
    {
        $this->assertTrue( ticketsystemAccess::projectScopeOf( $this->limited( array( '4' ) ) ) );
        $this->assertTrue( ticketsystemAccess::projectScopeOf( $this->limited( array( '1', array( '2', '4' ) ) ) ) );
        $this->assertFalse( ticketsystemAccess::projectScopeOf( $this->limited( array( '1', '2', '3' ) ) ) );
        $this->assertFalse( ticketsystemAccess::projectScopeOf( array( 'accessWord' => 'yes' ) ), 'no limitation is All, not Project' );
        $this->assertFalse( ticketsystemAccess::projectScopeOf( array( 'accessWord' => 'no' ) ) );
        $this->assertFalse( ticketsystemAccess::projectScopeOf( array( 'accessWord' => 'limited', 'policies' => array( array() ) ) ) );
    }

    public function testReachesByProject()
    {
        $t = array( 'opener_id' => 5, 'account_key' => 'katalyst:9', 'project_key' => 'exp' );
        $other = array( 'opener_id' => 5, 'account_key' => 'katalyst:9', 'project_key' => 'kat' );
        $none = array( 'opener_id' => 5, 'account_key' => 'katalyst:9', 'project_key' => '' );
        $this->assertTrue( ticketsystemAccess::reaches( 0, $t, 6, array(), array( 'exp' ) ) );
        $this->assertFalse( ticketsystemAccess::reaches( 0, $other, 6, array(), array( 'exp' ) ) );
        $this->assertFalse( ticketsystemAccess::reaches( 0, $none, 6, array(), array( 'exp', '' ) ), 'a ticket without a project is never reached by projects' );
        $this->assertFalse( ticketsystemAccess::reaches( 0, $t, 6, array(), array() ) );
        $this->assertTrue( ticketsystemAccess::reaches( ticketsystemAccess::OWN, $other, 5, array(), array( 'exp' ) ), 'own stays own' );
        $this->assertFalse( ticketsystemAccess::reaches( ticketsystemAccess::OWN, $other, 6, array( 'katalyst:9' ), array( 'exp' ) ) );
        // the old signature (four arguments) works as before
        $this->assertTrue( ticketsystemAccess::reaches( ticketsystemAccess::ACCOUNT, $t, 6, array( 'katalyst:9' ) ) );
        $this->assertFalse( ticketsystemAccess::reaches( 0, array( 'opener_id' => 5, 'account_key' => '' ), 5, array() ) );
    }

    public function testReachCondition()
    {
        $q = function ( $s ) { return "'" . addslashes( (string)$s ) . "'"; };
        $this->assertSame( '', ticketsystemAccess::reachCondition( ticketsystemAccess::ALL, 5, array(), array( 'exp' ), $q ) );
        $this->assertSame( '(opener_id=5)', ticketsystemAccess::reachCondition( ticketsystemAccess::OWN, 5, array( 'katalyst:9' ), array(), $q ) );
        $this->assertSame( "(opener_id=5 OR account_key IN ('katalyst:9'))", ticketsystemAccess::reachCondition( ticketsystemAccess::ACCOUNT, 5, array( 'katalyst:9' ), array(), $q ) );
        $this->assertSame( "(opener_id=5 OR project_key IN ('exp','kat'))", ticketsystemAccess::reachCondition( ticketsystemAccess::OWN, 5, array(), array( 'exp', 'kat' ), $q ) );
        $this->assertSame( "(project_key IN ('exp'))", ticketsystemAccess::reachCondition( 0, 5, array(), array( 'exp' ), $q ) );
        $this->assertSame( '1=0', ticketsystemAccess::reachCondition( 0, 5, array(), array(), $q ) );
        $this->assertSame( '(opener_id=7)', ticketsystemAccess::reachCondition( ticketsystemAccess::OWN, '7 OR 1=1', array(), array(), $q ), 'the user id is cast' );
    }

    public function testCleanKey()
    {
        $this->assertSame( 'exp', ticketsystemProject::cleanKey( ' EXP ' ) );
        $this->assertSame( 'centre:12', ticketsystemProject::cleanKey( 'centre:12' ) );
        $this->assertSame( '', ticketsystemProject::cleanKey( "exp' OR 1=1" ) );
        $this->assertSame( '', ticketsystemProject::cleanKey( '1exp' ) );
        $this->assertSame( '', ticketsystemProject::cleanKey( str_repeat( 'a', 33 ) ) );
        $this->assertSame( '', ticketsystemProject::cleanKey( '' ) );
    }

    public function testCleanNumbering()
    {
        $this->assertNull( ticketsystemProject::cleanNumbering( null ) );
        $this->assertNull( ticketsystemProject::cleanNumbering( array( 'prefix' => '' ) ) );
        $this->assertSame( array( 'prefix' => 'EXP', 'format' => '%prefix-%seq', 'digits' => 1, 'yearless' => true ),
                           ticketsystemProject::cleanNumbering( array( 'prefix' => 'exp' ) ) );
        $this->assertSame( array( 'prefix' => 'KAT', 'format' => '%prefix-%year-%seq', 'digits' => 4, 'yearless' => false ),
                           ticketsystemProject::cleanNumbering( array( 'prefix' => 'K-A-T', 'format' => '%prefix-%year-%seq', 'digits' => 4 ) ) );
        $this->assertSame( '%prefix-%seq', ticketsystemProject::cleanNumbering( array( 'prefix' => 'X', 'format' => '%prefix' ) )['format'], 'a format needs %seq' );
        $this->assertSame( '%prefix-%seq', ticketsystemProject::cleanNumbering( array( 'prefix' => 'X', 'format' => '<b>%seq' ) )['format'] );
        $this->assertSame( 9, ticketsystemProject::cleanNumbering( array( 'prefix' => 'X', 'digits' => 40 ) )['digits'] );
    }

    public function testProjectNumbers()
    {
        $settings = new ticketsystemSettings( array( 'NumberSettings' => array( 'Prefix' => '7X', 'Format' => '%prefix-%year-%seq', 'Digits' => 5 ) ) );
        $site = ticketsystemNumber::counterOf( $settings, mktime( 12, 0, 0, 6, 1, 2026 ) );
        $this->assertSame( array( '7X', 2026, '%prefix-%year-%seq', 5 ), $site );
        $n = ticketsystemProject::cleanNumbering( array( 'prefix' => 'EXP' ) );
        $p = ticketsystemNumber::counterOf( $settings, mktime( 12, 0, 0, 6, 1, 2026 ), $n );
        $this->assertSame( array( 'EXP', 0, '%prefix-%seq', 1 ), $p, 'yearless: one counter (year 0) for every year' );
        $this->assertSame( 'EXP-123', ticketsystemNumber::format( $p[2], $p[0], $p[1], 123, $p[3] ) );
        $this->assertSame( 'EXP-1', ticketsystemNumber::format( $p[2], $p[0], $p[1], 1, $p[3] ) );
        $this->assertSame( '7X-2026-00042', ticketsystemNumber::format( $site[2], $site[0], $site[1], 42, $site[3] ) );
    }

    public function testNumberPatterns()
    {
        $this->assertSame( 1, preg_match( ticketsystemDesk::PROJECT_NUMBER_PATTERN, 'EXP-123' ) );
        $this->assertSame( 1, preg_match( ticketsystemDesk::PROJECT_NUMBER_PATTERN, 'kat-45' ) );
        $this->assertSame( 0, preg_match( ticketsystemDesk::PROJECT_NUMBER_PATTERN, '7X-2026-00042' ) );
        $this->assertSame( 0, preg_match( ticketsystemDesk::PROJECT_NUMBER_PATTERN, '2026-11' ), 'a prefix starts with a letter' );
        $this->assertSame( 1, preg_match( ticketsystemDesk::NUMBER_PATTERN, '7X-2026-00042' ) );
        // reply tokens carry project numbers too, and still the yearly ones
        $secret = 'unit-test-secret';
        foreach ( array( 'EXP-12', '7X-2026-00042', 'TS-2026-00001' ) as $number )
        {
            $found = ticketsystemReplyToken::find( array( 'Re: ' . ticketsystemReplyToken::reference( $number, 31, $secret ) ), $secret );
            $this->assertSame( array( array( 'number' => $number, 'user_id' => 31 ) ), $found, $number );
        }
        $this->assertSame( array(), ticketsystemReplyToken::find( array( 'ts.EXP-12.31.0000000000aaaaaaaaaa' ), $secret ), 'a bad signature is refused' );
    }

    public function testResolversAreMergedAndCleaned()
    {
        $a = new ticketsystemProjectTestResolver();
        $a->grants = array( 5 => array( 'read' => array( 'exp', 'KAT', "bad'key" ), 'create' => array( 'exp' ) ) );
        $a->numbering = array( 'exp' => array( 'prefix' => 'EXP' ) );
        $b = new ticketsystemProjectTestResolver();
        $b->grants = array( 5 => array( 'read' => array( 'exp', 'srv' ) ) );
        $b->numbering = array( 'srv' => array( 'prefix' => 'SRV', 'digits' => 3 ) );
        ticketsystemProject::setResolvers( array( $a, $b, new stdClass() ) );
        $this->assertTrue( ticketsystemProject::enabled() );
        $this->assertSame( array( 'exp', 'kat', 'srv' ), ticketsystemProject::keysFor( 5, 'read' ) );
        $this->assertSame( array(), ticketsystemProject::keysFor( 6, 'read' ) );
        $this->assertSame( array(), ticketsystemProject::keysFor( 0, 'read' ), 'anonymous has no projects' );
        $this->assertTrue( ticketsystemProject::mayCreate( 5, 'EXP' ) );
        $this->assertFalse( ticketsystemProject::mayCreate( 5, 'kat' ) );
        $this->assertFalse( ticketsystemProject::mayCreate( 6, 'exp' ) );
        $this->assertSame( 'EXP', ticketsystemProject::numberingFor( 'exp' )['prefix'] );
        $this->assertSame( 3, ticketsystemProject::numberingFor( 'srv' )['digits'] );
        $this->assertNull( ticketsystemProject::numberingFor( 'kat' ) );
        $this->assertNull( ticketsystemProject::numberingFor( "x' OR 1=1" ) );
    }

    public function testProjectCheck()
    {
        $a = new ticketsystemProjectTestResolver();
        $a->grants = array( 5 => array( 'create' => array( 'exp', 'kat' ) ) );
        $a->numbering = array( 'exp' => array( 'prefix' => 'EXP' ) );
        ticketsystemProject::setResolvers( array( $a ) );
        $this->assertSame( array( true, null, '' ), ticketsystemService::projectCheck( array( 'project_key' => '' ), 5 ), 'no project: the site numbering' );
        list( $ok, $n ) = ticketsystemService::projectCheck( array( 'project_key' => 'exp' ), 5 );
        $this->assertTrue( $ok );
        $this->assertSame( 'EXP', $n['prefix'] );
        $this->assertFalse( ticketsystemService::projectCheck( array( 'project_key' => 'exp' ), 6 )[0], 'not granted' );
        $this->assertFalse( ticketsystemService::projectCheck( array( 'project_key' => 'kat' ), 5 )[0], 'granted, but no numbering' );
    }
}
