<?php defined('ABSPATH') || exit('No direct script access allowed');

add_shortcode('polvor-grid', 'displayExternalPostsGrid');
function displayExternalPostsGrid($atts)
{
    wp_enqueue_style('polvor-flickity');
    wp_enqueue_style('polvor-public');
    wp_enqueue_script('polvor-flickity');
    wp_enqueue_script('polvor-public');

    $a = shortcode_atts([
        'id'     => null,
    ], $atts);

    if(!$a['id']) return '<p>polvor: Por favor, informe o ID do shortcode para exibir</p>';

    $sc     = new ExternalPostsShortcode((int) $a['id']); // usado na view
    $polvor   = new ExternalPostsApi($sc->__get('domain'), $sc->__get('type'), $sc->__get('updatePeriod'), $a['id']);
    $posts  = $polvor->getPosts($sc->__get('per_page'), $sc->__get('search'), $sc->__get('categories')); // usado na view

    ob_start();
    $themeFileSpec  = get_stylesheet_directory() . '/polvor/polvor-grid-'. $sc->ID .'.php';
    $themeFile      = get_stylesheet_directory() . '/polvor/polvor-grid.php';
    $pluginFile     = POLVOR_PATH . '/app/view/public/polvor-grid.php';

    if(file_exists($themeFileSpec)): 
        require $themeFileSpec;
    elseif(file_exists($themeFile)):
        require $themeFile;
    else: 
        require $pluginFile;
    endif;

    return ob_get_clean();
}
