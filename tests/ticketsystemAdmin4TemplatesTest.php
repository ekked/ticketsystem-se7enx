<?php
/**
 * Guard for the admin4 templates of ticketsystem: every form there posts the same buttons and fields as the record in
 * tests/fixtures/admin4-submit-fields.json, so moving a template or changing its markup cannot drop or rename a field
 * a module action reads.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class ticketsystemAdmin4TemplatesTest extends TestCase
{
    /**
     * The submit and plain buttons of a template, in source order. Template comments are removed first; a tag may
     * contain {...} template code with a ">" inside. A <button> without type or with type="submit" and an <input> with
     * type="submit" or "image" are submit controls; type="button" (button or input) goes to 'button'. 'disabled' is
     * true when the word stands in the tag outside a quoted value, also inside a {if} block (raw presence).
     *
     * @return array{submit: array, button: array} each entry: name, value (raw text), form, disabled
     */
    public static function controls( string $source ): array
    {
        $source = preg_replace( '/\{\*.*?\*\}/s', '', $source );
        $out = array( 'submit' => array(), 'button' => array() );
        $tc = '(?<tc>\{(?:[^{}]|(?&tc))*\})';
        preg_match_all( '/<(?:button|input)\b(?:[^>{]|' . $tc . ')*>/i', $source, $m );
        foreach ( $m[0] as $tag )
        {
            $isButton = stripos( $tag, '<button' ) === 0;
            $type = self::attribute( $tag, 'type' );
            $type = $type === null ? null : strtolower( $type );
            if ( $isButton )
                $kind = ( $type === null || $type === 'submit' ) ? 'submit' : ( $type === 'button' ? 'button' : null );
            else
                $kind = in_array( $type, array( 'submit', 'image' ), true ) ? 'submit' : ( $type === 'button' ? 'button' : null );
            if ( $kind === null )
                continue;
            $bare = preg_replace( '/"[^"]*"|\'[^\']*\'/', '""', $tag );
            $out[$kind][] = array(
                'name' => (string) self::attribute( $tag, 'name' ),
                'value' => (string) self::attribute( $tag, 'value' ),
                'form' => (string) self::attribute( $tag, 'form' ),
                'disabled' => (bool) preg_match( '/(?<![\w-])disabled(?![\w-])/i', $bare ),
            );
        }
        return $out;
    }

    private static function attribute( string $tag, string $name ): ?string
    {
        if ( preg_match( '/\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $tag, $m ) )
            return $m[2] ?? $m[1];
        return null;
    }

    public function testControlsReadsAButton()
    {
        $src = '{* <button name="gone">x</button> *}<button type="submit" class="a4-btn" name="X" value="{\'L\'|i18n( $t )}">L</button>';
        $this->assertSame(
            array( 'submit' => array( array( 'name' => 'X', 'value' => '{\'L\'|i18n( $t )}', 'form' => '', 'disabled' => false ) ), 'button' => array() ),
            self::controls( $src )
        );
    }

    public function testControlsSortsInputsAndPlainButtons()
    {
        $src = '<input type="text" name="q"><input type="submit" name="S" value="Go" disabled><button type="button" form="f">b</button>'
             . '<button name="B" {if $x}disabled{/if}>{if $a>1}y{/if}</button>';
        $c = self::controls( $src );
        $this->assertSame( array( 'S', 'B' ), array_column( $c['submit'], 'name' ) );
        $this->assertSame( array( true, true ), array_column( $c['submit'], 'disabled' ) );
        $this->assertSame( array( 'f' ), array_column( $c['button'], 'form' ) );
    }

    /** @return string[] key (path below templates/) => file of the classic admin design */
    private static function templateKeys(): array
    {
        $out = array();
        $root = __DIR__ . '/../design';
        foreach ( array( 'admin', 'admin4' ) as $design )
        {
            if ( !is_dir( "$root/$design/templates" ) )
                continue;
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$design/templates", FilesystemIterator::SKIP_DOTS ) ) as $f )
                if ( substr( $f->getFilename(), -4 ) === '.tpl' )
                    $out[substr( $f->getPathname(), strlen( "$root/$design/templates/" ) )] = true;
        }
        ksort( $out );
        return array_keys( $out );
    }

    public function testFormsPostTheSameFields()
    {
        $record = json_decode( file_get_contents( __DIR__ . '/fixtures/admin4-submit-fields.json' ), true );
        $this->assertGreaterThan( 10, count( $record ) );
        $this->assertSame( array_keys( $record ), self::templateKeys(), 'templates and record list the same files' );
        foreach ( $record as $key => $expected )
        {
            // Falls back to design/admin for a template that has not moved to design/admin4 yet; goes away with the last move.
            $file = __DIR__ . '/../design/admin4/templates/' . $key;
            if ( !is_file( $file ) )
                $file = __DIR__ . '/../design/admin/templates/' . $key;
            $this->assertFileExists( $file );
            $this->assertSame( $expected, self::controls( file_get_contents( $file ) ), $key );
        }
    }
}
