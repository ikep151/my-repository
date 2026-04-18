<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * 問い合わせ／ご意見フォームの GET パラメータをクエリ変数に登録する。
 */
function mtl_register_mail_form_query_vars($vars)
{
    $vars[] = 'mtl_contact';
    $vars[] = 'mtl_cf_pvw';
    $vars[] = 'mtl_cf_rep';
    $vars[] = 'mtl_cf_edit';
    $vars[] = 'mtl_mail_failed';
    $vars[] = 'mtl_feedback';
    $vars[] = 'mtl_fb_pvw';
    $vars[] = 'mtl_fb_rep';
    $vars[] = 'mtl_fb_edit';

    return $vars;
}
add_filter('query_vars', 'mtl_register_mail_form_query_vars');

/**
 * 上記パラメータ付きの URL を canonical リダイレクトで別 URL に寄せない。
 * パラメータが落ちると確認画面用のトークンが消え、プレビューが表示されない。
 *
 * @param string|false $redirect_url
 * @return string|false
 */
function mtl_prevent_canonical_strip_mail_form_query($redirect_url, $requested_url)
{
    unset($requested_url);
    $keys = [
        'mtl_contact',
        'mtl_cf_pvw',
        'mtl_cf_rep',
        'mtl_cf_edit',
        'mtl_mail_failed',
        'mtl_feedback',
        'mtl_fb_pvw',
        'mtl_fb_rep',
        'mtl_fb_edit',
    ];
    foreach ($keys as $key) {
        if (isset($_GET[$key])) {
            return false;
        }
    }

    return $redirect_url;
}
add_filter('redirect_canonical', 'mtl_prevent_canonical_strip_mail_form_query', 10, 2);

/**
 * メール送信フローを持つ固定ページテンプレート種別。未該当は空文字。
 *
 * @return string ''|'contact'|'feedback'
 */
function mtl_mail_form_page_kind()
{
    if (!is_singular('page')) {
        return '';
    }

    $slug = get_page_template_slug();
    if ($slug === 'template-contact.php') {
        return 'contact';
    }
    if ($slug === 'template-feedback.php') {
        return 'feedback';
    }

    return '';
}

/**
 * @return array<string, string>|null
 */
function mtl_mail_form_config($kind)
{
    if ($kind === 'contact') {
        return [
            'status_q' => 'mtl_contact',
            'pvw_q' => 'mtl_cf_pvw',
            'rep_q' => 'mtl_cf_rep',
            'edit_q' => 'mtl_cf_edit',
            'pvw_t' => 'mtl_cf_pvw_',
            'rep_t' => 'mtl_cf_rep_',
            'preview_cookie' => 'mtl_cf_pv',
            'nonce_form' => 'mtl_contact_form',
            'nonce_field' => 'mtl_contact_nonce',
            'nonce_send_field' => 'mtl_contact_send_nonce',
            'nonce_send_prefix' => 'mtl_contact_send_',
            'post_preview' => 'mtl_contact_preview',
            'post_send' => 'mtl_contact_send',
            'post_pvw_field' => 'mtl_cf_pvw',
            'name' => 'mtl_contact_name',
            'email' => 'mtl_contact_email',
            'message' => 'mtl_contact_message',
            'subject_tag' => __('お問い合わせ', 'mashiro-tools-lab-theme'),
            'body_intro' => __('お問い合わせフォームから送信されました。', 'mashiro-tools-lab-theme'),
            'body_message_label' => __('お問い合わせ内容', 'mashiro-tools-lab-theme'),
        ];
    }
    if ($kind === 'feedback') {
        return [
            'status_q' => 'mtl_feedback',
            'pvw_q' => 'mtl_fb_pvw',
            'rep_q' => 'mtl_fb_rep',
            'edit_q' => 'mtl_fb_edit',
            'pvw_t' => 'mtl_fb_pvw_',
            'rep_t' => 'mtl_fb_rep_',
            'preview_cookie' => 'mtl_fb_pv',
            'nonce_form' => 'mtl_feedback_form',
            'nonce_field' => 'mtl_feedback_nonce',
            'nonce_send_field' => 'mtl_feedback_send_nonce',
            'nonce_send_prefix' => 'mtl_feedback_send_',
            'post_preview' => 'mtl_feedback_preview',
            'post_send' => 'mtl_feedback_send',
            'post_pvw_field' => 'mtl_fb_pvw',
            'name' => 'mtl_feedback_name',
            'email' => 'mtl_feedback_email',
            'message' => 'mtl_feedback_message',
            'subject_tag' => __('ご意見・ご感想', 'mashiro-tools-lab-theme'),
            'body_intro' => __('ご意見・ご感想フォームから送信されました。', 'mashiro-tools-lab-theme'),
            'body_message_label' => __('ご意見・ご感想の内容', 'mashiro-tools-lab-theme'),
        ];
    }

    return null;
}

