<?php
if (!defined('ABSPATH')) {
    exit;
}

$mtl_theme_dir = get_template_directory();

require_once $mtl_theme_dir . '/inc/setup-nav.php';
require_once $mtl_theme_dir . '/inc/blog-archive.php';
require_once $mtl_theme_dir . '/inc/seo.php';
require_once $mtl_theme_dir . '/inc/assets.php';
require_once $mtl_theme_dir . '/inc/cpt-software.php';
require_once $mtl_theme_dir . '/inc/tech-topics.php';
require_once $mtl_theme_dir . '/inc/content.php';
require_once $mtl_theme_dir . '/inc/line-chat-shortcodes.php';
require_once $mtl_theme_dir . '/inc/profile.php';
require_once $mtl_theme_dir . '/inc/mail-forms.php';
require_once $mtl_theme_dir . '/inc/import-mascot-upload.php';
require_once $mtl_theme_dir . '/inc/wp-super-cache-compat.php';
