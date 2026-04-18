<?php
if (!defined('ABSPATH')) {
    exit;
}

function mtl_register_software_cpt()
{
    register_post_type('software', [
        'labels' => [
            'name' => __('ソフトウェア', 'mashiro-tools-lab-theme'),
            'singular_name' => __('ソフトウェア', 'mashiro-tools-lab-theme'),
            'menu_name' => __('ソフトウェア', 'mashiro-tools-lab-theme'),
            'add_new' => __('新規追加', 'mashiro-tools-lab-theme'),
            'add_new_item' => __('新規ソフトウェアを追加', 'mashiro-tools-lab-theme'),
            'edit_item' => __('ソフトウェアを編集', 'mashiro-tools-lab-theme'),
            'new_item' => __('新規ソフトウェア', 'mashiro-tools-lab-theme'),
            'view_item' => __('ソフトウェアを表示', 'mashiro-tools-lab-theme'),
            'view_items' => __('ソフトウェアを表示', 'mashiro-tools-lab-theme'),
            'search_items' => __('ソフトウェアを検索', 'mashiro-tools-lab-theme'),
            'not_found' => __('ソフトウェアが見つかりません。', 'mashiro-tools-lab-theme'),
            'not_found_in_trash' => __('ゴミ箱にソフトウェアはありません。', 'mashiro-tools-lab-theme'),
            'all_items' => __('すべてのソフトウェア', 'mashiro-tools-lab-theme'),
        ],
        'public' => true,
        'menu_icon' => 'dashicons-screenoptions',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'has_archive' => true,
        'rewrite' => ['slug' => 'software'],
        'show_in_rest' => true,
    ]);

    register_taxonomy('software_os', ['software'], [
        'labels' => [
            'name' => __('対応OS', 'mashiro-tools-lab-theme'),
            'singular_name' => __('対応OS', 'mashiro-tools-lab-theme'),
            'search_items' => __('対応OSを検索', 'mashiro-tools-lab-theme'),
            'popular_items' => __('よく使う対応OS', 'mashiro-tools-lab-theme'),
            'all_items' => __('すべての対応OS', 'mashiro-tools-lab-theme'),
            'edit_item' => __('対応OSを編集', 'mashiro-tools-lab-theme'),
            'update_item' => __('対応OSを更新', 'mashiro-tools-lab-theme'),
            'add_new_item' => __('新規対応OSを追加', 'mashiro-tools-lab-theme'),
            'new_item_name' => __('新しい対応OS名', 'mashiro-tools-lab-theme'),
        ],
        'hierarchical' => false,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'software-os'],
    ]);
}
add_action('init', 'mtl_register_software_cpt');

/**
 * アーカイブの表題（<title>・get_the_archive_title 等）を公開向け文言に。
 */
function mtl_software_post_type_archive_title($title, $post_type)
{
    $slug = '';
    if ($post_type instanceof WP_Post_Type) {
        $slug = $post_type->name;
    } elseif (is_string($post_type)) {
        $slug = $post_type;
    }
    if ($slug === 'software') {
        return __('ましろソフト一覧', 'mashiro-tools-lab-theme');
    }

    return $title;
}
add_filter('post_type_archive_title', 'mtl_software_post_type_archive_title', 10, 2);

/**
 * 対応 OS タクソノミーに語が1つも無いときだけ、セレクト用の初期語を投入する
 */
function mtl_ensure_default_software_os_terms()
{
    if (!taxonomy_exists('software_os') || get_option('mtl_default_software_os_terms_v1')) {
        return;
    }
    $count = wp_count_terms(['taxonomy' => 'software_os', 'hide_empty' => false]);
    if (is_wp_error($count)) {
        return;
    }
    if ((int) $count > 0) {
        update_option('mtl_default_software_os_terms_v1', '1');

        return;
    }
    $defaults = [
        'windows' => 'Windows',
        'macos' => 'macOS',
        'linux' => 'Linux',
        'windows-macos' => 'Windows / macOS',
        'other' => __('その他', 'mashiro-tools-lab-theme'),
    ];
    foreach ($defaults as $slug => $name) {
        if (!term_exists($slug, 'software_os')) {
            wp_insert_term($name, 'software_os', ['slug' => $slug]);
        }
    }
    update_option('mtl_default_software_os_terms_v1', '1');
}
add_action('init', 'mtl_ensure_default_software_os_terms', 25);

/**
 * Software は管理画面でクラシック編集にする（ブロックエディタだとカスタムメタボックスが出ない／保存されないことがあるため）
 */
