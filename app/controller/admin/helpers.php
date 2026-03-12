<?php defined('ABSPATH') || exit('No direct script access allowed');

function getExternalPostsAdminPageUrl(string $page): string
{
    $page = sanitize_title($page);
    $base = admin_url('admin.php?page=polvor-external-posts-' . $page);
    return $base;
}

function polvor_displayExternalPostsAdminView(): void
{   
    $endpoint = (isset($_GET['page'])) ? $_GET['page'] : null;
    if(!$endpoint) return;

    $slug = str_replace('polvor-external-posts-', '', $endpoint);
    $slug = ($slug === 'polvor-external-posts') ? 'instructions' : $slug;
    
    $file = POLVOR_PATH . '/app/view/admin/'. $slug .'.php';

    if(file_exists($file)): 
        require_once $file;
    else: 
        echo 'View not found for endpoint ' . $endpoint;
    endif;
}

function displayShortcodeConfigMetaBox(): void
{
    require_once POLVOR_PATH . '/app/view/admin/mb-shortcode.php';
}