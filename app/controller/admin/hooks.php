<?php defined('ABSPATH') || exit;

add_action('save_post_' . ExternalPostsShortcode::POST_TYPE, 'polvor_saveShortcodeAtts', 10, 2);
function polvor_saveShortcodeAtts(int $postId, WP_Post $post): void
{
   if (
      !isset($_POST['_polvor'], $_POST['_polvor_nonce'])
      || !is_array($_POST['_polvor'])
      || !wp_verify_nonce(sanitize_key(wp_unslash($_POST['_polvor_nonce'])), 'polvor_save_' . $postId)
      || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
      || wp_is_post_revision($postId)
      || !current_user_can('edit_post', $postId)
   ) {
      return;
   }

   $sc       = new ExternalPostsShortcode($postId);
   $settings = ExternalPostsShortcode::sanitize($_POST['_polvor']); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitizado em sanitize()

   $sc->save($settings);

   // Configuração nova = cache novo. Já agenda a busca para o primeiro
   // visitante não ter que esperar.
   PolvorFeed::clear($postId);
   if ($settings['domain'] && $post->post_status !== 'trash') {
      PolvorFeed::scheduleRefresh($postId);
   }
}

add_action('before_delete_post', 'polvor_deleteShortcodeCache');
function polvor_deleteShortcodeCache(int $postId): void
{
   if (get_post_type($postId) === ExternalPostsShortcode::POST_TYPE) {
      PolvorFeed::clear($postId);
      wp_clear_scheduled_hook(PolvorFeed::CRON_HOOK, [$postId]);
   }
}

/**
 * "Atualizar posts agora" (listagem e caixa lateral).
 */
add_action('admin_post_polvor_refresh', 'polvor_handleRefresh');
function polvor_handleRefresh(): void
{
   $id = isset($_GET['id']) ? absint($_GET['id']) : 0;

   check_admin_referer('polvor_refresh_' . $id);
   if (!$id || !current_user_can('edit_post', $id)) {
      wp_die('Você não tem permissão para isso.', 403);
   }

   $sc = new ExternalPostsShortcode($id);
   if (!$sc->isValid()) {
      wp_die('Shortcode não encontrado.', 404);
   }

   $entry = PolvorFeed::fetchAndStore($sc, 15);
   $msg   = empty($entry['error']) ? 'refreshed' : 'failed';

   wp_safe_redirect(add_query_arg('polvor_msg', $msg, wp_get_referer() ?: admin_url('edit.php?post_type=' . ExternalPostsShortcode::POST_TYPE)));
   exit;
}

/**
 * "Limpar todo o cache" (painel).
 */
add_action('admin_post_polvor_flush', 'polvor_handleFlush');
function polvor_handleFlush(): void
{
   check_admin_referer('polvor_flush');
   if (!current_user_can('manage_options')) {
      wp_die('Você não tem permissão para isso.', 403);
   }

   PolvorFeed::flushAll();

   wp_safe_redirect(add_query_arg('polvor_msg', 'flushed', admin_url('admin.php?page=polvor-external-posts')));
   exit;
}
