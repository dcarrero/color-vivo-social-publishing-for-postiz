<?php
declare( strict_types=1 );

namespace SocialRelayCvi\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialRelayCvi\Postiz\ProviderRules;

final class ProviderRulesTest extends TestCase {

	public function test_sanitize_keeps_valid_values_only(): void {
		$clean = ProviderRules::sanitize_settings(
			'x',
			array(
				'who_can_reply_post' => 'hackers',
				'community'          => "  https://x.com/i/communities/1\n ",
				'unknown'            => 'drop me',
			)
		);

		$this->assertSame( array( 'community' => 'https://x.com/i/communities/1' ), $clean );
	}

	public function test_sanitize_select_and_bool(): void {
		$this->assertSame( array( 'post_type' => 'story' ), ProviderRules::sanitize_settings( 'instagram', array( 'post_type' => 'story' ) ) );
		$this->assertSame( array( 'post_as_images_carousel' => false ), ProviderRules::sanitize_settings( 'linkedin-page', array( 'post_as_images_carousel' => '0' ) ) );
		$this->assertSame( array( 'post_as_images_carousel' => true ), ProviderRules::sanitize_settings( 'linkedin-page', array( 'post_as_images_carousel' => '1' ) ) );
	}

	public function test_required_fields(): void {
		$this->assertSame( array( 'Board ID' ), ProviderRules::missing_required( 'pinterest', array() ) );
		$this->assertSame( array(), ProviderRules::missing_required( 'pinterest', array( 'board' => '123' ) ) );
	}

	public function test_discord_slack_and_tiktok_ask_for_what_postiz_requires(): void {
		$this->assertSame( array( 'Discord channel ID' ), ProviderRules::missing_required( 'discord', array() ) );
		$this->assertSame( array( 'Slack channel ID' ), ProviderRules::missing_required( 'slack', array( 'channel' => '' ) ) );
		$this->assertSame( array( 'Who can see the post' ), ProviderRules::missing_required( 'tiktok', array( 'comment' => true ) ) );
		$this->assertSame( array(), ProviderRules::missing_required( 'tiktok-business', array( 'privacy_level' => 'SELF_ONLY' ) ) );
	}

	public function test_tiktok_sends_every_required_key(): void {
		$settings = array_merge( ProviderRules::default_settings( 'tiktok' ), ProviderRules::sanitize_settings( 'tiktok', array( 'privacy_level' => 'PUBLIC_TO_EVERYONE' ) ) );

		foreach ( array( 'privacy_level', 'duet', 'stitch', 'comment', 'autoAddMusic', 'brand_content_toggle', 'brand_organic_toggle', 'content_posting_method' ) as $key ) {
			$this->assertArrayHasKey( $key, $settings );
		}
		$this->assertSame( 'DIRECT_POST', $settings['content_posting_method'] );
	}

	public function test_limits_match_postiz(): void {
		$this->assertSame( 1980, ProviderRules::char_limit( 'discord' ) );
		$this->assertSame( 2000, ProviderRules::char_limit( 'tiktok' ) );
		$this->assertSame( 2200, ProviderRules::char_limit( 'tiktok-business' ) );
	}

	public function test_networks_with_settings_the_plugin_cannot_send(): void {
		$this->assertFalse( ProviderRules::is_supported( 'reddit' ) );
		$this->assertFalse( ProviderRules::is_supported( 'youtube' ) );
		$this->assertTrue( ProviderRules::is_supported( 'discord' ) );
		$this->assertTrue( ProviderRules::is_supported( 'a-network-added-later' ) );
	}

	public function test_linkedin_carousel_needs_two_images(): void {
		$carousel = array( 'post_as_images_carousel' => true );

		$this->assertFalse( ProviderRules::settings_for_post( 'linkedin', $carousel, 1, '' )['post_as_images_carousel'] );
		$this->assertTrue( ProviderRules::settings_for_post( 'linkedin-page', $carousel, 2, '' )['post_as_images_carousel'] );
	}

	public function test_google_business_button_gets_the_post_url(): void {
		$url = 'https://example.com/post/?utm_source=google_business';

		$this->assertSame( $url, ProviderRules::settings_for_post( 'gmb', array( 'callToActionType' => 'LEARN_MORE' ), 0, $url )['callToActionUrl'] );
		$this->assertArrayNotHasKey( 'callToActionUrl', ProviderRules::settings_for_post( 'gmb', array( 'callToActionType' => 'NONE' ), 0, $url ) );
		$this->assertArrayNotHasKey( 'callToActionUrl', ProviderRules::settings_for_post( 'gmb', array(), 0, $url ) );
	}

	public function test_utm_source_names(): void {
		$this->assertSame( 'linkedin', ProviderRules::utm_source( 'linkedin-page' ) );
		$this->assertSame( 'bluesky', ProviderRules::utm_source( 'bluesky' ) );
	}

	public function test_default_settings_always_carry_type(): void {
		$this->assertSame( array( '__type' => 'mastodon' ), ProviderRules::default_settings( 'mastodon' ) );
	}
}
