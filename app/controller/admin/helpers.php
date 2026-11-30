<?php defined('ABSPATH') || exit;

function polvor_isPluginScreen(): bool
{
   $screen = function_exists('get_current_screen') ? get_current_screen() : null;
   if (!$screen) {
      return false;
   }
   return $screen->post_type === ExternalPostsShortcode::POST_TYPE
      || strpos((string) $screen->id, 'polvor-external-posts') !== false;
}

function polvor_displayExternalPostsAdminView(): void
{
   if (!current_user_can('edit_pages')) {
      wp_die('Você não tem permissão para acessar esta página.');
   }
   require POLVOR_PATH . '/app/view/admin/dashboard.php';
}

function displayShortcodeConfigMetaBox(WP_Post $post): void
{
   $sc = new ExternalPostsShortcode((int) $post->ID);
   require POLVOR_PATH . '/app/view/admin/mb-shortcode.php';
}

function polvor_displayShortcodeSideMetaBox(WP_Post $post): void
{
   $sc = new ExternalPostsShortcode((int) $post->ID);
   require POLVOR_PATH . '/app/view/admin/mb-side.php';
}

/**
 * "há 5 minutos" a partir de um timestamp.
 */
function polvor_timeAgo(int $time): string
{
   if ($time <= 0) {
      return 'nunca';
   }
   $diff = time() - $time;
   if ($diff < 60) {
      return 'agora há pouco';
   }
   return 'há ' . human_time_diff($time, time());
}

/**
 * Resumo do estado do cache para mostrar no admin.
 *
 * @return array{label:string, class:string, detail:string}
 */
function polvor_cacheStatus(ExternalPostsShortcode $sc): array
{
   $entry = PolvorFeed::peek($sc);

   if (!$entry) {
      return ['label' => 'Sem cache', 'class' => 'is-empty', 'detail' => 'Os posts serão buscados na próxima exibição.'];
   }

   if (!empty($entry['error']) && empty($entry['posts'])) {
      return ['label' => 'Erro', 'class' => 'is-error', 'detail' => (string) $entry['error']];
   }

   $count  = count($entry['posts']);
   $detail = sprintf('%d post%s · atualizado %s', $count, $count === 1 ? '' : 's', polvor_timeAgo((int) $entry['fetched_at']));

   if (!empty($entry['error'])) {
      return ['label' => 'Usando cópia', 'class' => 'is-warning', 'detail' => $detail . ' · última tentativa falhou: ' . $entry['error']];
   }

   if (time() >= (int) $entry['next_refresh']) {
      return ['label' => 'Atualizando', 'class' => 'is-stale', 'detail' => $detail];
   }

   return ['label' => 'Em dia', 'class' => 'is-ok', 'detail' => $detail];
}
