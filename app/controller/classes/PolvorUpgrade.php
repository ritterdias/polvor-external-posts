<?php defined('ABSPATH') || exit;

/**
 * Ativação, desativação e migração entre versões.
 */
class PolvorUpgrade
{
   public static function maybeUpgrade(): void
   {
      if (get_option('polvor_version') !== POLVOR_VERSION) {
         self::run();
      }
   }

   public static function run(): void
   {
      global $wpdb;

      // Versão 1.x guardava os posts em transients sem expiração. Eles ficavam
      // no autoload e eram carregados em TODAS as páginas do site. Fora com eles.
      $wpdb->query($wpdb->prepare(
         "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
         $wpdb->esc_like('_transient_polvor_posts_cache') . '%',
         $wpdb->esc_like('_transient_timeout_polvor_posts_cache') . '%'
      ));

      // Eventos de cron da versão antiga.
      wp_unschedule_hook('find_posts_api');
      wp_unschedule_hook('posts_api_delete_job');

      // Opções da tela de configuração antiga (não era mais usada).
      delete_option('polvor_domain');
      delete_option('polvor_post_type');
      delete_option('polvor_update_period');

      update_option('polvor_version', POLVOR_VERSION, true);
   }

   public static function deactivate(): void
   {
      wp_unschedule_hook(PolvorFeed::CRON_HOOK);
   }
}
