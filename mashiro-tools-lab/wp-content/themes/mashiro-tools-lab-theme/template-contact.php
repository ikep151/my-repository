<?php
/**
 * Template Name: 問い合わせ
 * Template Post Type: page
 * Description: お名前・メール・内容のシンプルな問い合わせフォーム。確認画面の後に送信します。送信先は「設定 → 一般」の管理者メールアドレスです。
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$mtl_contact_status = isset($_GET['mtl_contact']) ? sanitize_key(wp_unslash($_GET['mtl_contact'])) : '';
$mtl_contact_rep = [];

if (!empty($_GET['mtl_cf_edit'])) {
    $mtl_edit_key = preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_GET['mtl_cf_edit']));
    if ($mtl_edit_key !== '') {
        $mtl_edit_payload = get_transient('mtl_cf_pvw_' . $mtl_edit_key);
        if (is_array($mtl_edit_payload)
            && (int) ($mtl_edit_payload['page_id'] ?? 0) === (int) get_queried_object_id()) {
            $mtl_contact_rep = [
                'name' => (string) ($mtl_edit_payload['name'] ?? ''),
                'email' => (string) ($mtl_edit_payload['email'] ?? ''),
                'message' => (string) ($mtl_edit_payload['message'] ?? ''),
            ];
            delete_transient('mtl_cf_pvw_' . $mtl_edit_key);
            mtl_mail_form_clear_preview_cookie_for_kind('contact');
        }
    }
}

if (!empty($_GET['mtl_cf_rep'])) {
    $mtl_rep_key = preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_GET['mtl_cf_rep']));
    if ($mtl_rep_key !== '') {
        $mtl_from_rep = get_transient('mtl_cf_rep_' . $mtl_rep_key);
        if (!is_array($mtl_from_rep)) {
            $mtl_from_rep = [];
        } else {
            delete_transient('mtl_cf_rep_' . $mtl_rep_key);
        }
        if ($mtl_contact_rep === [] && $mtl_from_rep !== []) {
            $mtl_contact_rep = $mtl_from_rep;
        }
    }
}

$mtl_preview_token = '';
$mtl_preview_data = null;
$mtl_show_preview = false;
if ($mtl_contact_status === 'preview') {
    $mtl_preview_token = mtl_mail_form_get_preview_token_for_page('contact');
    if ($mtl_preview_token !== '') {
        $mtl_preview_data = get_transient('mtl_cf_pvw_' . $mtl_preview_token);
        if (is_array($mtl_preview_data)
            && (int) ($mtl_preview_data['page_id'] ?? 0) === (int) get_queried_object_id()) {
            $mtl_show_preview = true;
        } else {
            mtl_mail_form_clear_preview_cookie_for_kind('contact');
        }
    }
}
?>
<?php if (have_posts()) : ?>
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('page-content mtl-contact-page'); ?>>
            <header class="page-content-header">
                <h1><?php the_title(); ?></h1>
            </header>

            <?php if ($mtl_contact_status === 'preview' && !$mtl_show_preview) : ?>
                <div class="mtl-contact-notice" role="status" aria-live="polite">
                    <p class="mtl-contact-notice--error"><?php esc_html_e('確認の有効期限が切れたか、既に送信済みです。お手数ですが最初から入力してください。', 'mashiro-tools-lab-theme'); ?></p>
                </div>
            <?php elseif ($mtl_contact_status !== '') : ?>
                <div class="mtl-contact-notice" role="status" aria-live="polite">
                    <?php
                    switch ($mtl_contact_status) {
                        case 'sent':
                            echo '<p class="mtl-contact-notice--success">' . esc_html__('送信しました。返信までしばらくお待ちください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'validation':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('入力内容に不備があります。各項目をご確認ください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'policy':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('送信できない内容です（使えないメール、リンクの過多、お名前の形式など）。内容を修正してお試しください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'nonce':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('セッションの有効期限が切れました。もう一度送信してください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'expired':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('確認データの有効期限が切れました。もう一度入力してください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'rate':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('送信が続いています。しばらく時間をおいてから再度お試しください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'failed':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('送信に失敗しました。時間をおいて再度お試しください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        case 'config':
                            echo '<p class="mtl-contact-notice--error">' . esc_html__('メール送信の設定に問題があります。サイト管理者にお問い合わせください。', 'mashiro-tools-lab-theme') . '</p>';
                            break;
                        default:
                            break;
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php
            $mtl_contact_intro = get_post_field('post_content', get_the_ID());
            if (is_string($mtl_contact_intro) && trim($mtl_contact_intro) !== '') :
                ?>
                <div class="page-content-body mtl-contact-intro"><?php the_content(); ?></div>
            <?php endif; ?>

            <?php if ($mtl_show_preview && is_array($mtl_preview_data)) : ?>
                <div class="mtl-contact-preview">
                    <?php if (!empty($_GET['mtl_mail_failed'])) : ?>
                        <div class="mtl-contact-notice mtl-contact-notice--inline" role="status" aria-live="polite">
                            <p class="mtl-contact-notice--error"><?php esc_html_e('送信に失敗しました。ネットワークやメール設定をご確認のうえ、再度「この内容で送信する」をお試しください。', 'mashiro-tools-lab-theme'); ?></p>
                        </div>
                    <?php endif; ?>
                    <p class="mtl-contact-preview-lead"><?php esc_html_e('以下の内容で送信します。よろしければ「この内容で送信する」を押してください。', 'mashiro-tools-lab-theme'); ?></p>
                    <dl class="mtl-contact-preview-list">
                        <div class="mtl-contact-preview-row">
                            <dt><?php esc_html_e('お名前', 'mashiro-tools-lab-theme'); ?></dt>
                            <dd><?php echo esc_html((string) ($mtl_preview_data['name'] ?? '')); ?></dd>
                        </div>
                        <div class="mtl-contact-preview-row">
                            <dt><?php esc_html_e('メールアドレス', 'mashiro-tools-lab-theme'); ?></dt>
                            <dd><?php echo esc_html((string) ($mtl_preview_data['email'] ?? '')); ?></dd>
                        </div>
                        <div class="mtl-contact-preview-row mtl-contact-preview-row--message">
                            <dt><?php esc_html_e('お問い合わせ内容', 'mashiro-tools-lab-theme'); ?></dt>
                            <dd><?php echo nl2br(esc_html((string) ($mtl_preview_data['message'] ?? ''))); ?></dd>
                        </div>
                    </dl>
                    <div class="mtl-contact-preview-actions">
                        <form class="mtl-contact-preview-send" method="post" action="<?php echo esc_url(get_permalink()); ?>">
                            <?php wp_nonce_field('mtl_contact_send_' . $mtl_preview_token, 'mtl_contact_send_nonce'); ?>
                            <input type="hidden" name="mtl_cf_pvw" value="<?php echo esc_attr($mtl_preview_token); ?>">
                            <button type="submit" name="mtl_contact_send" value="1" class="button button-primary"><?php esc_html_e('この内容で送信する', 'mashiro-tools-lab-theme'); ?></button>
                        </form>
                        <p class="mtl-contact-preview-back">
                            <a class="button" href="<?php echo esc_url(add_query_arg('mtl_cf_edit', $mtl_preview_token, get_permalink())); ?>"><?php esc_html_e('内容を修正する', 'mashiro-tools-lab-theme'); ?></a>
                        </p>
                    </div>
                </div>
            <?php else : ?>
                <form class="mtl-contact-form" method="post" action="<?php echo esc_url(get_permalink()); ?>">
                    <?php wp_nonce_field('mtl_contact_form', 'mtl_contact_nonce'); ?>
                    <p class="mtl-contact-field">
                        <label for="mtl_contact_name"><?php esc_html_e('お名前', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <input type="text" name="mtl_contact_name" id="mtl_contact_name" required maxlength="120" autocomplete="name" value="<?php echo esc_attr((string) ($mtl_contact_rep['name'] ?? '')); ?>">
                    </p>
                    <p class="mtl-contact-field">
                        <label for="mtl_contact_email"><?php esc_html_e('メールアドレス', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <input type="email" name="mtl_contact_email" id="mtl_contact_email" required maxlength="190" autocomplete="email" value="<?php echo esc_attr((string) ($mtl_contact_rep['email'] ?? '')); ?>">
                    </p>
                    <p class="mtl-contact-field">
                        <label for="mtl_contact_message"><?php esc_html_e('お問い合わせ内容', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <textarea name="mtl_contact_message" id="mtl_contact_message" required rows="8" maxlength="8000"><?php echo esc_textarea((string) ($mtl_contact_rep['message'] ?? '')); ?></textarea>
                    </p>
                    <p class="mtl-contact-actions">
                        <button type="submit" name="mtl_contact_preview" value="1" class="button button-primary"><?php esc_html_e('確認画面へ', 'mashiro-tools-lab-theme'); ?></button>
                    </p>
                </form>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
<?php endif; ?>

<?php get_footer(); ?>
