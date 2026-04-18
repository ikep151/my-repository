<?php
if (!defined('ABSPATH')) {
    exit;
}
/** Option: テーマが参照するプロフィール用固定ページID */
define('MTL_PROFILE_PAGE_OPTION', 'mtl_profile_page_id');
define('MTL_PROFILE_FIELDS_OPTION', 'mtl_profile_fields');

function mtl_get_profile_page_id()
{
    return (int) get_option(MTL_PROFILE_PAGE_OPTION, 0);
}

function mtl_get_profile_page_url()
{
    $id = mtl_get_profile_page_id();
    return $id > 0 ? get_permalink($id) : '';
}

function mtl_get_profile_fields_default()
{
    return [
        'image_id' => 0,
        'name' => '',
        'age' => '',
        'birthplace' => '',
        'hobby' => '',
        'likes' => '',
        'dislikes' => '',
        'height' => '',
        'weight' => '',
        'personality' => '',
        'catchphrase' => '',
    ];
}

function mtl_get_profile_fields()
{
    $defaults = mtl_get_profile_fields_default();
    $values = get_option(MTL_PROFILE_FIELDS_OPTION, []);
    if (!is_array($values)) {
        return $defaults;
    }
    return array_merge($defaults, $values);
}

/**
 * プロフィール設定で保存した情報をフロント用に表示（プロフィール固定ページのみ）。
 */
function mtl_render_profile_public_block()
{
    $fields = mtl_get_profile_fields();
    $image_id = (int) ($fields['image_id'] ?? 0);

    $rows = [
        ['label' => __('名前', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['name'] ?? '')],
        ['label' => __('年齢', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['age'] ?? '')],
        ['label' => __('出身地', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['birthplace'] ?? '')],
        ['label' => __('趣味', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['hobby'] ?? '')],
        ['label' => __('好きなもの', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['likes'] ?? '')],
        ['label' => __('嫌いなもの', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['dislikes'] ?? '')],
        ['label' => __('身長', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['height'] ?? '')],
        ['label' => __('体重', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['weight'] ?? '')],
        ['label' => __('性格', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['personality'] ?? '')],
        ['label' => __('口癖', 'mashiro-tools-lab-theme'), 'value' => (string) ($fields['catchphrase'] ?? '')],
    ];

    $has_any = $image_id > 0;
    foreach ($rows as $row) {
        if ($row['value'] !== '') {
            $has_any = true;
            break;
        }
    }
    if (!$has_any) {
        return;
    }

    ?>
    <section class="mtl-profile-public" aria-label="<?php esc_attr_e('プロフィール情報', 'mashiro-tools-lab-theme'); ?>">
        <?php if ($image_id > 0) : ?>
            <div class="mtl-profile-public__photo-wrap">
                <?php
                echo wp_get_attachment_image(
                    $image_id,
                    'large',
                    false,
                    [
                        'class' => 'mtl-profile-public__photo',
                        'loading' => 'lazy',
                        'decoding' => 'async',
                        'alt' => '',
                    ]
                );
                ?>
            </div>
        <?php endif; ?>
        <dl class="mtl-profile-public__list">
            <?php foreach ($rows as $row) : ?>
                <div class="mtl-profile-row">
                    <dt class="mtl-profile-row__label"><?php echo esc_html($row['label']); ?></dt>
                    <dd class="mtl-profile-row__value"><?php
                    if ($row['value'] !== '') {
                        echo esc_html($row['value']);
                    } else {
                        echo '<span class="mtl-profile-row__empty">—</span>';
                    }
                    ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>
    <?php
}

