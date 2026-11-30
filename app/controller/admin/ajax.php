<?php defined('ABSPATH') || exit;

/**
 * Checagem comum: nonce + permissão.
 */
function polvor_ajaxGuard(): void
{
   if (!check_ajax_referer('polvor_admin', 'nonce', false)) {
      wp_send_json_error(['message' => 'Sessão expirada. Recarregue a página e tente de novo.'], 403);
   }
   if (!current_user_can('edit_pages')) {
      wp_send_json_error(['message' => 'Você não tem permissão para isso.'], 403);
   }
}

/**
 * Testa o site e devolve os tipos de post disponíveis.
 */
add_action('wp_ajax_polvor_test_connection', 'polvor_ajaxTestConnection');
function polvor_ajaxTestConnection(): void
{
   polvor_ajaxGuard();

   $domain = ExternalPostsApi::normalizeDomain(isset($_POST['domain']) ? sanitize_text_field(wp_unslash($_POST['domain'])) : '');
   if ($domain === '') {
      wp_send_json_error(['message' => 'Digite um endereço válido, como https://exemplo.com.br']);
   }

   delete_transient('polvor_types_' . md5($domain));
   $types = ExternalPostsApi::getPostTypes($domain);

   if (!$types) {
      wp_send_json_error([
         'message' => 'Não consegui conversar com esse site. Confira se o endereço está certo, se ele é feito em WordPress e se a API REST (/wp-json/) está liberada.',
      ]);
   }

   wp_send_json_success([
      'domain' => $domain,
      'host'   => ExternalPostsApi::host($domain),
      'types'  => $types,
   ]);
}

/**
 * Lista as categorias do site externo para o seletor.
 */
add_action('wp_ajax_polvor_categories', 'polvor_ajaxCategories');
function polvor_ajaxCategories(): void
{
   polvor_ajaxGuard();

   $domain = ExternalPostsApi::normalizeDomain(isset($_POST['domain']) ? sanitize_text_field(wp_unslash($_POST['domain'])) : '');
   $cats   = ExternalPostsApi::getCategories($domain);

   if (is_wp_error($cats)) {
      wp_send_json_error(['message' => 'Não foi possível carregar as categorias: ' . $cats->get_error_message()]);
   }

   wp_send_json_success(['categories' => $cats]);
}

/**
 * Pré-visualização com os valores do formulário (mesmo sem salvar).
 * Devolve um documento HTML completo, exibido num iframe isolado (sandbox).
 */
add_action('wp_ajax_polvor_preview', 'polvor_ajaxPreview');
function polvor_ajaxPreview(): void
{
   polvor_ajaxGuard();

   $raw = isset($_POST['_polvor']) && is_array($_POST['_polvor']) ? $_POST['_polvor'] : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitizado abaixo
   $id  = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

   if ($id && !current_user_can('edit_post', $id)) {
      wp_send_json_error(['message' => 'Você não tem permissão para isso.'], 403);
   }

   $settings = ExternalPostsShortcode::sanitize($raw);
   if (!$settings['domain']) {
      wp_send_json_error(['message' => 'Informe o site primeiro.']);
   }

   $sc = new ExternalPostsShortcode($id, $settings);

   // Um cache curto evita bater no site externo a cada clique.
   $previewKey = 'polvor_preview_' . md5(wp_json_encode([
      $settings['domain'], $settings['type'], $settings['per_page'], $settings['search'], $settings['categories'],
   ]));
   $posts = get_transient($previewKey);

   if (!is_array($posts)) {
      $api   = new ExternalPostsApi($settings['domain'], $settings['type']);
      $posts = $api->fetchPosts($settings['per_page'], $settings['search'], $settings['categories'], 12);
      if (is_wp_error($posts)) {
         wp_send_json_error(['message' => 'Não foi possível buscar os posts: ' . $posts->get_error_message()]);
      }
      set_transient($previewKey, $posts, 10 * MINUTE_IN_SECONDS);
   }

   $body = polvor_render($sc, PolvorFeed::hydrate($posts));
   $ver  = polvor_asset_version();
   $css  = [polvor_asset_url('public/css/polvor.css')];
   $tpl  = PolvorTemplates::cssUrl((string) $settings['theme']);
   if ($tpl) {
      $css[] = $tpl;
   }

   ob_start();
   ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php foreach ($css as $href) : ?>
<link rel="stylesheet" href="<?= esc_url(add_query_arg('ver', $ver, $href)) ?>">
<?php endforeach; ?>
<style>
   html { background: #fff; }
   body { margin: 0; padding: 28px 32px 36px; font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1f2937; }
   @media (max-width: 600px) { body { padding: 18px 16px 24px; } }
</style>
</head>
<body>
<?= $body // phpcs:ignore WordPress.Security.EscapeOutput -- HTML do template, já escapado ?>
<script src="<?= esc_url(add_query_arg('ver', $ver, polvor_asset_url('public/js/slider.js'))) ?>"></script>
<script>
(function () {
   function send() { parent.postMessage({ polvorPreviewHeight: Math.ceil(document.body.getBoundingClientRect().height) }, '*'); }
   window.addEventListener('load', send);
   if ('ResizeObserver' in window) { new ResizeObserver(send).observe(document.body); }
   document.addEventListener('click', function (e) {
      var a = e.target.closest('a');
      if (a) { e.preventDefault(); window.open(a.href, '_blank', 'noopener'); }
   });
})();
</script>
</body>
</html>
   <?php
   wp_send_json_success([
      'html'  => (string) ob_get_clean(),
      'count' => count($posts),
   ]);
}
