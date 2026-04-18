<?php get_header(); ?>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article <?php post_class('software-single'); ?>>
        <header class="software-single-header">
            <h1 class="software-single-title"><?php the_title(); ?></h1>
        </header>

        <?php if (has_post_thumbnail()) : ?>
            <div class="software-single__thumb">
                <?php
                the_post_thumbnail('large', [
                    'class' => 'software-single__thumb-img',
                    'alt' => esc_attr(get_the_title()),
                ]);
                ?>
            </div>
        <?php endif; ?>

        <?php mtl_render_software_screenshots(); ?>

        <div class="software-meta">
            <?php
            $version = get_post_meta(get_the_ID(), 'software_version', true);
            $price = get_post_meta(get_the_ID(), 'software_price', true);
            $updated_at = get_post_meta(get_the_ID(), 'software_updated_at', true);
            ?>
            <?php
            $os_terms = get_the_terms(get_the_ID(), 'software_os');
            if ($os_terms && !is_wp_error($os_terms)) :
                ?>
                <p><strong><?php esc_html_e('対応OS:', 'mashiro-tools-lab-theme'); ?></strong> <?php echo esc_html(implode('、', wp_list_pluck($os_terms, 'name'))); ?></p>
            <?php endif; ?>
            <?php if (!empty($version)) : ?><p><strong><?php esc_html_e('バージョン:', 'mashiro-tools-lab-theme'); ?></strong> <?php echo esc_html($version); ?></p><?php endif; ?>
            <?php if (!empty($price)) : ?><p><strong><?php esc_html_e('価格:', 'mashiro-tools-lab-theme'); ?></strong> <?php echo esc_html($price); ?></p><?php endif; ?>
            <?php if (!empty($updated_at)) : ?><p><strong><?php esc_html_e('更新日:', 'mashiro-tools-lab-theme'); ?></strong> <?php echo esc_html($updated_at); ?></p><?php endif; ?>
        </div>

        <?php mtl_render_purchase_buttons(get_the_ID()); ?>

        <div class="software-content">
            <?php the_content(); ?>
        </div>

        <?php
        $software_index_url = get_post_type_archive_link('software');
        $previous_post = get_previous_post();
        $next_post = get_next_post();
        ?>
        <nav class="post-single-bottom-nav" aria-label="<?php esc_attr_e('ソフト記事ナビゲーション', 'mashiro-tools-lab-theme'); ?>">
            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--prev">
                <?php if ($previous_post instanceof WP_Post) : ?>
                    <a class="post-single-bottom-nav__pager" href="<?php echo esc_url(get_permalink($previous_post)); ?>">
                        <?php esc_html_e('← 前のソフト', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php else : ?>
                    <span class="post-single-bottom-nav__pager is-disabled" aria-disabled="true">
                        <?php esc_html_e('← 前のソフト', 'mashiro-tools-lab-theme'); ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--index">
                <?php if (is_string($software_index_url) && $software_index_url !== '') : ?>
                    <a class="button post-single-bottom-nav__index-button" href="<?php echo esc_url($software_index_url); ?>">
                        <?php esc_html_e('ソフト一覧', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--next">
                <?php if ($next_post instanceof WP_Post) : ?>
                    <a class="post-single-bottom-nav__pager" href="<?php echo esc_url(get_permalink($next_post)); ?>">
                        <?php esc_html_e('次のソフト →', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php else : ?>
                    <span class="post-single-bottom-nav__pager is-disabled" aria-disabled="true">
                        <?php esc_html_e('次のソフト →', 'mashiro-tools-lab-theme'); ?>
                    </span>
                <?php endif; ?>
            </div>
        </nav>
    </article>
<?php endwhile; endif; ?>

<?php get_footer(); ?>
