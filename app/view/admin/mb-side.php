<?php defined('ABSPATH') || exit;
/**
 * Caixa lateral: shortcode pronto e estado do cache.
 *
 * @var WP_Post                $post
 * @var ExternalPostsShortcode $sc
 */
$saved = $post->post_status !== 'auto-draft';
?>
<div class="polvor-side">
   <?php if (!$saved) : ?>
      <p>Salve ou publique para gerar o shortcode.</p>
   <?php else : ?>
      <p class="polvor-side__label">Cole em qualquer página, post ou widget:</p>
      <div class="polvor-copy">
         <input type="text" readonly value="<?= esc_attr((string) $sc) ?>" aria-label="Shortcode">
         <button type="button" class="button polvor-copy__btn" data-copy="<?= esc_attr((string) $sc) ?>">Copiar</button>
      </div>

      <details class="polvor-side__php">
         <summary>Usar direto no tema (PHP)</summary>
         <code>&lt;?php echo do_shortcode('<?= esc_html((string) $sc) ?>'); ?&gt;</code>
      </details>

      <?php if ($sc->get('domain')) : ?>
         <?php $status = polvor_cacheStatus($sc); ?>
         <hr>
         <p class="polvor-side__label">Cache</p>
         <p><span class="polvor-badge <?= esc_attr($status['class']) ?>"><?= esc_html($status['label']) ?></span></p>
         <p class="description"><?= esc_html($status['detail']) ?></p>
         <p>
            <a class="button" href="<?= esc_url(wp_nonce_url(admin_url('admin-post.php?action=polvor_refresh&id=' . (int) $post->ID), 'polvor_refresh_' . (int) $post->ID)) ?>">
               Atualizar posts agora
            </a>
         </p>
      <?php endif; ?>
   <?php endif; ?>
</div>
