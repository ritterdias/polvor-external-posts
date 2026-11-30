<?php
/**
 * Remoção do plugin: apaga cache, opções e agendamentos.
 * Os shortcodes criados (posts do tipo polvor_shortcode) são mantidos,
 * caso o plugin seja instalado de novo.
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

global $wpdb;

$wpdb->query($wpdb->prepare(
   "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
   $wpdb->esc_like('_transient_polvor_') . '%',
   $wpdb->esc_like('_transient_timeout_polvor_') . '%'
));

foreach (['polvor_version', 'polvor_cache_gen', 'polvor_domain', 'polvor_post_type', 'polvor_update_period'] as $option) {
   delete_option($option);
}

foreach (['polvor_refresh_feed', 'find_posts_api', 'posts_api_delete_job'] as $hook) {
   wp_unschedule_hook($hook);
}
