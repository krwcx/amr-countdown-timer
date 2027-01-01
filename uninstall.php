<?php

if (!defined('WP_UNINSTALL_PLUGIN') || !defined('ABSPATH')) {
    exit;
}

global $wpdb;

$amr_slug = 'amr-countdown-timer';
$amr_option_prefix = str_replace('-', '_', $amr_slug) . '_';

$deleted_options = array(
    'purchase_code', 'activated', 'supported_until', 'other_products_hidden',
    'latest_version', 'last_check_datetime', 'last_upgraded_at', 'auto_upgrade',
    'force_script_add', 'access_role', 'widget_hash', 'widgets_clogged',
);

foreach ($deleted_options as $amr_option) {
    delete_option($amr_option_prefix . $amr_option);
}

/* Remove the plugin's custom CSS/JS files from the uploads directory. */
$amr_uploads = wp_upload_dir();
$amr_uploads_dir = trailingslashit($amr_uploads['basedir']) . $amr_slug;
if (is_dir($amr_uploads_dir)) {
    foreach (array('-custom.css', '-custom.js') as $amr_suffix) {
        $amr_file = $amr_uploads_dir . '/' . $amr_slug . $amr_suffix;
        if (is_file($amr_file)) {
            wp_delete_file($amr_file);
        }
    }
    // Only remove the directory if it is now empty.
    $amr_remaining = glob($amr_uploads_dir . '/*');
    if (empty($amr_remaining)) {
        @rmdir($amr_uploads_dir);
    }
}

/* Drop the widgets table. */
$amr_table = $wpdb->prefix . 'amr_countdown_timer_widgets';
$wpdb->query("DROP TABLE IF EXISTS {$amr_table}");
