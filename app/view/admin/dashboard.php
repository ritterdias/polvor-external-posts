<?php defined('ABSPATH') || exit;

$counts     = wp_count_posts(ExternalPostsShortcode::POST_TYPE);
$total      = (int) ($counts->publish ?? 0) + (int) ($counts->draft ?? 0) + (int) ($counts->private ?? 0);
$cacheRows  = PolvorFeed::countRows();
$listUrl    = admin_url('edit.php?post_type=' . ExternalPostsShortcode::POST_TYPE);
$newUrl     = admin_url('post-new.php?post_type=' . ExternalPostsShortcode::POST_TYPE);
$cronOff    = defined('DISABLE_WP_CRON') && DISABLE_WP_CRON;
?>
<div class="wrap polvor-dash">
   <header class="polvor-hero">
      <div>
         <h1>Posts Externos</h1>
         <p>Mostre posts de outros sites WordPress no seu, com a cara do seu site e sem pesar o carregamento.</p>
      </div>
      <a href="<?= esc_url($newUrl) ?>" class="button button-primary button-hero">Criar shortcode</a>
   </header>

   <div class="polvor-cards">
      <div class="polvor-stat">
         <span class="dashicons dashicons-shortcode"></span>
         <strong><?= (int) $total ?></strong>
         <span><?= $total === 1 ? 'shortcode criado' : 'shortcodes criados' ?></span>
         <a href="<?= esc_url($listUrl) ?>">Ver todos →</a>
      </div>

      <div class="polvor-stat">
         <span class="dashicons dashicons-database"></span>
         <strong><?= (int) $cacheRows ?></strong>
         <span>listas de posts em cache</span>
         <?php if (current_user_can('manage_options')) : ?>
            <form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>" onsubmit="return confirm('Apagar o cache de todos os shortcodes? Eles serão atualizados em segundo plano.');">
               <input type="hidden" name="action" value="polvor_flush">
               <?php wp_nonce_field('polvor_flush') ?>
               <button type="submit" class="button-link">Limpar todo o cache</button>
            </form>
         <?php endif; ?>
      </div>

      <div class="polvor-stat">
         <span class="dashicons dashicons-clock"></span>
         <strong><?= $cronOff ? 'Cron do sistema' : 'WP-Cron' ?></strong>
         <span>
            <?= $cronOff
               ? 'O WP-Cron interno está desligado. Garanta que o cron do servidor chama o wp-cron.php, senão o cache não se renova.'
               : 'Atualizações rodam em segundo plano, sem atrasar as páginas.' ?>
         </span>
      </div>
   </div>

   <div class="polvor-columns">
      <section class="polvor-panel">
         <h2>Como funciona</h2>
         <ol class="polvor-steps">
            <li><strong>Crie um shortcode</strong> e informe o endereço do site de onde vêm os posts.</li>
            <li><strong>Escolha o que mostrar</strong>: quantidade, categorias, imagem, data, resumo…</li>
            <li><strong>Escolha um template</strong> e confira na pré-visualização.</li>
            <li><strong>Copie o shortcode</strong> (algo como <code>[polvor-grid id="12"]</code>) e cole na página.</li>
         </ol>
         <p class="description">
            O plugin lê a API REST pública do outro site. Antes de republicar conteúdo de terceiros, peça autorização ao dono do site.
         </p>
      </section>

      <section class="polvor-panel">
         <h2>Sobre o cache</h2>
         <p>Os posts ficam guardados no seu banco de dados. O visitante sempre recebe a cópia guardada, então a página não espera o outro site responder.</p>
         <p>Quando o tempo de atualização vence, a busca acontece em segundo plano. Se o outro site estiver fora do ar, a última cópia continua aparecendo.</p>
         <p>Para forçar na hora, use <em>Atualizar posts agora</em> na lista de shortcodes.</p>
      </section>
   </div>

   <section class="polvor-panel">
      <h2>Templates disponíveis</h2>
      <div class="polvor-templates polvor-templates--static">
         <?php foreach (PolvorTemplates::all() as $key => $tpl) : ?>
            <div class="polvor-tpl">
               <span class="polvor-tpl__card">
                  <span class="polvor-thumb polvor-thumb--<?= esc_attr(sanitize_html_class($key)) ?>" aria-hidden="true"><i></i><i></i><i></i><b></b><b></b><b></b></span>
                  <strong><?= esc_html($tpl['label']) ?></strong>
                  <small><?= esc_html($tpl['description']) ?></small>
               </span>
            </div>
         <?php endforeach; ?>
      </div>
   </section>

   <section class="polvor-panel">
      <h2>Personalizando no seu tema</h2>
      <p>Dá para trocar o HTML de qualquer template sem mexer no plugin. Crie uma pasta <code>polvor</code> no tema (de preferência no tema filho):</p>
      <table class="widefat striped polvor-table">
         <thead><tr><th>Arquivo no tema</th><th>O que substitui</th></tr></thead>
         <tbody>
            <tr><td><code>polvor/cards/card.php</code></td><td>Só o card de um template (troque <code>card</code> pelo nome: overlay, minimal, list, magazine, consigaz, artools).</td></tr>
            <tr><td><code>polvor/polvor-grid-12.php</code></td><td>Toda a listagem do shortcode de ID 12.</td></tr>
            <tr><td><code>polvor/polvor-grid.php</code></td><td>Toda a listagem de todos os shortcodes.</td></tr>
         </tbody>
      </table>
      <p>Use os arquivos em <code>wp-content/plugins/<?= esc_html(basename(POLVOR_PATH)) ?>/app/view/public/</code> como ponto de partida. O README do plugin explica as variáveis e os filtros disponíveis.</p>
   </section>
</div>
