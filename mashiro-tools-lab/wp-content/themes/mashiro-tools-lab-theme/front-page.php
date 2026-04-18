<?php get_header(); ?>

<section class="hero">
    <?php
    $mtl_x_profile_url = 'https://x.com/hanatsukiyo151';
    $mtl_x_banner_path = get_template_directory() . '/assets/images/x-header-mashiro-tools-lab-titled.png';
    $mtl_x_banner_url = '';
    if (file_exists($mtl_x_banner_path)) {
        $mtl_x_banner_url = get_template_directory_uri() . '/assets/images/x-header-mashiro-tools-lab-titled.png' . '?v=' . filemtime($mtl_x_banner_path);
    }
    $banner_image_path = get_template_directory() . '/assets/images/mashiro-top-banner.png';
    $banner_image = '';
    $hero_latest_posts = get_posts([
        'post_type'           => ['post', 'software'],
        'post_status'         => 'publish',
        'posts_per_page'      => 5,
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'orderby'             => 'modified',
        'order'               => 'DESC',
    ]);
    if (file_exists($banner_image_path)) {
        $banner_image = get_template_directory_uri() . '/assets/images/mashiro-top-banner.png' . '?v=' . filemtime($banner_image_path);
    }

    $mtl_hero_village_embed_path = get_template_directory() . '/assets/images/hero-gassho-village-embed.png';
    $mtl_hero_village_embed_url = '';
    if (file_exists($mtl_hero_village_embed_path)) {
        $mtl_hero_village_embed_url = get_template_directory_uri() . '/assets/images/hero-gassho-village-embed.png?v=' . filemtime($mtl_hero_village_embed_path);
    }
    $mtl_yukidaruma_count = 5;

    $mtl_bucket_grad_presets = [
        ['#505a68', '#424c5a', '#363e4c'],
        ['#484f5e', '#3c4352', '#323848'],
        ['#504e5c', '#42404e', '#38363f'],
        ['#4a545e', '#3e4852', '#343c44'],
        ['#56505c', '#48444e', '#3a363f'],
        ['#46525e', '#3a4650', '#303a42'],
        ['#5f6458', '#4e5348', '#3f4338'],
        ['#5a4f58', '#4a3f49', '#3b323a'],
        ['#486064', '#394f53', '#2f4044'],
        ['#67615a', '#555048', '#464038'],
    ];
    $mtl_bucket_top_presets = ['#3d4450', '#383e4a', '#424854', '#363c46', '#404650'];
    $mtl_bucket_pattern_presets = ['none', 'none', 'none', 'stripe', 'dot', 'cross'];
    $mtl_eye_fill_presets   = [
        'rgba(18,26,40,0.88)',
        'rgba(14,22,38,0.9)',
        'rgba(28,36,52,0.82)',
        'rgba(22,30,48,0.86)',
    ];
    $mtl_nose_fill_presets = [
        'rgba(180,110,72,0.92)',
        'rgba(165,95,62,0.9)',
        'rgba(200,130,88,0.88)',
        'rgba(150,85,55,0.9)',
        'rgba(190,118,78,0.9)',
    ];
    $mtl_nose_stroke_presets = [
        'rgba(120,70,45,0.35)',
        'rgba(100,58,38,0.4)',
        'rgba(140,82,52,0.32)',
    ];

    $mtl_yukidaruma = [];
    for ($i = 0; $i < $mtl_yukidaruma_count; $i++) {
        $mtl_yukidaruma[] = [
            'scale'      => round(wp_rand(860, 1080) / 1000, 3),
            'bucket'     => $mtl_bucket_grad_presets[ wp_rand(0, count($mtl_bucket_grad_presets) - 1 ) ],
            'bucket_top' => $mtl_bucket_top_presets[ wp_rand(0, count($mtl_bucket_top_presets) - 1 ) ],
            'bucket_pattern' => $mtl_bucket_pattern_presets[ wp_rand(0, count($mtl_bucket_pattern_presets) - 1 ) ],
            'bucket_rim' => wp_rand(26, 40) / 100,
            'eye_type'   => wp_rand(0, 2),
            'eye_fill'   => $mtl_eye_fill_presets[ wp_rand(0, count($mtl_eye_fill_presets) - 1 ) ],
            'nose_type'  => wp_rand(0, 3),
            'nose_fill'  => $mtl_nose_fill_presets[ wp_rand(0, count($mtl_nose_fill_presets) - 1 ) ],
            'nose_stroke'=> $mtl_nose_stroke_presets[ wp_rand(0, count($mtl_nose_stroke_presets) - 1 ) ],
        ];
    }

    $mtl_yukidaruma_cursor = 0.0;
    foreach ($mtl_yukidaruma as $mtl_yi => &$mtl_yuki_row) {
        $mtl_yuki_row['ox'] = $mtl_yukidaruma_cursor;
        $mtl_yukidaruma_cursor += 48;
        if ($mtl_yi < $mtl_yukidaruma_count - 1) {
            $mtl_yukidaruma_cursor += wp_rand(2, 14);
        }
    }
    unset($mtl_yuki_row);
    $mtl_yukidaruma_view_w = (int) ceil($mtl_yukidaruma_cursor) + 8;
    ?>
    <div class="hero-banner<?php echo empty($banner_image) ? ' hero-banner--no-visual' : ''; ?>">
        <?php if (!empty($banner_image)) : ?>
            <div class="hero-snow-layer hero-snow-layer--full-banner" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="hero-banner-decor" aria-hidden="true">
            <div class="hero-snow-layer"></div>
            <div class="hero-wildlife">
                <svg class="hero-wildlife-deer" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 70" focusable="false">
                    <g fill="currentColor">
                        <ellipse cx="46" cy="48" rx="28" ry="17" transform="rotate(-12 46 48)"/>
                        <ellipse cx="78" cy="28" rx="12" ry="11" transform="rotate(18 78 28)"/>
                        <path d="M82 10 86 4 88 12 94 6 97 15 90 20 84 16z"/>
                        <rect x="36" y="58" width="5" height="12" rx="2"/>
                        <rect x="50" y="60" width="5" height="12" rx="2"/>
                        <rect x="22" y="52" width="4" height="10" rx="2"/>
                        <rect x="60" y="56" width="4" height="10" rx="2"/>
                        <circle cx="20" cy="46" r="4"/>
                    </g>
                </svg>
                <svg class="hero-wildlife-rabbit" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 80" focusable="false">
                    <ellipse cx="23" cy="14" rx="5" ry="17" fill="currentColor" transform="rotate(-6 23 14)"/>
                    <ellipse cx="41" cy="14" rx="5" ry="17" fill="currentColor" transform="rotate(6 41 14)"/>
                    <circle cx="32" cy="38" r="15" fill="currentColor"/>
                    <ellipse cx="32" cy="60" rx="19" ry="15" fill="currentColor"/>
                    <circle cx="38" cy="34" r="3" fill="rgba(12,14,22,0.75)"/>
                </svg>
            </div>
        </div>
            <span class="hero-cottage-sign"><span class="hero-cottage-sign__label"><?php esc_html_e('ましろAIツール研究所', 'mashiro-tools-lab-theme'); ?></span></span>
            <svg class="hero-cottage-snowmen" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 <?php echo (int) $mtl_yukidaruma_view_w; ?> 58" width="<?php echo (int) $mtl_yukidaruma_view_w; ?>" height="58" focusable="false" aria-hidden="true">
                <defs>
                    <!-- 二段・5体。雪の色は hero-banner-bg-night-snow.png 左下雪原から。バケツ・顔は読み込みごとにランダム -->
                    <radialGradient id="mtl-hero-snowman-ball" cx="40%" cy="34%" r="68%">
                        <stop offset="0%" stop-color="#a8bdd0"/>
                        <stop offset="42%" stop-color="#5a86a8"/>
                        <stop offset="74%" stop-color="#3f6788"/>
                        <stop offset="100%" stop-color="#2b4e78"/>
                    </radialGradient>
                    <radialGradient id="mtl-hero-snowman-ground" cx="50%" cy="40%" r="55%">
                        <stop offset="0%" stop-color="rgba(43, 78, 120, 0.38)"/>
                        <stop offset="100%" stop-color="rgba(12, 22, 42, 0)"/>
                    </radialGradient>
                    <linearGradient id="mtl-hero-snowman-rim" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="rgba(150, 185, 210, 0.18)"/>
                        <stop offset="100%" stop-color="rgba(43, 78, 120, 0.1)"/>
                    </linearGradient>
                    <?php foreach ($mtl_yukidaruma as $mtl_bi => $mtl_bv) : ?>
                        <linearGradient id="<?php echo esc_attr('mtl-hero-bucket-' . $mtl_bi); ?>" x1="0%" y1="0%" x2="0%" y2="100%">
                            <stop offset="0%" stop-color="<?php echo esc_attr($mtl_bv['bucket'][0]); ?>"/>
                            <stop offset="50%" stop-color="<?php echo esc_attr($mtl_bv['bucket'][1]); ?>"/>
                            <stop offset="100%" stop-color="<?php echo esc_attr($mtl_bv['bucket'][2]); ?>"/>
                        </linearGradient>
                    <?php endforeach; ?>
                </defs>
                <?php
                foreach ($mtl_yukidaruma as $mtl_yi => $mtl_v) {
                    $mtl_ox = (float) $mtl_v['ox'];
                    $mtl_cx = $mtl_ox + 24;
                    $mtl_sc = $mtl_v['scale'];
                    $mtl_tform = sprintf(
                        'translate(%s,54) scale(%s) translate(%s,-54)',
                        $mtl_cx,
                        $mtl_sc,
                        -$mtl_cx
                    );
                    $mtl_bid = 'mtl-hero-bucket-' . (int) $mtl_yi;
                    $mtl_bucket_stroke = 'rgba(10, 16, 28, ' . ( wp_rand(22, 32 ) / 100 ) . ')';
                    $mtl_rim_stroke    = 'rgba(8, 14, 26, ' . sprintf( '%.2f', $mtl_v['bucket_rim'] ) . ')';
                    $mtl_hi            = 'rgba(115, 142, 172, ' . ( wp_rand(14, 22 ) / 100 ) . ')';
                    $mtl_bucket_pattern_stroke = 'rgba(184, 206, 232, ' . ( wp_rand(12, 24 ) / 100 ) . ')';

                    echo '<g transform="' . esc_attr($mtl_tform) . '">';
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="52" rx="16" ry="5.5" fill="url(#mtl-hero-snowman-ground)"/>';
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="40.5" rx="14" ry="11.5" fill="url(#mtl-hero-snowman-ball)" opacity="0.9"/>';
                    echo '<circle cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="23.5" r="11" fill="url(#mtl-hero-snowman-ball)" opacity="0.93"/>';
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="40.5" rx="12.5" ry="10.5" fill="none" stroke="url(#mtl-hero-snowman-rim)" stroke-width="0.5" opacity="0.48"/>';
                    echo '<circle cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="23.5" r="10" fill="none" stroke="url(#mtl-hero-snowman-rim)" stroke-width="0.48" opacity="0.4"/>';
                    echo '<path fill="url(#' . esc_attr( $mtl_bid ) . ')" stroke="' . esc_attr( $mtl_bucket_stroke ) . '" stroke-width="0.25" d="M ' . esc_attr( $mtl_ox + 15.6 ) . ' 14.2 C ' . esc_attr( $mtl_ox + 15.6 ) . ' 13.2 ' . esc_attr( $mtl_ox + 17.2 ) . ' 4.6 ' . esc_attr( $mtl_ox + 24 ) . ' 3.5 C ' . esc_attr( $mtl_ox + 30.8 ) . ' 4.6 ' . esc_attr( $mtl_ox + 32.4 ) . ' 13.2 ' . esc_attr( $mtl_ox + 32.4 ) . ' 14.2 C ' . esc_attr( $mtl_ox + 32.4 ) . ' 15.4 ' . esc_attr( $mtl_ox + 28.6 ) . ' 16.3 ' . esc_attr( $mtl_ox + 24 ) . ' 16.3 C ' . esc_attr( $mtl_ox + 19.4 ) . ' 16.3 ' . esc_attr( $mtl_ox + 15.6 ) . ' 15.4 ' . esc_attr( $mtl_ox + 15.6 ) . ' 14.2 Z"/>';
                    switch ($mtl_v['bucket_pattern']) {
                        case 'stripe':
                            echo '<line x1="' . esc_attr( $mtl_ox + 18.0 ) . '" y1="8.2" x2="' . esc_attr( $mtl_ox + 30.0 ) . '" y2="11.8" stroke="' . esc_attr( $mtl_bucket_pattern_stroke ) . '" stroke-width="0.65" stroke-linecap="round"/>';
                            echo '<line x1="' . esc_attr( $mtl_ox + 17.4 ) . '" y1="10.2" x2="' . esc_attr( $mtl_ox + 30.4 ) . '" y2="14.1" stroke="' . esc_attr( $mtl_bucket_pattern_stroke ) . '" stroke-width="0.65" stroke-linecap="round"/>';
                            echo '<line x1="' . esc_attr( $mtl_ox + 18.3 ) . '" y1="12.2" x2="' . esc_attr( $mtl_ox + 29.8 ) . '" y2="15.5" stroke="' . esc_attr( $mtl_bucket_pattern_stroke ) . '" stroke-width="0.62" stroke-linecap="round"/>';
                            break;
                        case 'dot':
                            echo '<circle cx="' . esc_attr( $mtl_ox + 20.0 ) . '" cy="9.5" r="0.65" fill="' . esc_attr( $mtl_bucket_pattern_stroke ) . '"/>';
                            echo '<circle cx="' . esc_attr( $mtl_ox + 24.0 ) . '" cy="10.9" r="0.62" fill="' . esc_attr( $mtl_bucket_pattern_stroke ) . '"/>';
                            echo '<circle cx="' . esc_attr( $mtl_ox + 28.0 ) . '" cy="12.1" r="0.68" fill="' . esc_attr( $mtl_bucket_pattern_stroke ) . '"/>';
                            echo '<circle cx="' . esc_attr( $mtl_ox + 22.1 ) . '" cy="13.0" r="0.56" fill="' . esc_attr( $mtl_bucket_pattern_stroke ) . '"/>';
                            break;
                        case 'cross':
                            echo '<line x1="' . esc_attr( $mtl_ox + 18.4 ) . '" y1="8.8" x2="' . esc_attr( $mtl_ox + 29.9 ) . '" y2="12.5" stroke="' . esc_attr( $mtl_bucket_pattern_stroke ) . '" stroke-width="0.56" stroke-linecap="round"/>';
                            echo '<line x1="' . esc_attr( $mtl_ox + 18.8 ) . '" y1="12.8" x2="' . esc_attr( $mtl_ox + 30.2 ) . '" y2="9.4" stroke="' . esc_attr( $mtl_bucket_pattern_stroke ) . '" stroke-width="0.56" stroke-linecap="round"/>';
                            break;
                    }
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="3.55" rx="5.3" ry="1.6" fill="' . esc_attr( $mtl_v['bucket_top'] ) . '"/>';
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="3.55" rx="4.2" ry="0.95" fill="' . esc_attr( $mtl_hi ) . '"/>';
                    echo '<ellipse cx="' . esc_attr( $mtl_ox + 24 ) . '" cy="14.35" rx="7.9" ry="2" fill="none" stroke="' . esc_attr( $mtl_rim_stroke ) . '" stroke-width="0.4"/>';

                    $mtl_ef = $mtl_v['eye_fill'];
                    switch ( (int) $mtl_v['eye_type'] ) {
                        case 1:
                            echo '<ellipse cx="' . esc_attr( $mtl_ox + 19 ) . '" cy="22.2" rx="1.25" ry="0.95" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            echo '<ellipse cx="' . esc_attr( $mtl_ox + 29 ) . '" cy="22.2" rx="1.25" ry="0.95" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            break;
                        case 2:
                            echo '<circle cx="' . esc_attr( $mtl_ox + 18.8 ) . '" cy="22.4" r="0.85" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            echo '<circle cx="' . esc_attr( $mtl_ox + 29.2 ) . '" cy="22.4" r="0.85" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            break;
                        default:
                            echo '<circle cx="' . esc_attr( $mtl_ox + 19.2 ) . '" cy="22.2" r="1.15" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            echo '<circle cx="' . esc_attr( $mtl_ox + 28.8 ) . '" cy="22.2" r="1.15" fill="' . esc_attr( $mtl_ef ) . '"/>';
                            break;
                    }

                    $mtl_nf = $mtl_v['nose_fill'];
                    $mtl_ns = $mtl_v['nose_stroke'];
                    $mtl_nx = $mtl_ox + 24;
                    switch ( (int) $mtl_v['nose_type'] ) {
                        case 1:
                            echo '<polygon points="' . esc_attr( $mtl_nx . ',25 ' . ( $mtl_nx + 4.2 ) . ',27.6 ' . $mtl_nx . ',29.4' ) . '" fill="' . esc_attr( $mtl_nf ) . '"/>';
                            echo '<line x1="' . esc_attr( $mtl_nx ) . '" y1="25" x2="' . esc_attr( $mtl_nx ) . '" y2="29.4" stroke="' . esc_attr( $mtl_ns ) . '" stroke-width="0.35"/>';
                            break;
                        case 2:
                            echo '<circle cx="' . esc_attr( $mtl_nx + 1.8 ) . '" cy="27" r="1.35" fill="' . esc_attr( $mtl_nf ) . '"/>';
                            echo '<line x1="' . esc_attr( $mtl_nx ) . '" y1="25.2" x2="' . esc_attr( $mtl_nx + 1.2 ) . '" y2="27" stroke="' . esc_attr( $mtl_ns ) . '" stroke-width="0.28"/>';
                            break;
                        case 3:
                            echo '<line x1="' . esc_attr( $mtl_nx - 0.8 ) . '" y1="26.8" x2="' . esc_attr( $mtl_nx + 3.2 ) . '" y2="27.8" stroke="' . esc_attr( $mtl_nf ) . '" stroke-width="0.9" stroke-linecap="round"/>';
                            echo '<line x1="' . esc_attr( $mtl_nx ) . '" y1="25.2" x2="' . esc_attr( $mtl_nx ) . '" y2="28.8" stroke="' . esc_attr( $mtl_ns ) . '" stroke-width="0.3"/>';
                            break;
                        default:
                            echo '<polygon points="' . esc_attr( $mtl_nx . ',25.2 ' . ( $mtl_nx + 3.2 ) . ',27.4 ' . $mtl_nx . ',28.6' ) . '" fill="' . esc_attr( $mtl_nf ) . '"/>';
                            echo '<line x1="' . esc_attr( $mtl_nx ) . '" y1="25.2" x2="' . esc_attr( $mtl_nx ) . '" y2="28.6" stroke="' . esc_attr( $mtl_ns ) . '" stroke-width="0.35"/>';
                            break;
                    }

                    echo '</g>';
                }
                ?>
            </svg>
        <a class="hero-banner-home-link" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php esc_attr_e('トップページへ移動', 'mashiro-tools-lab-theme'); ?>"></a>
        <div class="hero-banner-text-stack">
        <div class="hero-banner-content">
            <span class="hero-banner-badge"><?php esc_html_e('MASHIRO HAKASE LAB', 'mashiro-tools-lab-theme'); ?></span>
            <?php
            $hero_site_name = get_bloginfo('name', 'display');
            $hero_title_parts = [$hero_site_name];
            $hero_needle       = 'ましろAIツール研究所';

            if (function_exists('mb_strpos')) {
                $hero_pos = mb_strpos($hero_site_name, $hero_needle, 0, 'UTF-8');
                if ($hero_pos !== false) {
                    $hero_nl = mb_strlen($hero_needle, 'UTF-8');
                    $hero_primary = mb_substr($hero_site_name, 0, $hero_pos + $hero_nl, 'UTF-8');
                    $hero_rest = trim(mb_substr($hero_site_name, $hero_pos + $hero_nl));
                    if ($hero_rest !== '') {
                        $hero_title_parts = [$hero_primary, $hero_rest];
                    }
                }
            }

            if (count($hero_title_parts) < 2) {
                $hero_title_parts = preg_split('/\s+(?=-)/u', $hero_site_name, 2);
                if (count($hero_title_parts) < 2 && str_contains($hero_site_name, ' -')) {
                    $chunks = explode(' -', $hero_site_name, 2);
                    if (count($chunks) === 2) {
                        $hero_title_parts = [$chunks[0], '-' . $chunks[1]];
                    }
                }
            }
            ?>
            <h1 class="hero-banner-title" lang="ja">
                <?php if (count($hero_title_parts) === 2) : ?>
                    <span class="hero-banner-title-primary"><?php echo esc_html($hero_title_parts[0]); ?></span>
                <?php else : ?>
                    <span class="hero-banner-title-primary"><?php echo esc_html($hero_site_name); ?></span>
                <?php endif; ?>
            </h1>
        </div>
        <?php if (!empty($hero_latest_posts)) : ?>
            <aside class="hero-banner-update" aria-label="<?php esc_attr_e('更新情報', 'mashiro-tools-lab-theme'); ?>">
                <div class="hero-banner-update__head">
                    <span class="hero-banner-update__label"><?php esc_html_e('更新情報', 'mashiro-tools-lab-theme'); ?></span>
                    <a class="hero-banner-update__x-link" href="<?php echo esc_url($mtl_x_profile_url); ?>" target="_blank" rel="me noopener noreferrer">
                        <?php esc_html_e('X（旧Twitter）でも更新情報をお届けしています', 'mashiro-tools-lab-theme'); ?>
                    </a>
                </div>
                <ul class="hero-banner-update__list">
                    <?php foreach ($hero_latest_posts as $hero_latest_post) : ?>
                        <?php
                        $hero_latest_post_type = get_post_type($hero_latest_post);
                        $is_software_update = $hero_latest_post_type === 'software';
                        $software_version = $is_software_update ? trim((string) get_post_meta($hero_latest_post->ID, 'software_version', true)) : '';
                        $hero_update_label = $is_software_update
                            ? esc_html__('ソフト', 'mashiro-tools-lab-theme')
                            : esc_html__('ブログ', 'mashiro-tools-lab-theme');
                        $hero_update_title = get_the_title($hero_latest_post);
                        if ($is_software_update && $software_version !== '') {
                            /* translators: 1: software title, 2: software version */
                            $hero_update_title = sprintf(
                                __('%1$s（v%2$s）', 'mashiro-tools-lab-theme'),
                                $hero_update_title,
                                $software_version
                            );
                        }
                        if ($is_software_update) {
                            $published_unix = (int) get_post_time('U', true, $hero_latest_post);
                            $modified_unix = (int) get_post_modified_time('U', true, $hero_latest_post);
                            $is_new_release = abs($modified_unix - $published_unix) <= 60;
                            if ($is_new_release) {
                                /* translators: %s: software title */
                                $hero_update_title = sprintf(
                                    __('%s が公開されました', 'mashiro-tools-lab-theme'),
                                    $hero_update_title
                                );
                            } else {
                                /* translators: %s: software title */
                                $hero_update_title = sprintf(
                                    __('%s が更新されました', 'mashiro-tools-lab-theme'),
                                    $hero_update_title
                                );
                            }
                        }
                        ?>
                        <li class="hero-banner-update__item">
                            <a class="hero-banner-update__link" href="<?php echo esc_url(get_permalink($hero_latest_post)); ?>">
                                <span class="hero-banner-update__kind<?php echo $is_software_update ? ' hero-banner-update__kind--software' : ''; ?>"><?php echo esc_html($hero_update_label); ?></span>
                                <time class="hero-banner-update__date" datetime="<?php echo esc_attr(get_the_date('c', $hero_latest_post)); ?>">
                                    <?php echo esc_html(get_the_modified_date('Y.m.d', $hero_latest_post)); ?>
                                </time>
                                <span class="hero-banner-update__title"><?php echo esc_html($hero_update_title); ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
        <?php endif; ?>
        <?php if ($mtl_hero_village_embed_url !== '') : ?>
            <div class="hero-village-embed" aria-hidden="true">
                <div class="hero-village-embed__inner">
                    <img
                        class="hero-village-embed__img"
                        src="<?php echo esc_url($mtl_hero_village_embed_url); ?>"
                        alt=""
                        loading="lazy"
                        decoding="async"
                        width="999"
                        height="664"
                    />
                </div>
            </div>
        <?php endif; ?>
        <div class="hero-banner-secondary">
            <?php if (count($hero_title_parts) === 2) : ?>
                <span class="hero-banner-title-sub" lang="en"><?php echo esc_html($hero_title_parts[1]); ?></span>
            <?php endif; ?>
            <p class="hero-banner-tagline" lang="<?php echo esc_attr(substr((string) get_locale(), 0, 2)); ?>"><?php bloginfo('description'); ?></p>
        </div>
        </div>
        <?php if (!empty($banner_image)) : ?>
            <div class="hero-banner-image-wrap">
                <div class="hero-banner-image-pivot">
                    <img class="hero-banner-image" src="<?php echo esc_url($banner_image); ?>" alt="<?php esc_attr_e('ましろ博士', 'mashiro-tools-lab-theme'); ?>">
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<nav class="hero-menu-nav" aria-label="<?php esc_attr_e('Primary navigation', 'mashiro-tools-lab-theme'); ?>">
    <?php mtl_render_primary_menu_accordion(); ?>
