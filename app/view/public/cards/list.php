<?php defined('ABSPATH') || exit;
/**
 * Template "Lista": miniatura + texto lado a lado.
 *
 * @var object                 $post
 * @var ExternalPostsShortcode $sc
 * @var callable               $show
 * @var string                 $linkAttrs
 */
$url     = esc_url($post->permalink);
$hasCat  = $show('post_category') && !empty($post->post_category);
$hasDate = $show('post_date');
?>
<article class="polvor-list">
   <?php if ($post->post_thumbnail && $show('post_thumbnail')) : ?>
      <a class="polvor-list__media" href="<?= $url ?>"<?= $linkAttrs ?> tabindex="-1" aria-hidden="true"><?= polvor_post_image($post, $sc, '', '120px') ?></a>
   <?php endif; ?>

   <div class="polvor-list__body">
      <?php if ($hasCat || $hasDate) : ?>
         <p class="polvor-list__meta">
            <?php if ($hasCat) : ?><span class="polvor-list__cat"><?= esc_html($post->post_category) ?></span><?php endif; ?>
            <?php if ($hasDate) : ?><span><?= polvor_post_date($post) ?></span><?php endif; ?>
         </p>
      <?php endif; ?>

      <?php if ($show('post_title')) : ?>
         <h3 class="polvor-list__title"><a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a></h3>
      <?php endif; ?>

      <?php if ($show('short_description')) : ?>
         <p class="polvor-list__text"><?= esc_html(polvor_excerpt_short((string) $post->excerpt, (int) $sc->get('excerpt_length'))) ?></p>
      <?php endif; ?>

      <?php if ($show('excerpt')) : ?>
         <div class="polvor-list__text"><?= $post->excerpt // Sanitizado no download. ?></div>
      <?php endif; ?>

      <?php if ($show('post_content')) : ?>
         <div class="polvor-list__content"><?= $post->post_content // Sanitizado no download. ?></div>
      <?php endif; ?>

      <?php if ($show('button')) : ?>
         <a class="polvor-list__more" href="<?= $url ?>"<?= $linkAttrs ?>><?= esc_html(polvor_button_label($sc)) ?> <span aria-hidden="true">→</span></a>
      <?php endif; ?>
   </div>
</article>
