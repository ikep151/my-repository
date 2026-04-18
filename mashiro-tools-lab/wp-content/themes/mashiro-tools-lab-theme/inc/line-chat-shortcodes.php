<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ましろ博士の開発者ブログ用: ましろ博士 × RINGO の LINE 風会話ショートコード
 *
 * 使い方（投稿本文）:
 * [mtl_line_chat]
 * [mtl_hakase]今日はビルドが通ったよ〜。[/mtl_hakase]
 * [mtl_ringo]ピコッ、了解です。デプロイログ異常なし。[/mtl_ringo]
 * [/mtl_line_chat]
 * （博士＝左、RINGO＝右）
 *
 * ラッパーなしでも [mtl_hakase]…[/mtl_hakase] だけ利用可（余白はやや狭め）。
 *
 * 手早く入れたいとき: ブロックエディタで「パターン」→ カテゴリ「ましろラボ」→「博士×RINGO 会話」
 */
function mtl_line_chat_asset_version($path)
{
    $v = '0';
    if (is_readable($path)) {
        $v = (string) filemtime($path);
        $v .= 's' . (string) filesize($path);
    }
    $theme = wp_get_theme();
    if ($theme->exists()) {
        $v .= '-' . $theme->get('Version');
    }

    return $v;
}

/**
 * line-chat の CSS / JS の ?ver= …
 * line-chat.css の mtime だけだと抜けないキャッシュ（ブラウザ・CDN・プロキシ）があるため、
 * 同機能の PHP / baseline JS の mtime と style の Version も混ぜる。
 *
 * @param string $path 後方互換（未使用。呼び出し側は従来どおり line-chat.css のパスを渡してよい）
 */
function mtl_line_chat_css_query_ver($path = '')
{
    unset($path);
    $theme_dir = get_template_directory();
    $parts = [];
    foreach (
        [
            $theme_dir . '/assets/css/line-chat.css',
            $theme_dir . '/inc/line-chat-shortcodes.php',
            $theme_dir . '/assets/js/mtl-line-chat-baseline.js',
        ] as $file
    ) {
        $parts[] = is_readable($file) ? (string) filemtime($file) : '0';
    }
    $theme = wp_get_theme();
    $parts[] = $theme->exists() ? (string) $theme->get('Version') : '0';
    $parts[] = 'r23';

    return implode('-', $parts);
}

/**
 * line-chat.css がキャッシュ・結合で古い／負けるとき用。HTML 内インラインに付くため優先度高め。
 */
function mtl_line_chat_critical_inline_css()
{
    // 色・レイアウトは line-chat.css を正本にし、ここは端末差分と「他CSSより後に出るインライン」で確実に効かせる補正。
    $filter_fix = '.mtl-line-msg--hakase .mtl-line-msg__bubble::before,.mtl-line-msg--ringo .mtl-line-msg__bubble::before{filter:none!important;}';
    // emph クラス付きを優先（親ラッパの font:inherit より詳細度で勝つ）
    $emph = '.mtl-line-chat .mtl-line-msg__bubble :is(strong.mtl-line-msg__emph,b.mtl-line-msg__emph){font-weight:900!important;font-style:normal!important;font-synthesis:weight!important;color:#fff!important;letter-spacing:.03em!important;text-shadow:0 .06em 0 rgba(0,12,40,.45),0 0 .75em rgba(255,255,255,.22)!important;}';
    $emph_accent = '.mtl-line-chat .mtl-line-msg__bubble :is(strong.mtl-line-msg__emph.mtl-line-msg__accent,strong.mtl-line-msg__accent.mtl-line-msg__emph,b.mtl-line-msg__emph.mtl-line-msg__accent,b.mtl-line-msg__accent.mtl-line-msg__emph){color:#5cadff!important;}';
    $strong_fallback = '.mtl-line-chat .mtl-line-msg__bubble strong:not(.mtl-line-msg__emph):not(.mtl-line-msg__accent),.mtl-line-chat .mtl-line-msg__bubble b:not(.mtl-line-msg__emph):not(.mtl-line-msg__accent){font-weight:800!important;color:#fff!important;letter-spacing:.03em!important;text-shadow:0 .06em 0 rgba(0,12,40,.45),0 0 .75em rgba(255,255,255,.22)!important;}';
    $accent_only = '.mtl-line-chat .mtl-line-msg__bubble strong.mtl-line-msg__accent:not(.mtl-line-msg__emph),.mtl-line-chat .mtl-line-msg__bubble b.mtl-line-msg__accent:not(.mtl-line-msg__emph){font-weight:800!important;color:#5cadff!important;letter-spacing:.03em!important;text-shadow:0 .06em 0 rgba(0,12,40,.45),0 0 .75em rgba(255,255,255,.22)!important;}';

    return $filter_fix . $emph . $emph_accent . $strong_fallback . $accent_only;
}

