<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * 固定フロントでも「ブログ一覧」へ行けるよう、通常投稿のアーカイブを /blog/ にする。
 * register_post_type_args に加え、リライトを明示登録（環境によってはリンクだけでは効かないため）。
 */
function mtl_post_type_post_archive_args($args, $post_type)
{
    if ($post_type !== 'post') {
        return $args;
    }

    $args['has_archive'] = true;
    $args['rewrite'] = [
        'slug' => 'blog',
        'with_front' => true,
        'pages' => true,
        'feeds' => true,
    ];

    return $args;
}
add_filter('register_post_type_args', 'mtl_post_type_post_archive_args', 999, 2);

/**
 * /blog/ を post_type=post のメインクエリに結びつける（アーカイブとして解釈される）
 */
function mtl_blog_archive_add_rewrite_rules()
{
    add_rewrite_rule('^blog/?$', 'index.php?post_type=post', 'top');
    add_rewrite_rule('^blog/page/?([0-9]{1,})/?$', 'index.php?post_type=post&paged=$matches[1]', 'top');
}
add_action('init', 'mtl_blog_archive_add_rewrite_rules', 5);

/**
 * トップ（フロント）と実質同じ URL か（誤った「投稿ページ」設定の検出用）。
 */
function mtl_is_effectively_home_url($url)
{
    if (!is_string($url) || $url === '') {
        return true;
    }

    return untrailingslashit($url) === untrailingslashit(home_url('/'));
}

/**
 * ブログ一覧（インデックス）の URL。
 */
function mtl_get_posts_index_url()
{
    $page_id = (int) get_option('page_for_posts');
    if ($page_id > 0) {
        $url = get_permalink($page_id);
        if (is_string($url) && $url !== '') {
            $front_id = (int) get_option('page_on_front');
            // 誤設定でトップと同じ URL になっている場合は /blog/ に逃がす
            if ($page_id === $front_id || mtl_is_effectively_home_url($url)) {
                return mtl_get_posts_archive_fallback_url();
            }

            return $url;
        }
    }

    if (get_option('show_on_front') === 'posts') {
        return home_url('/');
    }

    $archive = get_post_type_archive_link('post');
    if (is_string($archive) && $archive !== '' && !mtl_is_effectively_home_url($archive)) {
        return $archive;
    }

    return mtl_get_posts_archive_fallback_url();
}

/**
 * 投稿アーカイブの URL（リライト未適用時でもトップに落とさない）
 */
function mtl_get_posts_archive_fallback_url()
{
    if (get_option('permalink_structure') === '') {
        return home_url('/?post_type=post');
    }

    return home_url(user_trailingslashit('blog'));
}

/**
 * ルール変更後にリライトをフラッシュ（バージョンを上げると再実行される）
 */
function mtl_blog_archive_maybe_flush_rewrites()
{
    $version = '2';
    if (get_option('mtl_blog_archive_rewrite_version') === $version) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('mtl_blog_archive_rewrite_version', $version);
}
add_action('init', 'mtl_blog_archive_maybe_flush_rewrites', 999);

/**
 * ブログ系一覧・ソフトアーカイブのメインクエリを 10 件／ページにする。
 */
function mtl_blog_index_posts_per_page($query)
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    $is_blog_style_index = $query->is_home()
        || $query->is_post_type_archive('post')
        || $query->is_post_type_archive('software')
        || $query->is_category()
        || $query->is_tag()
        || $query->is_date()
        || $query->is_author()
        || $query->is_search();

    if (!$is_blog_style_index) {
        return;
    }

    $query->set('posts_per_page', 10);
}
add_action('pre_get_posts', 'mtl_blog_index_posts_per_page');