function mtl_use_classic_editor_for_software($use_block_editor, $post_type)
{
    if ($post_type === 'software') {
        return false;
    }
    return $use_block_editor;
}
add_filter('use_block_editor_for_post_type', 'mtl_use_classic_editor_for_software', 10, 2);

/**
 * 単体テンプレート用カスタムフィールド（REST でも参照可能）
 */
function mtl_register_software_post_meta()
{
    $meta = [
        'software_version' => ['type' => 'string'],
        'software_price' => ['type' => 'string'],
        'software_updated_at' => ['type' => 'string'],
        'software_external_url' => ['type' => 'string'],
        'software_download_url' => ['type' => 'string'],
        'software_screenshot_ids' => ['type' => 'string'],
    ];
    foreach ($meta as $key => $args) {
        register_post_meta(
            'software',
            $key,
            array_merge(
                [
                    'single' => true,
                    'show_in_rest' => true,
                    'auth_callback' => static function () {
                        return current_user_can('edit_posts');
                    },
                ],
                $args
            )
        );
    }
}
add_action('init', 'mtl_register_software_post_meta');

/**
 * 配布 ZIP などをメディアに上げられるようにする（レンタルサーバーで upload_mimes が狭い場合の保険）
 */
function mtl_allow_archive_upload_mimes(array $mimes)
{
    $mimes['zip'] = 'application/zip';
    $mimes['7z'] = 'application/x-7z-compressed';
    return $mimes;
}
add_filter('upload_mimes', 'mtl_allow_archive_upload_mimes');

/**
 * finfo が application/octet-stream になる ZIP を WordPress が拒否しないよう補正
 */
function mtl_fix_zip_filetype(array $data, $file, $filename, $mimes)
{
    if (!is_string($filename) || !preg_match('/\.zip$/i', $filename)) {
        return $data;
    }
    $data['ext'] = 'zip';
    $data['type'] = 'application/zip';

    return $data;
}
add_filter('wp_check_filetype_and_ext', 'mtl_fix_zip_filetype', 10, 4);

