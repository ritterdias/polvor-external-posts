<?php defined('ABSPATH') || exit;
/**
 * Template "Overlay": o card inteiro é clicável.
 *
 * @var object                 $post
 * @var ExternalPostsShortcode $sc
 * @var callable               $show
 * @var string                 $linkAttrs
 */
$url      = esc_url($post->permalink);
$hasImage = $post->post_thumbnail && $show('post_thumbnail');
?>
<article class="polvor-overlay<?= $hasImage ? '' : ' polvor-overlay--no-image' ?>">
   <?php if ($hasImage) : ?>
      <div class="polvor-overlay__media"><?= polvor_post_image($post, $sc) ?></div>
   <?php endif; ?>

   <div class="polvor-overlay__body">
      <?php if ($show('post_category') && !empty($post->post_category)) : ?>
         <span class="polvor-overlay__cat"><?= esc_html($post->post_category) ?></span>
      <?php endif; ?>

      <h3 class="polvor-overlay__title">
         <a href="<?= $url ?>"<?= $linkAttrs ?>><?= $show('post_title') ? wp_kses_post($post->post_title) : '<span class="polvor__sr">' . wp_kses_post($post->post_title) . '</span>' ?></a>
      </h3>

      <?php if ($show('short_description')) : ?>
         <p class="polvor-overlay__text"><?= esc_html(polvor_excerpt_short((string) $post->excerpt, (int) $sc->get('excerpt_length'))) ?></p>
      <?php elseif ($show('excerpt')) : ?>
         <div class="polvor-overlay__text"><?= $post->excerpt // Sanitizado no download. ?></div>
      <?php endif; ?>

      <?php if ($show('post_date') || $show('button')) : ?>
         <p class="polvor-overlay__foot">
            <?php if ($show('post_date')) : ?><span><?= polvor_post_date($post) ?></span><?php endif; ?>
            <?php if ($show('button')) : ?><span class="polvor-overlay__more" aria-hidden="true"><?= esc_html(polvor_button_label($sc)) ?> →</span><?php endif; ?>
         </p>
      <?php endif; ?>
   </div>
</article>
