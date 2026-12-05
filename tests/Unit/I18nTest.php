<?php
/**
 * I18n tests.
 *
 * @package SocialRelayCvi
 */

declare( strict_types=1 );

namespace SocialRelayCvi\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialRelayCvi\I18n;

/**
 * The bundled translations only fill in when there is no language pack.
 */
final class I18nTest extends TestCase {

	/**
	 * Folder that plays the part of wp-content/languages/plugins/.
	 *
	 * @var string
	 */
	private string $packs;

	protected function setUp(): void {
		$this->packs = sys_get_temp_dir() . '/socialrelaycvi-packs-' . uniqid() . '/';
		mkdir( $this->packs );
	}

	protected function tearDown(): void {
		array_map( 'unlink', glob( $this->packs . '*' ) ?: array() );
		rmdir( $this->packs );
	}

	/**
	 * A language pack for the locale always wins over the bundled files.
	 */
	public function test_language_pack_wins(): void {
		touch( $this->packs . I18n::DOMAIN . '-es_ES.mo' );

		$this->assertSame( $this->packs, I18n::lang_dir( $this->packs, I18n::DOMAIN, 'es_ES' ) );
	}

	/**
	 * Without a pack, the bundled folder is used when it has the locale.
	 */
	public function test_bundled_when_no_pack(): void {
		$this->assertSame( I18n::dir(), I18n::lang_dir( false, I18n::DOMAIN, 'es_ES' ) );
	}

	/**
	 * A folder WordPress registered from the plugin header, without the locale, is replaced too.
	 */
	public function test_bundled_when_registered_folder_lacks_locale(): void {
		$this->assertSame( I18n::dir(), I18n::lang_dir( $this->packs, I18n::DOMAIN, 'es_ES' ) );
	}

	/**
	 * A locale the plugin does not bundle keeps what WordPress found.
	 */
	public function test_unknown_locale_untouched(): void {
		$this->assertFalse( I18n::lang_dir( false, I18n::DOMAIN, 'xx_XX' ) );
		$this->assertSame( $this->packs, I18n::lang_dir( $this->packs, I18n::DOMAIN, 'xx_XX' ) );
	}

	/**
	 * Other text domains are never touched.
	 */
	public function test_other_domains_untouched(): void {
		$this->assertFalse( I18n::lang_dir( false, 'another-plugin', 'es_ES' ) );
	}

	/**
	 * Every bundled locale has its compiled PHP file and one JSON file per script.
	 */
	public function test_every_bundled_locale_is_compiled(): void {
		$catalogues = glob( I18n::dir() . I18n::DOMAIN . '-*.po' ) ?: array();
		$this->assertNotEmpty( $catalogues );

		foreach ( $catalogues as $po ) {
			$locale = substr( basename( $po, '.po' ), strlen( I18n::DOMAIN ) + 1 );
			$this->assertFileExists( I18n::dir() . I18n::DOMAIN . '-' . $locale . '.l10n.php', $locale );
			$this->assertFileExists( I18n::dir() . I18n::DOMAIN . '-' . $locale . '.mo', $locale );
			foreach ( array( 'build/editor-panel.js', 'build/settings.js', 'build/log.js' ) as $script ) {
				$this->assertFileExists( I18n::dir() . I18n::DOMAIN . '-' . $locale . '-' . md5( $script ) . '.json', $locale . ' ' . $script );
			}
		}
	}
}
