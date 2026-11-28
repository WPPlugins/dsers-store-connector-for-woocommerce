<?php

/**
 * Plugin Name: DSers Store Connector for WooCommerce
 * Description: Connect your WooCommerce store to DSers, check its connection status, and send customer shipping notifications with tracking details.
 * Version: 1.6.8
 * Requires at least: 4.7
 * Requires PHP: 8.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: DSers
 * Author URI: https://www.dsers.com/
 * Text Domain: dsers-store-connector-for-woocommerce
 **/

if (!defined('WPINC')) {
	die;
}

$dsers_woo_test_build = false;
$dsers_woo_plugin_file = plugin_basename(__FILE__);
$dsers_woo_activation_error = static function ($network_wide = false, $check_other_plugins = true) use ($dsers_woo_test_build, $dsers_woo_plugin_file) {
	if ($dsers_woo_test_build) {
		$host = strtolower(rtrim((string) wp_parse_url(get_home_url(), PHP_URL_HOST), '.'));
		if ('dsers.dev' !== $host && '.dsers.dev' !== substr($host, -10)) {
			return 'DSers Test can only run on dsers.dev and its subdomains.';
		}
		if ($network_wide) {
			return 'Activate DSers Test on the individual test site.';
		}
	}
	if (!$check_other_plugins) {
		return '';
	}

	$active = (array) get_option('active_plugins', array());
	if (is_multisite()) {
		$active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', array())));
	}
	foreach ($active as $plugin) {
		if ($dsers_woo_plugin_file !== $plugin && basename(__FILE__) === basename($plugin)) {
			return 'Deactivate the other DSers plugin before activating ' . ($dsers_woo_test_build ? 'DSers Test.' : 'DSers.');
		}
	}
	return '';
};

register_activation_hook(__FILE__, static function ($network_wide) use ($dsers_woo_activation_error) {
	$error = $dsers_woo_activation_error($network_wide);
	if ('' !== $error) {
		wp_die(esc_html($error), '', array('back_link' => true));
	}
});

// WordPress loads the candidate file before checking the activation hook.
$dsers_woo_network_active = is_multisite() && isset(get_site_option('active_sitewide_plugins', array())[$dsers_woo_plugin_file]);
// A network-active Prod plugin takes precedence over any site-level copy.
if ('' !== $dsers_woo_activation_error($dsers_woo_network_active, !$dsers_woo_network_active || $dsers_woo_test_build)) {
	return;
}

if (file_exists(\dirname(__FILE__) . '/vendor/autoload.php')) {
	include_once dirname(__FILE__) . '/vendor/autoload.php';
}

if (!defined('DSERS_WOO_PLUGIN_FILE')) {
	define('DSERS_WOO_PLUGIN_FILE', __FILE__);
}
if (!defined('DSERS_WOO_PLUGIN_TEST_BUILD')) {
	define('DSERS_WOO_PLUGIN_TEST_BUILD', $dsers_woo_test_build);
}

\add_action(
	'plugins_loaded',
	function () {
		$plugin = new \DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin();
		$plugin->run();
	}
);

\add_action(
	'rest_api_init',
	function () {
		$api = new \DSERS_WOO_ALI\DSERS_WOO_ALI_EMAIL();
		$api->DSERS_WOO_ALI_EMAIL_REGISTER_ROUTES();
	}
);
