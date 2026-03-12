<?php defined('ABSPATH') || exit('No direct script access allowed');

class ExternalPostsApi
{
   private $domain;
   private $type;
   private $updatePeriod;
   private $ID;
   private $categoryNames = [];
   
   public function __construct(string $domain, string $type, int $updatePeriod, int $ID=null)
   {
      $this->domain        = $this->formatDomain($domain);
      $this->type          = $type;
      $this->updatePeriod  = $updatePeriod;
      $this->ID            = $ID;
   }

   public static function getPostTypes(string $domain = null)
   {
      $domain     = self::formatDomain($domain);
      $endpoint   = 'wp-json/wp/v2/types';

      $test       = wp_remote_get($domain . $endpoint);

      if (!self::isAvailable($test)) return null;

      return json_decode(wp_remote_retrieve_body($test), true);
   }

   public function getPosts(int $per_page = null, string $search = null, string $categories = null)
   {
      $categories = $this->normalizeCategoriesParam($categories);

      error_log("-------------------- \n", 3, "/var/www/html/wp-content/debug.log");
      error_log(date('d/m/Y h:i:s')." - Pegou posts do cache $this->ID \n", 3, "/var/www/html/wp-content/debug.log");
      #error_log(print_r("Pegou posts do cache $this->ID", true));
      /*if (get_current_user_id() == 8) {
         echo "AQUI";
         echo get_transient($this->getCacheNameJob());
         echo "AQUI";
         echo "<br/>";
         echo "<pre>";
         print_r(unserialize(get_transient($this->getCacheNameJob())));
         echo "</pre>";
      }*/

      // se o cache expirou d� start em um job que ir� fazer a busca dos posts
      $cacheJob = unserialize(get_transient($this->getCacheNameJob()));

      error_log("cacheJob name -> ". $this->getCacheNameJob() ."\n", 3, "/var/www/html/wp-content/debug.log");
      error_log("cacheJob -> ". json_encode($cacheJob) ."\n", 3, "/var/www/html/wp-content/debug.log");
      error_log("cacheJob -> ". get_transient($this->getCacheNameJob()) ."\n", 3, "/var/www/html/wp-content/debug.log");

      if (empty($cacheJob)) {
         wp_schedule_single_event(time() + 2, 'find_posts_api', array('ID' => $this->ID));

         error_log("cacheJob name -> ". $this->getCacheNameJob() ."\n", 3, "/var/www/html/wp-content/debug.log");
         // cria uma entrada no cache com o tempo de expira��o cadastrado na API
         set_transient($this->getCacheNameJob(), serialize(array()), (60*30)); // 30 min expira��o
         #set_transient($this->getCacheNameJob(), serialize(array()), $this->updatePeriod);
         #set_transient($this->getCacheNameJob(), serialize(array()), 60);
      }

      // retorna os posts do cache
      $posts = $this->getPostsCache($per_page, $search, $categories);
      if (!empty($posts)) return $posts;

      // se n�o houverem posts no cache executa a busca e retona os posts
      return $this->getPostsJob($per_page, $search, $categories);
   }

   /**
    * Sempre faz a busca na API, m�todo usado pelo JOB.
    * @param int|null $per_page
    * @param string|null $search
    * @param string|null $categories
    * @return array|mixed|null
    */
   public function getPostsJob(int $per_page = null, string $search = null, string $categories = null)
   {
      $categories = $this->normalizeCategoriesParam($categories);

      error_log(date('d/m/Y h:i:s')." - Executou $this->ID \n", 3, "/var/www/html/wp-content/debug.log");
      #error_log(print_r("Executou $this->ID", true));
      $this->deletePostsCache();

      $per_page   = $per_page   ? $per_page : 9;
      $search     = $search     ? $search   : '';
      $categories = $categories ? $categories   : '';

      $domain     = $this->domain;
      $postType   = $this->type;

      $endpoint   = 'wp-json/wp/v2/' . $postType . '/';
      $endpoint  .= ($per_page)   ? '?per_page=' . $per_page : '';
      $endpoint  .= ($search)     ? '&search='   . $search   : '';
      $endpoint  .= ($categories) ? '&categories=' . $categories : '';
      $endpoint  .= '&_embed=wp:term';

      $test       = wp_remote_get($domain . $endpoint);

      if (!$this->isAvailable($test)) return null;

      $posts      = json_decode(wp_remote_retrieve_body($test), true);
      $posts      = array_map(array($this, 'formatPost'), $posts);

      $this->setPostsCache($posts, $per_page, $search, $categories);

      return $posts;
   }

   public static function deletePostsCache(): void
   {
      error_log(date('d/m/Y h:i:s')." - Executou deletePostsCache \n", 3, "/var/www/html/wp-content/debug.log");
      global $wpdb;
      $table = $wpdb->prefix . 'options';
      $req   = "DELETE FROM $table WHERE `option_name` LIKE '%polvor_posts_cache%'";

      $wpdb->query($req);
   }

   private function getPostsCache(int $per_page = null, string $search = null, string $categories = null): array
   {
      $cache  = $this->getCacheName();
      $cache .= ($per_page) ? '_per_page_' . $per_page : '';
      $cache .= ($search) ? '_search_' . $search : '';
      $cache .= ($categories) ? '_categories_' . md5($categories) : '';

      /*if (get_current_user_id() == 8) {
         echo $cache;
      }*/

      $cache = get_transient($cache);
      return ($cache) ? unserialize($cache) : [];
   }

