<?php
/**
 * DB-less tests of the notification preference model and the decision per mail.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemNotifyTest extends TestCase
{
    protected function pref( $scope = 'all', $delivery = 'immediate', $assignment = 'enabled', $sla = 'all' )
    {
        return array( 'scope' => $scope, 'delivery' => $delivery, 'assignment' => $assignment, 'sla' => $sla );
    }

    protected function facts( array $over = array() )
    {
        return $over + array( 'own' => false, 'required' => false, 'involved' => true );
    }

    public function testCleanReplacesInvalidValues()
    {
        $c = ticketsystemNotify::clean( array( 'scope' => 'bogus', 'delivery' => 'daily', 'assignment' => array(), 'extra' => 'x' ) );
        $this->assertSame( array( 'scope' => 'all', 'delivery' => 'daily', 'assignment' => 'enabled', 'sla' => 'all' ), $c );
        $this->assertSame( ticketsystemNotify::DEFAULTS, ticketsystemNotify::clean( array() ) );
    }

    public function testProfileReadsTheBlockAndFallsBack()
    {
        $s = new ticketsystemSettings( array( 'NotificationProfile_lead' => array( 'Scope' => 'involved', 'Delivery' => 'weekly', 'Assignment' => 'disabled', 'SLA' => 'breaches' ) ) );
        $this->assertSame( $this->pref( 'involved', 'immediate', 'disabled', 'breaches' ), ticketsystemNotify::profile( $s, 'lead' ) );
        $this->assertSame( ticketsystemNotify::DEFAULTS, ticketsystemNotify::profile( $s, 'missing' ) );
    }

    public function testRoleProfileFirstListedRoleWins()
    {
        $map = array( 'Leads' => 'lead', 'Ticket Support' => 'staff' );
        $this->assertSame( 'lead', ticketsystemNotify::roleProfile( $map, array( 'Ticket Support', 'Leads' ), true, 'staff', 'customer' ) );
    }

    public function testRoleProfileFallsBackToStaffOrCustomer()
    {
        $map = array( 'Leads' => 'lead' );
        $this->assertSame( 'staff', ticketsystemNotify::roleProfile( $map, array( 'Other' ), true, 'staff', 'customer' ) );
        $this->assertSame( 'customer', ticketsystemNotify::roleProfile( $map, array(), false, 'staff', 'customer' ) );
    }

    public function testRequiredPostIsAlwaysSent()
    {
        $this->assertSame( 'send', ticketsystemNotify::decidePost( $this->pref( 'none', 'daily' ), $this->facts( array( 'required' => true ) ) ) );
    }

    public function testScopeNoneSkips()
    {
        $this->assertSame( 'skip', ticketsystemNotify::decidePost( $this->pref( 'none' ), $this->facts() ) );
    }

    public function testInvolvedScopeSkipsUninvolved()
    {
        $p = $this->pref( 'involved' );
        $this->assertSame( 'skip', ticketsystemNotify::decidePost( $p, $this->facts( array( 'involved' => false ) ) ) );
        $this->assertSame( 'send', ticketsystemNotify::decidePost( $p, $this->facts() ) );
    }

    public function testOwnCopyOnlyWithImmediate()
    {
        $this->assertSame( 'skip', ticketsystemNotify::decidePost( $this->pref( 'all', 'hourly' ), $this->facts( array( 'own' => true ) ) ) );
        $this->assertSame( 'send', ticketsystemNotify::decidePost( $this->pref( 'all', 'immediate' ), $this->facts( array( 'own' => true ) ) ) );
    }

    public function testDigestDeliveryQueues()
    {
        $this->assertSame( 'digest', ticketsystemNotify::decidePost( $this->pref( 'all', 'hourly' ), $this->facts() ) );
        $this->assertSame( 'digest', ticketsystemNotify::decidePost( $this->pref( 'all', 'daily' ), $this->facts() ) );
    }

    public function testStaffOpenerIsNotRequired()
    {
        $this->assertSame( 'skip', ticketsystemNotify::decidePost( $this->pref( 'none' ), $this->facts( array( 'required' => false ) ) ) );
    }

    public function testAssignmentDecisions()
    {
        $this->assertSame( 'skip', ticketsystemNotify::decideStaff( $this->pref( 'all', 'immediate', 'disabled' ), 'assignment' ) );
        $this->assertSame( 'send', ticketsystemNotify::decideStaff( $this->pref( 'all', 'immediate' ), 'assignment' ) );
        $this->assertSame( 'digest', ticketsystemNotify::decideStaff( $this->pref( 'all', 'daily' ), 'assignment' ) );
    }

    public function testSlaWarningSkippedForBreachesOnly()
    {
        $p = $this->pref( 'all', 'immediate', 'enabled', 'breaches' );
        $this->assertSame( 'skip', ticketsystemNotify::decideStaff( $p, 'sla', ticketsystemSla::WARNED ) );
        $this->assertSame( 'send', ticketsystemNotify::decideStaff( $this->pref(), 'sla', ticketsystemSla::WARNED ) );
    }

    public function testSlaBreachAndManualAlwaysSent()
    {
        $p = $this->pref( 'all', 'immediate', 'enabled', 'breaches' );
        $this->assertSame( 'send', ticketsystemNotify::decideStaff( $p, 'sla', ticketsystemSla::BREACHED ) );
        $this->assertSame( 'send', ticketsystemNotify::decideStaff( $p, 'sla', ticketsystemSla::WARNED, true ) );
    }

    public function testSlaNeverDigest()
    {
        foreach ( array( 'hourly', 'daily' ) as $d )
            foreach ( array( 'all', 'breaches' ) as $sla )
                foreach ( array( 0, 1, 2 ) as $level )
                    $this->assertNotSame( 'digest', ticketsystemNotify::decideStaff( $this->pref( 'all', $d, 'enabled', $sla ), 'sla', $level ) );
    }

    protected function mailData( array $over = array() )
    {
        return $over + array( 'number' => '7X-2026-00042', 'subject' => 'Printer', 'status' => 'Open', 'category' => '', 'priority' => '',
                              'author' => 'Ann', 'author_is_staff' => false, 'is_opening' => false, 'own_copy' => false,
                              'paragraphs' => array( 'Hello' ), 'url' => 'https://example.com/ticketsystem/view/7X-2026-00042', 'brand' => 'Support' );
    }

    public function testPostMailFooterLinksToPreferences()
    {
        $line = 'Choose which mails you get: https://example.com/ticketsystem/notifications';
        $c = ticketsystemMailer::content( $this->mailData( array( 'prefs_url' => 'https://example.com/ticketsystem/notifications' ) ) );
        $this->assertStringContainsString( $line, $c['text'] );
        $this->assertStringContainsString( $line, $c['footer'] );
    }

    public function testCcCopyHasNoPreferencesLink()
    {
        $c = ticketsystemMailer::content( $this->mailData( array( 'cc' => true, 'prefs_url' => 'https://example.com/ticketsystem/notifications' ) ) );
        $this->assertStringNotContainsString( 'Choose which mails', $c['text'] );
        $this->assertStringNotContainsString( 'Choose which mails', $c['footer'] );
    }

    public function testNoLinkWithoutPrefsUrl()
    {
        $c = ticketsystemMailer::content( $this->mailData() );
        $this->assertStringNotContainsString( 'Choose which mails', $c['text'] );
        $this->assertStringNotContainsString( 'Choose which mails', $c['footer'] );
        $this->assertSame( $c, ticketsystemMailer::withPreferences( $c, '' ) );
    }

    public function testNotificationsViewIsGuardedByRead()
    {
        $src = file_get_contents( __DIR__ . '/../modules/ticketsystem/notifications.php' );
        $this->assertStringContainsString( "ticketsystemView::guard( \$Module, 'read', '/ticketsystem/notifications' )", $src );
    }

    public function testNotificationTemplatesFollowTheDesignRules()
    {
        foreach ( array( 'standard', 'admin4' ) as $design )
        {
            $src = file_get_contents( __DIR__ . "/../design/$design/templates/ticketsystem/notifications.tpl" );
            $this->assertStringContainsString( '{$ts_token_field|wash}', $src, $design );
            $this->assertStringContainsString( '{$ts_token|wash}', $src, $design );
            $this->assertSame( 0, ticketsystemAdminStylingTest::inlineCssCount( $src ), $design );
            $plain = preg_replace( '/\{\*.*?\*\}/s', '', $src );
            preg_match_all( '/\{\$([\w.]+)(\|[^}]*)?\}/', $plain, $m, PREG_SET_ORDER );
            foreach ( $m as $out )
                $this->assertStringContainsString( '|wash', $out[0], "$design: $out[0] is not washed" );
        }
    }

    protected function at( $local, $zone )
    {
        return ( new DateTimeImmutable( $local, new DateTimeZone( $zone ) ) )->getTimestamp();
    }

    public function testImmediateCutoffFlushesEverything()
    {
        $this->assertSame( 1001, ticketsystemDigestRun::cutoff( 'immediate', 1000, 7, new DateTimeZone( 'UTC' ) ) );
    }

    public function testHourlyCutoffIsStartOfHour()
    {
        $tz = new DateTimeZone( 'Europe/Berlin' );
        $this->assertSame( $this->at( '2026-06-01 11:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'hourly', $this->at( '2026-06-01 11:02', 'Europe/Berlin' ), 7, $tz ) );
        $this->assertSame( $this->at( '2026-06-01 11:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'hourly', $this->at( '2026-06-01 11:00', 'Europe/Berlin' ), 7, $tz ) );
    }

    public function testHourlyCutoffInHalfHourZone()
    {
        $tz = new DateTimeZone( 'Asia/Kolkata' );
        $this->assertSame( $this->at( '2026-06-01 16:00', 'Asia/Kolkata' ), ticketsystemDigestRun::cutoff( 'hourly', $this->at( '2026-06-01 16:32', 'Asia/Kolkata' ), 7, $tz ) );
    }

    public function testDailyCutoffBeforeAndAfterTheHour()
    {
        $tz = new DateTimeZone( 'Europe/Berlin' );
        $this->assertSame( $this->at( '2026-05-31 07:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-06-01 06:30', 'Europe/Berlin' ), 7, $tz ) );
        $this->assertSame( $this->at( '2026-06-01 07:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-06-01 07:00', 'Europe/Berlin' ), 7, $tz ) );
        $this->assertSame( $this->at( '2026-06-01 07:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-06-01 23:59', 'Europe/Berlin' ), 7, $tz ) );
    }

    public function testDailyCutoffAcrossDstChange()
    {
        $tz = new DateTimeZone( 'Europe/Berlin' );
        // Clocks go back on 2026-10-25: the day has 25 hours, the cutoff stays 07:00 local.
        $this->assertSame( $this->at( '2026-10-25 07:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-10-25 08:00', 'Europe/Berlin' ), 7, $tz ) );
        $this->assertSame( $this->at( '2026-10-25 07:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-10-26 06:30', 'Europe/Berlin' ), 7, $tz ) );
    }

    public function testDailyCutoffInTheSpringForwardGap()
    {
        $tz = new DateTimeZone( 'Europe/Berlin' );
        // 02:00 does not exist on 2026-03-29; the cutoff rolls forward to 03:00 local.
        $this->assertSame( $this->at( '2026-03-29 03:00', 'Europe/Berlin' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-03-29 12:00', 'Europe/Berlin' ), 2, $tz ) );
    }

    public function testUnknownDeliveryFlushesAndHourIsClamped()
    {
        $tz = new DateTimeZone( 'UTC' );
        $this->assertSame( 501, ticketsystemDigestRun::cutoff( 'weekly', 500, 7, $tz ) );
        $this->assertSame( $this->at( '2026-06-01 23:00', 'UTC' ), ticketsystemDigestRun::cutoff( 'daily', $this->at( '2026-06-01 23:30', 'UTC' ), 99, $tz ) );
    }
}
