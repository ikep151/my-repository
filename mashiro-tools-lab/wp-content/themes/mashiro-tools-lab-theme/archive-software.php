<?php get_header(); ?>

<section class="software-archive-list">
    <h2><?php esc_html_e('ましろソフト一覧', 'mashiro-tools-lab-theme'); ?></h2>
    <p class="software-archive-lead"><?php esc_html_e('公開中のソフトを一覧で確認できます。', 'mashiro-tools-lab-theme'); ?></p>
    <?php if (have_posts()) : ?>
        <div class="card-grid card-grid--software">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('templates/part', 'software-card'); ?>
            <?php endwhile; ?>
        </div>
        <div class="post-archive-pagination">
            <?php
            the_posts_pagination([
                'mid_size' => 2,
                'prev_text' => __('前へ', 'mashiro-tools-lab-theme'),
                'next_text' => __('次へ', 'mashiro-tools-lab-theme'),
                'screen_reader_text' => __('ソフト一覧のページ送り', 'mashiro-tools-lab-theme'),
            ]);
            ?>
        </div>
    <?php else : ?>
        <p><?php esc_html_e('ソフトが見つかりませんでした。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
</section>

<?php get_footer(); ?>