   private function setPostsCache(array $posts, int $per_page = null, string $search = null, string $categories = null): bool
   {
      $cache   = $this->getCacheName();
      $cache .= ($per_page) ? '_per_page_' . $per_page : '';
      $cache .= ($search) ? '_search_' . $search : '';
      $cache .= ($categories) ? '_categories_' . md5($categories) : '';

      # parametro expiration setado como zero para n�o expirar nunca
      # set_transient($cache, serialize($posts), $this->updatePeriod);
      set_transient($cache, serialize($posts), 0);
      return true;
   }

   private static function isAvailable($request): bool
   {
      return wp_remote_retrieve_response_code($request) === 200;
   }

   private function getCacheNameJob(): string
   {
      $cacheName  = 'polvor_posts_cache';
      $cacheName .= '_period_validate';
      $cacheName .= '_' . $this->ID;

      return $cacheName;
   }

   private function getCacheName(): string
   {
      $cacheName  = 'polvor_posts_cache';
      $cacheName .= '_' . $this->getDomainHost();
      $cacheName .= '_' . $this->type;
      $cacheName .= '_' . $this->ID;

      return $cacheName;
   }

   private static function formatDomain(string $domain): string
   {
      $domain   = (substr($domain, -1) === '/') ? $domain : $domain . '/';
      return $domain;
   }

   private function getDomainHost(): string
   {
      $data = parse_url($this->domain);
      return $data['host'];
   }

   private function formatPost(array $post): StdClass
   {
      $hasThumbnail = isset($post['_links']['wp:featuredmedia'][0]);
      $data = [
         'ID'            => $post['id'],
         'post_date'     => $post['date'],
         'post_title'    => $post['title']['rendered'],
         'permalink'     => $post['link'],
         'post_content'  => $post['content']['rendered'],
         'excerpt'       => $post['excerpt']['rendered'],
         'post_thumbnail' => ($hasThumbnail) ? $this->getPostThumbnail($post['_links']['wp:featuredmedia'][0]['href']) : null,
         'post_category' => $this->getPostCategory($post),
      ];

      return (object) $data;
   }

   private function getPostThumbnail(string $url)
   {
      $test = wp_remote_get($url);
      if (!$this->isAvailable($test)) return null;

      $img  = json_decode(wp_remote_retrieve_body($test), true);

      //echo "<pre>";
      //print_r($img);
      //echo "</pre>";
      //die;

      $res = (object) [
         'url'       => $img['source_url'],
         'title'     => $img['title']['rendered'],
         'alt_text'  => $img['alt_text'],
      ];

      return $res;
   }

   private function getPostCategory(array $post): ?string
   {
      if (isset($post['_embedded']['wp:term']) && is_array($post['_embedded']['wp:term'])) {
         foreach ($post['_embedded']['wp:term'] as $termsGroup) {
            if (!is_array($termsGroup)) {
               continue;
            }

            foreach ($termsGroup as $term) {
               if (isset($term['taxonomy']) && $term['taxonomy'] === 'category' && !empty($term['name'])) {
                  return $term['name'];
               }
            }
         }
      }

      if (isset($post['categories'][0])) {
         return $this->getCategoryNameById((int) $post['categories'][0]);
      }

      return null;
   }

   private function getCategoryNameById(int $categoryId): ?string
   {
      if ($categoryId <= 0) {
         return null;
      }

      if (isset($this->categoryNames[$categoryId])) {
         return $this->categoryNames[$categoryId];
      }

      $endpoint = 'wp-json/wp/v2/categories/' . $categoryId;
      $test = wp_remote_get($this->domain . $endpoint);
      if (!$this->isAvailable($test)) {
         $this->categoryNames[$categoryId] = null;
         return null;
      }

      $cat = json_decode(wp_remote_retrieve_body($test), true);
      $name = isset($cat['name']) ? $cat['name'] : null;
      $this->categoryNames[$categoryId] = $name;

      return $name;
   }

   private function normalizeCategoriesParam(?string $categories): ?string
   {
      $categories = is_string($categories) ? trim($categories) : '';
      if ($categories === '') {
         return null;
      }

      // O endpoint de categorias só funciona no tipo padrão "posts".
      if ($this->type !== 'posts') {
         return null;
      }

      $parts = array_filter(array_map('trim', explode(',', $categories)));
      if (empty($parts)) {
         return null;
      }

      $ids = [];
      foreach ($parts as $part) {
         if (is_numeric($part)) {
            $ids[] = (int) $part;
            continue;
         }

         $resolved = $this->resolveCategoryIdBySlug(sanitize_title($part));
         if ($resolved) {
            $ids[] = $resolved;
         }
      }

      $ids = array_values(array_unique(array_filter($ids)));
      return !empty($ids) ? implode(',', $ids) : null;
   }

   private function resolveCategoryIdBySlug(string $slug): ?int
   {
      if ($slug === '') {
         return null;
      }

      $endpoint = 'wp-json/wp/v2/categories?slug=' . rawurlencode($slug) . '&per_page=1';
      $test = wp_remote_get($this->domain . $endpoint);
      if (!$this->isAvailable($test)) {
         return null;
      }

      $cats = json_decode(wp_remote_retrieve_body($test), true);
      if (!is_array($cats) || empty($cats[0]['id'])) {
         return null;
      }

      return (int) $cats[0]['id'];
   }
}
