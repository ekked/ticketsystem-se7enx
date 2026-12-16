<?php
/**
 * The choice of the frame around the customer views (ticketsystemChrome::choose()): every combination of the setting
 * [ChromeSettings] Chrome, an administration design, the Bootstrap 5 design and a Katalyst customer; and the
 * detection of the Bootstrap 5 design from the design lists.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../classes/ticketsystemchrome.php';

class ticketsystemChromeTest extends TestCase
{
    /** The expected frame of one combination, written out as the rule reads. */
    private static function expected( $mode, $admin, $bs5, $katalyst )
    {
        if ( $admin )
            return 'admin';
        if ( $mode === 'standard' )
            return 'standard';
        if ( $mode === 'bootstrap5' )
            return $bs5 ? 'bootstrap5' : 'standard';
        if ( $katalyst )
            return 'katalyst';
        return $bs5 ? 'bootstrap5' : 'standard';
    }

    public function testEveryCombination()
    {
        $rows = 0;
        foreach ( array( 'auto', 'katalyst', 'standard', 'bootstrap5', '', 'unknown' ) as $mode )
            foreach ( array( false, true ) as $admin )
                foreach ( array( false, true ) as $bs5 )
                    foreach ( array( false, true ) as $katalyst )
                    {
                        $this->assertSame( self::expected( $mode, $admin, $bs5, $katalyst ),
                                           ticketsystemChrome::choose( $mode, $admin, $bs5, $katalyst ),
                                           json_encode( compact( 'mode', 'admin', 'bs5', 'katalyst' ) ) );
                        $rows++;
                    }
        $this->assertSame( 48, $rows );
    }

    public function testNamedCases()
    {
        $this->assertSame( 'bootstrap5', ticketsystemChrome::choose( 'auto', false, true, false ), 'auto on a Bootstrap 5 site' );
        $this->assertSame( 'katalyst', ticketsystemChrome::choose( 'auto', false, true, true ), 'a Katalyst customer keeps the console' );
        $this->assertSame( 'standard', ticketsystemChrome::choose( 'standard', false, true, true ), 'standard restores the own frame' );
        $this->assertSame( 'bootstrap5', ticketsystemChrome::choose( 'bootstrap5', false, true, true ), 'bootstrap5 forced over Katalyst' );
        $this->assertSame( 'standard', ticketsystemChrome::choose( 'bootstrap5', false, false, false ), 'forced without the design' );
        $this->assertSame( 'admin', ticketsystemChrome::choose( 'bootstrap5', true, true, false ), 'the administration first' );
    }

    public function testBootstrap5DesignDetection()
    {
        $this->assertTrue( ticketsystemChrome::designsHaveBootstrap5( array( 'bootstrap5' ), array( 'bootstrap5' ) ), 'SiteDesign' );
        $this->assertTrue( ticketsystemChrome::designsHaveBootstrap5( array( 'mysite', 'bootstrap5', 'standard' ), array( 'bootstrap5' ) ), 'additional design' );
        $this->assertTrue( ticketsystemChrome::designsHaveBootstrap5( array( 'mysite', 'corporate_bs5' ), array( 'bootstrap5', 'corporate_bs5' ) ), 'renamed design' );
        $this->assertFalse( ticketsystemChrome::designsHaveBootstrap5( array( 'mysite', 'standard' ), array( 'bootstrap5' ) ), 'none' );
        $this->assertFalse( ticketsystemChrome::designsHaveBootstrap5( array( 'bootstrap5' ), array() ), 'no design counts' );
        $this->assertFalse( ticketsystemChrome::designsHaveBootstrap5( array( '' ), array( '' ) ), 'empty names never match' );
    }

    public function testSettingsShipTheDesignList()
    {
        $ini = file_get_contents( __DIR__ . '/../settings/ticketsystem.ini' );
        $this->assertMatchesRegularExpression( '/^\[ChromeSettings\]\n(?:#[^\n]*\n)*Chrome=auto\n(?:#[^\n]*\n)*Bootstrap5Designs\[\]\nBootstrap5Designs\[\]=bootstrap5$/m', $ini );
        $this->assertStringContainsString( 'bootstrap5', substr( $ini, strpos( $ini, '[ChromeSettings]' ), 600 ) );
    }
}
