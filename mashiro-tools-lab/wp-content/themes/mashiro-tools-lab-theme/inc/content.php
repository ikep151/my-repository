<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * 投稿ページで、アイキャッチを本文先頭に自動表示する。
 */
function mtl_prepend_featured_image_to_post_content($content)
{
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    if (!has_post_thumbnail()) {
        return $content;
    }

    $thumb_html = get_the_post_thumbnail(
        get_the_ID(),
        'large',
        [
            'class' => 'post-featured-image',
            'loading' => 'eager',
            'decoding' => 'async',
        ]
    );

    if ($thumb_html === '') {
        return $content;
    }

    $figure = '<figure class="post-featured-image-wrap">' . $thumb_html . '</figure>';

    return $figure . $content;
}
add_filter('the_content', 'mtl_prepend_featured_image_to_post_content', 5);