function mtl_render_software_details_meta_box($post)
{
    if ($post->post_type !== 'software') {
        return;
    }
    wp_nonce_field('mtl_software_details_save', 'mtl_software_details_nonce');
    $version = get_post_meta($post->ID, 'software_version', true);
    $price = get_post_meta($post->ID, 'software_price', true);
    $updated_at = get_post_meta($post->ID, 'software_updated_at', true);
    $external = get_post_meta($post->ID, 'software_external_url', true);
    $download = get_post_meta($post->ID, 'software_download_url', true);
    $screenshot_ids = get_post_meta($post->ID, 'software_screenshot_ids', true);
    if (!is_string($screenshot_ids)) {
        $screenshot_ids = '';
    }

    $os_terms = get_terms([
        'taxonomy' => 'software_os',
        'hide_empty' => false,
        'orderby' => 'name',
        'order' => 'ASC',
    ]);
    $current_os_ids = wp_get_object_terms($post->ID, 'software_os', ['fields' => 'ids']);
    $current_os_id = (!is_wp_error($current_os_ids) && !empty($current_os_ids)) ? (int) $current_os_ids[0] : 0;
    ?>
    <p>
        <label for="mtl_software_os_term"><strong><?php esc_html_e('対応OS', 'mashiro-tools-lab-theme'); ?></strong></label><br>
        <select class="widefat" id="mtl_software_os_term" name="mtl_software_os_term">
            <option value=""><?php esc_html_e('— 選択してください —', 'mashiro-tools-lab-theme'); ?></option>
            <?php if (!is_wp_error($os_terms)) : ?>
                <?php foreach ($os_terms as $term) : ?>
                    <option value="<?php echo esc_attr((string) $term->term_id); ?>"<?php selected($current_os_id, (int) $term->term_id); ?>><?php echo esc_html($term->name); ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>
        <span class="description"><?php esc_html_e('一覧は「ソフトウェア → 対応OS」でも追加・編集できます。', 'mashiro-tools-lab-theme'); ?></span>
    </p>
    <p>
        <label for="mtl_software_version"><strong><?php esc_html_e('バージョン', 'mashiro-tools-lab-theme'); ?></strong></label><br>
        <input type="text" class="widefat" id="mtl_software_version" name="mtl_software_version" value="<?php echo esc_attr($version); ?>" placeholder="1.0">
    </p>
    <p>
        <label for="mtl_software_price"><strong><?php esc_html_e('価格表示', 'mashiro-tools-lab-theme'); ?></strong></label><br>
        <input type="text" class="widefat" id="mtl_software_price" name="mtl_software_price" value="<?php echo esc_attr($price); ?>" placeholder="<?php esc_attr_e('例: 無料（ベータ）', 'mashiro-tools-lab-theme'); ?>">
    </p>
    <p>
        <label for="mtl_software_updated_at"><strong><?php esc_html_e('更新日（表示用テキスト）', 'mashiro-tools-lab-theme'); ?></strong></label><br>
        <input type="text" class="widefat" id="mtl_software_updated_at" name="mtl_software_updated_at" value="<?php echo esc_attr($updated_at); ?>" placeholder="2026-04-12">
    </p>
    <p>
        <label for="mtl_software_external_url"><strong><?php esc_html_e('購入・外部決済 URL', 'mashiro-tools-lab-theme'); ?></strong></label><br>
        <input type="url" class="widefat" id="mtl_software_external_url" name="mtl_software_external_url" value="<?php echo esc_attr($external); ?>" placeholder="https://">
        <span class="description"><?php esc_html_e('無料配布のみの場合は空欄でかまいません。', 'mashiro-tools-lab-theme'); ?></span>
    </p>
    <p>
        <label for="mtl_software_download_url"><strong><?php esc_html_e('ダウンロード URL', 'mashiro-tools-lab-theme'); ?></strong></label>
    </p>
    <p class="mtl-software-download-url-row" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:0;">
        <input type="url" class="widefat" id="mtl_software_download_url" name="mtl_software_download_url" value="<?php echo esc_attr($download); ?>" placeholder="https://" style="flex:1;min-width:220px;">
        <button type="button" class="button" id="mtl_software_download_pick_media"><?php esc_html_e('メディアライブラリ', 'mashiro-tools-lab-theme'); ?></button>
    </p>
    <p class="description" style="margin-top:0;"><?php esc_html_e('メディアに ZIP を上げた直リンク、または配布ページの URL を指定できます。', 'mashiro-tools-lab-theme'); ?></p>
    <hr style="margin:14px 0;border:0;border-top:1px solid #dcdcde;">
    <p><strong><?php esc_html_e('スクリーンショット', 'mashiro-tools-lab-theme'); ?></strong></p>
    <input type="hidden" id="mtl_software_screenshot_ids" name="mtl_software_screenshot_ids" value="<?php echo esc_attr($screenshot_ids); ?>">
    <div id="mtl_software_screenshot_preview" class="mtl-software-screenshot-preview" style="display:flex;flex-wrap:wrap;gap:8px;margin:8px 0;min-height:0;">
        <?php
        foreach (array_filter(array_map('absint', explode(',', $screenshot_ids))) as $ss_id) {
            if (!wp_attachment_is_image($ss_id)) {
                continue;
            }
            echo wp_get_attachment_image(
                $ss_id,
                'thumbnail',
                false,
                [
                    'style' => 'max-width:80px;height:auto;border-radius:4px;border:1px solid #c3c4c7;vertical-align:top;',
                ]
            );
        }
        ?>
    </div>
    <p style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:0;">
        <button type="button" class="button" id="mtl_software_screenshot_pick"><?php esc_html_e('画像を選ぶ（複数可）', 'mashiro-tools-lab-theme'); ?></button>
        <button type="button" class="button" id="mtl_software_screenshot_clear"><?php esc_html_e('すべて削除', 'mashiro-tools-lab-theme'); ?></button>
    </p>
    <p class="description" style="margin-top:8px;"><?php esc_html_e('公開ページではアイキャッチの下にギャラリー表示されます。本文への貼り付けは不要です。', 'mashiro-tools-lab-theme'); ?></p>
    <?php
}

function mtl_add_software_meta_boxes($post_type, $post = null)
{
    if ($post_type !== 'software') {
        return;
    }
    add_meta_box(
        'mtl_software_details',
        __('ソフト情報（公開ページ）', 'mashiro-tools-lab-theme'),
        'mtl_render_software_details_meta_box',
        'software',
        'normal',
        'high',
        [
            '__back_compat_meta_box' => true,
        ]
    );
}
add_action('add_meta_boxes', 'mtl_add_software_meta_boxes', 10, 2);

