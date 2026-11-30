<?php defined('ABSPATH') || exit;

/**
 * Comunicação com a API REST do site externo.
 *
 * Todas as requisições usam wp_safe_remote_get(), que bloqueia endereços
 * internos (localhost, rede privada) e evita que o plugin seja usado para
 * sondar a rede do servidor.
 */
class ExternalPostsApi
{
   /** Tipos de post internos do WordPress que não fazem sentido listar. */
   private const IGNORED_TYPES = [
      'attachment', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part',
      'wp_navigation', 'wp_global_styles', 'wp_font_family', 'wp_font_face',
   ];

   private const MAX_RESPONSE_BYTES = 8 * MB_IN_BYTES;

   private $domain;
   private $type;
   private $categoryNames = [];

   /**
    * @param string|null $domain
    * @param string|null $type
    * @param mixed       $updatePeriod Ignorado, mantido por compatibilidade.
    * @param mixed       $ID           Ignorado, mantido por compatibilidade.
    */
   public function __construct($domain, $type = 'posts', $updatePeriod = null, $ID = null)
   {
      $this->domain = self::normalizeDomain((string) $domain);
      $this->type   = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $type) ?: 'posts';
   }

   /**
    * Retorna a URL base com barra no final, ou '' se for inválida.
    */
   public static function normalizeDomain(string $domain): string
   {
      $domain = trim($domain);
      if ($domain === '') {
         return '';
      }

      if (!preg_match('#^https?://#i', $domain)) {
         $domain = 'https://' . ltrim($domain, '/');
      }

      $domain = esc_url_raw($domain, ['http', 'https']);
      $parts  = $domain ? wp_parse_url($domain) : false;
      if (!$parts || empty($parts['host'])) {
         return '';
      }

      // Descarta query/fragment e um eventual "/wp-json" colado pelo usuário.
      $path = isset($parts['path']) ? preg_replace('#/wp-json.*$#i', '', $parts['path']) : '';
      $base = strtolower($parts['scheme']) . '://' . strtolower($parts['host']);
      $base .= isset($parts['port']) ? ':' . (int) $parts['port'] : '';

      return trailingslashit($base . rtrim((string) $path, '/'));
   }

   public static function host(string $domain): string
   {
      $host = wp_parse_url($domain, PHP_URL_HOST);
      return $host ? (string) $host : '';
   }

   /**
    * GET em uma rota da API (ex.: "wp/v2/types").
    * Tenta /wp-json/ e, se o site usar links permanentes "simples", ?rest_route=.
    *
    * @return array|WP_Error
    */
   public static function get(string $domain, string $route, array $args = [], int $timeout = 10)
   {
      if ($domain === '') {
         return new WP_Error('polvor_no_domain', 'Nenhum site configurado.');
      }

      $args  = array_map('rawurlencode', array_map('strval', $args));
      $route = ltrim($route, '/');
      $urls  = [
         add_query_arg($args, $domain . 'wp-json/' . $route),
         add_query_arg(array_merge(['rest_route' => '/' . $route], $args), $domain),
      ];

      $last = null;
      foreach ($urls as $url) {
         $response = self::safeRequest($url, $timeout);

         if (is_wp_error($response)) {
            return $response;
         }

         $code = (int) wp_remote_retrieve_response_code($response);
         $body = json_decode(wp_remote_retrieve_body($response), true);

         if ($code === 200 && is_array($body)) {
            return $body;
         }

         $last = $code === 200
            ? new WP_Error('polvor_bad_json', 'O site respondeu, mas não com dados da API do WordPress.')
            : new WP_Error('polvor_http_' . $code, sprintf('O site respondeu com o código %d.', $code));

         // Só vale tentar o formato alternativo se a rota não foi encontrada.
         if ($code !== 404) {
            break;
         }
      }

      return $last;
   }

   /**
    * GET que segue redirecionamentos na mão, validando o destino a cada salto.
    *
    * @return array|WP_Error
    */
   private static function safeRequest(string $url, int $timeout)
   {
      for ($hop = 0; $hop <= 3; $hop++) {
         if (!self::isPublicUrl($url)) {
            return new WP_Error('polvor_blocked_host', 'Esse endereço aponta para uma rede interna e foi bloqueado por segurança.');
         }

         $response = wp_safe_remote_get($url, [
            'timeout'             => $timeout,
            'redirection'         => 0,
            'limit_response_size' => self::MAX_RESPONSE_BYTES,
            'headers'             => ['Accept' => 'application/json'],
            'user-agent'          => 'Polvor External Posts/' . POLVOR_VERSION . '; ' . home_url('/'),
         ]);

         if (is_wp_error($response)) {
            return $response;
         }

         $code     = (int) wp_remote_retrieve_response_code($response);
         $location = (string) wp_remote_retrieve_header($response, 'location');
         if ($code < 300 || $code >= 400 || $location === '') {
            return $response;
         }

         $url = WP_Http::make_absolute_url($location, $url);
      }

      return new WP_Error('polvor_too_many_redirects', 'O site redirecionou vezes demais.');
   }

   /**
    * Bloqueia loopback e faixas reservadas, inclusive 169.254.x.x, usada pelos
    * serviços de metadata de nuvem (AWS, GCP), que o WordPress não bloqueia.
    */
   private static function isPublicUrl(string $url): bool
   {
      $parts = wp_parse_url($url);
      if (empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
         return false;
      }

      $host = trim($parts['host'], '[]');

      /** Libera hosts internos, útil só em desenvolvimento. */
      if (apply_filters('polvor_allow_internal_host', false, $host)) {
         return true;
      }

      $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
      if ($ip === $host && !filter_var($host, FILTER_VALIDATE_IP)) {
         // Não resolveu aqui: o wp_safe_remote_get() faz a checagem dele.
         return strtolower($host) !== 'localhost';
      }

      // Redes privadas (10.x, 192.168.x...) já são barradas pelo wp_safe_remote_get(),
      // que respeita o filtro http_request_host_is_external. Aqui ficam as reservadas.
      return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE);
   }

   /**
    * Tipos de post públicos do site externo: [rest_base => nome].
    * Resultado guardado por 6 horas.
    */
   public static function getPostTypes(?string $domain = null): ?array
   {
      $domain = self::normalizeDomain((string) $domain);
      if ($domain === '') {
         return null;
      }

      $cacheKey = 'polvor_types_' . md5($domain);
      $cached   = get_transient($cacheKey);
      if (is_array($cached)) {
         return $cached;
      }

      $types = self::get($domain, 'wp/v2/types', [], 8);
      if (is_wp_error($types)) {
         return null;
      }

      $options = [];
      foreach ($types as $slug => $type) {
         if (!is_array($type) || empty($type['rest_base']) || in_array($slug, self::IGNORED_TYPES, true)) {
            continue;
         }
         $base = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $type['rest_base']);
         if ($base !== '') {
            $options[$base] = isset($type['name']) ? sanitize_text_field((string) $type['name']) : $base;
         }
      }

      if ($options) {
         set_transient($cacheKey, $options, 6 * HOUR_IN_SECONDS);
      }

      return $options ?: null;
   }

   /**
    * Categorias mais usadas do site externo.
    *
    * @return array|WP_Error
    */
   public static function getCategories(string $domain)
   {
      $domain = self::normalizeDomain($domain);
      $cats   = self::get($domain, 'wp/v2/categories', [
         'per_page' => 100,
         'orderby'  => 'count',
         'order'    => 'desc',
         '_fields'  => 'id,name,slug,count',
      ], 8);

      if (is_wp_error($cats)) {
         return $cats;
      }

      $out = [];
      foreach ($cats as $cat) {
         if (!is_array($cat) || empty($cat['slug'])) {
            continue;
         }
         $out[] = [
            'id'    => (int) ($cat['id'] ?? 0),
            'slug'  => sanitize_title((string) $cat['slug']),
            'name'  => sanitize_text_field(html_entity_decode((string) ($cat['name'] ?? ''), ENT_QUOTES, 'UTF-8')),
            'count' => (int) ($cat['count'] ?? 0),
         ];
      }

      return $out;
   }

   /**
    * Busca e normaliza os posts. Sempre vai na API (sem cache).
    *
    * @return array|WP_Error Lista de posts como arrays.
    */
   public function fetchPosts(int $perPage = 9, string $search = '', string $categories = '', int $timeout = 10)
   {
      $args = [
         'per_page' => max(1, min(100, $perPage)),
         // Imagem e termos vêm junto, numa única requisição.
         '_embed'   => 'wp:featuredmedia,wp:term',
      ];

      if ($search !== '') {
         $args['search'] = $search;
      }

      $categories = $this->normalizeCategories($categories);
      if ($categories) {
         $args['categories'] = $categories;
      }

      $posts = self::get($this->domain, 'wp/v2/' . $this->type, $args, $timeout);
      if (is_wp_error($posts)) {
         return $posts;
      }

      if (!wp_is_numeric_array($posts)) {
         return new WP_Error('polvor_bad_response', 'A resposta do site não é uma lista de posts.');
      }

      $out = [];
      foreach ($posts as $post) {
         if (is_array($post) && isset($post['id'])) {
            $out[] = $this->formatPost($post);
         }
      }

      return $out;
   }

   /**
    * @deprecated 2.0.0 Use PolvorFeed::flushAll().
    */
   public static function deletePostsCache(): void
   {
      PolvorFeed::flushAll();
   }

   /**
    * Converte o post da API em um array enxuto e já sanitizado.
    * O HTML passa pelo wp_kses_post aqui, uma vez, em vez de a cada exibição.
    */
   private function formatPost(array $post): array
   {
      $link = isset($post['link']) ? esc_url_raw((string) $post['link'], ['http', 'https']) : '';
      $cats = $this->postCategories($post);

      return [
         'ID'              => (int) $post['id'],
         'post_date'       => isset($post['date']) ? sanitize_text_field((string) $post['date']) : '',
         'post_title'      => wp_kses_post((string) ($post['title']['rendered'] ?? '')),
         'permalink'       => $link,
         'post_content'    => wp_kses_post((string) ($post['content']['rendered'] ?? '')),
         'excerpt'         => wp_kses_post((string) ($post['excerpt']['rendered'] ?? '')),
         'post_thumbnail'  => $this->postThumbnail($post),
         'post_category'   => $cats ? $cats[0] : null,
         'post_categories' => $cats,
      ];
   }

   private function postThumbnail(array $post): ?array
   {
      $media = $post['_embedded']['wp:featuredmedia'][0] ?? null;

      if (!is_array($media) || empty($media['source_url']) || isset($media['code'])) {
         // Jetpack expõe a imagem direto no post.
         $url = isset($post['jetpack_featured_media_url']) ? esc_url_raw((string) $post['jetpack_featured_media_url'], ['http', 'https']) : '';
         return $url ? ['url' => $url, 'title' => '', 'alt_text' => '', 'width' => 0, 'height' => 0, 'srcset' => ''] : null;
      }

      $full = [
         'url'    => esc_url_raw((string) $media['source_url'], ['http', 'https']),
         'width'  => (int) ($media['media_details']['width'] ?? 0),
         'height' => (int) ($media['media_details']['height'] ?? 0),
      ];

      $sizes = [];
      $ratio = ($full['width'] && $full['height']) ? $full['width'] / $full['height'] : 0;
      foreach ((array) ($media['media_details']['sizes'] ?? []) as $name => $size) {
         if (!is_array($size) || empty($size['source_url']) || empty($size['width']) || empty($size['height'])) {
            continue;
         }
         $w = (int) $size['width'];
         $h = (int) $size['height'];
         // Recortes (ex.: thumbnail 150x150) não entram no srcset.
         if ($ratio && abs(($w / $h) - $ratio) > 0.02) {
            continue;
         }
         $url = esc_url_raw((string) $size['source_url'], ['http', 'https']);
         if ($url) {
            $sizes[(string) $name] = ['url' => $url, 'width' => $w, 'height' => $h];
         }
      }

      // Imagem principal: "large" ou "medium_large", que costumam bastar para cards.
      $main = $sizes['large'] ?? $sizes['medium_large'] ?? $full;
      if (!$main['url']) {
         return null;
      }

      $candidates = $sizes;
      if ($full['url'] && $full['width']) {
         $candidates['full'] = $full;
      }
      $srcset = [];
      foreach ($candidates as $c) {
         if ($c['width'] > 0 && !isset($srcset[$c['width']])) {
            $srcset[$c['width']] = $c['url'] . ' ' . $c['width'] . 'w';
         }
      }
      ksort($srcset);

      return [
         'url'      => $main['url'],
         'width'    => (int) $main['width'],
         'height'   => (int) $main['height'],
         'srcset'   => count($srcset) > 1 ? implode(', ', $srcset) : '',
         'title'    => sanitize_text_field(html_entity_decode((string) ($media['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8')),
         'alt_text' => sanitize_text_field((string) ($media['alt_text'] ?? '')),
      ];
   }

   private function postCategories(array $post): array
   {
      $names = [];

      foreach ((array) ($post['_embedded']['wp:term'] ?? []) as $group) {
         foreach ((array) $group as $term) {
            if (is_array($term) && ($term['taxonomy'] ?? '') === 'category' && !empty($term['name'])) {
               $names[] = sanitize_text_field(html_entity_decode((string) $term['name'], ENT_QUOTES, 'UTF-8'));
            }
         }
      }

      // Sem _embed (alguns sites bloqueiam): resolve só a primeira categoria.
      if (!$names && !empty($post['categories'][0])) {
         $name = $this->categoryName((int) $post['categories'][0]);
         if ($name) {
            $names[] = $name;
         }
      }

      return array_values(array_unique($names));
   }

   private function categoryName(int $id): ?string
   {
      if ($id <= 0) {
         return null;
      }
      if (!array_key_exists($id, $this->categoryNames)) {
         $cat = self::get($this->domain, 'wp/v2/categories/' . $id, ['_fields' => 'name'], 5);
         $this->categoryNames[$id] = (!is_wp_error($cat) && !empty($cat['name']))
            ? sanitize_text_field(html_entity_decode((string) $cat['name'], ENT_QUOTES, 'UTF-8'))
            : null;
      }
      return $this->categoryNames[$id];
   }

   /**
    * Aceita IDs ou slugs separados por vírgula e devolve IDs.
    * O filtro de categorias só existe no tipo padrão "posts".
    */
   private function normalizeCategories(string $categories): string
   {
      $categories = trim($categories);
      if ($categories === '' || $this->type !== 'posts') {
         return '';
      }

      $ids   = [];
      $slugs = [];
      foreach (array_filter(array_map('trim', explode(',', $categories))) as $part) {
         if (ctype_digit($part)) {
            $ids[] = (int) $part;
         } else {
            $slugs[] = sanitize_title($part);
         }
      }

      if ($slugs) {
         $cacheKey = 'polvor_cats_' . md5($this->domain . implode(',', $slugs));
         $resolved = get_transient($cacheKey);

         if (!is_array($resolved)) {
            $resolved = [];
            $found    = self::get($this->domain, 'wp/v2/categories', [
               'slug'     => implode(',', $slugs),
               'per_page' => 100,
               '_fields'  => 'id',
            ], 8);
            if (!is_wp_error($found)) {
               foreach ($found as $cat) {
                  if (!empty($cat['id'])) {
                     $resolved[] = (int) $cat['id'];
                  }
               }
               set_transient($cacheKey, $resolved, DAY_IN_SECONDS);
            }
         }

         $ids = array_merge($ids, $resolved);
      }

      $ids = array_values(array_unique(array_filter($ids)));
      return $ids ? implode(',', $ids) : '';
   }
}
