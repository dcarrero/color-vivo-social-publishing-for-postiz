<?php
/**
 * Per-network rules: character limits, image requirements and default settings.
 *
 * @package SocialRelayCvi
 */

declare( strict_types=1 );

namespace SocialRelayCvi\Postiz;

/**
 * Static knowledge about each Postiz provider identifier.
 */
final class ProviderRules {

	/**
	 * Display name and accent colour of a network (same list as assets/src/common/networks.js).
	 *
	 * @param string $identifier Provider identifier.
	 * @return array{label: string, color: string}
	 */
	public static function network( string $identifier ): array {
		$network = match ( $identifier ) {
			'x'                                 => array( 'X', '#000000' ),
			'linkedin', 'linkedin-page'         => array( 'LinkedIn', '#0A66C2' ),
			'bluesky'                           => array( 'Bluesky', '#1185FE' ),
			'mastodon'                          => array( 'Mastodon', '#6364FF' ),
			'threads'                           => array( 'Threads', '#000000' ),
			'instagram', 'instagram-standalone' => array( 'Instagram', '#D62976' ),
			'facebook'                          => array( 'Facebook', '#1877F2' ),
			'pinterest'                         => array( 'Pinterest', '#E60023' ),
			'tiktok', 'tiktok-business'         => array( 'TikTok', '#000000' ),
			'youtube'                           => array( 'YouTube', '#FF0000' ),
			'telegram'                          => array( 'Telegram', '#229ED9' ),
			'discord'                           => array( 'Discord', '#5865F2' ),
			'slack'                             => array( 'Slack', '#4A154B' ),
			'gmb'                               => array( 'Google Business', '#4285F4' ),
			'reddit'                            => array( 'Reddit', '#FF4500' ),
			default                             => array( $identifier, '#5B3DF5' ),
		};

		return array(
			'label' => $network[0],
			'color' => $network[1],
		);
	}

	/**
	 * Character limit per post, or null when the network has no practical limit.
	 * Postiz rejects the whole request when one channel is over its own limit, so these match its maxLength().
	 *
	 * @param string $identifier Postiz provider identifier (x, bluesky, linkedin-page…).
	 */
	public static function char_limit( string $identifier ): ?int {
		return match ( $identifier ) {
			'x'                                    => 280,
			'bluesky'                              => 300,
			'mastodon', 'threads'                  => 500,
			'instagram', 'instagram-standalone'    => 2200,
			'tiktok'                               => 2000,
			'tiktok-business'                      => 2200,
			'linkedin', 'linkedin-page'            => 3000,
			'pinterest'                            => 500,
			'gmb'                                  => 1500,
			'discord'                              => 1980,
			'vk'                                   => 2048,
			'wrapcast', 'warpcast'                 => 800,
			'telegram'                             => 4096,
			default                                => null,
		};
	}

	/**
	 * Most images a post can carry on the network.
	 *
	 * @param string $identifier Provider identifier.
	 */
	public static function max_images( string $identifier ): int {
		return match ( $identifier ) {
			'pinterest', 'gmb'                                                => 1,
			'linkedin', 'linkedin-page'                                       => 9,
			'instagram', 'instagram-standalone', 'facebook', 'threads', 'tiktok', 'tiktok-business' => 10,
			default                                                           => 4,
		};
	}

	/**
	 * Whether the network refuses posts without media.
	 *
	 * @param string $identifier Provider identifier.
	 */
	public static function requires_media( string $identifier ): bool {
		return in_array( $identifier, array( 'instagram', 'instagram-standalone', 'pinterest', 'tiktok', 'tiktok-business', 'youtube' ), true );
	}

	/**
	 * Whether the plugin can send everything Postiz requires for the network.
	 *
	 * These need a video, a subreddit, an article title, a list… that a profile cannot set yet.
	 * Postiz answers 400 to a request that carries one of them without those settings.
	 *
	 * @param string $identifier Provider identifier.
	 */
	public static function is_supported( string $identifier ): bool {
		return ! in_array( $identifier, array( 'youtube', 'reddit', 'lemmy', 'dribbble', 'medium', 'devto', 'hashnode', 'wordpress', 'listmonk', 'skool', 'whop' ), true );
	}