function mtl_save_software_details_meta($post_id, $post)
{
    if (!($post instanceof WP_Post)) {
        return;
    }
    if (!is_admin()) {
        return;
    }
    if ($post->post_type !== 'software') {
        return;
    }
    $request_action = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
    if ($request_action !== 'editpost') {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if ($post->post_status === 'trash') {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (
        !isset($_POST['mtl_software_details_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mtl_software_details_nonce'])), 'mtl_software_details_save')
    ) {
        return;
    }

    update_post_meta($post_id, 'software_version', sanitize_text_field(wp_unslash($_POST['mtl_software_version'] ?? '')));
    update_post_meta($post_id, 'software_price', sanitize_text_field(wp_unslash($_POST['mtl_software_price'] ?? '')));
    update_post_meta($post_id, 'software_updated_at', sanitize_text_field(wp_unslash($_POST['mtl_software_updated_at'] ?? '')));

    $ext = isset($_POST['mtl_software_external_url']) ? esc_url_raw(wp_unslash($_POST['mtl_software_external_url'])) : '';
    update_post_meta($post_id, 'software_external_url', $ext);

    $dl = isset($_POST['mtl_software_download_url']) ? esc_url_raw(wp_unslash($_POST['mtl_software_download_url'])) : '';
    update_post_meta($post_id, 'software_download_url', $dl);

    $os_raw = isset($_POST['mtl_software_os_term']) ? sanitize_text_field(wp_unslash($_POST['mtl_software_os_term'])) : '';
    $os_id = $os_raw !== '' ? (int) $os_raw : 0;
    if ($os_id > 0) {
        $term = get_term($os_id, 'software_os');
        if ($term instanceof WP_Term && !is_wp_error($term)) {
            wp_set_object_terms($post_id, [$os_id], 'software_os', false);
        }
    } else {
        wp_set_object_terms($post_id, [], 'software_os', false);
    }

    $ss_raw = isset($_POST['mtl_software_screenshot_ids']) ? sanitize_text_field(wp_unslash($_POST['mtl_software_screenshot_ids'])) : '';
    $ss_ids = array_unique(array_filter(array_map('absint', explode(',', $ss_raw))));
    $ss_clean = [];
    foreach ($ss_ids as $aid) {
        if (wp_attachment_is_image($aid)) {
            $ss_clean[] = $aid;
        }
    }
    if ($ss_clean === []) {
        delete_post_meta($post_id, 'software_screenshot_ids');
    } else {
        update_post_meta($post_id, 'software_screenshot_ids', implode(',', $ss_clean));
    }
}
add_action('save_post_software', 'mtl_save_software_details_meta', 15, 2);

function mtl_render_short_description_field($post)
{
    if ($post->post_type !== 'software') {
        return;
    }
    ?>
    <div class="postbox" style="margin: 16px 0;">
        <h2 class="hndle" style="padding: 10px 12px;"><?php esc_html_e('短い説明', 'mashiro-tools-lab-theme'); ?></h2>
        <div style="padding: 12px;">
            <?php wp_nonce_field('mtl_short_description_save', 'mtl_short_description_nonce'); ?>
            <textarea id="mtl_short_description" name="mtl_short_description" rows="3" class="widefat" placeholder="<?php esc_attr_e('1〜2行で概要を入力してください。', 'mashiro-tools-lab-theme'); ?>"><?php echo esc_textarea($post->post_excerpt); ?></textarea>
        </div>
    </div>
    <?php
}
add_action('edit_form_after_title', 'mtl_render_short_description_field');

