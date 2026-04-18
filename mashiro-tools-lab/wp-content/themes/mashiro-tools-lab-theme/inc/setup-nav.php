<?php
if (!defined('ABSPATH')) {
    exit;
}

function mtl_theme_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor-dark.css');
    register_nav_menus([
        'primary' => __('Primary Menu', 'mashiro-tools-lab-theme'),
    ]);
}
add_action('after_setup_theme', 'mtl_theme_setup');

function mtl_fallback_primary_menu($args = [])
{
    $list = wp_list_pages([
        'depth' => 0,
        'echo' => false,
        'title_li' => '',
        'sort_column' => 'menu_order,post_title',
        'post_status' => 'publish',
    ]);

    if ($list === '' || $list === false) {
        return;
    }

    $menu_id = 'menu-primary-fallback';
    $menu_cls = 'menu primary-menu-fallback';

    printf(
        '<ul id="%s" class="%s">%s</ul>',
        esc_attr($menu_id),
        esc_attr($menu_cls),
        $list
    );
}

/**
 * プライマリメニュー（狭い画面では details による縦型アコーディオン）。
 */
function mtl_render_primary_menu_accordion()
{
    ?>
    <details class="mtl-primary-nav-accordion">
        <summary class="mtl-primary-nav-accordion__summary">
            <span class="mtl-primary-nav-accordion__label"><?php esc_html_e('メニュー', 'mashiro-tools-lab-theme'); ?></span>
        </summary>
        <div class="mtl-primary-nav-accordion__panel">
            <?php
            wp_nav_menu([
                'theme_location' => 'primary',
                'container' => false,
                'menu_class' => 'menu',
                'fallback_cb' => 'mtl_fallback_primary_menu',
            ]);
            ?>
        </div>
    </details>
    <?php
}

function mtl_invalidate_nav_menu_cache($menu_id)
{
    if (empty($menu_id)) {
        return;
    }
    $menu_id = (int) $menu_id;
    if ($menu_id <= 0) {
        return;
    }
    clean_term_cache($menu_id, 'nav_menu');
    if (function_exists('wp_cache_flush_group')) {
        wp_cache_flush_group('nav-menu-items');
    }
}
add_action('wp_update_nav_menu', 'mtl_invalidate_nav_menu_cache', 20);
add_action('delete_nav_menu', 'mtl_invalidate_nav_menu_cache', 20);
