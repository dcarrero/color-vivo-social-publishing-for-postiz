<?php
/**
 * Bundled translations as a fallback for the wordpress.org language packs.
 *
 * @package SocialRelayCvi
 */

declare( strict_types=1 );

namespace SocialRelayCvi;

/**
 * Points WordPress to the plugin's languages/ folder when there is no language pack.
 *
 * WordPress first looks for the text domain in wp-content/languages/plugins/. When that
 * finds nothing for the current locale, the `lang_dir_for_domain` filter gets `false`,
 * or the folder core registered from the plugin header (whenever it reads the header,
 * as on the Plugins screen). This class answers with the bundled folder if the folder it
 * got has no file for the locale and the bundled one has. So a language pack from
 * translate.wordpress.org always wins, and the bundled files cover the locales that have
 * no approved pack yet. The same path serves the PHP strings (.l10n.php or .mo) and the
 * JavaScript ones (one JSON file per script).
 */
final class I18n {

	public const DOMAIN = 'color-vivo-social-publishing-for-postiz';

	/**
	 * Hooks the fallback. Runs when the main file loads, before any translation is needed.
	 */
	public static function register(): void {
		add_filter( 'lang_dir_for_domain', array( self::class, 'lang_dir' ), 10, 3 );
	}

	/**
	 * Returns the bundled folder when WordPress found no language pack for the locale.
	 *
	 * @param string|false $path   Folder WordPress found, or false.
	 * @param string       $domain Text domain.
	 * @param string       $locale Locale.
	 * @return string|false
	 */
	public static function lang_dir( $path, $domain, $locale ) {
		if ( self::DOMAIN !== $domain || ! is_string( $locale ) || '' === $locale ) {
			return $path;
		}

		if ( is_string( $path ) && '' !== $path && self::has_locale( rtrim( $path, '/' ) . '/', $locale ) ) {
			return $path;
		}

		$dir = self::dir();

		return self::has_locale( $dir, $locale ) ? $dir : $path;
	}

	/**
	 * Whether a folder holds the compiled PHP translations of the domain for a locale.
	 *
	 * @param string $dir    Folder, with a trailing slash.
	 * @param string $locale Locale.
	 */
	private static function has_locale( string $dir, string $locale ): bool {
		foreach ( array( 'l10n.php', 'mo' ) as $extension ) {
			if ( is_readable( $dir . self::DOMAIN . '-' . $locale . '.' . $extension ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Absolute path of the bundled languages folder, with a trailing slash.
	 */
	public static function dir(): string {
		return SOCIALRELAYCVI_DIR . 'languages/';
	}
}