function mtl_save_short_description($post_id, $post)
{
    if (!($post instanceof WP_Post)) {
        return;
    }
    if (!is_admin()) {
        return;
    }
    if ($post->post_type !== 'software') {
        return;
    }
    // Only handle normal "Update/Publish" form submits, never trash/bulk/quick edit flows.
    $request_action = isset($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
    if ($request_action !== 'editpost') {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if ($post->post_status === 'trash') {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (!isset($_POST['mtl_short_description'])) {
        return;
    }
    if (
        !isset($_POST['mtl_short_description_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mtl_short_description_nonce'])), 'mtl_short_description_save')
    ) {
        return;
    }

    $excerpt = sanitize_textarea_field(wp_unslash($_POST['mtl_short_description']));
    if ($excerpt === (string) $post->post_excerpt) {
        return;
    }
    global $wpdb;
    $updated = $wpdb->update(
        $wpdb->posts,
        ['post_excerpt' => $excerpt],
        ['ID' => (int) $post_id],
        ['%s'],
        ['%d']
    );
    if ($updated === false) {
        return;
    }
    clean_post_cache((int) $post_id);
}
add_action('save_post_software', 'mtl_save_short_description', 10, 2);

/**
 * Software 編集画面: メディアフレーム（ダウンロード URL 用）
 */
function mtl_enqueue_software_admin_scripts($hook)
{
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'software') {
        return;
    }

    wp_enqueue_media();

    $theme_uri = get_template_directory_uri();
    $theme_dir = get_template_directory();
    $path = $theme_dir . '/assets/js/software-meta-admin.js';
    if (!is_readable($path)) {
        return;
    }

    wp_enqueue_script(
        'mtl-software-meta-admin',
        $theme_uri . '/assets/js/software-meta-admin.js',
        ['jquery', 'media-views'],
        (string) filemtime($path),
        true
    );

    wp_localize_script('mtl-software-meta-admin', 'mtlSoftwareMetaAdmin', [
        'pickTitle' => __('ダウンロード用ファイルを選択', 'mashiro-tools-lab-theme'),
        'pickButton' => __('このURLを挿入', 'mashiro-tools-lab-theme'),
        'screenshotsTitle' => __('スクリーンショット用の画像を選択', 'mashiro-tools-lab-theme'),
        'screenshotsButton' => __('選択した画像を使う', 'mashiro-tools-lab-theme'),
    ]);
}
add_action('admin_enqueue_scripts', 'mtl_enqueue_software_admin_scripts');

/**
 * @return int[]
 */
function mtl_get_software_screenshot_ids($post_id = 0)
{
    $post_id = (int) ($post_id ?: get_the_ID());
    if ($post_id < 1) {
        return [];
    }
    $raw = get_post_meta($post_id, 'software_screenshot_ids', true);
    if (!is_string($raw) || $raw === '') {
        return [];
    }

    return array_values(array_unique(array_filter(array_map('absint', explode(',', $raw)))));
}

/**
 * ソフト詳細: スクリーンショットギャラリー（メタの画像IDから出力）
 */
function mtl_render_software_screenshots($post_id = 0)
{
    $post_id = (int) ($post_id ?: get_the_ID());
    if ($post_id < 1) {
        return;
    }
    $ids = mtl_get_software_screenshot_ids($post_id);
    if ($ids === []) {
        return;
    }
    $heading_id = 'software-screenshots-' . $post_id;
    ?>
    <section class="software-screenshots" aria-labelledby="<?php echo esc_attr($heading_id); ?>">
        <h2 id="<?php echo esc_attr($heading_id); ?>" class="software-screenshots__heading"><?php esc_html_e('スクリーンショット', 'mashiro-tools-lab-theme'); ?></h2>
        <div class="software-screenshots__grid">
            <?php
            foreach ($ids as $attachment_id) {
                if (!wp_attachment_is_image($attachment_id)) {
                    continue;
                }
                $full = wp_get_attachment_image_url($attachment_id, 'full');
                if ($full === false) {
                    continue;
                }
                $alt = get_post_meta($attachment_id, '_wp_attachment_image_alt', true);
                if (!is_string($alt) || $alt === '') {
                    /* translators: %s: software title */
                    $alt = sprintf(__('%sのスクリーンショット', 'mashiro-tools-lab-theme'), get_the_title($post_id));
                }
                $expand_label = sprintf(
                    /* translators: %s: image description */
                    __('画像を拡大: %s', 'mashiro-tools-lab-theme'),
                    $alt
                );
                ?>
                <figure class="software-screenshots__item">
                    <button
                        type="button"
                        class="software-screenshots__trigger"
                        data-full-src="<?php echo esc_url($full); ?>"
                        data-img-alt="<?php echo esc_attr($alt); ?>"
                        aria-label="<?php echo esc_attr($expand_label); ?>"
                    >
                        <?php
                        echo wp_get_attachment_image(
                            $attachment_id,
                            'large',
                            false,
                            [
                                'class' => 'software-screenshots__img',
                                'alt' => $alt,
                                'loading' => 'lazy',
                                'decoding' => 'async',
                            ]
                        );
                        ?>
                    </button>
                </figure>
                <?php
            }
            ?>
        </div>
        <dialog id="mtl-screenshot-lightbox" class="mtl-screenshot-lightbox" aria-label="<?php esc_attr_e('拡大画像', 'mashiro-tools-lab-theme'); ?>">
            <div class="mtl-screenshot-lightbox__wrap">
                <form method="dialog" class="mtl-screenshot-lightbox__close-form">
                    <button type="submit" class="mtl-screenshot-lightbox__close" aria-label="<?php esc_attr_e('閉じる', 'mashiro-tools-lab-theme'); ?>">×</button>
                </form>
                <img src="" alt="" class="mtl-screenshot-lightbox__img" decoding="async" width="0" height="0" />
            </div>
        </dialog>
    </section>
    <?php
}

