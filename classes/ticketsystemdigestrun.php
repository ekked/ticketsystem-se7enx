<?php
/**
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ticketsystem
 */

/**
 * Digest runs: computes when queued digest items become due.
 */
class ticketsystemDigestRun
{
    /**
     * Items created before the returned timestamp are due for a user with this delivery.
     * Computed on the wall clock of $tz so that the daily hour survives daylight-saving changes.
     *
     * @param string $delivery immediate, hourly or daily; anything else is treated as immediate
     * @param int $now unix time
     * @param int $hour hour of the day (0-23) of the daily digest
     * @return int unix time
     */
    public static function cutoff( $delivery, $now, $hour, DateTimeZone $tz )
    {
        $now = (int) $now;
        if ( $delivery !== 'hourly' && $delivery !== 'daily' )
            return $now + 1;

        $local = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
        if ( $delivery === 'hourly' )
            return $local->setTime( (int) $local->format( 'G' ), 0, 0 )->getTimestamp();

        $hour = max( 0, min( 23, (int) $hour ) );
        $cut = $local->setTime( $hour, 0, 0 );
        if ( $cut->getTimestamp() > $now )
            $cut = $local->modify( '-1 day' )->setTime( $hour, 0, 0 );
        return $cut->getTimestamp();
    }
}
