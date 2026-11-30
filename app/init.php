<?php defined('ABSPATH') || exit;

/**
 * Bootstrap.
 */

require_once POLVOR_PATH . '/app/controller/classes/ExternalPostsShortcode.php';
require_once POLVOR_PATH . '/app/controller/classes/ExternalPostsApi.php';
require_once POLVOR_PATH . '/app/controller/classes/PolvorFeed.php';
require_once POLVOR_PATH . '/app/controller/classes/PolvorTemplates.php';
require_once POLVOR_PATH . '/app/controller/classes/PolvorUpgrade.php';

require_once POLVOR_PATH . '/app/controller/public/helpers.php';
require_once POLVOR_PATH . '/app/controller/public/setup.php';
require_once POLVOR_PATH . '/app/controller/public/shortcodes.php';

add_action('init', ['PolvorUpgrade', 'maybeUpgrade'], 5);
add_action(PolvorFeed::CRON_HOOK, ['PolvorFeed', 'refresh']);

if (is_admin()) {
   require_once POLVOR_PATH . '/app/controller/admin/helpers.php';
   require_once POLVOR_PATH . '/app/controller/admin/setup.php';
   require_once POLVOR_PATH . '/app/controller/admin/hooks.php';
   require_once POLVOR_PATH . '/app/controller/admin/ajax.php';
}
