<?php
/**
 * The Bootstrap 5 frame is a third class set on the customer templates (doc/design.md): every element with a frame
 * class carries the Bootstrap classes of its component, no Bootstrap component class stands alone, every icon has its
 * Bootstrap Icons glyph, no template has inline CSS, and every frame class of the baseline
 * (tests/fixtures/frame-classes.json, taken before the third set was added) is still there, so the two other frames
 * are unchanged.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/ticketsystemFrameScan.php';

class ticketsystemBootstrap5TemplatesTest extends TestCase
{
    /** Frame class => the Bootstrap classes the element carries with it (the table of doc/design.md). */
    const MAP = array(
        'ts-card' => array( 'card', 'card-body', 'mb-3' ),
        'ts-card-head' => array( 'd-flex', 'flex-wrap', 'align-items-center', 'justify-content-between', 'gap-2', 'mb-3' ),
        'ts-pagehead' => array( 'd-flex', 'flex-wrap', 'align-items-start', 'justify-content-between', 'gap-3', 'mb-3' ),
        'ts-h1' => array( 'h3', 'mb-1' ),
        'ts-h2' => array( 'h5', 'mb-0' ),
        'ts-h3' => array( 'h6' ),
        'ts-lede' => array( 'text-body-secondary', 'mb-0' ),
        'ts-crumbs' => array( 'small', 'mb-2' ),
        'ts-grid' => array( 'd-grid', 'gap-3' ),
        'ts-fields-2' => array( 'd-grid', 'gap-3' ),
        'ts-table-wrap' => array( 'table-responsive' ),
        'ts-table' => array( 'table', 'table-hover', 'align-middle' ),
        'ts-pill' => array( 'badge', 'rounded-pill' ),
        'ts-badge' => array( 'badge' ),
        'ts-btn' => array( 'btn' ),
        'ts-field' => array( 'mb-3' ),
        'ts-field-error' => array( 'invalid-feedback', 'd-block' ),
        'ts-notice' => array( 'alert' ),
        'ts-tabs' => array( 'nav', 'nav-tabs', 'mb-3' ),
        'ts-tab' => array( 'nav-link' ),
        'ts-muted' => array( 'text-body-secondary' ),
        'ts-small' => array( 'small' ),
        'ts-actions' => array( 'd-flex', 'flex-wrap', 'align-items-center', 'gap-2' ),
        'ts-icon' => array( 'bi' ),
        'ts-posts' => array( 'list-unstyled' ),
        'ts-rows' => array( 'list-unstyled' ),
        'ts-empty' => array( 'text-body-secondary' ),
        'ts-pager' => array( 'd-flex', 'flex-wrap', 'gap-2' ),
        'ts-choice' => array( 'form-check' ),
        'ts-files' => array( 'list-inline' ),
    );

    /** Bootstrap component classes that only appear together with a frame class. */
    const COMPONENTS = array( 'card', 'btn', 'badge', 'form-control', 'form-select', 'form-check-input', 'alert', 'table', 'nav-link', 'nav-tabs' );

    const BUTTON_VARIANTS = array( 'is-primary' => 'btn-primary', 'is-ghost' => 'btn-outline-secondary', '' => 'btn-outline-primary' );

    const NOTICE_TONES = array( 'is-bad' => 'alert-danger', 'is-ok' => 'alert-success', 'is-warn' => 'alert-warning', 'is-info' => 'alert-info' );

    public static function templates()
    {
        $out = array();
        foreach ( ticketsystemFrameScan::templates() as $f )
            $out[ticketsystemFrameScan::name( $f )] = array( $f );
        return $out;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'templates' )]
    public function testNoInlineCss( $file )
    {
        $src = ticketsystemFrameScan::source( $file );
        $this->assertSame( 0, preg_match( '/<style\b|\sstyle=/i', $src ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'templates' )]
    public function testFrameClassesCarryTheirBootstrapSet( $file )
    {
        $this->assertFileExists( $file );
        foreach ( ticketsystemFrameScan::elements( ticketsystemFrameScan::source( $file ) ) as $e )
        {
            $t = $e['tokens'];
            $where = $e['tag'] . ' "' . trim( preg_replace( '/\s+/', ' ', $e['raw'] ) ) . '"';
            foreach ( self::MAP as $frame => $bootstrap )
                if ( in_array( $frame, $t, true ) )
                    foreach ( $bootstrap as $b )
                        $this->assertContains( $b, $t, "$frame needs $b: $where" );
            if ( in_array( 'ts-btn', $t, true ) )
            {
                $variant = in_array( 'is-primary', $t, true ) ? 'is-primary' : ( in_array( 'is-ghost', $t, true ) ? 'is-ghost' : '' );
                $this->assertContains( self::BUTTON_VARIANTS[$variant], $t, "button variant: $where" );
            }
            if ( in_array( 'ts-notice', $t, true ) )
            {
                $tone = array_values( array_intersect( array_keys( self::NOTICE_TONES ), $t ) );
                $this->assertCount( 1, $tone, "notice tone: $where" );
                $this->assertContains( self::NOTICE_TONES[$tone[0]], $t, "notice tone: $where" );
            }
            if ( in_array( 'ts-input', $t, true ) || in_array( 'ts-textarea', $t, true ) )
            {
                $type = preg_match( '/\stype="([a-z]+)"/', $e['tag_source'], $m ) ? $m[1] : '';
                $need = $e['tag'] === 'select' ? 'form-select' : ( in_array( $type, array( 'checkbox', 'radio' ), true ) ? 'form-check-input' : 'form-control' );
                $this->assertContains( $need, $t, "input: $where" );
            }
            if ( in_array( 'ts-tab', $t, true ) && strpos( $e['raw'], 'is-current' ) !== false )
                $this->assertMatchesRegularExpression( '/is-current active\{\/if\}/', $e['raw'], "the current tab is active: $where" );
            if ( in_array( 'ts-icon', $t, true ) )
                foreach ( $t as $c )
                    if ( strncmp( $c, 'ts-bi-', 6 ) === 0 )
                        $this->assertContains( 'bi-' . substr( $c, 6 ), $t, "icon glyph: $where" );
        }
    }

    /** Every table of the frame scrolls inside its own box (table-responsive), so the page never scrolls sideways. */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'templates' )]
    public function testEveryTableScrollsInItsBox( $file )
    {
        $src = ticketsystemFrameScan::source( $file );
        $this->assertSame( preg_match_all( '/<table\b/', $src ), preg_match_all( '/<div class="[^"]*\btable-responsive\b[^"]*">\s*<table\b/', $src ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'templates' )]
    public function testNoBootstrapComponentStandsAlone( $file )
    {
        $this->assertFileExists( $file );
        foreach ( ticketsystemFrameScan::elements( ticketsystemFrameScan::source( $file ) ) as $e )
        {
            $frame = array_filter( $e['tokens'], function ( $c ) { return strncmp( $c, 'ts-', 3 ) === 0 || strncmp( $c, 'ktl-', 4 ) === 0; } );
            foreach ( array_intersect( self::COMPONENTS, $e['tokens'] ) as $c )
                $this->assertNotEmpty( $frame, "$c without a frame class: " . $e['tag'] . ' "' . $e['raw'] . '"' );
        }
    }

    public function testTheFrameClassesOfTheBaselineAreStillThere()
    {
        $base = json_decode( file_get_contents( __DIR__ . '/fixtures/frame-classes.json' ), true );
        $this->assertIsArray( $base );
        $now = array();
        foreach ( ticketsystemFrameScan::templates() as $f )
            $now[ticketsystemFrameScan::name( $f )] = ticketsystemFrameScan::frameClassCounts( ticketsystemFrameScan::source( $f ) );
        foreach ( $base as $tpl => $counts )
        {
            $this->assertArrayHasKey( $tpl, $now );
            foreach ( $counts as $class => $n )
                $this->assertGreaterThanOrEqual( $n, isset( $now[$tpl][$class] ) ? $now[$tpl][$class] : 0, "$tpl lost $class" );
        }
    }

    /** The forms post the same field names as before the third class set (tests/fixtures/form-names.json). */
    public function testTheFormsPostTheSameFields()
    {
        $base = json_decode( file_get_contents( __DIR__ . '/fixtures/form-names.json' ), true );
        $this->assertIsArray( $base );
        foreach ( ticketsystemFrameScan::templates() as $f )
        {
            $tpl = ticketsystemFrameScan::name( $f );
            preg_match_all( '/\sname="([^"]+)"/', ticketsystemFrameScan::source( $f ), $m );
            $names = array_values( array_unique( $m[1] ) );
            sort( $names );
            $this->assertSame( $base[$tpl], $names, $tpl );
        }
    }

    /** The mapping in doc/design.md is the mapping of this test. */
    public function testTheDocumentedTableIsTheTestedTable()
    {
        $doc = file_get_contents( __DIR__ . '/../doc/design.md' );
        foreach ( self::MAP as $frame => $bootstrap )
            $this->assertMatchesRegularExpression( '/^\| `' . preg_quote( $frame, '/' ) . '` \| `' . preg_quote( implode( ' ', $bootstrap ), '/' ) . '`/m', $doc, $frame );
    }
}