	/**
	 * Default `settings` object for POST /posts, always including __type.
	 *
	 * @param string $identifier Provider identifier.
	 * @return array<string, mixed>
	 */
	public static function default_settings( string $identifier ): array {
		$settings = match ( $identifier ) {
			'x'                                 => array(
				'who_can_reply_post' => 'everyone',
				'community'          => '',
			),
			'instagram', 'instagram-standalone' => array(
				'post_type'     => 'post',
				'is_trial_reel' => false,
				'collaborators' => array(),
			),
			'linkedin', 'linkedin-page'         => array( 'post_as_images_carousel' => false ),
			// Every key is required by Postiz. The privacy level has no default: the site owner chooses it.
			'tiktok', 'tiktok-business'         => array(
				'duet'                   => false,
				'stitch'                 => false,
				'comment'                => false,
				'autoAddMusic'           => 'no',
				'brand_content_toggle'   => false,
				'brand_organic_toggle'   => false,
				'content_posting_method' => 'DIRECT_POST',
			),
			'mewe'                              => array( 'postType' => 'timeline' ),
			default                             => array(),
		};

		return array( '__type' => $identifier ) + $settings;
	}

	/**
	 * Settings that depend on the post: completes or drops what Postiz would reject or ignore.
	 *
	 * @param string               $identifier  Provider identifier.
	 * @param array<string, mixed> $settings    Profile settings of the channel.
	 * @param int                  $image_count Images that go with the post on this network.
	 * @param string               $url         Post URL, with UTM parameters when the profile adds them.
	 * @return array<string, mixed>
	 */
	public static function settings_for_post( string $identifier, array $settings, int $image_count, string $url ): array {
		switch ( $identifier ) {
			case 'linkedin':
			case 'linkedin-page':
				// Postiz refuses a carousel with fewer than two images.
				if ( $image_count < 2 ) {
					$settings['post_as_images_carousel'] = false;
				}
				break;

			case 'gmb':
				// Without a URL, Postiz publishes the post without its button.
				if ( '' !== $url && ! in_array( $settings['callToActionType'] ?? 'NONE', array( '', 'NONE' ), true ) ) {
					$settings += array( 'callToActionUrl' => $url );
				}
				break;
		}

		return $settings;
	}

	/**
	 * Editable settings per network, from the Postiz OpenAPI schemas.
	 *
	 * Each field: type (select|text|bool), label, options (select only), required.
	 *
	 * @param string $identifier Provider identifier.
	 * @return array<string, array{type: string, label: string, options?: array<string, string>, required?: bool}>
	 */
	public static function setting_fields( string $identifier ): array {
		return match ( $identifier ) {
			'x'                                 => array(
				'who_can_reply_post' => array(
					'type'    => 'select',
					'label'   => __( 'Who can reply', 'color-vivo-social-publishing-for-postiz' ),
					'options' => array(
						'everyone'       => __( 'Everyone', 'color-vivo-social-publishing-for-postiz' ),
						'following'      => __( 'Accounts you follow', 'color-vivo-social-publishing-for-postiz' ),
						'mentionedUsers' => __( 'Mentioned accounts', 'color-vivo-social-publishing-for-postiz' ),
						'subscribers'    => __( 'Subscribers', 'color-vivo-social-publishing-for-postiz' ),
						'verified'       => __( 'Verified accounts', 'color-vivo-social-publishing-for-postiz' ),
					),
				),
				'community'          => array(
					'type'  => 'text',
					'label' => __( 'Community URL (optional)', 'color-vivo-social-publishing-for-postiz' ),
				),
			),
			'linkedin', 'linkedin-page'         => array(
				'post_as_images_carousel' => array(
					'type'  => 'bool',
					'label' => __( 'Show several images as a carousel', 'color-vivo-social-publishing-for-postiz' ),
				),
			),
			'instagram', 'instagram-standalone' => array(
				'post_type' => array(
					'type'    => 'select',
					'label'   => __( 'Publish as', 'color-vivo-social-publishing-for-postiz' ),
					'options' => array(
						'post'  => _x( 'Post', 'Instagram publication type', 'color-vivo-social-publishing-for-postiz' ),
						'story' => _x( 'Story', 'Instagram publication type', 'color-vivo-social-publishing-for-postiz' ),
					),
				),
			),
			'pinterest'                         => array(
				'board' => array(
					'type'     => 'text',
					'label'    => __( 'Board ID', 'color-vivo-social-publishing-for-postiz' ),
					'required' => true,
				),
			),
			'discord'                           => array(
				'channel' => array(
					'type'     => 'text',
					'label'    => __( 'Discord channel ID', 'color-vivo-social-publishing-for-postiz' ),
					'required' => true,
				),
			),
			'slack'                             => array(
				'channel' => array(
					'type'     => 'text',
					'label'    => __( 'Slack channel ID', 'color-vivo-social-publishing-for-postiz' ),
					'required' => true,
				),
			),
			'tiktok', 'tiktok-business'         => array(
				'privacy_level'          => array(
					'type'     => 'select',
					'label'    => __( 'Who can see the post', 'color-vivo-social-publishing-for-postiz' ),
					'options'  => array(
						'PUBLIC_TO_EVERYONE'    => __( 'Everyone', 'color-vivo-social-publishing-for-postiz' ),
						'MUTUAL_FOLLOW_FRIENDS' => __( 'Friends (you follow each other)', 'color-vivo-social-publishing-for-postiz' ),
						'FOLLOWER_OF_CREATOR'   => __( 'Followers', 'color-vivo-social-publishing-for-postiz' ),
						'SELF_ONLY'             => __( 'Only you', 'color-vivo-social-publishing-for-postiz' ),
					),
					'required' => true,
				),
				'content_posting_method' => array(
					'type'    => 'select',
					'label'   => __( 'How to publish', 'color-vivo-social-publishing-for-postiz' ),
					'options' => array(
						'DIRECT_POST' => __( 'Publish directly', 'color-vivo-social-publishing-for-postiz' ),
						'UPLOAD'      => __( 'Send to the TikTok app inbox, to finish it there', 'color-vivo-social-publishing-for-postiz' ),
					),
				),
				'comment'                => array(
					'type'  => 'bool',
					'label' => __( 'Allow comments', 'color-vivo-social-publishing-for-postiz' ),
				),
			),
			'gmb'                               => array(
				'topicType'        => array(
					'type'    => 'select',
					'label'   => __( 'Post type', 'color-vivo-social-publishing-for-postiz' ),
					'options' => array( 'STANDARD' => _x( 'Update', 'Google Business publication type', 'color-vivo-social-publishing-for-postiz' ) ),
				),
				'callToActionType' => array(
					'type'    => 'select',
					'label'   => __( 'Button', 'color-vivo-social-publishing-for-postiz' ),
					'options' => array(
						'NONE'       => __( 'None', 'color-vivo-social-publishing-for-postiz' ),
						'LEARN_MORE' => __( 'Learn more', 'color-vivo-social-publishing-for-postiz' ),
						'BOOK'       => __( 'Book', 'color-vivo-social-publishing-for-postiz' ),
						'ORDER'      => __( 'Order', 'color-vivo-social-publishing-for-postiz' ),
						'SHOP'       => __( 'Shop', 'color-vivo-social-publishing-for-postiz' ),
						'SIGN_UP'    => __( 'Sign up', 'color-vivo-social-publishing-for-postiz' ),
					),
				),
			),
			default                             => array(),
		};
	}

