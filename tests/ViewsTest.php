<?php
/**
 * Tests for page view counting, the "what's new" notice and the Pro tips.
 *
 * @package HTMLPP
 */

use PHPUnit\Framework\TestCase;

class ViewsTest extends TestCase {

	const NOW = 1790000000;

	const CHROME = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

	private static function headers( $dest = 'document', $purpose = '' ) {
		return array(
			'sec_purpose'    => $purpose,
			'purpose'        => '',
			'sec_fetch_dest' => $dest,
		);
	}

	/* Who counts. */

	public function test_a_browser_opening_the_page_counts() {
		$this->assertTrue( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers(), false ) );
		// Older browsers send no Sec-Fetch headers at all.
		$this->assertTrue( HTMLPP_Views::is_visit( 'get', self::CHROME, self::headers( '' ), false ) );
		// A page shown in a frame on another site.
		$this->assertTrue( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers( 'iframe' ), false ) );
	}

	public function test_editors_are_not_counted() {
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers(), true ) );
	}

	public function test_only_get_requests_count() {
		$this->assertFalse( HTMLPP_Views::is_visit( 'HEAD', self::CHROME, self::headers(), false ) );
		$this->assertFalse( HTMLPP_Views::is_visit( 'POST', self::CHROME, self::headers(), false ) );
	}

	public function test_prefetches_and_prerenders_are_not_counted() {
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers( 'document', 'prefetch' ), false ) );
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers( 'document', 'prefetch;prerender' ), false ) );
		$legacy            = self::headers();
		$legacy['purpose'] = 'prefetch';
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, $legacy, false ) );
	}

	public function test_fetch_calls_are_not_counted() {
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers( 'empty' ), false ) );
		$this->assertFalse( HTMLPP_Views::is_visit( 'GET', self::CHROME, self::headers( 'image' ), false ) );
	}

	public function test_bots_and_link_previews_are_not_counted() {
		$agents = array(
			'',
			'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
			'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
			'Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)',
			'WhatsApp/2.23.20.0',
			'TelegramBot (like TwitterBot)',
			'curl/8.4.0',
			'python-requests/2.31.0',
			'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36',
			'Mozilla/5.0 (compatible; UptimeRobot/2.0; http://www.uptimerobot.com/)',
		);
		foreach ( $agents as $agent ) {
			$this->assertFalse( HTMLPP_Views::is_visit( 'GET', $agent, self::headers(), false ), $agent );
		}
	}

	/* Reading. */

	public function test_fill_days_has_every_day_oldest_first() {
		$series = HTMLPP_Views::fill_days(
			array(
				array(
					'day'   => gmdate( 'Y-m-d', self::NOW ),
					'views' => '4',
				),
				array(
					'day'   => gmdate( 'Y-m-d', self::NOW - 2 * DAY_IN_SECONDS ),
					'views' => 3,
				),
				// Outside the range: ignored.
				array(
					'day'   => gmdate( 'Y-m-d', self::NOW - 40 * DAY_IN_SECONDS ),
					'views' => 99,
				),
			),
			7,
			self::NOW
		);
		$this->assertCount( 7, $series );
		$this->assertSame( gmdate( 'Y-m-d', self::NOW - 6 * DAY_IN_SECONDS ), array_key_first( $series ) );
		$this->assertSame( gmdate( 'Y-m-d', self::NOW ), array_key_last( $series ) );
		$this->assertSame( array( 0, 0, 0, 0, 3, 0, 4 ), array_values( $series ) );
		$this->assertSame( 7, HTMLPP_Views::sum_last( $series, 7 ) );
		$this->assertSame( 4, HTMLPP_Views::sum_last( $series, 1 ) );
		$this->assertSame( 7, HTMLPP_Views::sum_last( $series, 3 ) );
	}

	public function test_first_day_counts_today() {
		$this->assertSame( gmdate( 'Y-m-d', self::NOW ), HTMLPP_Views::first_day( 1, self::NOW ) );
		$this->assertSame( gmdate( 'Y-m-d', self::NOW - 29 * DAY_IN_SECONDS ), HTMLPP_Views::first_day( 30, self::NOW ) );
	}

	public function test_counting_is_on_by_default_and_can_be_turned_off() {
		$GLOBALS['htmlpp_test_options'] = array();
		$this->assertTrue( HTMLPP_Views::enabled() );
		$GLOBALS['htmlpp_test_options'][ HTMLPP_Settings::OPTION ] = array( 'count_views' => false );
		$this->assertFalse( HTMLPP_Views::enabled() );
		$GLOBALS['htmlpp_test_options'] = array();
	}

	/* The "what's new" notice. */

	public function test_news_shows_for_thirty_days_after_the_update() {
		$since = self::NOW - 5 * DAY_IN_SECONDS;
		$this->assertTrue( HTMLPP_Admin::news_due( $since, self::NOW, 1, '', true ) );
		$this->assertFalse( HTMLPP_Admin::news_due( self::NOW - 31 * DAY_IN_SECONDS, self::NOW, 1, '', true ) );
	}

	public function test_news_needs_an_update_a_live_page_and_no_pro() {
		$since = self::NOW - DAY_IN_SECONDS;
		$this->assertFalse( HTMLPP_Admin::news_due( 0, self::NOW, 1, '', true ), 'A new install has nothing new.' );
		$this->assertFalse( HTMLPP_Admin::news_due( $since, self::NOW, 0, '', true ), 'No live page.' );
		$this->assertFalse( HTMLPP_Admin::news_due( $since, self::NOW, 1, '', false ), 'Pro is active.' );
		$this->assertFalse( HTMLPP_Admin::news_due( $since, self::NOW, 1, 'dismissed', true ), 'Dismissed.' );
	}

	/* Pro tips. */

	public function test_a_tip_shows_once_a_month_at_most_and_can_be_turned_off() {
		$this->assertTrue( HTMLPP_Admin::tip_due( '', 'ab', self::NOW ) );
		$this->assertTrue( HTMLPP_Admin::tip_due( array( 'schedule' => self::NOW ), 'ab', self::NOW ) );
		$this->assertFalse( HTMLPP_Admin::tip_due( array( 'ab' => self::NOW - DAY_IN_SECONDS ), 'ab', self::NOW ) );
		$this->assertTrue( HTMLPP_Admin::tip_due( array( 'ab' => self::NOW - 30 * DAY_IN_SECONDS ), 'ab', self::NOW ) );
		$this->assertFalse( HTMLPP_Admin::tip_due( 'off', 'ab', self::NOW ) );
	}
}
