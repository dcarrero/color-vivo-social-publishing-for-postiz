<?php
/**
 * Plugin Name:       Color Vivo Social Publishing for Postiz
 * Plugin URI:        https://github.com/dcarrero/color-vivo-social-publishing-for-postiz
 * Description:       Auto-publish and schedule your WordPress content on social networks through your own Postiz instance (self-hosted or Postiz Cloud).
 * Version:           1.0.1
 * Requires at least: 7.0
 * Requires PHP:      8.2
 * Author:            Color Vivo
 * Author URI:        https://colorvivo.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       color-vivo-social-publishing-for-postiz
 * Domain Path:       /languages
 *
 * @package SocialRelayCvi
 */

defined( 'ABSPATH' ) || exit;

define( 'SOCIALRELAYCVI_VERSION', '1.0.1' );
define( 'SOCIALRELAYCVI_FILE', __FILE__ );
define( 'SOCIALRELAYCVI_DIR', plugin_dir_path( __FILE__ ) );
define( 'SOCIALRELAYCVI_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Color Vivo Social Publishing for Postiz requires PHP 8.2 or higher.', 'color-vivo-social-publishing-for-postiz' );
			echo '</p></div>';
		}
	);
	return;
}

if ( ! is_readable( SOCIALRELAYCVI_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Color Vivo Social Publishing for Postiz is missing its dependencies. Run "composer install" or install a release build.', 'color-vivo-social-publishing-for-postiz' );
			echo '</p></div>';
		}
	);
	return;
}

require_once SOCIALRELAYCVI_DIR . 'vendor/autoload.php';

// Bundled translations, used only for the locales without a wordpress.org language pack.
\SocialRelayCvi\I18n::register();

// Action Scheduler must be loaded before plugins_loaded; it picks the newest copy among active plugins.
if ( is_readable( SOCIALRELAYCVI_DIR . 'vendor/woocommerce/action-scheduler/action-scheduler.php' ) ) {
	require_once SOCIALRELAYCVI_DIR . 'vendor/woocommerce/action-scheduler/action-scheduler.php';
}

register_activation_hook( __FILE__, array( \SocialRelayCvi\Lifecycle\Installer::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \SocialRelayCvi\Lifecycle\Installer::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \SocialRelayCvi\Plugin::class, 'boot' ) );