function mtl_register_profile_page_setting()
{
    register_setting('mtl_profile_page_settings', MTL_PROFILE_PAGE_OPTION, [
        'type' => 'integer',
        'sanitize_callback' => function ($value) {
            $id = (int) $value;
            if ($id <= 0) {
                return 0;
            }
            $post = get_post($id);
            if (!$post || $post->post_type !== 'page') {
                return 0;
            }
            return $id;
        },
        'default' => 0,
    ]);

    register_setting('mtl_profile_page_settings', MTL_PROFILE_FIELDS_OPTION, [
        'type' => 'array',
        'sanitize_callback' => function ($value) {
            $defaults = mtl_get_profile_fields_default();
            if (!is_array($value)) {
                return $defaults;
            }
            return [
                'image_id' => isset($value['image_id']) ? max(0, (int) $value['image_id']) : 0,
                'name' => sanitize_text_field($value['name'] ?? ''),
                'age' => sanitize_text_field($value['age'] ?? ''),
                'birthplace' => sanitize_text_field($value['birthplace'] ?? ''),
                'hobby' => sanitize_text_field($value['hobby'] ?? ''),
                'likes' => sanitize_text_field($value['likes'] ?? ''),
                'dislikes' => sanitize_text_field($value['dislikes'] ?? ''),
                'height' => sanitize_text_field($value['height'] ?? ''),
                'weight' => sanitize_text_field($value['weight'] ?? ''),
                'personality' => sanitize_text_field($value['personality'] ?? ''),
                'catchphrase' => sanitize_text_field($value['catchphrase'] ?? ''),
            ];
        },
        'default' => mtl_get_profile_fields_default(),
    ]);
}
add_action('admin_init', 'mtl_register_profile_page_setting');

function mtl_enqueue_profile_settings_assets($hook_suffix)
{
    // Load globally in admin to avoid hook/page detection mismatches.
    wp_enqueue_media();
    $admin_js_path = get_template_directory() . '/assets/js/admin-profile-settings.js';
    $admin_js_ver = is_readable($admin_js_path) ? (string) filemtime($admin_js_path) : wp_get_theme()->get('Version');
    wp_enqueue_script(
        'mtl-admin-profile-settings',
        get_template_directory_uri() . '/assets/js/admin-profile-settings.js',
        ['jquery', 'media-editor'],
        $admin_js_ver,
        true
    );
    wp_localize_script('mtl-admin-profile-settings', 'mtlProfileSettings', [
        'mediaTitle' => __('プロフィール画像を選択', 'mashiro-tools-lab-theme'),
        'mediaButton' => __('この画像を使用', 'mashiro-tools-lab-theme'),
        'mediaUnavailable' => __('メディアライブラリを読み込めませんでした。ページを再読み込みしてください。', 'mashiro-tools-lab-theme'),
    ]);
}
add_action('admin_enqueue_scripts', 'mtl_enqueue_profile_settings_assets');

function mtl_add_profile_page_options_menu()
{
    // Editors may not have access to "Settings", so expose the same screen under "Pages".
    add_submenu_page(
        'edit.php?post_type=page',
        __('プロフィール設定', 'mashiro-tools-lab-theme'),
        __('プロフィール設定', 'mashiro-tools-lab-theme'),
        'edit_pages',
        'mtl-profile-page',
        'mtl_render_profile_page_options'
    );
}
add_action('admin_menu', 'mtl_add_profile_page_options_menu');

function mtl_handle_create_profile_page()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('権限がありません。', 'mashiro-tools-lab-theme'));
    }
    check_admin_referer('mtl_create_profile_page');

    $title = isset($_POST['mtl_profile_new_title'])
        ? sanitize_text_field(wp_unslash($_POST['mtl_profile_new_title']))
        : '';
    if ($title === '') {
        $title = __('プロフィール', 'mashiro-tools-lab-theme');
    }

    $slug_raw = isset($_POST['mtl_profile_new_slug']) ? wp_unslash($_POST['mtl_profile_new_slug']) : '';
    $slug = $slug_raw !== '' ? sanitize_title($slug_raw) : '';

    $placeholder = '<!-- wp:paragraph --><p>' . esc_html__('ここにプロフィール本文を書いてください。', 'mashiro-tools-lab-theme') . '</p><!-- /wp:paragraph -->';

    $postarr = [
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_content' => $placeholder,
    ];
    if ($slug !== '') {
        $postarr['post_name'] = $slug;
    }

    $id = wp_insert_post($postarr, true);
    if (is_wp_error($id)) {
        wp_safe_redirect(add_query_arg(
            ['mtl_err' => rawurlencode($id->get_error_message())],
            admin_url('edit.php?post_type=page&page=mtl-profile-page')
        ));
        exit;
    }

    update_option(MTL_PROFILE_PAGE_OPTION, (int) $id);

    wp_safe_redirect(add_query_arg(['mtl_created' => '1'], admin_url('edit.php?post_type=page&page=mtl-profile-page')));
    exit;
}
add_action('admin_post_mtl_create_profile_page', 'mtl_handle_create_profile_page');

