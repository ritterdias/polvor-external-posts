<?php defined('ABSPATH') || exit;
/**
 * Template "Destaque": o primeiro post grande, os demais compactos.
 *
 * @var object                 $post
 * @var int                    $index
 * @var ExternalPostsShortcode $sc
 * @var callable               $show
 * @var string                 $linkAttrs
 */
$url      = esc_url($post->permalink);
$hasImage = $post->post_thumbnail && $show('post_thumbnail');
$hasCat   = $show('post_category') && !empty($post->post_category);
?>
<?php if ($index === 0) : ?>
   <article class="polvor-mag polvor-mag--featured<?= $hasImage ? '' : ' polvor-mag--no-image' ?>">
      <?php if ($hasImage) : ?>
         <div class="polvor-mag__media"><?= polvor_post_image($post, $sc, '', '(max-width: 48em) 100vw, 60vw') ?></div>
      <?php endif; ?>
      <div class="polvor-mag__body">
         <?php if ($hasCat) : ?><span class="polvor-mag__chip"><?= esc_html($post->post_category) ?></span><?php endif; ?>
         <h3 class="polvor-mag__title">
            <a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a>
         </h3>
         <?php if ($show('short_description')) : ?>
            <p class="polvor-mag__text"><?= esc_html(polvor_excerpt_short((string) $post->excerpt, max(120, (int) $sc->get('excerpt_length')))) ?></p>
         <?php elseif ($show('excerpt')) : ?>
            <div class="polvor-mag__text"><?= $post->excerpt // Sanitizado no download. ?></div>
         <?php endif; ?>
         <?php if ($show('post_date')) : ?><p class="polvor-mag__date"><?= polvor_post_date($post) ?></p><?php endif; ?>
      </div>
   </article>
<?php else : ?>
   <article class="polvor-mag">
      <?php if ($hasImage) : ?>
         <a class="polvor-mag__thumb" href="<?= $url ?>"<?= $linkAttrs ?> tabindex="-1" aria-hidden="true"><?= polvor_post_image($post, $sc, '', '120px') ?></a>
      <?php endif; ?>
      <div class="polvor-mag__info">
         <?php if ($hasCat || $show('post_date')) : ?>
            <p class="polvor-mag__meta">
               <?php if ($hasCat) : ?><span class="polvor-mag__cat"><?= esc_html($post->post_category) ?></span><?php endif; ?>
               <?php if ($show('post_date')) : ?><span><?= polvor_post_date($post) ?></span><?php endif; ?>
            </p>
         <?php endif; ?>
         <h3 class="polvor-mag__small-title"><a href="<?= $url ?>"<?= $linkAttrs ?>><?= wp_kses_post($post->post_title) ?></a></h3>
         <?php if ($show('short_description')) : ?>
            <p class="polvor-mag__excerpt"><?= esc_html(polvor_excerpt_short((string) $post->excerpt, (int) $sc->get('excerpt_length'))) ?></p>
         <?php endif; ?>
      </div>
   </article>
<?php endif; ?>
