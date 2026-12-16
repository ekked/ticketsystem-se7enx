<?php
/**
 * Every view of the module is reachable for the people its own check lets in: the kernel asks for the whole module
 * (ticketsystem/*) before a view without 'functions' runs, so such a view must be in [RoleSettings] PolicyOmitList[]
 * and check its policy itself (ticketsystemView::guard()), or name its functions.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemPolicyOmitListTest extends TestCase
{
    private static function views()
    {
        $load = function () {
            $ViewList = array();
            $FunctionList = array();
            include __DIR__ . '/../modules/ticketsystem/module.php';
            return $ViewList;
        };
        return $load();
    }

    private static function omitted()
    {
        $ini = file_get_contents( __DIR__ . '/../settings/site.ini.append.php' );
        preg_match_all( '#^PolicyOmitList\[\]=ticketsystem/([a-z_]+)$#m', $ini, $m );
        return $m[1];
    }

    public function testEveryViewHasFunctionsOrIsOmitted()
    {
        $omitted = self::omitted();
        foreach ( self::views() as $name => $view )
        {
            $functions = isset( $view['functions'] ) ? $view['functions'] : array();
            $this->assertTrue( !empty( $functions ) || in_array( $name, $omitted, true ),
                               "ticketsystem/$name has no functions and is not in PolicyOmitList[]: only ticketsystem/* could open it" );
        }
    }

    public function testEveryOmittedViewChecksItsPolicyItself()
    {
        $views = self::views();
        foreach ( self::omitted() as $name )
        {
            $this->assertArrayHasKey( $name, $views, "PolicyOmitList[] names ticketsystem/$name, which the module does not have" );
            $this->assertArrayNotHasKey( 'functions', $views[$name], "ticketsystem/$name names functions and needs no omit entry" );
            $src = file_get_contents( __DIR__ . '/../modules/ticketsystem/' . $views[$name]['script'] );
            $this->assertMatchesRegularExpression( '/ticketsystemView::guard\(|ticketsystemCcUnsubscribe::handle\(|ticketForToken\(/', $src,
                                                   "ticketsystem/$name is omitted from the policy check but checks nothing itself" );
        }
    }
}