/**
 * 吹き出し内 strong/b に mtl-line-msg__emph を付与（親の font:inherit 等の詳細度対策）。
 *
 * @param DOMElement $el
 */
function mtl_line_chat_append_emph_class_to_dom_element($el)
{
    if (!$el instanceof DOMElement) {
        return;
    }
    $tag = strtolower($el->tagName);
    if ($tag !== 'strong' && $tag !== 'b') {
        return;
    }
    $class = $el->getAttribute('class');
    if (strpos($class, 'mtl-line-msg__emph') !== false) {
        return;
    }
    $el->setAttribute('class', trim($class . ' mtl-line-msg__emph'));
}

/**
 * @param string $content
 * @return string
 */
function mtl_line_chat_ensure_emph_class_on_bubble_tags($content)
{
    if (!is_string($content) || $content === '' || strpos($content, 'mtl-line-msg__bubble') === false) {
        return $content;
    }
    if (!class_exists('DOMDocument')) {
        return $content;
    }

    libxml_use_internal_errors(true);

    $wrapId = 'mtlc_' . bin2hex(random_bytes(6));
    $html = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
        . '<div id="' . $wrapId . '">'
        . $content
        . '</div>';

    $dom = new DOMDocument();
    $loaded = @$dom->loadHTML($html, LIBXML_HTML_NODEFDTD);
    if (!$loaded) {
        libxml_clear_errors();

        return $content;
    }

    $wrap = $dom->getElementById($wrapId);
    if (!$wrap) {
        libxml_clear_errors();

        return $content;
    }

    $xp = new DOMXPath($dom);
    $bubbles = $xp->query('.//div[contains(concat(" ", normalize-space(@class), " "), " mtl-line-msg__bubble ")]', $wrap);
    if ($bubbles instanceof DOMNodeList) {
        foreach ($bubbles as $bubble) {
            if (!$bubble instanceof DOMElement) {
                continue;
            }
            foreach ($bubble->getElementsByTagName('strong') as $el) {
                mtl_line_chat_append_emph_class_to_dom_element($el);
            }
            foreach ($bubble->getElementsByTagName('b') as $el) {
                mtl_line_chat_append_emph_class_to_dom_element($el);
            }
        }
    }

    $out = '';
    foreach ($wrap->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }

    libxml_clear_errors();

    return $out !== '' ? $out : $content;
}

/**
 * 結合CSSより確実に後勝ちさせる（会話あり singular のみ）。
 */
function mtl_line_chat_print_footer_emphasis_css()
{
    if (is_admin() || !is_singular()) {
        return;
    }
    $post = get_post();
    if (!$post instanceof WP_Post) {
        return;
    }
    $raw = (string) $post->post_content;
    $has_bubble_markup = strpos($raw, 'mtl-line-msg__bubble') !== false;
    $has_shortcodes = (bool) preg_match('/\[\s*(?:mtl_line_chat|mtl_hakase|mtl_ringo)\b/', $raw);
    if (!$has_bubble_markup && !$has_shortcodes) {
        return;
    }

    echo '<style id="mtl-line-chat-emph-footer">';
    echo '.mtl-line-msg__bubble strong.mtl-line-msg__emph,.mtl-line-msg__bubble b.mtl-line-msg__emph{';
    echo 'font-weight:900!important;font-style:normal!important;font-synthesis:weight!important;';
    echo 'color:#fff!important;letter-spacing:.03em!important;';
    echo 'text-shadow:0 .06em 0 rgba(0,12,40,.45),0 0 .75em rgba(255,255,255,.22)!important;';
    echo '}';
    echo '.mtl-line-msg__bubble strong.mtl-line-msg__emph.mtl-line-msg__accent,.mtl-line-msg__bubble strong.mtl-line-msg__accent.mtl-line-msg__emph,';
    echo '.mtl-line-msg__bubble b.mtl-line-msg__emph.mtl-line-msg__accent,.mtl-line-msg__bubble b.mtl-line-msg__accent.mtl-line-msg__emph{';
    echo 'color:#5cadff!important;}';
    echo '</style>';
}

