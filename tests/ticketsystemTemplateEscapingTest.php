<?php
/**
 * Every value a template of the package prints is escaped: an output tag ({$...} or a function such as concat(),
 * cond(), first_set()) ends with wash, or with an operator that writes a safe value itself (ezurl, l10n, count, int,
 * class_icon, ezdesign, ezimage, ezroot), or with nl2br after wash. Subjects, names and field values come from
 * customers and from mail; printed raw, markup in them runs in the reader's browser.
 * The notification mails (notification/handler/.../view) are plain text and are not HTML-escaped.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemTemplateEscapingTest extends TestCase
{
    const SAFE = array( 'wash', 'ezurl', 'l10n', 'count', 'int', 'class_icon', 'ezdesign', 'ezimage', 'ezroot' );

    public static function templates()
    {
        $out = array();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . '/../design', FilesystemIterator::SKIP_DOTS ) );
        foreach ( $it as $f )
        {
            $path = str_replace( '\\', '/', (string)$f );
            if ( substr( $path, -4 ) !== '.tpl' || strpos( $path, '/notification/handler/' ) !== false )
                continue;
            $out[preg_replace( '#^.*/design/#', '', $path )] = array( $path );
        }
        ksort( $out );
        return $out;
    }

    /** @return string[] the output tags of a template that print a value without escaping it */
    public static function unescaped( $source )
    {
        $src = preg_replace( '/\{\*.*?\*\}/s', '', $source );
        preg_match_all( '/\{(\$[^{}]*|(?:concat|first_set|cond|sum|sub|div|mul|max|min|ezini|fetch)\s*\([^{}]*)\}/', $src, $m );
        $bad = array();
        foreach ( $m[1] as $expr )
        {
            // the operators after the last closing parenthesis of a function call, or after the variable
            $tail = preg_match( '/^\$/', $expr ) ? $expr : substr( $expr, strrpos( $expr, ')' ) );
            preg_match_all( '/\|\s*([a-z_0-9]+)/', $tail, $ops );
            $ops = $ops[1];
            $last = $ops ? end( $ops ) : '';
            if ( in_array( $last, self::SAFE, true ) || ( $last === 'nl2br' && in_array( 'wash', $ops, true ) ) )
                continue;
            $bad[] = '{' . $expr . '}';
        }
        return $bad;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'templates' )]
    public function testEveryOutputIsEscaped( $file )
    {
        $this->assertSame( array(), self::unescaped( file_get_contents( $file ) ) );
    }

    public function testTheScannerFindsWhatItShould()
    {
        $this->assertSame( array( '{$node.object.name}', '{$t.subject|i18n( $tsI )}', "{first_set( \$a, 'x' )}" ),
                           self::unescaped( '{$node.object.name} {$t.subject|i18n( $tsI )} {first_set( $a, \'x\' )} {* {$no} *}' ) );
        $this->assertSame( array(), self::unescaped( '{$a|wash} {$b|ezurl} {$c|l10n( shortdate )} {$d|wash|nl2br} {$e|count} '
                                                     . "{concat( 'a', \$b )|ezurl} {if \$x}{/if} {def \$y = \$z}{/def} {foreach \$l as \$i}{/foreach}" ) );
        $this->assertSame( array( '{$d|nl2br}' ), self::unescaped( '{$d|nl2br}' ) );
    }
}
