<?php defined('ABSPATH') || exit('No direct script access allowed');

add_action('wp_ajax_polvor_setting_wizard', 'polvor_ajax_processWizardStep');
function polvor_ajax_processWizardStep(): void
{
   if(!isset($_POST['step'])) wp_send_json_error(['message' => 'Step not found.']);

   $step   = sanitize_text_field($_POST['step']);
   $filter = 'polvor_check_wizard_step_' . $step;
   $data   = [
      'next_step' => '',
      'is_valid'  => '',
      'message'   => '',
      'input'     => '',
      'options'   => [],
   ];

   $data = apply_filters($filter, $data, $_POST);

   wp_send_json_success($data);
}

add_action('wp_ajax_polvor_remove_cache', 'polvor_ajax_remove_cache');
function polvor_ajax_remove_cache(): void
{
   ExternalPostsApi::deletePostsCache();
   wp_send_json_success();
}