function mtl_enqueue_line_chat_styles()
{
    if (is_admin()) {
        return;
    }

    $theme_uri = get_template_directory_uri();
    $theme_dir = get_template_directory();
    $path = $theme_dir . '/assets/css/line-chat.css';
    if (!is_readable($path)) {
        return;
    }

    $deps = ['mtl-main-style'];
    $overrides_path = $theme_dir . '/assets/css/main-overrides.css';
    if (is_readable($overrides_path)) {
        $deps[] = 'mtl-main-overrides';
    }

    wp_enqueue_style(
        'mtl-line-chat',
        $theme_uri . '/assets/css/line-chat.css',
        $deps,
        mtl_line_chat_css_query_ver($path)
    );

    wp_add_inline_style('mtl-line-chat', mtl_line_chat_critical_inline_css());
}
add_action('wp_enqueue_scripts', 'mtl_enqueue_line_chat_styles', 200);

/**
 * 本文に会話マークアップがあるページでフッター補正（ブロック経路でショートコードが展開されない・CSS が効かない場合）。
 */
function mtl_enqueue_line_chat_baseline_script()
{
    if (is_admin()) {
        return;
    }

    $theme_uri = get_template_directory_uri();
    $theme_dir = get_template_directory();
    $path = $theme_dir . '/assets/js/mtl-line-chat-baseline.js';
    if (!is_readable($path)) {
        return;
    }

    wp_enqueue_script(
        'mtl-line-chat-baseline',
        $theme_uri . '/assets/js/mtl-line-chat-baseline.js',
        [],
        mtl_line_chat_css_query_ver($path),
        true
    );
}
add_action('wp_enqueue_scripts', 'mtl_enqueue_line_chat_baseline_script', 205);

/**
 * ブロック経路・プラグインのフィルタ順で do_shortcode が一度抜けたとき用に、本文の末尾でも展開する。
 */
function mtl_line_chat_the_content_late_shortcodes($content)
{
    if (!is_string($content) || $content === '') {
        return $content;
    }
    if (!preg_match('/\[\s*(?:mtl_line_chat|mtl_hakase|mtl_ringo)\b/', $content)) {
        return $content;
    }

    return do_shortcode($content);
}
add_filter('the_content', 'mtl_line_chat_the_content_late_shortcodes', 999);

/**
 * style 属性から background-image:url(...) の URL を取り出す（旧 RINGO avatar-sprite 用）。
 */
