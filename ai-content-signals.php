<?php
/**
 * Plugin Name: AI Content Signals
 * Plugin URI: https://servicios.ayudawp.com
 * Description: Control how AI uses your content (search, AI answers, training) via robots.txt Content Signals, HTTP headers, meta tags and a W3C TDMRep file. Includes EU Directive 2019/790 rights reservation.
 * Version: 1.6.0
 * Author: Fernando Tellado
 * Author URI: https://ayudawp.com
 * Text Domain: ai-content-signals
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'AYUDAWP_ACS_VERSION', '1.6.0' );
define( 'AYUDAWP_ACS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AYUDAWP_ACS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AYUDAWP_ACS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Include required files.
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/signals-core.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/class-aics-sibling-visibility.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/admin-settings.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/robots-handler.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/export-import.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/meta-tags.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/http-headers.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/tdmrep-handler.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/ai-txt-handler.php';
require_once AYUDAWP_ACS_PLUGIN_DIR . 'includes/class-aics-promo-banner.php';

/**
 * Plugin activation hook
 * Set default options on first activation
 */
function ayudawp_acs_activate() {
	// Set default options if they don't exist.
	if ( ! get_option( 'ayudawp_acs_settings' ) ) {
		$defaults = array(
			'global_search'          => 'yes',
			'global_ai_input'        => 'yes',
			'global_ai_train'        => 'yes',
			'include_legal_text'     => 'yes',
			'create_physical_robots' => 'no',
			'emit_meta_tags'         => 'no',
			'emit_http_headers'      => 'no',
			'emit_tdmrep'            => 'no',
			'emit_ai_txt'            => 'no',
			'emit_training_token'    => 'no',
			'emit_bing_preferences'  => 'no',
			'custom_bots'            => array(),
			'bot_settings'           => array(),
		);
		add_option( 'ayudawp_acs_settings', $defaults );
	}

	// Set activation notice flag.
	set_transient( 'ayudawp_acs_activation_notice', true, 60 );
}
register_activation_hook( __FILE__, 'ayudawp_acs_activate' );

/**
 * Display activation notice with link to settings
 */
function ayudawp_acs_activation_notice() {
	if ( ! get_transient( 'ayudawp_acs_activation_notice' ) ) {
		return;
	}

	delete_transient( 'ayudawp_acs_activation_notice' );

	$settings_url = admin_url( 'options-general.php?page=ai-content-signals' );

	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<strong><?php esc_html_e( 'AI Content Signals activated!', 'ai-content-signals' ); ?></strong>
		</p>
		<p>
			<?php esc_html_e( 'Configure your Content Signals preferences to control how AI crawlers use your content.', 'ai-content-signals' ); ?>
			<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-primary ayudawp-acs-activation-btn">
				<?php esc_html_e( 'Configure Settings', 'ai-content-signals' ); ?>
			</a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'ayudawp_acs_activation_notice' );

/**
 * Add Settings link to plugin actions in plugins list
 */
function ayudawp_acs_plugin_action_links( $links ) {
	$settings_link = '<a href="' . admin_url( 'options-general.php?page=ai-content-signals' ) . '">' .
					 esc_html__( 'Settings', 'ai-content-signals' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . AYUDAWP_ACS_PLUGIN_BASENAME, 'ayudawp_acs_plugin_action_links' );

/**
 * Plugin deactivation hook
 */
function ayudawp_acs_deactivate() {
	// Nothing to do on deactivation.
	// Settings are preserved.
}
register_deactivation_hook( __FILE__, 'ayudawp_acs_deactivate' );