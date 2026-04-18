<?php
if (!defined('ABSPATH')) {
    exit;
}

function mtl_enqueue_assets()
{
    $theme_uri = get_template_directory_uri();
    $theme_dir = get_template_directory();

    $main_css_path = $theme_dir . '/assets/css/main.css';
    $main_css_ver = is_readable($main_css_path) ? (string) filemtime($main_css_path) : wp_get_theme()->get('Version');

    $main_style_deps = [];
    if (is_front_page()) {
        wp_enqueue_style(
            'mtl-hero-subtitle-font',
            'https://fonts.bunny.net/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap',
            [],
            null
        );
        $main_style_deps[] = 'mtl-hero-subtitle-font';
    }

    wp_enqueue_style(
        'mtl-main-style',
        $theme_uri . '/assets/css/main.css',
        $main_style_deps,
        $main_css_ver
    );

    $overrides_path = $theme_dir . '/assets/css/main-overrides.css';
    if (is_readable($overrides_path)) {
        wp_enqueue_style(
            'mtl-main-overrides',
            $theme_uri . '/assets/css/main-overrides.css',
            ['mtl-main-style'],
            (string) filemtime($overrides_path)
        );
    }

    $form_templates = ['template-contact.php', 'template-feedback.php'];
    foreach ($form_templates as $tpl) {
        if (is_page_template($tpl)) {
            $cf_path = $theme_dir . '/assets/css/contact-forms.css';
            if (is_readable($cf_path)) {
                wp_enqueue_style(
                    'mtl-contact-forms',
                    $theme_uri . '/assets/css/contact-forms.css',
                    ['mtl-main-style'],
                    (string) filemtime($cf_path)
                );
            }
            break;
        }
    }

    $nav_js_path = $theme_dir . '/assets/js/primary-nav.js';
    if (is_readable($nav_js_path)) {
        wp_enqueue_script(
            'mtl-primary-nav',
            $theme_uri . '/assets/js/primary-nav.js',
            [],
            (string) filemtime($nav_js_path),
            true
        );
    }

    if (is_front_page()) {
        $tech_js_path = $theme_dir . '/assets/js/tech-topics.js';
        if (is_readable($tech_js_path)) {
            wp_enqueue_script(
                'mtl-tech-topics',
                $theme_uri . '/assets/js/tech-topics.js',
                [],
                (string) filemtime($tech_js_path),
                true
            );
            wp_localize_script('mtl-tech-topics', 'mtlTechTopics', [
                'showMore' => __('さらに表示', 'mashiro-tools-lab-theme'),
                'showLess' => __('表示を減らす', 'mashiro-tools-lab-theme'),
            ]);
        }

        $hero_update_drag_js_path = $theme_dir . '/assets/js/hero-banner-update-drag.js';
        if (is_readable($hero_update_drag_js_path)) {
            wp_enqueue_script(
                'mtl-hero-banner-update-drag',
                $theme_uri . '/assets/js/hero-banner-update-drag.js',
                [],
                (string) filemtime($hero_update_drag_js_path),
                true
            );
        }

    }

    if (is_singular('software')) {
        $lb_path = $theme_dir . '/assets/js/software-screenshots-lightbox.js';
        if (is_readable($lb_path)) {
            wp_enqueue_script(
                'mtl-software-screenshots-lightbox',
                $theme_uri . '/assets/js/software-screenshots-lightbox.js',
                [],
                (string) filemtime($lb_path),
                true
            );
        }
    }
}
add_action('wp_enqueue_scripts', 'mtl_enqueue_assets', 99);

function mtl_enqueue_block_editor_assets()
{
    wp_enqueue_style(
        'mtl-editor-admin-style',
        get_template_directory_uri() . '/assets/css/editor-admin-dark.css',
        [],
        wp_get_theme()->get('Version')
    );
}
add_action('enqueue_block_editor_assets', 'mtl_enqueue_block_editor_assets');

/**
 * フロント見出し用アイコン URL（固定ファイル直参照）。
 *
 * @param string $speaker hakase|ringo
 */
function mtl_front_section_heading_line_icon_url($speaker)
{
    $file = $speaker === 'hakase'
        ? 'front-heading-hakase.png'
        : 'front-heading-ringo-v2.png';
    $path = get_template_directory() . '/assets/images/' . $file;
    if (!is_readable($path)) {
        return '';
    }

    return add_query_arg(
        'v',
        (string) filemtime($path),
        get_template_directory_uri() . '/assets/images/' . $file
    );
}

/**
 * フロント各セクション見出し左：博士アイコン（会話ショートコードの hakase もこの URL を参照）。
 */
function mtl_render_front_section_heading_site_icon()
{
    $url = mtl_front_section_heading_line_icon_url('hakase');
    if (!is_string($url) || $url === '') {
        return;
    }
    ?>
    <span class="mtl-front-section-heading__line-avatar mtl-front-section-heading__line-avatar--hakase" aria-hidden="true">
        <img
            class="mtl-front-section-heading__line-avatar-img"
            src="<?php echo esc_url($url); ?>"
            alt=""
            width="48"
            height="48"
            decoding="async"
            loading="lazy"
            data-pagespeed-no-defer="true"
            data-pagespeed-no-transform="true"
        />
    </span>
    <?php
}

/**
 * フロント各セクション見出し・タイトル直後：RINGO アイコン（同上）。
 */
function mtl_render_front_section_heading_mascot()
{
    $url = mtl_front_section_heading_line_icon_url('ringo');
    if (!is_string($url) || $url === '') {
        return;
    }
    ?>
    <span class="mtl-front-section-heading__line-avatar mtl-front-section-heading__line-avatar--ringo" aria-hidden="true">
        <img
            class="mtl-front-section-heading__line-avatar-img"
            src="<?php echo esc_url($url); ?>"
            alt=""
            width="48"
            height="48"
            decoding="async"
            loading="eager"
            data-pagespeed-no-defer="true"
            data-pagespeed-no-transform="true"
        />
    </span>
    <?php
}
