<?php
/**
 * Mail-in never handles a mail twice: one poll at a time (a second run while the first still reads the mailbox does
 * nothing), and a mail whose handling breaks off is not kept as handled, so the next run reads it again.
 *
 * @copyright Copyright (C) 2026 7x. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

/** A mail-in with its lock file in a temporary directory. */
class ticketsystemLockedMailIn extends ticketsystemMailIn
{
    public static $lock = '';

    protected function lockPath()
    {
        return self::$lock;
    }
}

class ticketsystemMailInLockTest extends TestCase
{
    protected function setUp(): void
    {
        ticketsystemLockedMailIn::$lock = sys_get_temp_dir() . '/ticketsystem-mailin-' . bin2hex( random_bytes( 4 ) ) . '.lock';
    }

    protected function tearDown(): void
    {
        @unlink( ticketsystemLockedMailIn::$lock );
    }

    private function mailIn()
    {
        return new ticketsystemLockedMailIn( new ticketsystemSettings( array( 'MailInSettings' => array( 'Enabled' => 'enabled', 'Host' => '' ) ) ), 'poll' );
    }

    public function testASecondRunWaitsForTheFirst()
    {
        $held = fopen( ticketsystemLockedMailIn::$lock, 'c' );
        $this->assertTrue( flock( $held, LOCK_EX | LOCK_NB ) );
        $r = $this->mailIn()->poll( 50 );
        $this->assertCount( 1, $r );
        $this->assertSame( 'busy', $r[0]['result'] );
        flock( $held, LOCK_UN );
        fclose( $held );

        // free again: the run goes on (and stops at the missing mailbox of this test)
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'no mailbox' );
        $this->mailIn()->poll( 50 );
    }

    public function testTheLockIsReleasedAfterARun()
    {
        try
        {
            $this->mailIn()->poll( 50 );
        }
        catch ( RuntimeException $e )
        {
        }
        $again = fopen( ticketsystemLockedMailIn::$lock, 'c' );
        $this->assertTrue( flock( $again, LOCK_EX | LOCK_NB ), 'the run let go of the lock' );
        fclose( $again );
    }

    public function testTheMailIsClaimedBeforePostingAndReleasedWhenItBreaksOff()
    {
        $src = file_get_contents( __DIR__ . '/../classes/ticketsystemmailin.php' );
        $handle = substr( $src, strpos( $src, 'public function handle(' ) );
        $this->assertLessThan( strpos( $handle, '->reply(' ), strpos( $handle, 'ticketsystemMailInLog::claim( $key )' ), 'claimed before the post' );
        $this->assertStringContainsString( 'ticketsystemMailInLog::release( $key )', $handle );
        $this->assertStringNotContainsString( 'ticketsystemMailInLog::seen(', $handle );
        $log = file_get_contents( __DIR__ . '/../classes/ticketsystemmailinlog.php' );
        $this->assertStringContainsString( 'public static function claim(', $log );
        $this->assertStringContainsString( 'public static function release(', $log );
        $this->assertStringContainsString( 'public static function finish(', $log );
    }

    public function testAClaimLeftBehindByAStoppedRunIsTakenOver()
    {
        $now = 1800000000;
        $age = ticketsystemMailIn::STALE_CLAIM_SECONDS;
        $this->assertFalse( ticketsystemMailIn::isStaleClaim( array( 'result' => 'working', 'created' => $now - 60 ), $now ), 'a run still at work keeps its mail' );
        $this->assertTrue( ticketsystemMailIn::isStaleClaim( array( 'result' => 'working', 'created' => $now - $age - 1 ), $now ), 'a stopped run gives its mail up' );
        $this->assertFalse( ticketsystemMailIn::isStaleClaim( array( 'result' => 'posted', 'created' => $now - 10 * $age ), $now ), 'a handled mail is never read again' );
        $this->assertFalse( ticketsystemMailIn::isStaleClaim( array( 'result' => 'working' ), $now ) );
        $log = file_get_contents( __DIR__ . '/../classes/ticketsystemmailinlog.php' );
        $this->assertStringContainsString( 'ticketsystemMailIn::isStaleClaim(', $log, 'claim() takes a stale claim over' );
    }
}
