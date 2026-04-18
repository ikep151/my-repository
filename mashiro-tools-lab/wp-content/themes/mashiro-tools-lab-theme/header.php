<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$mtl_x_profile_url = 'https://x.com/hanatsukiyo151';
$mtl_x_banner_path = get_template_directory() . '/assets/images/x-header-mashiro-tools-lab-titled.png';
$mtl_x_banner_url = '';
$mtl_show_x_banner = !is_singular(['post', 'software']);
if (file_exists($mtl_x_banner_path)) {
    $mtl_x_banner_url = get_template_directory_uri() . '/assets/images/x-header-mashiro-tools-lab-titled.png' . '?v=' . filemtime($mtl_x_banner_path);
}
?>
<?php if (!is_front_page()) : ?>
    <header class="site-header">
        <div class="container">
            <nav class="site-nav" aria-label="<?php esc_attr_e('Primary navigation', 'mashiro-tools-lab-theme'); ?>">
                <?php mtl_render_primary_menu_accordion(); ?>
            </nav>
            <?php if ($mtl_show_x_banner) : ?>
                <a class="mtl-x-banner mtl-x-banner--header" href="<?php echo esc_url($mtl_x_profile_url); ?>" target="_blank" rel="me noopener noreferrer" aria-label="<?php esc_attr_e('Xで @hanatsukiyo151 をフォローする', 'mashiro-tools-lab-theme'); ?>">
                    <?php if ($mtl_x_banner_url !== '') : ?>
                        <img class="mtl-x-banner__image" src="<?php echo esc_url($mtl_x_banner_url); ?>" alt="<?php esc_attr_e('ましろAIツール研究所 Xアカウント @hanatsukiyo151', 'mashiro-tools-lab-theme'); ?>">
                    <?php else : ?>
                        <span class="mtl-x-banner__fallback"><?php esc_html_e('Xで @hanatsukiyo151 をフォロー', 'mashiro-tools-lab-theme'); ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>
    </header>
    <script>
    (function () {
        var el = document.querySelector('details.mtl-primary-nav-accordion');
        if (el && window.matchMedia('(min-width: 1025px)').matches) {
            el.setAttribute('open', '');
        }
    })();
    </script>
<?php endif; ?>
<main class="site-main">
    <div class="container site-main-inner">