function mtl_render_profile_page_options()
{
    if (!current_user_can('edit_pages')) {
        return;
    }

    $current_id = mtl_get_profile_page_id();
    $pages = get_pages([
        'sort_column' => 'post_title',
        'sort_order' => 'ASC',
        'post_status' => ['publish', 'draft', 'private'],
    ]);
    $fields = mtl_get_profile_fields();
    $image_url = '';
    if (!empty($fields['image_id'])) {
        $image_url = wp_get_attachment_image_url((int) $fields['image_id'], 'medium');
        if (!is_string($image_url)) {
            $image_url = '';
        }
    }
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

        <?php if (isset($_GET['mtl_created'])) : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('固定ページを作成し、プロフィール用として設定しました。', 'mashiro-tools-lab-theme'); ?></p></div>
        <?php endif; ?>
        <?php if (!empty($_GET['mtl_err'])) : ?>
            <?php
            $mtl_err_msg = isset($_GET['mtl_err']) ? rawurldecode((string) wp_unslash($_GET['mtl_err'])) : '';
            ?>
            <div class="notice notice-error is-dismissible"><p><?php echo esc_html($mtl_err_msg); ?></p></div>
        <?php endif; ?>
        <?php settings_errors('mtl_profile_page_settings'); ?>

        <p class="description"><?php esc_html_e('メニューやリンクから参照する「プロフィール」用の固定ページを、ここで新規作成するか、既存ページを指定できます。', 'mashiro-tools-lab-theme'); ?></p>
        <p class="description"><strong><?php esc_html_e('注意:', 'mashiro-tools-lab-theme'); ?></strong> <?php esc_html_e('プロフィール画像・各項目・プロフィール用ページの指定は、次のフォームを1回だけ保存してください（別々の保存ボタンに分けないでください）。', 'mashiro-tools-lab-theme'); ?></p>

        <hr>

        <h2><?php esc_html_e('プロフィール情報と表示ページ', 'mashiro-tools-lab-theme'); ?></h2>
        <form method="post" action="options.php">
            <?php settings_fields('mtl_profile_page_settings'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('プロフィール画像', 'mashiro-tools-lab-theme'); ?></th>
                    <td>
                        <input type="hidden" id="mtl_profile_image_id" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[image_id]" value="<?php echo esc_attr((string) (int) $fields['image_id']); ?>">
                        <div id="mtl_profile_image_preview" style="margin-bottom:8px;">
                            <?php if ($image_url !== '') : ?>
                                <img src="<?php echo esc_url($image_url); ?>" alt="" style="max-width:180px;height:auto;border:1px solid #ccd0d4;border-radius:6px;">
                            <?php endif; ?>
                        </div>
                        <button type="button" class="button" id="mtl_profile_image_select"><?php esc_html_e('画像を選択', 'mashiro-tools-lab-theme'); ?></button>
                        <button type="button" class="button" id="mtl_profile_image_remove"><?php esc_html_e('画像を削除', 'mashiro-tools-lab-theme'); ?></button>
                    </td>
                </tr>
                <tr><th scope="row"><label for="mtl_profile_name"><?php esc_html_e('名前', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_name" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[name]" value="<?php echo esc_attr((string) $fields['name']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_age"><?php esc_html_e('年齢', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_age" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[age]" value="<?php echo esc_attr((string) $fields['age']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_birthplace"><?php esc_html_e('出身地', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_birthplace" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[birthplace]" value="<?php echo esc_attr((string) $fields['birthplace']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_hobby"><?php esc_html_e('趣味', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_hobby" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[hobby]" value="<?php echo esc_attr((string) $fields['hobby']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_likes"><?php esc_html_e('好きなもの', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_likes" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[likes]" value="<?php echo esc_attr((string) $fields['likes']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_dislikes"><?php esc_html_e('嫌いなもの', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_dislikes" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[dislikes]" value="<?php echo esc_attr((string) $fields['dislikes']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_height"><?php esc_html_e('身長', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_height" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[height]" value="<?php echo esc_attr((string) $fields['height']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_weight"><?php esc_html_e('体重', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_weight" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[weight]" value="<?php echo esc_attr((string) $fields['weight']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_personality"><?php esc_html_e('性格', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_personality" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[personality]" value="<?php echo esc_attr((string) $fields['personality']); ?>"></td></tr>
                <tr><th scope="row"><label for="mtl_profile_catchphrase"><?php esc_html_e('口癖', 'mashiro-tools-lab-theme'); ?></label></th><td><input type="text" class="regular-text" id="mtl_profile_catchphrase" name="<?php echo esc_attr(MTL_PROFILE_FIELDS_OPTION); ?>[catchphrase]" value="<?php echo esc_attr((string) $fields['catchphrase']); ?>"></td></tr>
                <tr>
                    <th scope="row"><label for="<?php echo esc_attr(MTL_PROFILE_PAGE_OPTION); ?>"><?php esc_html_e('プロフィール用の固定ページ', 'mashiro-tools-lab-theme'); ?></label></th>
                    <td>
                        <select name="<?php echo esc_attr(MTL_PROFILE_PAGE_OPTION); ?>" id="<?php echo esc_attr(MTL_PROFILE_PAGE_OPTION); ?>">
                            <option value="0"><?php esc_html_e('— 選択してください —', 'mashiro-tools-lab-theme'); ?></option>
                            <?php foreach ($pages as $p) : ?>
                                <option value="<?php echo (int) $p->ID; ?>"<?php selected($current_id, (int) $p->ID); ?>>
                                    <?php echo esc_html($p->post_title . ' (' . $p->post_status . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php esc_html_e('フロントでプロフィール一覧を表示する固定ページを選びます。', 'mashiro-tools-lab-theme'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('プロフィール設定を保存', 'mashiro-tools-lab-theme'), 'primary', 'submit', false); ?>
        </form>

        <?php if ($current_id > 0) : ?>
            <?php
            $edit = get_edit_post_link($current_id, 'raw');
            $view = get_permalink($current_id);
            ?>
            <p>
                <strong><?php esc_html_e('現在の設定', 'mashiro-tools-lab-theme'); ?>:</strong>
                <?php echo esc_html(get_the_title($current_id)); ?>
                <?php if ($edit) : ?>
                    — <a href="<?php echo esc_url($edit); ?>"><?php esc_html_e('編集', 'mashiro-tools-lab-theme'); ?></a>
                <?php endif; ?>
                <?php if ($view) : ?>
                    — <a href="<?php echo esc_url($view); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('表示', 'mashiro-tools-lab-theme'); ?></a>
                <?php endif; ?>
            </p>
        <?php else : ?>
            <p><strong><?php esc_html_e('現在の設定', 'mashiro-tools-lab-theme'); ?>:</strong> <?php esc_html_e('未設定', 'mashiro-tools-lab-theme'); ?></p>
        <?php endif; ?>

        <hr>

        <h2><?php esc_html_e('新規に固定ページを作成', 'mashiro-tools-lab-theme'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('mtl_create_profile_page'); ?>
            <input type="hidden" name="action" value="mtl_create_profile_page">
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="mtl_profile_new_title"><?php esc_html_e('ページタイトル', 'mashiro-tools-lab-theme'); ?></label></th>
                    <td>
                        <input type="text" class="regular-text" id="mtl_profile_new_title" name="mtl_profile_new_title" value="<?php echo esc_attr(__('プロフィール', 'mashiro-tools-lab-theme')); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="mtl_profile_new_slug"><?php esc_html_e('スラッグ（任意）', 'mashiro-tools-lab-theme'); ?></label></th>
                    <td>
                        <input type="text" class="regular-text" id="mtl_profile_new_slug" name="mtl_profile_new_slug" value="" placeholder="profile">
                        <p class="description"><?php esc_html_e('空欄の場合はタイトルから自動で付きます。', 'mashiro-tools-lab-theme'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('固定ページを作成して設定', 'mashiro-tools-lab-theme'), 'primary', 'submit', false); ?>
        </form>
    </div>
    <?php
}
