<?php defined('ABSPATH') || exit;

add_shortcode('polvor-grid', 'displayExternalPostsGrid');

/**
 * [polvor-grid id="123"]
 */
function displayExternalPostsGrid($atts): string
{
   $a  = shortcode_atts(['id' => 0], $atts, 'polvor-grid');
   $id = absint($a['id']);
   $sc = new ExternalPostsShortcode($id);

   if (!$id || !$sc->isValid()) {
      return polvor_adminNotice('Shortcode não encontrado. Confira o ID em Posts Externos > Shortcodes.');
   }

   if (!$sc->get('domain')) {
      return polvor_adminNotice('Este shortcode ainda não tem um site configurado.');
   }

   $entry = PolvorFeed::getEntry($sc);
   $posts = PolvorFeed::hydrate($entry['posts']);

   if (!$posts && !empty($entry['error'])) {
      // Visitante não vê nada; quem administra vê o motivo.
      return polvor_adminNotice('Não foi possível carregar os posts: ' . $entry['error']);
   }

   polvor_enqueueAssetsFor($sc);

   return polvor_render($sc, $posts);
}

/**
 * Monta o HTML usando o template do tema (se houver) ou o do plugin.
 *
 * Ordem de busca:
 *   1. seu-tema/polvor/polvor-grid-{ID}.php
 *   2. seu-tema/polvor/polvor-grid.php
 *   3. plugin/app/view/public/polvor-grid.php
 */
function polvor_render(ExternalPostsShortcode $sc, array $posts): string
{
   $file = locate_template([
      'polvor/polvor-grid-' . (int) $sc->ID . '.php',
      'polvor/polvor-grid.php',
   ]);
   if (!$file) {
      $file = POLVOR_PATH . '/app/view/public/polvor-grid.php';
   }

   $file = apply_filters('polvor_template_file', $file, $sc);

   ob_start();
   (static function () use ($file, $sc, $posts) {
      require $file;
   })();
   return (string) ob_get_clean();
}

function polvor_adminNotice(string $message): string
{
   if (!current_user_can('edit_pages')) {
      return '';
   }
   return '<p class="polvor__notice" role="alert" style="padding:12px 16px;border-left:4px solid #d63638;background:#fcf0f1;color:#1d2327;font-size:14px"><strong>Posts Externos:</strong> ' . esc_html($message) . '</p>';
}
