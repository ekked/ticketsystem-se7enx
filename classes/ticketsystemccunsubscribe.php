<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * The signed token of an unsubscribe link for a CC address: "<id>.<signature>", the signature an HMAC of the CC row's
 * id and the lower-cased address. A link works only for the row and address it was made for. Pure.
 */
class ticketsystemCcUnsubscribe
{
    public static function token( $ccId, $email, $secret )
    {
        return (int)$ccId . '.' . self::signature( $ccId, $email, $secret );
    }

    /** @return array|null array( 'id' => int, 'signature' => string ), null unless the token has the exact shape */
    public static function parse( $token )
    {
        if ( !is_string( $token ) || !preg_match( '/^([1-9]\d{0,9})\.([a-f0-9]{32})\z/', $token, $m ) )
            return null;
        return array( 'id' => (int)$m[1], 'signature' => $m[2] );
    }

    public static function verify( $token, $ccId, $email, $secret )
    {
        $parsed = self::parse( $token );
        // An empty secret would let anyone sign a link.
        if ( (string)$secret === '' || $parsed === null || $parsed['id'] !== (int)$ccId )
            return false;
        return hash_equals( self::signature( $ccId, $email, $secret ), $parsed['signature'] );
    }

    /** The unsubscribe link of a CC row: <site url>/ticketsystem/unsubscribe/<token> (the site url without a trailing slash). */
    public static function url( ticketsystemCC $row, $secret, $siteUrl )
    {
        return rtrim( (string)$siteUrl, '/' ) . '/ticketsystem/unsubscribe/' . self::token( (int)$row->attribute( 'id' ), (string)$row->attribute( 'email' ), $secret );
    }

    private static function signature( $ccId, $email, $secret )
    {
        return substr( hash_hmac( 'sha256', 'ccunsub|' . (int)$ccId . '|' . strtolower( trim( (string)$email ) ), (string)$secret ), 0, 32 );
    }
}
