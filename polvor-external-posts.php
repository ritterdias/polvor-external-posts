<?php
/**
 * Plugin Name:       Polvor - Posts externos
 * Description:       Mostre posts de outros sites WordPress no seu, com templates prontos, cache inteligente e pré-visualização no admin.
 * Author:            Lucas Ritter Dias
 * Author URI:        https://github.com/lucaoritterdias
 * Version:           2.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.4
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

defined('ABSPATH') || exit;

define('POLVOR_FILE', __FILE__);
define('POLVOR_PATH', __DIR__);
define('POLVOR_URL', plugin_dir_url(__FILE__));
define('POLVOR_VERSION', '2.0.0');

require_once POLVOR_PATH . '/app/init.php';

register_activation_hook(__FILE__, ['PolvorUpgrade', 'run']);
register_deactivation_hook(__FILE__, ['PolvorUpgrade', 'deactivate']);