function mtl_line_chat_extract_url_from_css_background($css_value)
{
    $css_value = html_entity_decode((string) $css_value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if (preg_match('/background-image\s*:\s*url\(\s*("|\')(.*?)\1\s*\)/i', $css_value, $m)) {
        return trim($m[2]);
    }
    if (preg_match('/background-image\s*:\s*url\(\s*([^)]+?)\s*\)/i', $css_value, $m)) {
        return trim(trim($m[1]), " \t\"'");
    }

    return '';
}

/**
 * 投稿本文に残っている旧 RINGO マークアップ（span.avatar-sprite）を img に置換する。
 * カスタム HTML やブロックの静的保存ではショートコードが再実行されないため。
 */
function mtl_line_chat_normalize_saved_ringo_avatar_spans($content)
{
    if (!is_string($content) || strpos($content, 'mtl-line-msg__avatar-sprite') === false) {
        return $content;
    }

    return preg_replace_callback(
        '#<span\s(?=[^>]*\bmtl-line-msg__avatar-sprite\b)[^>]*>\s*</span>#i',
        static function (array $m) {
            $tag = $m[0];
            $url = '';
            if (preg_match('/style\s*=\s*(["\'])(.*?)\1/s', $tag, $sm)) {
                $url = mtl_line_chat_extract_url_from_css_background($sm[2]);
            }
            if ($url === '' && function_exists('mtl_line_chat_icon_url')) {
                $url = mtl_line_chat_icon_url('ringo');
            }
            if ($url === '') {
                return $tag;
            }

            return '<img class="mtl-line-msg__avatar-img mtl-line-msg__avatar-img--ringo" src="' . esc_url($url) . '" width="44" height="44" alt="" loading="eager" decoding="async" fetchpriority="low" data-pagespeed-no-defer="true" data-pagespeed-no-transform="true">';
        },
        $content
    );
}
add_filter('the_content', 'mtl_line_chat_normalize_saved_ringo_avatar_spans', 1000);
add_filter('the_content', 'mtl_line_chat_ensure_emph_class_on_bubble_tags', 1005);
add_action('wp_footer', 'mtl_line_chat_print_footer_emphasis_css', 99999);

/**
 * ブロックエディタ内でも会話の雰囲気が分かるようスタイルを読み込む
 */
function mtl_enqueue_line_chat_block_editor_styles()
{
    $theme_uri = get_template_directory_uri();
    $theme_dir = get_template_directory();
    $path = $theme_dir . '/assets/css/line-chat.css';
    if (!is_readable($path)) {
        return;
    }
    $ver = mtl_line_chat_css_query_ver($path);

    wp_enqueue_style(
        'mtl-line-chat-editor',
        $theme_uri . '/assets/css/line-chat.css',
        [],
        $ver
    );

    wp_add_inline_style('mtl-line-chat-editor', mtl_line_chat_critical_inline_css());
}
add_action('enqueue_block_editor_assets', 'mtl_enqueue_line_chat_block_editor_styles');

/**
 * 会話用アバター PNG の公開 URL（固定ファイル直参照）。
 *
 * @param string $speaker hakase|ringo
 * @param string $context 未使用（後方互換）
 */
function mtl_dialog_avatar_public_url($speaker, $context = 'chat')
{
    unset($context);
    $file = $speaker === 'hakase'
        ? 'mtl-dialog-hakase.png'
        : 'mtl-dialog-ringo-v2.png';
    $path = get_template_directory() . '/assets/images/' . $file;
    if (!is_readable($path)) {
        return '';
    }
    $url = add_query_arg(
        'v',
        mtl_line_chat_asset_version($path),
        get_template_directory_uri() . '/assets/images/' . $file
    );

    return apply_filters('mtl_line_chat_icon_url', $url, $speaker);
}

/**
 * 会話ショートコード用アバター URL。
 */
function mtl_line_chat_icon_url($speaker)
{
    $speaker = $speaker === 'hakase' ? 'hakase' : 'ringo';
    return mtl_dialog_avatar_public_url($speaker, 'chat');
}

/**
 * @param string $speaker hakase|ringo
 */
function mtl_line_chat_render_message($speaker, $content)
{
    $content = $content === null ? '' : trim($content);
    if ($content === '') {
        return '';
    }

    $content = wp_kses_post($content);

    $labels = [
        'hakase' => __('ましろ博士', 'mashiro-tools-lab-theme'),
        'ringo' => __('助手ドローン RINGO', 'mashiro-tools-lab-theme'),
    ];

    $speaker = $speaker === 'hakase' ? 'hakase' : 'ringo';
    $label = $labels[$speaker];
    $icon = esc_url(mtl_line_chat_icon_url($speaker));

    ob_start();
    ?>
    <div class="mtl-line-msg mtl-line-msg--<?php echo esc_attr($speaker); ?>">
        <div class="mtl-line-msg__avatar" aria-hidden="true">
            <img class="mtl-line-msg__avatar-img mtl-line-msg__avatar-img--<?php echo esc_attr($speaker); ?>" src="<?php echo $icon; ?>" width="44" height="44" alt="" loading="eager" decoding="async" fetchpriority="low" data-pagespeed-no-defer="true" data-pagespeed-no-transform="true">
        </div>
        <div class="mtl-line-msg__col">
            <span class="screen-reader-text"><?php echo esc_html($label); ?></span>
            <div class="mtl-line-msg__bubble">
                <?php echo $content; ?>
            </div>
        </div>
    </div>
    <?php

    return ob_get_clean();
}

function mtl_line_chat_wrapper_shortcode($atts, $content = null)
{
    if ($content === null || trim($content) === '') {
        return '';
    }

    return '<div class="mtl-line-chat" role="group" aria-label="' . esc_attr__('会話（ましろ博士と RINGO）', 'mashiro-tools-lab-theme') . '">' . do_shortcode($content) . '</div>';
}

function mtl_line_hakase_shortcode($atts, $content = null)
{
    return mtl_line_chat_render_message('hakase', $content);
}

function mtl_line_ringo_shortcode($atts, $content = null)
{
    return mtl_line_chat_render_message('ringo', $content);
}

add_shortcode('mtl_line_chat', 'mtl_line_chat_wrapper_shortcode');
add_shortcode('mtl_hakase', 'mtl_line_hakase_shortcode');
add_shortcode('mtl_ringo', 'mtl_line_ringo_shortcode');

/**
 * [mtl_*] ショートコードをブロック出力時に展開する
 * （旧: core/html・paragraph のみ → ショートコードブロック等で未展開のまま HTML が出ることがあった）
 */
function mtl_line_chat_render_block_shortcodes($block_content, $block)
{
    $name = $block['blockName'] ?? '';
    if (in_array($name, ['core/code', 'core/verse'], true)) {
        return $block_content;
    }

    $inner = is_string($block_content) ? $block_content : '';
    if ($inner === '' && $name === 'core/shortcode' && !empty($block['attrs']['text'])) {
        $inner = (string) $block['attrs']['text'];
    }

    if ($inner === '' || strpos($inner, '[mtl_') === false) {
        return $block_content;
    }

    return do_shortcode($inner);
}
add_filter('render_block', 'mtl_line_chat_render_block_shortcodes', 10, 2);

/**
 * ブロックパターン: カスタムHTML＋ショートコードを一括挿入（記述の手間を減らす）
 */
function mtl_register_line_chat_block_pattern()
{
    if (!function_exists('register_block_pattern')) {
        return;
    }

    register_block_pattern_category(
        'mtl-lab',
        [
            'label' => __('ましろラボ', 'mashiro-tools-lab-theme'),
        ]
    );

    $content = <<<'BLOCK'
<!-- wp:html -->
[mtl_line_chat]
[mtl_hakase]ましろ博士のセリフ[/mtl_hakase]
[mtl_ringo]助手ドローン RINGO のセリフ[/mtl_ringo]
[/mtl_line_chat]
<!-- /wp:html -->
BLOCK;

    register_block_pattern(
        'mashiro-tools-lab/line-chat-conversation',
        [
            'title' => __('博士×RINGO 会話', 'mashiro-tools-lab-theme'),
            'description' => __('カスタムHTMLブロックに会話用ショートコードを入れた状態で挿入します。プレースホルダの文言だけ差し替えてください。', 'mashiro-tools-lab-theme'),
            'categories' => ['mtl-lab'],
            'content' => $content,
            'keywords' => [
                'mtl',
                'line',
                'chat',
                'shortcode',
                '会話',
                '博士',
                'RINGO',
            ],
        ]
    );
}
add_action('init', 'mtl_register_line_chat_block_pattern', 11);

/**
 * 本文内ショートコードの img に PageSpeed 除外 data 属性を通す（KSES が削るのを防ぐ）。
 */
function mtl_line_chat_kses_allow_pagespeed_img_attrs($tags, $context)
{
    if (!in_array($context, ['post', 'page'], true)) {
        return $tags;
    }
    if (!isset($tags['img']) || !is_array($tags['img'])) {
        return $tags;
    }
    $tags['img']['data-pagespeed-no-defer'] = true;
    $tags['img']['data-pagespeed-no-transform'] = true;

    return $tags;
}
add_filter('wp_kses_allowed_html', 'mtl_line_chat_kses_allow_pagespeed_img_attrs', 10, 2);
