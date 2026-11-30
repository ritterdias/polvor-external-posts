<?php defined('ABSPATH') || exit;

add_action('init', 'polvor_registerPostType', 0);
function polvor_registerPostType(): void
{
   register_post_type(ExternalPostsShortcode::POST_TYPE, [
      'label'               => 'Shortcodes',
      'labels'              => [
         'name'               => 'Shortcodes',
         'singular_name'      => 'Shortcode',
         'menu_name'          => 'Shortcodes',
         'all_items'          => 'Shortcodes',
         'add_new'            => 'Novo shortcode',
         'add_new_item'       => 'Novo shortcode',
         'edit_item'          => 'Editar shortcode',
         'search_items'       => 'Buscar shortcodes',
         'not_found'          => 'Nenhum shortcode criado ainda.',
         'not_found_in_trash' => 'Nenhum shortcode na lixeira.',
      ],
      'supports'            => ['title'],
      'hierarchical'        => false,
      'public'              => false,
      'show_ui'             => true,
      'show_in_menu'        => 'polvor-external-posts',
      'show_in_admin_bar'   => false,
      'show_in_nav_menus'   => false,
      'show_in_rest'        => false,
      'can_export'          => true,
      'has_archive'         => false,
      'exclude_from_search' => true,
      'publicly_queryable'  => false,
      'rewrite'             => false,
      'query_var'           => false,
      'capability_type'     => 'page',
      'map_meta_cap'        => true,
   ]);
}

add_action('wp_enqueue_scripts', 'polvor_registerPublicAssets', 5);
function polvor_registerPublicAssets(): void
{
   $ver = polvor_asset_version();

   wp_register_style('polvor-public', polvor_asset_url('public/css/polvor.css'), [], $ver);
   wp_register_script('polvor-slider', polvor_asset_url('public/js/slider.js'), [], $ver, true);

   if (function_exists('wp_script_add_data')) {
      wp_script_add_data('polvor-slider', 'strategy', 'defer');
   }
}

/**
 * Se a página atual tem o shortcode no conteúdo, carrega o CSS já no <head>.
 * Evita o "pulo" de layout de quando o CSS só chega no rodapé.
 */
add_action('wp_enqueue_scripts', 'polvor_enqueueEarlyAssets', 20);
function polvor_enqueueEarlyAssets(): void
{
   if (!is_singular()) {
      return;
   }

   $post = get_post();
   if (!$post || strpos((string) $post->post_content, '[polvor-grid') === false) {
      return;
   }

   if (!preg_match_all('/\[polvor-grid\s[^\]]*?id=["\']?(\d+)/', $post->post_content, $m)) {
      return;
   }

   foreach (array_unique(array_map('intval', $m[1])) as $id) {
      $sc = new ExternalPostsShortcode($id);
      if ($sc->isValid()) {
         polvor_enqueueAssetsFor($sc);
      }
   }
}

function polvor_enqueueAssetsFor(ExternalPostsShortcode $sc): void
{
   if (!wp_style_is('polvor-public', 'registered')) {
      polvor_registerPublicAssets();
   }

   wp_enqueue_style('polvor-public');

   $theme  = (string) $sc->get('theme');
   $handle = 'polvor-tpl-' . sanitize_key($theme);
   if (!wp_style_is($handle, 'enqueued')) {
      $css = PolvorTemplates::cssUrl($theme);
      if ($css) {
         wp_enqueue_style($handle, $css, ['polvor-public'], polvor_asset_version());
      }
   }

   if ($sc->get('style') === 'slider' && PolvorTemplates::get($theme)['layout'] !== 'magazine') {
      wp_enqueue_script('polvor-slider');
   }
}