function mtl_get_checkout_url($post_id = 0)
{
    $post_id = $post_id ?: get_the_ID();
    return esc_url(get_post_meta($post_id, 'software_external_url', true));
}

function mtl_get_download_url($post_id = 0)
{
    $post_id = $post_id ?: get_the_ID();
    return esc_url(get_post_meta($post_id, 'software_download_url', true));
}

function mtl_render_purchase_buttons($post_id = 0)
{
    $checkout_url = mtl_get_checkout_url($post_id);
    $download_url = mtl_get_download_url($post_id);
    $download_class = 'button button-software-secondary';
    if (!empty($download_url) && empty($checkout_url)) {
        $download_class = 'button button-primary';
    }
    ?>
    <div class="software-cta">
        <?php if (!empty($checkout_url)) : ?>
            <a class="button button-primary" href="<?php echo esc_url($checkout_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Purchase', 'mashiro-tools-lab-theme'); ?></a>
        <?php endif; ?>
        <?php if (!empty($download_url)) : ?>
            <a class="<?php echo esc_attr($download_class); ?>" href="<?php echo esc_url($download_url); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Download', 'mashiro-tools-lab-theme'); ?></a>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * software 投稿の ID をスラッグから解決（post_name 不一致時はパーマリンク URL でも試す）
 */
function mtl_resolve_software_post_id_by_slug($slug)
{
    $slug = trim((string) $slug);
    if ($slug === '') {
        return 0;
    }

    $posts = get_posts([
        'post_type' => 'software',
        'name' => $slug,
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ]);
    if (!empty($posts)) {
        return (int) $posts[0];
    }

    $base = trailingslashit(home_url());
    $candidates = [
        trailingslashit($base . 'software/' . $slug),
    ];
    $encoded_segment = rawurlencode($slug);
    if ($encoded_segment !== $slug) {
        $candidates[] = trailingslashit($base . 'software/' . $encoded_segment);
    }
    foreach ($candidates as $try_url) {
        $id = (int) url_to_postid($try_url);
        if ($id > 0 && get_post_type($id) === 'software') {
            return $id;
        }
    }

    return 0;
}

/**
 * 記事末などにソフト詳細ページへのリンクを出すショートコード。
 *
 * 例: [mtl_remover_link] または [mtl_software_detail_link slug="投稿スラッグ" label="表示文言"]
 *
 * デフォルト slug はフィルター mtl_software_promo_default_slug で変更可（本番パーマリンクに合わせた日本語スラッグ）。
 * ブロックエディタ: 段落・カスタムHTML・ショートコードブロックいずれでも可（[mtl_ は render_block で展開）。
 */
function mtl_software_detail_link_shortcode($atts, $content = null, $tag = '')
{
    $default_slug = (string) apply_filters(
        'mtl_software_promo_default_slug',
        'aiましろりむーばー（ベータ版）'
    );
    $atts = shortcode_atts(
        [
            'slug' => $default_slug,
            'label' => __('AIましろりむーばー（ベータ版）— 詳細・ダウンロード', 'mashiro-tools-lab-theme'),
            'class' => 'mtl-post-software-link',
        ],
        $atts,
        $tag !== '' ? $tag : 'mtl_software_detail_link'
    );

    $slug = trim((string) $atts['slug']);
    if ($slug === '') {
        return '';
    }

    $post_id = mtl_resolve_software_post_id_by_slug($slug);
    if ($post_id <= 0) {
        return '';
    }

    $url = get_permalink($post_id);
    if (!$url) {
        return '';
    }

    $classes = array_filter(array_map('trim', explode(' ', (string) $atts['class'])));
    $class_attr = esc_attr(implode(' ', $classes));

    return '<p class="mtl-post-software-link-wrap"><a class="' . $class_attr . '" href="' . esc_url($url) . '">' . esc_html((string) $atts['label']) . '</a></p>';
}

add_shortcode('mtl_software_detail_link', 'mtl_software_detail_link_shortcode');
add_shortcode('mtl_remover_link', 'mtl_software_detail_link_shortcode');
