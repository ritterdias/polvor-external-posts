<?php defined('ABSPATH') || exit;
/**
 * Template "Minimalista".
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
<article class="polvor-minimal">
   <?php if ($post->post_thumbnail && $show('post_thumbnail')) : ?>
      <a class="polvor-minimal__media" href="<?= $url ?>"<?= $linkAttrs ?> tabindex="-1" aria-hidden="true"><?= polvor_post_image($post, $sc) ?></a>
   <?php endif; ?>

   <?php if ($hasCat || $hasDate) : ?>
      <p class="polvor-minimal__meta">
         <?php if ($hasDate) : ?><span><?= polvor_post_date($post) ?></span><?php endif; ?>
         <?php if ($hasCat) : ?><span class="polvor-minimal__cat"><?= esc_html($post->post_category) ?></span><?php endif; ?>
      </p>
   <?php endif; ?>

   <?php if ($show('post_title')) : ?>
      <h3 class="polvor-minimal__title"><a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a></h3>
   <?php endif; ?>

   <?php if ($show('short_description')) : ?>
      <p class="polvor-minimal__text"><?= esc_html(polvor_excerpt_short((string) $post->excerpt, (int) $sc->get('excerpt_length'))) ?></p>
   <?php endif; ?>

   <?php if ($show('excerpt')) : ?>
      <div class="polvor-minimal__text"><?= $post->excerpt // Sanitizado no download. ?></div>
   <?php endif; ?>

   <?php if ($show('post_content')) : ?>
      <div class="polvor-minimal__content"><?= $post->post_content // Sanitizado no download. ?></div>
   <?php endif; ?>

   <?php if ($show('button')) : ?>
      <a class="polvor-minimal__more" href="<?= $url ?>"<?= $linkAttrs ?>><?= esc_html(polvor_button_label($sc)) ?></a>
   <?php endif; ?>
</article>
