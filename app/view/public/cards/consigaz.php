<?php defined('ABSPATH') || exit;
/**
 * Template "Consigaz". Mantém a marcação da versão 1.x para não quebrar CSS existente.
 *
 * @var object                 $post
 * @var ExternalPostsShortcode $sc
 * @var callable               $show
 * @var string                 $linkAttrs
 */
$url = esc_url($post->permalink);
?>
<div class="polvor__box" id="polvor-post-<?= (int) $post->ID ?>">
   <?php if ($post->post_thumbnail && $show('post_thumbnail')) : ?>
      <div class="polvor__box-image">
         <a href="<?= $url ?>"<?= $linkAttrs ?> tabindex="-1" aria-hidden="true"><?= polvor_post_image($post, $sc) ?></a>
      </div>
   <?php endif; ?>

   <div class="polvor__box-content">
      <?php if ($show('post_category') && !empty($post->post_category)) : ?>
         <p class="polvor__box-category"><?= esc_html($post->post_category) ?></p>
      <?php endif; ?>

      <?php if ($show('post_date')) : ?>
         <p class="polvor__box-date"><?= polvor_post_date($post) ?></p>
      <?php endif; ?>

      <?php if ($show('post_title')) : ?>
         <div class="polvor__box-title">
            <h4><a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a></h4>
         </div>
      <?php endif; ?>

      <?php if ($show('short_description')) : ?>
         <?php $short = polvor_excerpt_short((string) $post->excerpt, (int) $sc->get('excerpt_length')); ?>
         <?php if ($short) : ?>
            <p class="polvor__box-short-description"><?= esc_html($short) ?></p>
         <?php endif; ?>
      <?php endif; ?>

      <div class="polvor__box-description">
         <?php
         // Conteúdo e resumo já passaram por wp_kses_post() ao serem baixados.
         if ($show('post_content')) {
            echo $post->post_content; // phpcs:ignore WordPress.Security.EscapeOutput
         }
         if ($show('excerpt')) {
            echo $post->excerpt; // phpcs:ignore WordPress.Security.EscapeOutput
         }
         ?>
         <?php if ($show('button')) : ?>
            <a href="<?= $url ?>"<?= $linkAttrs ?> class="polvor__box-btn"><?= esc_html(polvor_button_label($sc, 'Leia agora')) ?></a>
         <?php endif; ?>
      </div>
   </div>
</div>