/**
 * 確認画面用トークンを HttpOnly Cookie に保存（URL に載せない。CDN／canonical でパラメータが落ちる対策）。
 *
 * @param string $cookie_name
 * @param string $token
 */
function mtl_mail_form_set_preview_cookie($cookie_name, $token)
{
    $cookie_name = (string) $cookie_name;
    $token = preg_replace('/[^a-zA-Z0-9]/', '', (string) $token);
    if ($cookie_name === '' || $token === '') {
        return;
    }

    $path = (defined('COOKIEPATH') && is_string(COOKIEPATH) && COOKIEPATH !== '') ? COOKIEPATH : '/';
    $domain = '';
    if (defined('COOKIE_DOMAIN') && is_string(COOKIE_DOMAIN) && COOKIE_DOMAIN !== '') {
        $domain = COOKIE_DOMAIN;
    }

    setcookie($cookie_name, $token, [
        'expires' => time() + 15 * MINUTE_IN_SECONDS,
        'path' => $path,
        'domain' => $domain,
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[$cookie_name] = $token;
}

/**
 * @param string $cookie_name
 */
function mtl_mail_form_clear_preview_cookie($cookie_name)
{
    $cookie_name = (string) $cookie_name;
    if ($cookie_name === '') {
        return;
    }

    $path = (defined('COOKIEPATH') && is_string(COOKIEPATH) && COOKIEPATH !== '') ? COOKIEPATH : '/';
    $domain = '';
    if (defined('COOKIE_DOMAIN') && is_string(COOKIE_DOMAIN) && COOKIE_DOMAIN !== '') {
        $domain = COOKIE_DOMAIN;
    }

    setcookie($cookie_name, '', [
        'expires' => time() - YEAR_IN_SECONDS,
        'path' => $path,
        'domain' => $domain,
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[$cookie_name]);
}

/**
 * @param string $kind 'contact'|'feedback'
 */
function mtl_mail_form_clear_preview_cookie_for_kind($kind)
{
    $cfg = mtl_mail_form_config($kind);
    if ($cfg !== null && !empty($cfg['preview_cookie'])) {
        mtl_mail_form_clear_preview_cookie($cfg['preview_cookie']);
    }
}

/**
 * Cookie を優先し、なければ GET（旧 URL 互換）。
 *
 * @param string $kind 'contact'|'feedback'
 * @return string
 */
function mtl_mail_form_get_preview_token_for_page($kind)
{
    $cfg = mtl_mail_form_config($kind);
    if ($cfg === null) {
        return '';
    }

    $cookie_name = isset($cfg['preview_cookie']) ? (string) $cfg['preview_cookie'] : '';
    if ($cookie_name !== '' && !empty($_COOKIE[$cookie_name])) {
        $t = preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_COOKIE[$cookie_name]));
        if ($t !== '') {
            return $t;
        }
    }

    $pvw_q = $cfg['pvw_q'];
    if (!empty($_GET[$pvw_q])) {
        return preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_GET[$pvw_q]));
    }

    return '';
}

/**
 * @return bool
 */
function mtl_is_contact_page_template()
{
    return mtl_mail_form_page_kind() === 'contact';
}

/**
 * @return string
 */
function mtl_contact_client_ip()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return (string) $_SERVER['HTTP_CLIENT_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);

        return trim($parts[0]);
    }

    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
}

/**
 * @param string $text
 * @return int
 */
function mtl_contact_text_length($text)
{
    if (function_exists('mb_strlen')) {
        return (int) mb_strlen($text, 'UTF-8');
    }

    return strlen($text);
}