	/**
	 * Keeps only known settings with valid values.
	 *
	 * @param string               $identifier Provider identifier.
	 * @param array<string, mixed> $raw        Submitted values.
	 * @return array<string, string|bool>
	 */
	public static function sanitize_settings( string $identifier, array $raw ): array {
		$clean = array();

		foreach ( self::setting_fields( $identifier ) as $key => $field ) {
			$value = $raw[ $key ] ?? null;

			switch ( $field['type'] ) {
				case 'bool':
					$clean[ $key ] = ! empty( $value ); // '0' from a hidden field counts as false.
					break;

				case 'select':
					if ( is_string( $value ) && array_key_exists( $value, $field['options'] ?? array() ) ) {
						$clean[ $key ] = $value;
					}
					break;

				default:
					if ( is_scalar( $value ) ) {
						$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]/u', '', (string) $value ) );
						if ( '' !== $text ) {
							$clean[ $key ] = mb_substr( $text, 0, 500 );
						}
					}
			}
		}

		return $clean;
	}

	/**
	 * Required settings that are missing.
	 *
	 * @param string               $identifier Provider identifier.
	 * @param array<string, mixed> $settings   Sanitized settings.
	 * @return list<string> Field labels.
	 */
	public static function missing_required( string $identifier, array $settings ): array {
		$missing = array();

		foreach ( self::setting_fields( $identifier ) as $key => $field ) {
			if ( ! empty( $field['required'] ) && ( ! isset( $settings[ $key ] ) || '' === $settings[ $key ] ) ) {
				$missing[] = $field['label'];
			}
		}

		return $missing;
	}

	/**
	 * Value for utm_source: the network name without the account-type suffix.
	 *
	 * @param string $identifier Provider identifier.
	 */
	public static function utm_source( string $identifier ): string {
		return match ( $identifier ) {
			'linkedin-page'        => 'linkedin',
			'instagram-standalone' => 'instagram',
			'tiktok-business'      => 'tiktok',
			'gmb'                  => 'google_business',
			default                => $identifier,
		};
	}
}
