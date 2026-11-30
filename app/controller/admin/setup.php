<?php defined('ABSPATH') || exit;

add_action('admin_enqueue_scripts', 'polvor_registerExternalPostsAdminAssets', 20);
function polvor_registerExternalPostsAdminAssets(): void
{
   if (!polvor_isPluginScreen()) {
      return;
   }

   $ver = polvor_asset_version();

   wp_enqueue_style('wp-color-picker');
   wp_enqueue_style('polvor-admin', polvor_asset_url('admin/css/admin.css'), [], $ver);
   wp_enqueue_script('polvor-admin', polvor_asset_url('admin/js/admin.js'), ['wp-color-picker'], $ver, true);

   wp_localize_script('polvor-admin', 'polvorData', [
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'nonce'   => wp_create_nonce('polvor_admin'),
   ]);
}

add_action('admin_menu', 'polvor_registerExternalPostsAdminPages', 9);
function polvor_registerExternalPostsAdminPages(): void
{
   add_menu_page(
      'Posts Externos',
      'Posts Externos',
      'edit_pages',
      'polvor-external-posts',
      'polvor_displayExternalPostsAdminView',
      'dashicons-rss',
      58
   );

   add_submenu_page(
      'polvor-external-posts',
      'Posts Externos',
      'Painel',
      'edit_pages',
      'polvor-external-posts',
      'polvor_displayExternalPostsAdminView'
   );
}

/**
 * Atalho "Adicionar novo" no submenu.
 */
add_action('admin_menu', 'polvor_registerAddNewSubmenu', 20);
function polvor_registerAddNewSubmenu(): void
{
   add_submenu_page(
      'polvor-external-posts',
      'Novo shortcode',
      'Novo shortcode',
      'edit_pages',
      'post-new.php?post_type=' . ExternalPostsShortcode::POST_TYPE
   );
}

add_action('add_meta_boxes_' . ExternalPostsShortcode::POST_TYPE, 'polvor_registerPostTypeMetaBoxes');
function polvor_registerPostTypeMetaBoxes(): void
{
   add_meta_box('polvor-config', 'Configurações', 'displayShortcodeConfigMetaBox', ExternalPostsShortcode::POST_TYPE, 'normal', 'high');
   add_meta_box('polvor-side', 'Como usar', 'polvor_displayShortcodeSideMetaBox', ExternalPostsShortcode::POST_TYPE, 'side', 'high');
}

add_filter('enter_title_here', 'polvor_titlePlaceholder', 10, 2);
function polvor_titlePlaceholder(string $text, WP_Post $post): string
{
   return $post->post_type === ExternalPostsShortcode::POST_TYPE ? 'Nome interno (ex.: Notícias do blog na home)' : $text;
}

/* Listagem ---------------------------------------------------------------- */

add_filter('manage_polvor_shortcode_posts_columns', 'polvor_registerShortcodeColumns');
function polvor_registerShortcodeColumns(array $cols): array
{
   return [
      'cb'        => $cols['cb'] ?? '',
      'title'     => $cols['title'] ?? 'Título',
      'domain'    => 'Site',
      'template'  => 'Template',
      'cache'     => 'Cache',
      'shortcode' => 'Shortcode',
   ];
}

add_action('manage_polvor_shortcode_posts_custom_column', 'polvor_populateShortcodeColumns', 10, 2);
function polvor_populateShortcodeColumns(string $col, int $postId): void
{
   $sc = new ExternalPostsShortcode($postId);

   switch ($col) {
      case 'domain':
         $domain = (string) $sc->get('domain');
         if ($domain) {
            printf(
               '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a><br><span class="description">%s</span>',
               esc_url($domain),
               esc_html(ExternalPostsApi::host($domain)),
               esc_html((string) $sc->get('type'))
            );
         } else {
            echo '<span class="description">Não configurado</span>';
         }
         break;

      case 'template':
         $tpl = PolvorTemplates::get((string) $sc->get('theme'));
         echo esc_html($tpl['label']);
         if ($tpl['layout'] !== 'magazine') {
            echo '<br><span class="description">' . ($sc->get('style') === 'slider' ? 'Carrossel' : 'Grade') . '</span>';
         }
         break;

      case 'cache':
         $status = polvor_cacheStatus($sc);
         printf(
            '<span class="polvor-badge %s" title="%s">%s</span>',
            esc_attr($status['class']),
            esc_attr($status['detail']),
            esc_html($status['label'])
         );
         break;

      case 'shortcode':
         printf(
            '<div class="polvor-copy"><input type="text" readonly value="%1$s" aria-label="Shortcode"><button type="button" class="button polvor-copy__btn" data-copy="%1$s">Copiar</button></div>',
            esc_attr((string) $sc)
         );
         break;
   }
}

add_filter('post_row_actions', 'polvor_rowActions', 10, 2);
function polvor_rowActions(array $actions, WP_Post $post): array
{
   if ($post->post_type !== ExternalPostsShortcode::POST_TYPE || !current_user_can('edit_post', $post->ID)) {
      return $actions;
   }

   unset($actions['inline hide-if-no-js']);

   $url = wp_nonce_url(
      admin_url('admin-post.php?action=polvor_refresh&id=' . (int) $post->ID),
      'polvor_refresh_' . (int) $post->ID
   );
   $actions['polvor_refresh'] = '<a href="' . esc_url($url) . '">Atualizar posts agora</a>';

   return $actions;
}

/* Avisos ------------------------------------------------------------------ */

add_action('admin_notices', 'polvor_adminNotices');
function polvor_adminNotices(): void
{
   if (!polvor_isPluginScreen() || empty($_GET['polvor_msg'])) { // phpcs:ignore WordPress.Security.NonceVerification
      return;
   }

   $messages = [
      'refreshed' => ['success', 'Posts atualizados.'],
      'failed'    => ['error', 'Não foi possível atualizar os posts agora. A cópia anterior continua no ar.'],
      'flushed'   => ['success', 'Cache limpo. Os shortcodes serão atualizados em segundo plano nos próximos minutos.'],
   ];

   $key = sanitize_key(wp_unslash($_GET['polvor_msg'])); // phpcs:ignore WordPress.Security.NonceVerification
   if (isset($messages[$key])) {
      printf(
         '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
         esc_attr($messages[$key][0]),
         esc_html($messages[$key][1])
      );
   }
}
