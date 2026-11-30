<?php defined('ABSPATH') || exit;

/**
 * Cache dos posts externos.
 *
 * Estratégia "stale-while-revalidate":
 *  - O visitante sempre recebe o que está no cache, mesmo que vencido.
 *  - Quando vence, a atualização é agendada no WP-Cron e roda em segundo
 *    plano, sem travar o carregamento da página.
 *  - Só existe requisição durante a página quando não há cache nenhum
 *    (primeira exibição ou logo após limpar o cache).
 *  - Se o site externo cair, os últimos posts continuam no ar e uma nova
 *    tentativa é feita em alguns minutos.
 *
 * Os dados ficam em transients COM expiração, então não entram no autoload
 * do wp_options (o que deixaria todas as páginas do site mais lentas).
 */
class PolvorFeed
{
   public const CRON_HOOK = 'polvor_refresh_feed';

   /** Quanto tempo os dados ficam guardados (mesmo vencidos) como reserva. */
   private const STORAGE_TTL = 2 * WEEK_IN_SECONDS;

   /** Espera antes de tentar de novo quando o site externo falha. */
   private const RETRY_AFTER = 5 * MINUTE_IN_SECONDS;

   /** Versão do formato salvo. Mudar invalida todos os caches. */
   private const SCHEMA = 2;

   /**
    * Posts prontos para o template (objetos), vindos do cache sempre que possível.
    */
   public static function getPosts(ExternalPostsShortcode $sc): array
   {
      $entry = self::getEntry($sc);
      return self::hydrate($entry['posts']);
   }

   /**
    * Entrada do cache: ['posts', 'fetched_at', 'next_refresh', 'error'].
    */
   public static function getEntry(ExternalPostsShortcode $sc): array
   {
      $key   = self::key($sc);
      $entry = get_transient($key);

      if (self::isEntry($entry)) {
         if (time() >= (int) $entry['next_refresh']) {
            self::scheduleRefresh($sc->ID);
         }
         return $entry;
      }

      // Sem cache: busca agora, com timeout curto para não segurar a página.
      return self::fetchAndStore($sc, 6);
   }

   /**
    * Só lê o cache, sem disparar nada. Usado no admin.
    */
   public static function peek(ExternalPostsShortcode $sc): ?array
   {
      $entry = get_transient(self::key($sc));
      return self::isEntry($entry) ? $entry : null;
   }

   /**
    * Callback do WP-Cron.
    */
   public static function refresh($id): void
   {
      $sc = new ExternalPostsShortcode((int) $id);
      if (!$sc->isValid()) {
         return;
      }

      $lock = 'polvor_lock_' . $sc->ID;
      if (get_transient($lock)) {
         return;
      }
      set_transient($lock, 1, MINUTE_IN_SECONDS);

      self::fetchAndStore($sc, 15);

      delete_transient($lock);
   }

   public static function fetchAndStore(ExternalPostsShortcode $sc, int $timeout = 10): array
   {
      $key    = self::key($sc);
      $now    = time();
      $period = max(5 * MINUTE_IN_SECONDS, (int) $sc->get('updatePeriod'));

      $api    = new ExternalPostsApi((string) $sc->get('domain'), (string) $sc->get('type'));
      $result = $api->fetchPosts(
         (int) $sc->get('per_page'),
         (string) $sc->get('search'),
         (string) $sc->get('categories'),
         $timeout
      );

      if (is_wp_error($result)) {
         $old   = get_transient($key);
         $entry = self::isEntry($old) ? $old : ['posts' => [], 'fetched_at' => 0];

         $entry['next_refresh'] = $now + min($period, self::RETRY_AFTER);
         $entry['error']        = $result->get_error_message();
      } else {
         $entry = [
            'posts'        => $result,
            'fetched_at'   => $now,
            'next_refresh' => $now + $period,
            'error'        => null,
         ];
      }

      set_transient($key, $entry, max(self::STORAGE_TTL, $period * 4));

      /**
       * Disparado sempre que um feed é atualizado (com sucesso ou não).
       * Útil para limpar cache de página de plugins como WP Rocket.
       */
      do_action('polvor_feed_updated', $sc->ID, $entry);

      return $entry;
   }

   public static function scheduleRefresh(int $id): void
   {
      if ($id > 0 && !wp_next_scheduled(self::CRON_HOOK, [$id])) {
         wp_schedule_single_event(time(), self::CRON_HOOK, [$id]);
      }
   }

   /**
    * Descarta o cache de um shortcode.
    */
   public static function clear(int $id): void
   {
      $sc = new ExternalPostsShortcode($id);
      // Trocar a versão muda a chave, o que também funciona com object cache (Redis etc.).
      $sc->__set('cache_ver', (int) $sc->__get('cache_ver') + 1);
      self::deleteRows('polvor_feed_' . $id . '_');
   }

   /**
    * Descarta todo o cache do plugin e agenda o reaquecimento.
    */
   public static function flushAll(): void
   {
      update_option('polvor_cache_gen', (int) get_option('polvor_cache_gen', 0) + 1, true);
      self::deleteRows('polvor_');

      $ids = get_posts([
         'post_type'      => ExternalPostsShortcode::POST_TYPE,
         'post_status'    => ['publish', 'draft', 'private', 'pending', 'future'],
         'fields'         => 'ids',
         'posts_per_page' => 200,
         'no_found_rows'  => true,
      ]);
      foreach ($ids as $i => $id) {
         // Espalha um pouco para não bater em todos os sites ao mesmo tempo.
         if (!wp_next_scheduled(self::CRON_HOOK, [(int) $id])) {
            wp_schedule_single_event(time() + ($i * 5), self::CRON_HOOK, [(int) $id]);
         }
      }
   }

   /**
    * Quantidade de entradas de cache guardadas no banco.
    */
   public static function countRows(): int
   {
      global $wpdb;
      return (int) $wpdb->get_var($wpdb->prepare(
         "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
         $wpdb->esc_like('_transient_polvor_feed_') . '%'
      ));
   }

   private static function key(ExternalPostsShortcode $sc): string
   {
      $signature = [
         self::SCHEMA,
         (int) get_option('polvor_cache_gen', 0),
         (int) $sc->__get('cache_ver'),
         ExternalPostsApi::normalizeDomain((string) $sc->get('domain')),
         (string) $sc->get('type'),
         (int) $sc->get('per_page'),
         (string) $sc->get('search'),
         (string) $sc->get('categories'),
      ];

      return 'polvor_feed_' . (int) $sc->ID . '_' . substr(md5(wp_json_encode($signature)), 0, 12);
   }

   /**
    * Remove transients do banco pelo prefixo (o LIKE começa fixo, então usa índice).
    */
   private static function deleteRows(string $prefix): void
   {
      global $wpdb;
      $wpdb->query($wpdb->prepare(
         "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
         $wpdb->esc_like('_transient_' . $prefix) . '%',
         $wpdb->esc_like('_transient_timeout_' . $prefix) . '%'
      ));
   }

   private static function isEntry($entry): bool
   {
      return is_array($entry) && isset($entry['posts'], $entry['next_refresh']) && is_array($entry['posts']);
   }

   /**
    * Arrays -> objetos, no formato que os templates (inclusive os de temas) esperam.
    */
   public static function hydrate(array $posts): array
   {
      $out = [];
      foreach ($posts as $post) {
         if (!is_array($post)) {
            continue;
         }
         $post['post_thumbnail'] = !empty($post['post_thumbnail']) && is_array($post['post_thumbnail'])
            ? (object) $post['post_thumbnail']
            : null;
         $out[] = (object) $post;
      }
      return $out;
   }
}
