<?php
/**
 * Plugin Name: Amr - Countdown Timer
 * Description: Create various counters and timers to stimulate purchasing on your website
 * Version: 0.0.1
 * Text Domain: amr-countdown-timer
 * Domain Path: /languages
 * Author: krwcx
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 7.4
 *
 * @package amr-countdown-timer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Load plugin translations on init (never earlier, to avoid the WordPress 6.7
 * "_load_textdomain_just_in_time was called incorrectly" notice).
 */
add_action('init', 'amr_countdown_timer_load_textdomain');
function amr_countdown_timer_load_textdomain() {
    load_plugin_textdomain('amr-countdown-timer', false, dirname(plugin_basename(__FILE__)) . '/languages');
}

define('AMR_COUNTDOWN_TIMER_VERSION', '0.0.1');
define('AMR_COUNTDOWN_TIMER_FILE', __FILE__);
define('AMR_COUNTDOWN_TIMER_DIR', plugin_dir_path(__FILE__));

require_once AMR_COUNTDOWN_TIMER_DIR . 'core/amr-plugin.php';

/**
 * Load the JSON configuration, falling back to a safe default when the file
 * is missing or malformed so the whole site is never fatally broken.
 *
 * @return array
 */
function amr_countdown_timer_load_config() {
    $config_path = AMR_COUNTDOWN_TIMER_DIR . 'config.json';
    $fallback    = array(
        'settings'    => array('tabs' => array(), 'properties' => array()),
        'preferences' => array(),
    );

    if (!is_readable($config_path)) {
        return $fallback;
    }

    $decoded = json_decode(file_get_contents($config_path), true);

    if (!is_array($decoded)) {
        return $fallback;
    }

    $decoded['settings']    = isset($decoded['settings']) && is_array($decoded['settings']) ? $decoded['settings'] : array();
    $decoded['preferences'] = isset($decoded['preferences']) && is_array($decoded['preferences']) ? $decoded['preferences'] : array();

    return $decoded;
}

/**
 * Create the widgets table when the plugin is activated.
 *
 * Registered at file load because on an activation request the plugin file is
 * included *after* `init` has already fired, so an init-callback would never
 * run in time to trigger the activation hook.
 */
function amr_countdown_timer_activate() {
    if (!class_exists('amrCountdownTimerWidgetsApi')) {
        require_once AMR_COUNTDOWN_TIMER_DIR . 'core/includes/widgets-api.php';
    }

    $widgets_api = new amrCountdownTimerWidgetsApi('amr-countdown-timer', AMR_COUNTDOWN_TIMER_FILE, 'amr-countdown-timer');
    $widgets_api->upgrade();
}
register_activation_hook(AMR_COUNTDOWN_TIMER_FILE, 'amr_countdown_timer_activate');

/**
 * Boot the plugin on `init`.
 *
 * All translation functions (esc_html__/__) must run at `init` or later, so the
 * whole plugin is instantiated here instead of at file load. Priority 0 keeps us
 * ahead of core's `wp_widgets_init` (init priority 1), which fires `widgets_init`.
 */
function amr_countdown_timer_boot() {
    load_plugin_textdomain('amr-countdown-timer', false, dirname(plugin_basename(AMR_COUNTDOWN_TIMER_FILE)) . '/languages/');

    $config = amr_countdown_timer_load_config();

    new amrCountdownTimerPlugin(
        array(
            'name'               => esc_html__('Countdown Timer', 'amr-countdown-timer'),
            'description'        => esc_html__('Create various counters and timers to stimulate purchasing on your website', 'amr-countdown-timer'),
            'slug'               => 'amr-countdown-timer',
            'version'            => AMR_COUNTDOWN_TIMER_VERSION,
            'text_domain'        => 'amr-countdown-timer',
            'editor_settings'    => $config['settings'],
            'editor_preferences' => $config['preferences'],

            'plugin_name'        => esc_html__('Amr Countdown Timer', 'amr-countdown-timer'),
            'plugin_file'        => AMR_COUNTDOWN_TIMER_FILE,
            'plugin_slug'        => plugin_basename(AMR_COUNTDOWN_TIMER_FILE),

            /* Optional keys (previously read without guards, causing "undefined array key" notices). */
            'product_url'        => 'https://nourpotion.com/',

            'vc_icon'            => plugins_url('assets/img/vc-icon.png', AMR_COUNTDOWN_TIMER_FILE),
            'menu_icon'          => plugins_url('assets/img/menu-icon.png', AMR_COUNTDOWN_TIMER_FILE),
        )
    );
}
add_action('init', 'amr_countdown_timer_boot', 0);
