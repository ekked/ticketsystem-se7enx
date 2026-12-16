<?php
/**
 * A small scanner of the customer templates for the frame tests: the elements with a class attribute (tag, the class
 * tokens with template tags removed, the raw attribute and the whole start tag), and the frame templates themselves.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
class ticketsystemFrameScan
{
    /** The templates that open the frame (design:ticketsystem/parts/open.tpl) and the parts they include. */
    public static function templates()
    {
        $dir = __DIR__ . '/../design/standard/templates/ticketsystem';
        $out = array();
        foreach ( glob( $dir . '/*.tpl' ) as $f )
            if ( strpos( file_get_contents( $f ), 'design:ticketsystem/parts/open.tpl' ) !== false )
                $out[] = $f;
        foreach ( glob( $dir . '/parts/*.tpl' ) as $f )
            $out[] = $f;
        sort( $out );
        return $out;
    }

    /** The template's path below design/standard/templates/ticketsystem/ (view.tpl, parts/status.tpl). */
    public static function name( $file )
    {
        return preg_replace( '#^.*/templates/ticketsystem/#', '', str_replace( '\\', '/', $file ) );
    }

    public static function source( $file )
    {
        return preg_replace( '/\{\*.*?\*\}/s', '', file_get_contents( $file ) );
    }

    /** @return array[] tag, tokens (string[]), raw (the class value), tag_source */
    public static function elements( $src )
    {
        $out = array();
        preg_match_all( '/<([a-z][a-z0-9]*)\b(?:[^>"{]|"[^"]*"|\{[^}]*\})*?\sclass="([^"]*)"(?:[^>"{]|"[^"]*"|\{[^}]*\})*>/i', $src, $m, PREG_SET_ORDER );
        foreach ( $m as $e )
        {
            $plain = preg_replace( '/\{[^}]*\}/', ' ', $e[2] );
            $out[] = array( 'tag' => strtolower( $e[1] ), 'tokens' => preg_split( '/\s+/', trim( $plain ), -1, PREG_SPLIT_NO_EMPTY ),
                            'raw' => $e[2], 'tag_source' => $e[0] );
        }
        return $out;
    }

    /** The frame classes (ktl-*, ts-*) of a template with their counts, sorted by name. */
    public static function frameClassCounts( $src )
    {
        $counts = array();
        foreach ( self::elements( $src ) as $e )
            foreach ( $e['tokens'] as $t )
                if ( preg_match( '/^(ktl|ts)-[a-z0-9-]+$/', $t ) )
                    $counts[$t] = isset( $counts[$t] ) ? $counts[$t] + 1 : 1;
        ksort( $counts );
        return $counts;
    }
}