</nav>

<section class="tech-topics" data-tech-phase="0" aria-labelledby="tech-topics-heading">
    <h2 id="tech-topics-heading" class="mtl-front-section-heading">
        <?php mtl_render_front_section_heading_site_icon(); ?>
        <span class="mtl-front-section-heading__cluster">
            <span class="mtl-front-section-heading__text"><?php esc_html_e('今日のおすすめテック情報だよっ！', 'mashiro-tools-lab-theme'); ?></span>
            <?php mtl_render_front_section_heading_mascot(); ?>
        </span>
    </h2>
    <?php
    $topics = mtl_fetch_tech_topics(18);
    if (count($topics) < 18) {
        $missing = 18 - count($topics);
        for ($i = 0; $i < $missing; $i++) {
            $topics[] = [
                'title' => '現在トピックを準備中です',
                'link' => '',
                'source' => '更新待ち',
                'date' => time(),
                'thumbnail' => '',
            ];
        }
    }
    ?>
    <?php if (!empty($topics)) : ?>
        <div class="topic-card-grid tech-topics-grid" id="tech-topics-grid">
            <?php foreach ($topics as $topic) : ?>
                <article class="topic-card">
                    <?php if (!empty($topic['link'])) : ?>
                    <a class="topic-thumb-link" href="<?php echo esc_url($topic['link']); ?>" target="_blank" rel="noopener noreferrer">
                    <?php else : ?>
                    <div class="topic-thumb-link">
                    <?php endif; ?>
                        <?php if (!empty($topic['thumbnail'])) : ?>
                            <img class="topic-thumb" src="<?php echo esc_url($topic['thumbnail']); ?>" alt="">
                        <?php else : ?>
                            <div class="topic-thumb topic-thumb-placeholder"><?php esc_html_e('NO IMAGE', 'mashiro-tools-lab-theme'); ?></div>
                        <?php endif; ?>
                    <?php if (!empty($topic['link'])) : ?>
                    </a>
                    <?php else : ?>
                    </div>
                    <?php endif; ?>
                    <div class="topic-card-body">
                        <?php if (!empty($topic['link'])) : ?>
                        <a class="topic-title" href="<?php echo esc_url($topic['link']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php echo esc_html($topic['title']); ?>
                        </a>
                        <?php else : ?>
                        <span class="topic-title"><?php echo esc_html($topic['title']); ?></span>
                        <?php endif; ?>
                        <span class="topic-meta">
                            <?php
                            echo esc_html($topic['source']);
                            echo ' / ';
                            echo esc_html(wp_date('Y-m-d', $topic['date']));
                            ?>
                        </span>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="tech-topics-actions">
            <button type="button" class="button tech-topics-toggle" aria-expanded="false" aria-controls="tech-topics-grid">
                <?php esc_html_e('さらに表示', 'mashiro-tools-lab-theme'); ?>
            </button>
        </p>
    <?php else : ?>
        <p><?php esc_html_e('現在トピックを取得できません。しばらくしてから再度ご確認ください。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
</section>

<section class="developer-blog">
    <?php if ($mtl_x_banner_url !== '') : ?>
        <p class="mtl-mobile-top-x-banner">
            <a class="mtl-x-banner mtl-x-banner--mobile-top" href="<?php echo esc_url($mtl_x_profile_url); ?>" target="_blank" rel="me noopener noreferrer" aria-label="<?php esc_attr_e('Xで @hanatsukiyo151 をフォローする', 'mashiro-tools-lab-theme'); ?>">
                <img class="mtl-x-banner__image" src="<?php echo esc_url($mtl_x_banner_url); ?>" alt="<?php esc_attr_e('ましろAIツール研究所 Xアカウント @hanatsukiyo151', 'mashiro-tools-lab-theme'); ?>">
                <span class="mtl-x-banner__meta"><?php esc_html_e('X（旧Twitter）でも更新情報をお届けしています', 'mashiro-tools-lab-theme'); ?></span>
            </a>
        </p>
    <?php endif; ?>
    <h2 class="mtl-front-section-heading">
        <?php mtl_render_front_section_heading_site_icon(); ?>
        <span class="mtl-front-section-heading__cluster">
            <span class="mtl-front-section-heading__text"><?php esc_html_e('ましろ博士の開発者ブログ', 'mashiro-tools-lab-theme'); ?></span>
            <?php mtl_render_front_section_heading_mascot(); ?>
        </span>
    </h2>
    <?php
    $blog_query = new WP_Query([
        'post_type' => 'post',
        'posts_per_page' => 6,
        'post_status' => 'publish',
        'ignore_sticky_posts' => true,
    ]);
    ?>
    <?php if ($blog_query->have_posts()) : ?>
        <?php $posts_page_url = mtl_get_posts_index_url(); ?>
        <div class="topic-card-grid">
            <?php while ($blog_query->have_posts()) : $blog_query->the_post(); ?>
                <article class="topic-card">
                    <a class="topic-thumb-link" href="<?php the_permalink(); ?>">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('medium_large', ['class' => 'topic-thumb', 'alt' => '']); ?>
                        <?php else : ?>
                            <div class="topic-thumb topic-thumb-placeholder"><?php esc_html_e('NO IMAGE', 'mashiro-tools-lab-theme'); ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="topic-card-body">
                        <a class="topic-title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        <span class="topic-meta">
                            <?php
                            esc_html_e('ましろ博士の開発者ブログ', 'mashiro-tools-lab-theme');
                            echo ' / ';
                            echo esc_html(get_the_date('Y-m-d'));
                            ?>
                        </span>
                        <?php
                        $mtl_front_blog_excerpt = get_the_excerpt();
                        if (is_string($mtl_front_blog_excerpt) && trim(wp_strip_all_tags($mtl_front_blog_excerpt)) !== '') :
                            ?>
                            <p class="topic-card-excerpt"><?php echo esc_html(trim(wp_strip_all_tags($mtl_front_blog_excerpt))); ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <p class="mtl-section-actions">
            <a class="button mtl-section-cta" href="<?php echo esc_url($posts_page_url); ?>"><?php esc_html_e('ブログ一覧を見る', 'mashiro-tools-lab-theme'); ?></a>
        </p>
    <?php else : ?>
        <p><?php esc_html_e('ブログ記事はまだありません。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
    <?php wp_reset_postdata(); ?>
</section>

<section>
    <h2 class="mtl-front-section-heading">
        <?php mtl_render_front_section_heading_site_icon(); ?>
        <span class="mtl-front-section-heading__cluster">
            <span class="mtl-front-section-heading__text"><?php esc_html_e('最新ましろソフト', 'mashiro-tools-lab-theme'); ?></span>
            <?php mtl_render_front_section_heading_mascot(); ?>
        </span>
    </h2>
    <?php
    $software_query = new WP_Query([
        'post_type' => 'software',
        'posts_per_page' => 6,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    ?>

    <?php if ($software_query->have_posts()) : ?>
        <div class="card-grid card-grid--software">
            <?php while ($software_query->have_posts()) : $software_query->the_post(); ?>
                <?php get_template_part('templates/part', 'software-card'); ?>
            <?php endwhile; ?>
        </div>
        <p class="mtl-section-actions">
            <a class="button mtl-section-cta" href="<?php echo esc_url(get_post_type_archive_link('software')); ?>"><?php esc_html_e('ソフト一覧を見る', 'mashiro-tools-lab-theme'); ?></a>
        </p>
    <?php else : ?>
        <p><?php esc_html_e('公開中のソフトはまだありません。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
    <?php wp_reset_postdata(); ?>
</section>

<?php get_footer(); ?>
