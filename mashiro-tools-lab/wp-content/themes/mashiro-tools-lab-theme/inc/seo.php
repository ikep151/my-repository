<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * 軽量 SEO（メタディスクリプション・OGP）。プラグイン導入時は自動で無効化。
 * 以降はサイトマップ・構造化データ・Search Console などを段階的に足していく想定。
 */

function mtl_seo_third_party_active()
{
    return defined('WPSEO_VERSION')
        || defined('RANK_MATH_VERSION')
        || defined('AIOSEO_VERSION')
        || class_exists('RankMath', false);
}

/**
 * @param string $text
 * @param int    $max_chars
 */
/**
 * メタ用: ショートコードを除いてからタグ除去（会話ショートコードが description にそのまま出るのを防ぐ）。
 * ネストした enclosing ショートコードは 1 回の strip_shortcodes では内側が残るため、安定するまで繰り返す。
 */
function mtl_seo_plain_text_for_meta($raw)
{
    $t = (string) $raw;
    $prev = null;
    $guard = 0;
    while ($t !== $prev && $guard < 30) {
        $prev = $t;
        $t = strip_shortcodes($t);
        ++$guard;
    }

    return wp_strip_all_tags($t);
}

/**
 * Yoast / Rank Math / AIOSEO などが本文から組み立てた description にショートコードが混ざる場合の後処理。
 *
 * @param string|null $desc
 * @return string|null
 */
function mtl_seo_filter_plugin_meta_description($desc)
{
    if ($desc === null || $desc === '') {
        return $desc;
    }

    return mtl_seo_trim_meta_text(mtl_seo_plain_text_for_meta($desc));
}

function mtl_seo_trim_meta_text($text, $max_chars = 158)
{
    $text = preg_replace('/\s+/u', ' ', trim($text));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr') && mb_strlen($text, 'UTF-8') > $max_chars) {
        return mb_substr($text, 0, $max_chars - 1, 'UTF-8') . '…';
    }
    if (strlen($text) > $max_chars) {
        return substr($text, 0, $max_chars - 3) . '...';
    }

    return $text;
}

function mtl_seo_get_meta_description()
{
    if (is_singular()) {
        $post = get_queried_object();
        if ($post instanceof WP_Post) {
            if ($post->post_excerpt !== '') {
                return mtl_seo_trim_meta_text(mtl_seo_plain_text_for_meta($post->post_excerpt));
            }
            if ($post->post_content !== '') {
                return mtl_seo_trim_meta_text(mtl_seo_plain_text_for_meta($post->post_content));
            }
        }
    }

    if (is_front_page()) {
        $tagline = get_bloginfo('description', 'display');
        if ($tagline !== '') {
            return mtl_seo_trim_meta_text(wp_strip_all_tags($tagline));
        }
    }

    return '';
}

function mtl_seo_public_url()
{
    if (is_singular()) {
        return get_permalink();
    }
    if (is_front_page()) {
        return home_url('/');
    }
    $posts_page = (int) get_option('page_for_posts');
    if (is_home() && $posts_page > 0) {
        return get_permalink($posts_page);
    }
    if (is_post_type_archive()) {
        $qo = get_queried_object();
        if ($qo instanceof WP_Post_Type) {
            $link = get_post_type_archive_link($qo->name);

            return is_string($link) ? $link : '';
        }
    }
    if (is_category() || is_tag() || is_tax()) {
        $term = get_queried_object();
        if ($term instanceof WP_Term) {
            $link = get_term_link($term);
            return !is_wp_error($link) ? $link : '';
        }
    }

    return '';
}

function mtl_seo_og_image_url()
{
    if (!is_singular()) {
        return '';
    }
    $id = (int) get_post_thumbnail_id();
    if ($id <= 0) {
        return '';
    }
    $src = wp_get_attachment_image_url($id, 'large');
    return is_string($src) ? $src : '';
}

function mtl_seo_output_head_tags()
{
    if (is_feed() || is_robots() || is_trackback() || is_embed() || is_admin()) {
        return;
    }
    if (mtl_seo_third_party_active()) {
        return;
    }

    $description = apply_filters('mtl_seo_meta_description', mtl_seo_get_meta_description());
    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }

    $title = wp_get_document_title();
    $url = mtl_seo_public_url();
    $image = mtl_seo_og_image_url();

    if ($title === '' || $url === '') {
        return;
    }

    $site_name = get_bloginfo('name', 'display');
    $og_type = is_front_page() ? 'website' : 'article';
    $locale = apply_filters('mtl_seo_og_locale', 'ja_JP');

    echo '<meta property="og:locale" content="' . esc_attr($locale) . '">' . "\n";
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    if ($site_name !== '') {
        echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "\n";
    }
    if ($description !== '') {
        echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
    }
    if ($image !== '') {
        echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
    }

    echo '<meta name="twitter:card" content="' . esc_attr($image !== '' ? 'summary_large_image' : 'summary') . '">' . "\n";
    echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
    if ($description !== '') {
        echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
    }
    if ($image !== '') {
        echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
    }
}
add_action('wp_head', 'mtl_seo_output_head_tags', 1);

add_filter('rank_math/frontend/description', 'mtl_seo_filter_plugin_meta_description', 99);
add_filter('wpseo_metadesc', 'mtl_seo_filter_plugin_meta_description', 99);
add_filter('wpseo_opengraph_desc', 'mtl_seo_filter_plugin_meta_description', 99);
add_filter('wpseo_twitter_description', 'mtl_seo_filter_plugin_meta_description', 99);
if (defined('AIOSEO_VERSION')) {
    add_filter('aioseo_description', 'mtl_seo_filter_plugin_meta_description', 99);
}
