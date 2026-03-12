<?php defined('ABSPATH') || exit('No direct script access allowed');

add_action('admin_enqueue_scripts', 'polvor_registerExternalPostsAdminAssets', 99);
function polvor_registerExternalPostsAdminAssets(): void
{
   $screen = function_exists('get_current_screen') ? get_current_screen() : null;
   if (!$screen) return;

   $screenId = (string) $screen->id;
   $postType = (string) $screen->post_type;
   $isPolvorScreen = (
      strpos($screenId, 'polvor-external-posts') !== false ||
      strpos($screenId, 'polvor_shortcode') !== false ||
      $postType === 'polvor_shortcode'
   );

   if (!$isPolvorScreen) return;

   $base = plugin_dir_url(POLVOR_FILE) . '/app/assets/admin';
   $ver  = $_SERVER['REMOTE_ADDR'] === '::1' ? uniqid() : POLVOR_VERSION;

   wp_enqueue_style('polvor-main', $base . '/css/dist/admin.min.css', [], $ver);
   wp_enqueue_script('polvor-main', $base . '/js/dist/admin.prod.js', ['jquery'], $ver, true);
    wp_localize_script('polvor-main', 'polvorData', [
      'ajaxUrl' => admin_url('admin-ajax.php')
   ]);
}

add_action('admin_menu', 'polvor_registerExternalPostsAdminPages');
function polvor_registerExternalPostsAdminPages(): void
{
   $slug = 'polvor-external-posts';

   add_menu_page(
      'Introdução aos Posts Externos',
      'Posts Externos',
      'manage_options',
      $slug,
      'polvor_displayExternalPostsAdminView',
      'dashicons-rss'
   );

   add_submenu_page(
      $slug,
      'Shortcodes',
      'Shortcodes',
      'manage_options',
      'edit.php?post_type=polvor_shortcode'
   );
}

add_action('init', 'polvor_registerPostType', 0);
function polvor_registerPostType(): void
{
   $labels =  [
      'name'                  => _x('polvor - Shortcodes', 'Post Type General Name'),
      'singular_name'         => _x('Shortcode', 'Post Type Singular Name'),
      'menu_name'             => __('Shortcodes'),
   ];
   $args = [
      'label'                 => 'Shortcodes',
      'labels'                => $labels,
      'supports'              => ['title'],
      'hierarchical'          => false,
      'public'                => false,
      'show_ui'               => true,
      'show_in_menu'          => 'admin.php?page=polvor-external-posts',
      'show_in_admin_bar'     => false,
      'show_in_nav_menus'     => false,
      'can_export'            => false,
      'has_archive'           => false,
      'exclude_from_search'   => true,
      'publicly_queryable'    => false,
      'capability_type'       => 'page',
   ];
   register_post_type('polvor_shortcode', $args);
}

add_action('add_meta_boxes', 'polvor_registerPostTypeMetaBoxes');
function polvor_registerPostTypeMetaBoxes(): void
{
   add_meta_box(
      'polvor-config',
      'Configurações do Shortcode',
      'displayShortcodeConfigMetaBox',
      'polvor_shortcode'
   );
}

add_filter('manage_polvor_shortcode_posts_columns', 'polvor_registerShortcodeColumns');
function polvor_registerShortcodeColumns(array $cols)
{
   $cols = [
      'cb'         => $cols['cb'],
      'title'      => $cols['title'],
      'domain'      => 'Site',
      'type'      => 'Tipo de Post',
      'style'      => 'Estilo',
      'shortcode'   => 'Shortcode',
   ];

   return $cols;
}

add_action('manage_polvor_shortcode_posts_custom_column', 'polvor_populateShortcodeColumns', 10, 2);
function polvor_populateShortcodeColumns($col, $post_id)
{
   $sc = new ExternalPostsShortcode($post_id);

   switch ($col):
      case 'domain':
         echo ucwords($sc->__get('domain'));
         break;
      case 'type':
         echo ucwords($sc->__get('type'));
         break;
      case 'style':
         echo ucwords($sc->__get('style'));
         break;
      case 'shortcode':
         echo '<input type="text" class="large-text" readonly value=\'' . $sc . '\'>';
         break;
   endswitch;
}
