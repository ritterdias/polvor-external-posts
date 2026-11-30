<?php defined('ABSPATH') || exit;

/**
 * Funções usadas pelos templates. Todas podem ser usadas em templates de tema.
 */

/**
 * URL de um arquivo em app/assets. Usa a versão .min quando existir
 * (a não ser que SCRIPT_DEBUG esteja ligado).
 */
function polvor_asset_url(string $path): string
{
   if (!(defined('SCRIPT_DEBUG') && SCRIPT_DEBUG)) {
      $min = preg_replace('/\.(css|js)$/', '.min.$1', $path);
      if ($min !== $path && is_readable(POLVOR_PATH . '/app/assets/' . $min)) {
         $path = $min;
      }
   }
   return POLVOR_URL . 'app/assets/' . $path;
}

function polvor_asset_version(): string
{
   static $ver = null;
   if ($ver === null) {
      // Em debug, a data do arquivo mais recente evita cache velho do navegador.
      $ver = POLVOR_VERSION;
      if (defined('WP_DEBUG') && WP_DEBUG) {
         $ver .= '.' . (int) @filemtime(POLVOR_PATH . '/app/assets/public/css/polvor.css');
      }
   }
   return $ver;
}

/**
 * Texto puro, sem HTML, cortado em $length caracteres.
 */
function polvor_excerpt_short(string $html, int $length = 50): string
{
   $text = html_entity_decode(trim(wp_strip_all_tags($html)), ENT_QUOTES, 'UTF-8');
   $text = preg_replace('/\s+/u', ' ', $text);
   if ($text === '' || $text === null) {
      return '';
   }
   if (function_exists('mb_strimwidth')) {
      return mb_strimwidth($text, 0, $length, '…', 'UTF-8');
   }
   return strlen($text) > $length ? substr($text, 0, $length) . '…' : $text;
}

/**
 * Atributos de link (nova aba ou não).
 */
function polvor_link_attrs(ExternalPostsShortcode $sc): string
{
   return $sc->isEnabled('new_tab') ? ' target="_blank" rel="noopener"' : '';
}

/**
 * Data do post formatada pelo padrão do site.
 */
function polvor_post_date($post, string $format = ''): string
{
   $time = !empty($post->post_date) ? strtotime((string) $post->post_date) : false;
   if (!$time) {
      return '';
   }
   $format = $format ?: (string) get_option('date_format', 'd/m/Y');
   return sprintf(
      '<time datetime="%s">%s</time>',
      esc_attr(gmdate('Y-m-d\TH:i', $time)),
      esc_html(date_i18n($format, $time))
   );
}

/**
 * Texto do botão "Ler mais".
 */
function polvor_button_label(ExternalPostsShortcode $sc, string $default = 'Ler mais'): string
{
   $label = (string) $sc->get('button_label');
   return $label !== '' ? $label : $default;
}

/**
 * <img> responsivo com srcset, sizes, width/height e lazy loading.
 */
function polvor_post_image($post, ExternalPostsShortcode $sc, string $class = '', string $sizes = ''): string
{
   $img = $post->post_thumbnail ?? null;
   if (!$img || empty($img->url)) {
      return '';
   }

   if ($sizes === '') {
      $lg    = max(1, (int) $sc->get('col_lg'));
      $sm    = max(1, (int) $sc->get('col_sm'));
      $sizes = sprintf('(max-width: 48em) %dvw, %dvw', ceil(100 / $sm), ceil(100 / $lg));
   }

   $alt   = !empty($img->alt_text) ? $img->alt_text : (!empty($img->title) ? $img->title : wp_strip_all_tags((string) $post->post_title));
   $attrs = [
      'src'      => esc_url($img->url),
      'alt'      => esc_attr(html_entity_decode((string) $alt, ENT_QUOTES, 'UTF-8')),
      'class'    => esc_attr($class),
      'loading'  => 'lazy',
      'decoding' => 'async',
   ];

   if (!empty($img->width) && !empty($img->height)) {
      $attrs['width']  = (int) $img->width;
      $attrs['height'] = (int) $img->height;
   }

   if (!empty($img->srcset)) {
      // Cada URL do srcset é validada de novo antes de imprimir.
      $parts = [];
      foreach (explode(',', (string) $img->srcset) as $candidate) {
         $bits = preg_split('/\s+/', trim($candidate));
         if (count($bits) === 2 && preg_match('/^\d+w$/', $bits[1])) {
            $parts[] = esc_url($bits[0]) . ' ' . $bits[1];
         }
      }
      if ($parts) {
         $attrs['srcset'] = esc_attr(implode(', ', $parts));
         $attrs['sizes']  = esc_attr($sizes);
      }
   }

   $attrs = apply_filters('polvor_image_attributes', $attrs, $post, $sc);

   $html = '<img';
   foreach ($attrs as $name => $value) {
      if ($value !== '' && $value !== null) {
         $html .= ' ' . sanitize_key($name) . '="' . $value . '"';
      }
   }
   return $html . '>';
}
