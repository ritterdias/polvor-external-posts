<?php defined('ABSPATH') || exit;

/**
 * Configuração de um shortcode (post do tipo polvor_shortcode).
 *
 * Os valores ficam em post meta com o prefixo "polvor-". É possível passar
 * $overrides para trabalhar com valores ainda não salvos (pré-visualização).
 */
class ExternalPostsShortcode
{
   public const POST_TYPE = 'polvor_shortcode';

   public const PERIODS = [
      900   => '15 minutos',
      1800  => '30 minutos',
      3600  => '1 hora',
      10800 => '3 horas',
      21600 => '6 horas',
      43200 => '12 horas',
      86400 => '24 horas',
   ];

   public const DISPLAY = [
      'post_thumbnail'    => 'Imagem destacada',
      'post_category'     => 'Categoria',
      'post_date'         => 'Data de publicação',
      'post_title'        => 'Título',
      'short_description' => 'Resumo curto (texto puro)',
      'excerpt'           => 'Resumo do post (HTML)',
      'post_content'      => 'Conteúdo completo',
      'button'            => 'Botão "Ler mais"',
   ];

   public const DEFAULTS = [
      'domain'         => '',
      'type'           => 'posts',
      'updatePeriod'   => 3600,
      'search'         => '',
      'categories'     => '',
      'per_page'       => 6,
      'style'          => 'grid',
      'theme'          => 'consigaz',
      'col_lg'         => 3,
      'col_sm'         => 1,
      'classes'        => '',
      'display'        => [],
      'accent'         => '',
      'excerpt_length' => 50,
      'new_tab'        => 'yes',
      'autoplay'       => 'yes',
      'button_label'   => '',
   ];

   public $ID;

   private $overrides;

   public function __construct(int $id, array $overrides = [])
   {
      $this->ID        = $id;
      $this->overrides = $overrides;
   }

   /**
    * Valor bruto salvo (ou null). Mantido por compatibilidade com templates
    * customizados em temas, que usam $sc->__get('...').
    */
   public function __get(string $prop)
   {
      if (array_key_exists($prop, $this->overrides)) {
         return $this->overrides[$prop];
      }

      if ($this->ID <= 0) {
         return null;
      }

      $meta = get_post_meta($this->ID, 'polvor-' . $prop, true);
      return ($meta !== '' && $meta !== null && $meta !== false) ? $meta : null;
   }

   public function __set(string $prop, $value)
   {
      update_post_meta($this->ID, 'polvor-' . $prop, $value);
   }

   public function __isset(string $prop): bool
   {
      return $this->__get($prop) !== null;
   }

   /**
    * Valor com fallback para o padrão.
    */
   public function get(string $prop)
   {
      $value = $this->__get($prop);
      if ($value === null && array_key_exists($prop, self::DEFAULTS)) {
         return self::DEFAULTS[$prop];
      }
      return $value;
   }

   public function display(): array
   {
      $display = $this->__get('display');
      return is_array($display) ? array_values(array_filter($display, 'is_string')) : [];
   }

   public function shows(string $field): bool
   {
      return in_array($field, $this->display(), true);
   }

   public function isEnabled(string $prop): bool
   {
      return $this->get($prop) === 'yes';
   }

   public function isValid(): bool
   {
      if ($this->ID <= 0) {
         return false;
      }
      $post = get_post($this->ID);
      return $post && $post->post_type === self::POST_TYPE && $post->post_status !== 'trash';
   }

   /**
    * Todas as configurações, já com valores padrão.
    */
   public function all(): array
   {
      $data = [];
      foreach (array_keys(self::DEFAULTS) as $key) {
         $data[$key] = $key === 'display' ? $this->display() : $this->get($key);
      }
      return $data;
   }

   public function save(array $settings): void
   {
      foreach ($settings as $key => $value) {
         if (array_key_exists($key, self::DEFAULTS)) {
            $this->__set($key, $value);
         }
      }
   }

   /**
    * Limpa e valida dados vindos do formulário do admin.
    */
   public static function sanitize(array $raw): array
   {
      $raw = wp_unslash($raw);
      $str = static function ($key) use ($raw): string {
         return isset($raw[$key]) && is_scalar($raw[$key]) ? trim((string) $raw[$key]) : '';
      };
      $int = static function ($key, int $min, int $max, int $default) use ($str): int {
         $v = $str($key);
         if ($v === '' || !is_numeric($v)) {
            return $default;
         }
         return max($min, min($max, (int) $v));
      };

      $domain = ExternalPostsApi::normalizeDomain($str('domain'));

      $period = (int) $str('updatePeriod');
      if (!isset(self::PERIODS[$period])) {
         $period = self::DEFAULTS['updatePeriod'];
      }

      $theme = sanitize_key($str('theme'));
      if (!PolvorTemplates::exists($theme)) {
         $theme = self::DEFAULTS['theme'];
      }

      $classes = array_filter(array_map('sanitize_html_class', preg_split('/\s+/', $str('extra_classes') ?: $str('classes'))));

      $categories = preg_replace('/[^\p{L}\p{N}_\-,]/u', '', $str('categories'));
      $categories = implode(',', array_filter(array_map('trim', explode(',', (string) $categories))));

      $display = [];
      if (isset($raw['display']) && is_array($raw['display'])) {
         // Aceita tanto [campo => on] quanto [campo, campo].
         $keys    = array_map('strval', array_merge(array_keys($raw['display']), array_values($raw['display'])));
         $display = array_values(array_intersect(array_keys(self::DISPLAY), $keys));
      }

      $accent = sanitize_hex_color($str('accent'));

      return [
         'domain'         => $domain,
         'type'           => preg_replace('/[^A-Za-z0-9_\-]/', '', $str('type')) ?: 'posts',
         'updatePeriod'   => $period,
         'search'         => sanitize_text_field($str('search')),
         'categories'     => $categories,
         'per_page'       => $int('per_page', 1, 100, self::DEFAULTS['per_page']),
         'style'          => $str('style') === 'slider' ? 'slider' : 'grid',
         'theme'          => $theme,
         'col_lg'         => $int('col_lg', 1, 6, self::DEFAULTS['col_lg']),
         'col_sm'         => $int('col_sm', 1, 6, self::DEFAULTS['col_sm']),
         'classes'        => implode(' ', $classes),
         'display'        => $display,
         'accent'         => $accent ? $accent : '',
         'excerpt_length' => $int('excerpt_length', 10, 500, self::DEFAULTS['excerpt_length']),
         'new_tab'        => $str('new_tab') === 'yes' ? 'yes' : 'no',
         'autoplay'       => $str('autoplay') === 'yes' ? 'yes' : 'no',
         'button_label'   => sanitize_text_field($str('button_label')),
      ];
   }

   public function __toString()
   {
      return '[polvor-grid id="' . (int) $this->ID . '"]';
   }
}
