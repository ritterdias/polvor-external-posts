<?php defined('ABSPATH') || exit;
/**
 * Template principal do shortcode.
 *
 * Para customizar, copie este arquivo para:
 *   seu-tema/polvor/polvor-grid.php        (todos os shortcodes)
 *   seu-tema/polvor/polvor-grid-{ID}.php   (um shortcode específico)
 *
 * Variáveis disponíveis:
 * @var ExternalPostsShortcode $sc     Configurações do shortcode.
 * @var object[]               $posts  Posts já normalizados e sanitizados.
 */

if (!isset($sc, $posts)) {
   return;
}

$theme      = PolvorTemplates::exists((string) $sc->get('theme')) ? (string) $sc->get('theme') : 'consigaz';
$tpl        = PolvorTemplates::get($theme);
$isMagazine = $tpl['layout'] === 'magazine';
$isSlider   = !$isMagazine && $sc->get('style') === 'slider';
$colLg      = max(1, min(6, (int) $sc->get('col_lg')));
$colSm      = max(1, min(6, (int) $sc->get('col_sm')));
$display    = $sc->display();
$linkAttrs  = polvor_link_attrs($sc);
$cardFile   = PolvorTemplates::cardFile($theme);
$show       = static function (string $field) use ($display): bool {
   return in_array($field, $display, true);
};

$classes = ['polvor__container', 'polvor__theme--' . $theme, 'polvor__layout-' . ($isMagazine ? 'magazine' : ($isSlider ? 'slider' : 'grid'))];
foreach (preg_split('/\s+/', (string) $sc->get('classes')) as $class) {
   if ($class !== '') {
      $classes[] = sanitize_html_class($class);
   }
}

$accent = sanitize_hex_color((string) $sc->get('accent'));
$vars   = $accent ? '--polvor-accent:' . $accent . ';' : '';
?>
<div class="<?= esc_attr(implode(' ', $classes)) ?>" id="polvor-<?= (int) $sc->ID ?>"<?= $vars ? ' style="' . esc_attr($vars) . '"' : '' ?>>
   <?php if (!$posts) : ?>
      <p class="polvor__empty">Nenhum post encontrado.</p>
   <?php else : ?>

      <?php if ($isSlider) : ?>
      <div class="polvor__slider-wrap">
      <?php endif; ?>

      <div class="polvor__row<?= $isSlider ? ' polvor__slider' : '' ?><?= $isMagazine ? ' polvor__layout--magazine' : '' ?>"
         <?php if ($isSlider) : ?>
            role="region" aria-roledescription="carrossel" aria-label="Posts" tabindex="0"
            data-autoplay="<?= $sc->isEnabled('autoplay') ? 6000 : 0 ?>"
         <?php endif; ?>>
         <?php foreach (array_values($posts) as $index => $post) : ?>
            <?php
            if ($isMagazine) {
               $colClass = $index === 0 ? 'polvor__col polvor__col--featured' : 'polvor__col';
               $colStyle = $index === 0 ? '--polvor-span:' . max(1, min(3, count($posts) - 1)) : '';
            } else {
               $colClass = 'polvor__col large-' . $colLg . ' small-' . $colSm;
               $colStyle = '';
            }
            ?>
            <div class="<?= esc_attr($colClass) ?>"<?= $colStyle ? ' style="' . esc_attr($colStyle) . '"' : '' ?>>
               <?php include $cardFile; ?>
            </div>
         <?php endforeach; ?>
      </div>

      <?php if ($isSlider) : ?>
      </div>
      <?php endif; ?>

   <?php endif; ?>
</div>
