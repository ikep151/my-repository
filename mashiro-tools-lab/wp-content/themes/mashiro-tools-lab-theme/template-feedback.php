<?php
/**
 * Template Name: ご意見・ご感想
 * Template Post Type: page
 * Description: お名前・メール・内容のフォーム（問い合わせテンプレと同様の確認→送信）。送信先は「設定 → 一般」の管理者メールアドレスです。別宛先にしたい場合はフィルター mtl_feedback_mail_to を利用してください。
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$mtl_feedback_status = isset($_GET['mtl_feedback']) ? sanitize_key(wp_unslash($_GET['mtl_feedback'])) : '';
$mtl_feedback_rep = [];

if (!empty($_GET['mtl_fb_edit'])) {
    $mtl_edit_key = preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_GET['mtl_fb_edit']));
    if ($mtl_edit_key !== '') {
        $mtl_edit_payload = get_transient('mtl_fb_pvw_' . $mtl_edit_key);
        if (is_array($mtl_edit_payload)
            && (int) ($mtl_edit_payload['page_id'] ?? 0) === (int) get_queried_object_id()) {
            $mtl_feedback_rep = [
                'name' => (string) ($mtl_edit_payload['name'] ?? ''),
                'email' => (string) ($mtl_edit_payload['email'] ?? ''),
                'message' => (string) ($mtl_edit_payload['message'] ?? ''),
            ];
            delete_transient('mtl_fb_pvw_' . $mtl_edit_key);
            mtl_mail_form_clear_preview_cookie_for_kind('feedback');
        }
    }
}

if (!empty($_GET['mtl_fb_rep'])) {
    $mtl_rep_key = preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_GET['mtl_fb_rep']));
    if ($mtl_rep_key !== '') {
        $mtl_from_rep = get_transient('mtl_fb_rep_' . $mtl_rep_key);
        if (!is_array($mtl_from_rep)) {
            $mtl_from_rep = [];
        } else {
            delete_transient('mtl_fb_rep_' . $mtl_rep_key);
        }
        if ($mtl_feedback_rep === [] && $mtl_from_rep !== []) {
            $mtl_feedback_rep = $mtl_from_rep;
        }
    }
}

$mtl_preview_token = '';
$mtl_preview_data = null;
$mtl_show_preview = false;
if ($mtl_feedback_status === 'preview') {
    $mtl_preview_token = mtl_mail_form_get_preview_token_for_page('feedback');
    if ($mtl_preview_token !== '') {
        $mtl_preview_data = get_transient('mtl_fb_pvw_' . $mtl_preview_token);
        if (is_array($mtl_preview_data)
            && (int) ($mtl_preview_data['page_id'] ?? 0) === (int) get_queried_object_id()) {
            $mtl_show_preview = true;
        } else {
            mtl_mail_form_clear_preview_cookie_for_kind('feedback');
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

            <?php if ($mtl_feedback_status === 'preview' && !$mtl_show_preview) : ?>
                <div class="mtl-contact-notice" role="status" aria-live="polite">
                    <p class="mtl-contact-notice--error"><?php esc_html_e('確認の有効期限が切れたか、既に送信済みです。お手数ですが最初から入力してください。', 'mashiro-tools-lab-theme'); ?></p>
                </div>
            <?php elseif ($mtl_feedback_status !== '') : ?>
                <div class="mtl-contact-notice" role="status" aria-live="polite">
                    <?php
                    switch ($mtl_feedback_status) {
                        case 'sent':
                            echo '<p class="mtl-contact-notice--success">' . esc_html__('送信しました。ありがとうございました。', 'mashiro-tools-lab-theme') . '</p>';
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
            $mtl_feedback_intro = get_post_field('post_content', get_the_ID());
            if (is_string($mtl_feedback_intro) && trim($mtl_feedback_intro) !== '') :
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
                            <dt><?php esc_html_e('ご意見・ご感想', 'mashiro-tools-lab-theme'); ?></dt>
                            <dd><?php echo nl2br(esc_html((string) ($mtl_preview_data['message'] ?? ''))); ?></dd>
                        </div>
                    </dl>
                    <div class="mtl-contact-preview-actions">
                        <form class="mtl-contact-preview-send" method="post" action="<?php echo esc_url(get_permalink()); ?>">
                            <?php wp_nonce_field('mtl_feedback_send_' . $mtl_preview_token, 'mtl_feedback_send_nonce'); ?>
                            <input type="hidden" name="mtl_fb_pvw" value="<?php echo esc_attr($mtl_preview_token); ?>">
                            <button type="submit" name="mtl_feedback_send" value="1" class="button button-primary"><?php esc_html_e('この内容で送信する', 'mashiro-tools-lab-theme'); ?></button>
                        </form>
                        <p class="mtl-contact-preview-back">
                            <a class="button" href="<?php echo esc_url(add_query_arg('mtl_fb_edit', $mtl_preview_token, get_permalink())); ?>"><?php esc_html_e('内容を修正する', 'mashiro-tools-lab-theme'); ?></a>
                        </p>
                    </div>
                </div>
            <?php else : ?>
                <form class="mtl-contact-form" method="post" action="<?php echo esc_url(get_permalink()); ?>">
                    <?php wp_nonce_field('mtl_feedback_form', 'mtl_feedback_nonce'); ?>
                    <p class="mtl-contact-field">
                        <label for="mtl_feedback_name"><?php esc_html_e('お名前', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <input type="text" name="mtl_feedback_name" id="mtl_feedback_name" required maxlength="120" autocomplete="name" value="<?php echo esc_attr((string) ($mtl_feedback_rep['name'] ?? '')); ?>">
                    </p>
                    <p class="mtl-contact-field">
                        <label for="mtl_feedback_email"><?php esc_html_e('メールアドレス', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <input type="email" name="mtl_feedback_email" id="mtl_feedback_email" required maxlength="190" autocomplete="email" value="<?php echo esc_attr((string) ($mtl_feedback_rep['email'] ?? '')); ?>">
                    </p>
                    <p class="mtl-contact-field">
                        <label for="mtl_feedback_message"><?php esc_html_e('ご意見・ご感想', 'mashiro-tools-lab-theme'); ?> <span class="mtl-contact-required" aria-hidden="true">*</span></label>
                        <textarea name="mtl_feedback_message" id="mtl_feedback_message" required rows="8" maxlength="8000"><?php echo esc_textarea((string) ($mtl_feedback_rep['message'] ?? '')); ?></textarea>
                    </p>
                    <p class="mtl-contact-actions">
                        <button type="submit" name="mtl_feedback_preview" value="1" class="button button-primary"><?php esc_html_e('確認画面へ', 'mashiro-tools-lab-theme'); ?></button>
                    </p>
                </form>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
<?php endif; ?>

<?php get_footer(); ?>
