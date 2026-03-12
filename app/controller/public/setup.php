<?php defined('ABSPATH') || exit('No direct script access allowed');

add_action('wp_enqueue_scripts', 'polvor_registerExternalPostsPublicAssets', 99);
function polvor_registerExternalPostsPublicAssets(): void
{
   $base = plugin_dir_url(POLVOR_FILE) . '/app/assets/public';
   $ver  = $_SERVER['REMOTE_ADDR'] === '::1' ? uniqid() : POLVOR_VERSION;

   wp_register_style('polvor-flickity', $base . '/css/dist/flickity.css', [], $ver);
   wp_register_style('polvor-public', $base . '/css/dist/main.css', [], $ver);
   wp_register_script('polvor-flickity', $base . '/js/dist/flickity.pkgd.min.js', [], $ver, true);
   wp_register_script('polvor-public', $base . '/js/dist/main.prod.js', ['polvor-flickity'], $ver, true);
}
