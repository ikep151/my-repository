<?php
/**
 * Template Name: プライバシー・利用規約（準備中）
 * Template Post Type: page
 * Description: プライバシーポリシーと利用規約を1ページにまとめ、「現在準備中」と表示します。
 */
if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>
<?php if (have_posts()) : ?>
    <?php while (have_posts()) : the_post(); ?>
        <article <?php post_class('page-content mtl-legal-placeholder'); ?>>
            <header class="page-content-header">
                <h1><?php the_title(); ?></h1>
            </header>

            <div class="mtl-legal-placeholder-sections" role="region" aria-label="<?php esc_attr_e('法的表記', 'mashiro-tools-lab-theme'); ?>">
                <section class="mtl-legal-placeholder-block" aria-labelledby="mtl-legal-privacy-heading">
                    <h2 id="mtl-legal-privacy-heading"><?php esc_html_e('プライバシーポリシー', 'mashiro-tools-lab-theme'); ?></h2>
                    <p class="mtl-legal-placeholder-note"><?php esc_html_e('現在準備中です。内容を制定次第、こちらに掲載します。', 'mashiro-tools-lab-theme'); ?></p>
                </section>
                <section class="mtl-legal-placeholder-block" aria-labelledby="mtl-legal-terms-heading">
                    <h2 id="mtl-legal-terms-heading"><?php esc_html_e('利用規約', 'mashiro-tools-lab-theme'); ?></h2>
                    <p class="mtl-legal-placeholder-note"><?php esc_html_e('現在準備中です。内容を制定次第、こちらに掲載します。', 'mashiro-tools-lab-theme'); ?></p>
                </section>
            </div>

            <?php
            $mtl_legal_raw = get_post_field('post_content', get_the_ID());
            if (is_string($mtl_legal_raw) && trim($mtl_legal_raw) !== '') :
                ?>
                <div class="page-content-body"><?php the_content(); ?></div>
            <?php endif; ?>
        </article>
    <?php endwhile; ?>
<?php endif; ?>

<?php get_footer(); ?>