function mtl_contact_quota_transient_key($ip, $page_id)
{
    return 'mtl_cf_q_' . md5($ip . '|' . (string) $page_id . '|' . gmdate('YmdH'));
}

function mtl_contact_quota_count($ip, $page_id)
{
    return (int) get_transient(mtl_contact_quota_transient_key($ip, $page_id));
}

function mtl_contact_quota_increment($ip, $page_id)
{
    $key = mtl_contact_quota_transient_key($ip, $page_id);
    $n = (int) get_transient($key);
    $n++;
    set_transient($key, $n, HOUR_IN_SECONDS);

    return $n;
}

function mtl_contact_url_occurrences($text)
{
    $n = preg_match_all('#https?://[^\s<>\]"\'()]+#i', $text);
    $n = is_int($n) ? $n : 0;
    $w = preg_match_all('#\bwww\.[^\s<>\]"\'()]+#i', $text);
    $w = is_int($w) ? $w : 0;

    return $n + $w;
}

function mtl_contact_default_blocked_email_domains()
{
    return [
        'mailinator.com',
        'guerrillamail.com',
        'guerrillamailblock.com',
        'sharklasers.com',
        'pokemail.net',
        'spam4.me',
        'tempmail.com',
        'temp-mail.org',
        'discardmail.com',
        'discard.email',
        'yopmail.com',
        'yopmail.fr',
        '10minutemail.com',
        '10minutemail.net',
        'trashmail.com',
        'trashmail.net',
        'getnada.com',
        'fakeinbox.com',
        'mohmal.com',
        'maildrop.cc',
    ];
}

function mtl_contact_email_domain_is_blocked($email, $page_id)
{
    $at = strrchr(strtolower($email), '@');
    if ($at === false || $at === '@') {
        return false;
    }
    $domain = substr($at, 1);
    $blocked = apply_filters('mtl_contact_blocked_email_domains', mtl_contact_default_blocked_email_domains(), $page_id);
    if (!is_array($blocked)) {
        return false;
    }
    foreach ($blocked as $bad) {
        if (!is_string($bad) || $bad === '') {
            continue;
        }
        $bad = strtolower($bad);
        if ($domain === $bad) {
            return true;
        }
        $suffix = '.' . $bad;
        if (strlen($domain) > strlen($bad) && substr($domain, -strlen($suffix)) === $suffix) {
            return true;
        }
    }

    return false;
}

/**
 * 迷惑メールの典型的パターン（プレビュー前）。
 *
 * @return null|string null=問題なし, 'policy'（再入力を促す）
 */
function mtl_contact_scan_content_policy($name, $email, $message, $page_id)
{
    $max_urls = (int) apply_filters('mtl_contact_max_urls_in_submission', 5, $page_id);
    if ($max_urls >= 0) {
        $blob = $name . "\n" . $message;
        if (mtl_contact_url_occurrences($blob) > $max_urls) {
            return 'policy';
        }
    }

    if (mtl_contact_email_domain_is_blocked($email, $page_id)) {
        return 'policy';
    }

    $name_trim = trim($name);
    if ($name_trim !== '' && preg_match('/^[\w.%+\-]+@[\w.\-]+\.[a-z]{2,}$/i', $name_trim)) {
        return 'policy';
    }

    if (preg_match('/\[url\s*=/i', $message) || preg_match('/\[img\s*=/i', $message)) {
        return 'policy';
    }

    $patterns = apply_filters('mtl_contact_spam_phrase_regexes', [], $page_id);
    if (is_array($patterns)) {
        foreach ($patterns as $rx) {
            if (!is_string($rx) || $rx === '') {
                continue;
            }
            $match = @preg_match($rx, $message);
            if ($match === 1) {
                return 'policy';
            }
        }
    }

    return null;
}

/**
 * 最終送信直前: 同一内容の短時間再送は成功に見せる（二重送信対策）。
 * プレビュー表示から N 秒未満の送信でメールを送らない挙動は、誤ってメール未送信のまま
 * 「送信しました」になるため既定では使わない。必要ならフィルター mtl_contact_min_seconds_before_send で秒数を指定。
 *
 * @param array<string, mixed> $payload
 */
