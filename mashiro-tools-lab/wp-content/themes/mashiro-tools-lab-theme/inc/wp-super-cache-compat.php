<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * 管理バー「キャッシュ削除」用に、ホーム相対パスを WP Super Cache と同じ前提に揃える。
 * 日本語スラッグなどで % が二重エンコード（%25e3…）されると nonce が一致しないため、
 * rawurldecode を安定するまで繰り返す。
 *
 * @return string 先頭スラッシュ付き（例: /ai-ましろ…/ ）
 */
function mtl_super_cache_toolbar_request_path()
{
    $path_to_home = rtrim((string) parse_url(get_option('home'), PHP_URL_PATH), '/');
    $req_clean    = preg_replace('/[ <>\'\"\r\n\t\(\)]/', '', (string) wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
    $parsed       = wp_parse_url($req_clean);
    $path_full    = isset($parsed['path']) && $parsed['path'] !== '' ? $parsed['path'] : '/';

    if ($path_to_home !== '' && strpos($path_full, $path_to_home) === 0) {
        $path_only = (string) substr($path_full, strlen($path_to_home));
    } else {
        $path_only = $path_full;
    }

    if ($path_only === '') {
        $path_only = '/';
    } elseif (isset($path_only[0]) && $path_only[0] !== '/') {
        $path_only = '/' . ltrim($path_only, '/');
    }

    for ($i = 0; $i < 8; $i++) {
        $decoded = rawurldecode($path_only);
        if ($decoded === $path_only) {
            break;
        }
        $path_only = $decoded;
    }

    if ($path_only === '') {
        $path_only = '/';
    }

    return $path_only;
}

/**
 * WP Super Cache 本体と同じ delcachepage 処理だが、Referer 判定を緩和する。
 *
 * wp_get_referer() は wp_sanitize_redirect で日本語パスを % エンコードする一方、
 * $_GET['path'] は UTF-8 のままなので stripos が一致せず、常に失敗していた。
 * nonce 検証と delete_others_posts は維持する。
 */
function mtl_wpsc_admin_bar_delete_cache_relaxed()
{
    if (! isset($_GET['action']) || sanitize_key(wp_unslash($_GET['action'])) !== 'delcachepage') {
        return;
    }
    if (! function_exists('wpsc_delete_cache_directory')) {
        return;
    }

    $referer = wp_get_referer();
    if (! isset($_GET['admin'])) {
        $_GET['admin'] = 0;
    }
    foreach (['path', 'nonce', 'admin'] as $part) {
        if (isset($_GET[$part])) {
            $_POST[$part] = $_GET[$part];
        }
    }
    wpsc_delete_cache_directory();

    $req_path = isset($_POST['path']) ? sanitize_text_field(stripslashes($_POST['path'])) : '';
    $valid_nonce = ($req_path && isset($_POST['nonce']))
        ? wp_verify_nonce($_POST['nonce'], 'delete-cache-' . $_POST['path'] . '_' . $_POST['admin'])
        : false;

    $raw_referer = function_exists('wp_get_raw_referer') ? (string) wp_get_raw_referer() : '';

    $referer_ok = $referer && $req_path && (
        false !== stripos($referer, $req_path)
        || 0 === stripos($referer, wp_login_url())
    );

    if (! $referer_ok && $raw_referer !== '' && $req_path && false !== stripos($raw_referer, $req_path)) {
        $referer_ok = true;
        if (! $referer) {
            $referer = esc_url_raw($raw_referer);
        }
    }

    if (! $referer_ok && $valid_nonce && $req_path && is_user_logged_in() && current_user_can('delete_others_posts')) {
        $referer_ok = true;
        if (! $referer) {
            $referer = esc_url_raw(home_url($req_path));
        }
    }

    if ($valid_nonce && $req_path && $referer_ok && $referer) {
        do_action('wpsc_after_delete_cache_admin_bar', $req_path, $referer);
        if (! empty($_POST['admin'])) {
            wp_safe_redirect($referer);
        } else {
            wp_safe_redirect(esc_url_raw(home_url($req_path)));
        }
        exit(0);
    }

    die('Oops. Problem with nonce. Please delete cached page from settings page.');
}

/**
 * テーマは plugins_loaded より後に読み込まれるため after_setup_theme で差し替える。
 */
add_action(
    'after_setup_theme',
    static function () {
        if (! function_exists('wpsc_admin_bar_delete_cache')) {
            return;
        }
        remove_action('admin_init', 'wpsc_admin_bar_delete_cache');
        add_action('admin_init', 'mtl_wpsc_admin_bar_delete_cache_relaxed', 10);
    },
    99
);

/**
 * WP Super Cache 管理バー「キャッシュ削除」の nonce / path 整合（日本語スラッグ・二重エンコード）。
 *
 * 併用推奨: WP Super Cache → 詳細設定で「ログインしている訪問者向けにキャッシュしない」。
 */
add_action(
    'admin_bar_menu',
    static function ($wp_admin_bar) {
        if (
            ! is_user_logged_in()
            || ! current_user_can('delete_others_posts')
            || is_admin()
            || ! (
                is_singular()
                || is_archive()
                || is_front_page()
                || is_search()
            )
        ) {
            return;
        }

        $node = $wp_admin_bar->get_node('delete-cache');
        if (! $node || empty($node->href)) {
            return;
        }

        $path_only = mtl_super_cache_toolbar_request_path();

        $href = wp_nonce_url(
            admin_url('index.php?action=delcachepage&path=' . rawurlencode($path_only)),
            'delete-cache-' . $path_only . '_0',
            'nonce'
        );

        $meta = $node->meta;
        if (! is_array($meta)) {
            $meta = [];
        }

        $wp_admin_bar->add_node([
            'id'     => 'delete-cache',
            'parent' => $node->parent ?? '',
            'title'  => $node->title,
            'href'   => $href,
            'meta'   => $meta,
        ]);
    },
    100
);
