<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * SFTP 等で wp-content/uploads に置いたマスコット PNG を、未登録ならメディアライブラリに取り込む。
 * ファイル: {uploads}/2026/04/mashiro-hakase-mop-chibi-richer-bg.png
 */
function mtl_maybe_import_mascot_mop_png()
{
    if (!is_admin() || !current_user_can('manage_options')) {
        return;
    }
    $subdir = '2026/04';
    $filename = 'mashiro-hakase-mop-chibi-richer-bg.png';
    $uploads = wp_upload_dir();
    if (!empty($uploads['error'])) {
        return;
    }
    $filepath = $uploads['basedir'] . '/' . $subdir . '/' . $filename;
    if (!is_readable($filepath)) {
        return;
    }
    $relative = $subdir . '/' . $filename;
    global $wpdb;
    $existing_id = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1",
            $relative
        )
    );
    if ($existing_id > 0) {
        return;
    }

    $filetype = wp_check_filetype($filename, null);
    if (empty($filetype['type'])) {
        $filetype['type'] = 'image/png';
    }

    $attachment = [
        'post_mime_type' => $filetype['type'],
        'post_title' => sanitize_text_field('ましろ博士 モップ掃除（アイキャッチ用）'),
        'post_content' => '',
        'post_status' => 'inherit',
    ];

    $attach_id = wp_insert_attachment($attachment, $filepath);
    if (is_wp_error($attach_id) || !$attach_id) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    $meta = wp_generate_attachment_metadata($attach_id, $filepath);
    if (is_array($meta)) {
        wp_update_attachment_metadata($attach_id, $meta);
    }
}
add_action('admin_init', 'mtl_maybe_import_mascot_mop_png', 20);
