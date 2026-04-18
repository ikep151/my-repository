<?php get_header(); ?>

<section class="developer-blog blog-archive-list">
    <h2>
        <?php
        if (is_post_type_archive('post') || (is_home() && !is_front_page())) {
            esc_html_e('ましろ博士の開発者ブログ', 'mashiro-tools-lab-theme');
        } else {
            the_archive_title();
        }
        ?>
    </h2>
    <?php if (have_posts()) : ?>
        <div class="post-archive-rows">
            <?php while (have_posts()) : the_post(); ?>
                <article <?php post_class('post-archive-row'); ?>>
                    <a class="post-archive-thumb-link topic-thumb-link" href="<?php the_permalink(); ?>">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('medium_large', ['class' => 'topic-thumb', 'alt' => '']); ?>
                        <?php else : ?>
                            <div class="topic-thumb topic-thumb-placeholder"><?php esc_html_e('NO IMAGE', 'mashiro-tools-lab-theme'); ?></div>
                        <?php endif; ?>
                    </a>
                    <div class="post-archive-body">
                        <a class="post-archive-title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        <span class="post-archive-meta topic-meta"><?php echo esc_html(get_the_date('Y-m-d')); ?></span>
                        <?php
                        $mtl_archive_excerpt = get_the_excerpt();
                        if (is_string($mtl_archive_excerpt) && trim(wp_strip_all_tags($mtl_archive_excerpt)) !== '') :
                            ?>
                            <p class="post-archive-excerpt"><?php echo esc_html(trim(wp_strip_all_tags($mtl_archive_excerpt))); ?></p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <div class="post-archive-pagination">
            <?php
            the_posts_pagination([
                'mid_size' => 2,
                'prev_text' => __('前へ', 'mashiro-tools-lab-theme'),
                'next_text' => __('次へ', 'mashiro-tools-lab-theme'),
                'screen_reader_text' => __('投稿のページ送り', 'mashiro-tools-lab-theme'),
            ]);
            ?>
        </div>
    <?php else : ?>
        <p><?php esc_html_e('投稿が見つかりませんでした。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
