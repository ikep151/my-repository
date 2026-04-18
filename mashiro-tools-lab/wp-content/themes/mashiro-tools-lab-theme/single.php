<?php get_header(); ?>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article <?php post_class('post-single'); ?>>
        <header class="post-single-header">
            <h1><?php the_title(); ?></h1>
            <p class="post-single-meta">
                <?php
                if (get_post_type() === 'post') {
                    esc_html_e('ましろ博士の開発者ブログ', 'mashiro-tools-lab-theme');
                    echo ' / ';
                }
                echo esc_html(get_the_date('Y-m-d'));
                $cats = get_the_category_list(esc_html__(', ', 'mashiro-tools-lab-theme'));
                if ($cats) {
                    echo ' / ';
                    echo wp_kses_post($cats);
                }
                ?>
            </p>
        </header>

        <div class="post-single-content">
            <?php the_content(); ?>
        </div>

        <?php
        wp_link_pages([
            'before' => '<nav class="post-page-nav" aria-label="' . esc_attr__('ページ', 'mashiro-tools-lab-theme') . '"><p>' . esc_html__('ページ:', 'mashiro-tools-lab-theme') . '</p>',
            'after' => '</nav>',
        ]);

        $blog_index_url = function_exists('mtl_get_posts_index_url')
            ? mtl_get_posts_index_url()
            : get_post_type_archive_link('post');
        $previous_post = get_previous_post();
        $next_post = get_next_post();
        ?>
        <nav class="post-single-bottom-nav" aria-label="<?php esc_attr_e('記事ナビゲーション', 'mashiro-tools-lab-theme'); ?>">
            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--prev">
                <?php if ($previous_post instanceof WP_Post) : ?>
                    <a class="post-single-bottom-nav__pager" href="<?php echo esc_url(get_permalink($previous_post)); ?>">
                        <?php esc_html_e('← 前の記事', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php else : ?>
                    <span class="post-single-bottom-nav__pager is-disabled" aria-disabled="true">
                        <?php esc_html_e('← 前の記事', 'mashiro-tools-lab-theme'); ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--index">
                <?php if (is_string($blog_index_url) && $blog_index_url !== '') : ?>
                    <a class="button post-single-bottom-nav__index-button" href="<?php echo esc_url($blog_index_url); ?>">
                        <?php esc_html_e('ブログ一覧', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <div class="post-single-bottom-nav__item post-single-bottom-nav__item--next">
                <?php if ($next_post instanceof WP_Post) : ?>
                    <a class="post-single-bottom-nav__pager" href="<?php echo esc_url(get_permalink($next_post)); ?>">
                        <?php esc_html_e('次の記事 →', 'mashiro-tools-lab-theme'); ?>
                    </a>
                <?php else : ?>
                    <span class="post-single-bottom-nav__pager is-disabled" aria-disabled="true">
                        <?php esc_html_e('次の記事 →', 'mashiro-tools-lab-theme'); ?>
                    </span>
                <?php endif; ?>
            </div>
        </nav>
    </article>
<?php endwhile; endif; ?>

<?php get_footer(); ?>
