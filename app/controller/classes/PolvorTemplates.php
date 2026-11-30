<?php defined('ABSPATH') || exit;

/**
 * Registro dos templates visuais (estilos de card).
 *
 * Para adicionar um template próprio, use o filtro "polvor_templates":
 *
 *   add_filter('polvor_templates', function ($templates) {
 *       $templates['meu-card'] = [
 *           'label'       => 'Meu card',
 *           'description' => 'Card da identidade do cliente.',
 *           'file'        => get_stylesheet_directory() . '/polvor/cards/meu-card.php',
 *           'css'         => get_stylesheet_directory_uri() . '/polvor/meu-card.css',
 *       ];
 *       return $templates;
 *   });
 */
class PolvorTemplates
{
   private static $cache = null;

   public static function all(): array
   {
      if (self::$cache !== null) {
         return self::$cache;
      }

      $templates = [
         'card' => [
            'label'       => 'Cartão',
            'description' => 'Card branco com sombra suave, imagem no topo e link "Ler mais". Combina com quase tudo.',
            'accent'      => '#2563eb',
         ],
         'overlay' => [
            'label'       => 'Overlay',
            'description' => 'Imagem ocupando o card inteiro, com título sobre um degradê escuro. Visual de revista.',
            'accent'      => '#e11d48',
         ],
         'minimal' => [
            'label'       => 'Minimalista',
            'description' => 'Foco no texto: linha de destaque, data em caixa alta e título grande.',
            'accent'      => '#111827',
         ],
         'list' => [
            'label'       => 'Lista',
            'description' => 'Miniatura à esquerda e texto à direita. Ótimo para barras laterais e rodapés.',
            'accent'      => '#0d9488',
         ],
         'magazine' => [
            'label'       => 'Destaque',
            'description' => 'O post mais recente em destaque, grande, e os demais em lista ao lado.',
            'accent'      => '#7c3aed',
            'layout'      => 'magazine',
         ],
         'consigaz' => [
            'label'       => 'Consigaz',
            'description' => 'Imagem arredondada, badge de categoria e botão em pílula.',
            'accent'      => '#203f8f',
         ],
         'artools' => [
            'label'       => 'Artools',
            'description' => 'Card escuro com imagem de fundo, título no topo e botão "Ler mais".',
            'accent'      => '#ffffff',
         ],
      ];

      $templates = apply_filters('polvor_templates', $templates);

      foreach ($templates as $key => $tpl) {
         $templates[$key] = wp_parse_args((array) $tpl, [
            'label'       => $key,
            'description' => '',
            'accent'      => '',
            'layout'      => 'grid',
            'file'        => '',
            'css'         => '',
         ]);
      }

      return self::$cache = $templates;
   }

   public static function exists(string $key): bool
   {
      return $key !== '' && isset(self::all()[$key]);
   }

   public static function get(string $key): array
   {
      $all = self::all();
      return $all[$key] ?? ($all['consigaz'] ?? reset($all));
   }

   /**
    * Arquivo PHP do card. Ordem: tema filho/tema > filtro > plugin.
    */
   public static function cardFile(string $key): string
   {
      $key = sanitize_key($key);

      $themeFile = locate_template('polvor/cards/' . $key . '.php');
      if ($themeFile) {
         return $themeFile;
      }

      $tpl = self::get($key);
      if ($tpl['file'] && is_readable($tpl['file'])) {
         return $tpl['file'];
      }

      $pluginFile = POLVOR_PATH . '/app/view/public/cards/' . $key . '.php';
      return is_readable($pluginFile) ? $pluginFile : POLVOR_PATH . '/app/view/public/cards/consigaz.php';
   }

   /**
    * URL do CSS do template.
    */
   public static function cssUrl(string $key): string
   {
      $tpl = self::get($key);
      if ($tpl['css']) {
         return $tpl['css'];
      }

      $file = POLVOR_PATH . '/app/assets/public/css/templates/' . sanitize_key($key) . '.css';
      return is_readable($file) ? polvor_asset_url('public/css/templates/' . sanitize_key($key) . '.css') : '';
   }
}
