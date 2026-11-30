<?php defined('ABSPATH') || exit;
/**
 * Template "Artools". Mantém a marcação da versão 1.x.
 *
 * @var object                 $post
 * @var ExternalPostsShortcode $sc
 * @var callable               $show
 * @var string                 $linkAttrs
 */
$url = esc_url($post->permalink);
?>
<div class="polvor__box polvor__box--artools" id="polvor-post-<?= (int) $post->ID ?>">
   <?php if ($post->post_thumbnail && $show('post_thumbnail')) : ?>
      <?= polvor_post_image($post, $sc, 'polvor__artools-img') ?>
   <?php endif; ?>

   <?php if ($show('post_title')) : ?>
      <div class="polvor__artools-content">
         <h4 class="polvor__artools-title">
            <a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a>
         </h4>
         <?php if ($show('post_date')) : ?>
            <p class="polvor__artools-date"><?= polvor_post_date($post) ?></p>
         <?php endif; ?>
      </div>
   <?php endif; ?>

   <div class="polvor__artools-footer">
      <a href="<?= $url ?>"<?= $linkAttrs ?> class="polvor__artools-btn"><?= esc_html(polvor_button_label($sc, 'Ler mais')) ?></a>
   </div>
</div>