function mtl_contact_should_fake_success_after_preview($payload, $ip, $page_id, $email, $message)
{
    $min_sec = (int) apply_filters('mtl_contact_min_seconds_before_send', 0, $page_id);
    if ($min_sec > 0) {
        $created = (int) ($payload['created'] ?? 0);
        if ($created > 0 && (time() - $created) < $min_sec) {
            return true;
        }
    }

    $dup_key = 'mtl_cf_dup_' . md5($ip . '|' . (string) $page_id . '|' . md5(strtolower($email) . "\n" . $message));
    if (get_transient($dup_key)) {
        return true;
    }

    return false;
}

function mtl_handle_contact_form_post()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }

    $kind = mtl_mail_form_page_kind();
    $cfg = is_string($kind) && $kind !== '' ? mtl_mail_form_config($kind) : null;
    if ($cfg === null) {
        return;
    }

    $sq = $cfg['status_q'];
    $rep_q = $cfg['rep_q'];
    $pvw_t = $cfg['pvw_t'];
    $rep_t = $cfg['rep_t'];

    if (empty($_POST[$cfg['post_preview']]) && empty($_POST[$cfg['post_send']])) {
        return;
    }

    $page_id = (int) get_queried_object_id();
    $redirect_base = get_permalink($page_id);
    if (!is_string($redirect_base) || $redirect_base === '') {
        return;
    }

    $redirect_status = static function ($status) use ($redirect_base, $sq) {
        return add_query_arg($sq, $status, $redirect_base);
    };

    // --- 最終送信（確認画面から） ---
    if (!empty($_POST[$cfg['post_send']])) {
        $pvw_field = $cfg['post_pvw_field'];
        $pvw_token = isset($_POST[$pvw_field]) ? preg_replace('/[^a-zA-Z0-9]/', '', (string) wp_unslash($_POST[$pvw_field])) : '';
        $send_nonce_field = $cfg['nonce_send_field'];
        $preview_cookie = isset($cfg['preview_cookie']) ? (string) $cfg['preview_cookie'] : '';

        if ($pvw_token === ''
            || !isset($_POST[$send_nonce_field])
            || !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST[$send_nonce_field])),
                $cfg['nonce_send_prefix'] . $pvw_token
            )) {
            if ($preview_cookie !== '' && $pvw_token !== '') {
                mtl_mail_form_clear_preview_cookie($preview_cookie);
            }
            wp_safe_redirect($redirect_status('nonce'));
            exit;
        }

        $payload = get_transient($pvw_t . $pvw_token);
        if (!is_array($payload)
            || (int) ($payload['page_id'] ?? 0) !== $page_id
            || !isset($payload['name'], $payload['email'], $payload['message'])) {
            if ($preview_cookie !== '') {
                mtl_mail_form_clear_preview_cookie($preview_cookie);
            }
            wp_safe_redirect($redirect_status('expired'));
            exit;
        }

        $name = (string) $payload['name'];
        $email = (string) $payload['email'];
        $message = (string) $payload['message'];

        $ip = mtl_contact_client_ip();

        if (mtl_contact_should_fake_success_after_preview($payload, $ip, $page_id, $email, $message)) {
            delete_transient($pvw_t . $pvw_token);
            if ($preview_cookie !== '') {
                mtl_mail_form_clear_preview_cookie($preview_cookie);
            }
            wp_safe_redirect($redirect_status('sent'));
            exit;
        }

        $rate_key = 'mtl_cf_' . md5($ip . '|' . (string) $page_id);
        if (get_transient($rate_key)) {
            wp_safe_redirect($redirect_status('rate'));
            exit;
        }

        $admin_to = get_option('admin_email');
        if ($kind === 'feedback') {
            $to = apply_filters('mtl_feedback_mail_to', $admin_to, $page_id);
        } else {
            $to = apply_filters('mtl_contact_mail_to', $admin_to, $page_id);
        }
        if (!is_string($to) || !is_email($to)) {
            wp_safe_redirect($redirect_status('config'));
            exit;
        }

        $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $subject = sprintf('[%s] %s', $site_name, $cfg['subject_tag']);

        $body = implode(
            "\n",
            [
                $cfg['body_intro'],
                '',
                __('お名前', 'mashiro-tools-lab-theme') . ': ' . $name,
                __('メールアドレス', 'mashiro-tools-lab-theme') . ': ' . $email,
                '',
                $cfg['body_message_label'] . ':',
                $message,
                '',
                '—',
                home_url('/'),
            ]
        );

        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $email,
        ];

        $sent = wp_mail($to, wp_encode_emoji($subject), $body, $headers);

        if ($sent) {
            $dup_key = 'mtl_cf_dup_' . md5($ip . '|' . (string) $page_id . '|' . md5(strtolower($email) . "\n" . $message));
            set_transient($dup_key, 1, HOUR_IN_SECONDS);
            delete_transient($pvw_t . $pvw_token);
            if ($preview_cookie !== '') {
                mtl_mail_form_clear_preview_cookie($preview_cookie);
            }
            set_transient($rate_key, 1, 2 * MINUTE_IN_SECONDS);
            wp_safe_redirect($redirect_status('sent'));
        } else {
            if ($preview_cookie !== '') {
                mtl_mail_form_set_preview_cookie($preview_cookie, $pvw_token);
            }
            wp_safe_redirect(add_query_arg(
                [
                    $sq => 'preview',
                    'mtl_mail_failed' => '1',
                ],
                $redirect_base
            ));
        }
        exit;
    }

    // --- 確認画面へ（入力の検証と仮保存） ---
    $nonce_field = $cfg['nonce_field'];
    if (!isset($_POST[$nonce_field])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[$nonce_field])), $cfg['nonce_form'])) {
        wp_safe_redirect($redirect_status('nonce'));
        exit;
    }

    $name = isset($_POST[$cfg['name']]) ? sanitize_text_field(wp_unslash($_POST[$cfg['name']])) : '';
    $email = isset($_POST[$cfg['email']]) ? sanitize_email(wp_unslash($_POST[$cfg['email']])) : '';
    $message = isset($_POST[$cfg['message']]) ? sanitize_textarea_field(wp_unslash($_POST[$cfg['message']])) : '';

    if ($name === '' || mtl_contact_text_length($name) > 120
        || $email === '' || !is_email($email)
        || $message === '' || mtl_contact_text_length($message) > 8000) {
        $rep_key = wp_generate_password(12, false, false);
        set_transient(
            $rep_t . $rep_key,
            [
                'name' => $name,
                'email' => $email,
                'message' => $message,
            ],
            15 * MINUTE_IN_SECONDS
        );
        wp_safe_redirect(add_query_arg(
            [
                $sq => 'validation',
                $rep_q => $rep_key,
            ],
            $redirect_base
        ));
        exit;
    }

    $policy = mtl_contact_scan_content_policy($name, $email, $message, $page_id);
    if ($policy === 'silent') {
        $policy = 'policy';
    }
    if ($policy === 'policy') {
        $rep_key = wp_generate_password(12, false, false);
        set_transient(
            $rep_t . $rep_key,
            [
                'name' => $name,
                'email' => $email,
                'message' => $message,
            ],
            15 * MINUTE_IN_SECONDS
        );
        wp_safe_redirect(add_query_arg(
            [
                $sq => 'policy',
                $rep_q => $rep_key,
            ],
            $redirect_base
        ));
        exit;
    }

    $ip = mtl_contact_client_ip();
    $max_hourly = (int) apply_filters('mtl_contact_max_form_actions_per_hour', 18, $page_id);
    if ($max_hourly > 0) {
        if (mtl_contact_quota_count($ip, $page_id) >= $max_hourly) {
            wp_safe_redirect($redirect_status('rate'));
            exit;
        }
        mtl_contact_quota_increment($ip, $page_id);
    }

    $pvw_token = wp_generate_password(16, false, false);
    set_transient(
        $pvw_t . $pvw_token,
        [
            'page_id' => $page_id,
            'name' => $name,
            'email' => $email,
            'message' => $message,
            'created' => time(),
        ],
        15 * MINUTE_IN_SECONDS
    );

    $preview_cookie = isset($cfg['preview_cookie']) ? (string) $cfg['preview_cookie'] : '';
    if ($preview_cookie !== '') {
        mtl_mail_form_set_preview_cookie($preview_cookie, $pvw_token);
    }

    wp_safe_redirect(add_query_arg($sq, 'preview', $redirect_base));
    exit;
}
add_action('template_redirect', 'mtl_handle_contact_form_post', 5);

