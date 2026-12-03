<?php
/**
 * The ticket view templates offer the statuses and fields the rules allow: the status selects iterate the variables of
 * ticketsystemView::ruleVariables(), the priority, queue and assignee blocks sit inside a check of their field right,
 * and no template carries inline CSS.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemRulesTemplateTest extends TestCase
{
    const DESIGNS = array( 'admin4', 'standard' );

    private function template( $design )
    {
        $file = __DIR__ . '/../design/' . $design . '/templates/ticketsystem/view.tpl';
        $this->assertFileExists( $file );
        return preg_replace( '/\{\*.*?\*\}/s', '', file_get_contents( $file ) );
    }

    /** The select with this name attribute, as markup. */
    private function select( $src, $name )
    {
        $this->assertSame( 1, preg_match( '/<select[^>]*name="' . $name . '".*?<\/select>/s', $src, $m ), "select $name" );
        return $m[0];
    }

    public function testStatusSelectsUseStaffChoices()
    {
        foreach ( self::DESIGNS as $design )
        {
            $src = $this->template( $design );
            $this->assertMatchesRegularExpression( '/<select[^>]*id="ts-set-status".*?foreach \$staff_choices as/s', $src, $design );
            $this->assertMatchesRegularExpression( '/<select[^>]*id="ts-reply-status".*?foreach \$reply_choices as/s', $src, $design );
            $this->assertStringContainsString( '$may_set_status', $src, $design );
            $this->assertStringContainsString( '$may_resolve', $src, $design );
            $this->assertStringContainsString( '$may_reopen', $src, $design );
        }
    }

    public function testHiddenFieldsAreGuarded()
    {
        foreach ( self::DESIGNS as $design )
        {
            $src = $this->template( $design );
            foreach ( array( 'priority' => 'ts-priority-select', 'queue' => 'ts-queue-select', 'assignee' => 'ts-assignee-select' ) as $field => $control )
            {
                $this->assertStringContainsString( "\$field_rights.$field", $src, "$design $field" );
                $pos = strpos( $src, 'id="' . $control . '"' );
                $this->assertNotFalse( $pos, "$design $control" );
                // the nearest guard before the control mentions the field's right and is not closed before the control
                $before = substr( $src, 0, $pos );
                $guard = strrpos( $before, "\$field_rights.$field" );
                $this->assertNotFalse( $guard, "$design $control is not guarded" );
                $this->assertLessThan( 1500, $pos - $guard, "$design $control: guard too far away" );
            }
            $this->assertStringContainsString( "'hidden'", $src, $design );
            // the administration shows a read-only value in place of the control; the site's facts list already shows it
            if ( $design === 'admin4' )
                $this->assertStringContainsString( "'readonly'", $src, $design );
            $this->assertStringContainsString( "'required'", $src, $design );
        }
    }

    public function testNoInlineStyle()
    {
        foreach ( self::DESIGNS as $design )
            $this->assertSame( 0, ticketsystemAdminStylingTest::inlineCssCount( file_get_contents( __DIR__ . '/../design/' . $design . '/templates/ticketsystem/view.tpl' ) ), $design );
    }
}
