<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * The frame around the customer views ([ChromeSettings] Chrome, doc/design.md):
 *
 * - katalyst: the Katalyst customer console (its rail, top bar and command palette from
 *   design:katalyst/parts/chrome_open.tpl), for a user linked to a Katalyst customer; the views then use only the
 *   console's components (katalyst.css, ktl-*);
 * - bootstrap5: the site's Bootstrap 5 design (Bootstrap components, the site's theme and colour mode,
 *   ticketsystem-bootstrap5.css for the post thread), on a siteaccess with a design of [ChromeSettings]
 *   Bootstrap5Designs[];
 * - standard: the extension's own frame (ticketsystem.css, ts-*), light and dark.
 *
 * The console's variables are built here with the console's own public helpers, so the rail, the account switcher
 * and the reseller's branding look exactly as on katalyst/dashboard.
 */
class ticketsystemChrome
{
    /**
     * @return array( 'name' => admin|katalyst|bootstrap5|standard, 'variables' => template variables )
     */
    public static function forUser( eZUser $user, $view )
    {
        $mode = (string)ticketsystemSettings::instance()->value( 'ChromeSettings', 'Chrome', 'auto' );
        // the administration (an admin design): its own page frame; the admin4 templates of the extension draw the page
        if ( self::isAdmin() )
            return array( 'name' => 'admin', 'variables' => array() );
        $bootstrap5 = self::hasBootstrap5Design();
        if ( $mode === 'bootstrap5' && !$bootstrap5 )
            eZDebug::writeWarning( 'Chrome=bootstrap5, but the siteaccess has no design of [ChromeSettings] Bootstrap5Designs[]: the own frame is used', __METHOD__ );
        $vars = null;
        if ( !in_array( $mode, array( 'standard', 'bootstrap5' ), true ) && ticketsystemAccount::katalystAvailable()
             && class_exists( '\Exponential\View\Extension\SevenxKatalyst\Katalyst\CustomerView' ) )
            $vars = self::katalyst( $user, $view );
        $name = self::choose( $mode, false, $bootstrap5, $vars !== null );
        return array( 'name' => $name, 'variables' => $name === 'katalyst' ? $vars : array() );
    }

    /**
     * The frame (pure): the administration first; Chrome=standard the own frame; Chrome=bootstrap5 the Bootstrap 5
     * frame where the design is there, else the own frame; then a Katalyst customer's console; then, with any other
     * value (auto), the Bootstrap 5 frame on a site with the design; else the own frame.
     *
     * @return string admin, standard, bootstrap5 or katalyst
     */
    public static function choose( $mode, $isAdmin, $hasBootstrap5, $hasKatalyst )
    {
        if ( $isAdmin )
            return 'admin';
        if ( $mode === 'standard' )
            return 'standard';
        if ( $mode === 'bootstrap5' )
            return $hasBootstrap5 ? 'bootstrap5' : 'standard';
        if ( $hasKatalyst )
            return 'katalyst';
        return $hasBootstrap5 ? 'bootstrap5' : 'standard';
    }

    /** Whether this siteaccess draws with a Bootstrap 5 design ([ChromeSettings] Bootstrap5Designs[]). */
    public static function hasBootstrap5Design()
    {
        return self::designsHaveBootstrap5( self::designs(),
                                            (array)ticketsystemSettings::instance()->value( 'ChromeSettings', 'Bootstrap5Designs', array( 'bootstrap5' ) ) );
    }

    /** Whether one of the designs is one of the Bootstrap 5 designs (pure). */
    public static function designsHaveBootstrap5( array $designs, array $bootstrap5Designs )
    {
        $names = array_filter( array_map( 'strval', $bootstrap5Designs ), 'strlen' );
        foreach ( $designs as $d )
            if ( (string)$d !== '' && in_array( (string)$d, $names, true ) )
                return true;
        return false;
    }

    /** SiteDesign and AdditionalSiteDesignList of this siteaccess. */
    protected static function designs()
    {
        $ini = eZINI::instance();
        return array_merge( array( (string)$ini->variable( 'DesignSettings', 'SiteDesign' ) ),
                            $ini->hasVariable( 'DesignSettings', 'AdditionalSiteDesignList' ) ? (array)$ini->variable( 'DesignSettings', 'AdditionalSiteDesignList' ) : array() );
    }

    /** Whether this siteaccess is an administration (its SiteDesign or an additional design is admin*). */
    public static function isAdmin()
    {
        foreach ( self::designs() as $d )
            if ( preg_match( '/^admin[0-9a-z]*$/', (string)$d ) )
                return true;
        return false;
    }

    /** The Katalyst console's variables, or null when the user has no customer (or something is missing). */
    protected static function katalyst( eZUser $user, $view )
    {
        try
        {
            $cv = '\Exponential\View\Extension\SevenxKatalyst\Katalyst\CustomerView';
            $uid = (int)$user->attribute( 'contentobject_id' );
            $customer = expKatalystAccessService::customerForUser( $uid, $cv::chosenAccount() );
            if ( !$customer )
                return null;
            $links = $cv::links();
            $branding = expKatalystResellerService::brandingForCustomer( $customer->toArray(), $links );
            $links = $cv::brandedLinks( $links, $branding );
            $scope = expKatalystAccessService::customerScope( $customer );
            $service = new expKatalystCustomerService( null, null, $scope );
            $accounts = array();
            foreach ( expKatalystAccessService::customerRowsForUser( $uid ) as $r )
                $accounts[] = array( 'id' => (int)$r['id'], 'label' => expKatalystAdminService::label( $r ),
                                     'current' => (int)$r['id'] === (int)$customer->attribute( 'id' ) );
            $row = $customer->toArray();
            return array(
                'customer' => array( 'id' => (int)$row['id'], 'label' => expKatalystAdminService::label( $row ), 'status' => (string)$row['status'] ),
                'view' => $view,
                'links' => $links,
                'client_area_url' => isset( $links['client_area'] ) ? $links['client_area'] : '',
                'support_url' => isset( $links['support'] ) ? $links['support'] : '',
                'branding' => $branding,
                // the account switcher posts to katalyst/<view>; the help desk has no such view, so it shows the
                // accounts without switching here (the dashboard switches)
                'accounts' => count( $accounts ) > 1 ? array() : $accounts,
                'brand_choices' => array(),
                'brand_preview' => 0,
                'nav_sites' => $service->siteList( $customer ),
                'current_site' => null,
                'current_site_id' => 0,
                'tab' => '',
                'messages' => array(),
                'errors' => array(),
                'form_token' => class_exists( 'expKatalystCsrf' ) ? expKatalystCsrf::token() : '',
                'token_field' => class_exists( 'expKatalystCsrf' ) ? expKatalystCsrf::FIELD : '',
            );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeWarning( 'The Katalyst console frame is not available: ' . $e->getMessage(), __METHOD__ );
            return null;
        }
    }
}
