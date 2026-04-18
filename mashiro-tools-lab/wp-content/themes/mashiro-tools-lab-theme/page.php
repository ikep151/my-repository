<?php get_header(); ?>

<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article <?php post_class('page-content'); ?>>
        <header class="page-content-header">
            <h1><?php the_title(); ?></h1>
        </header>
        <?php
        if ((int) get_the_ID() === mtl_get_profile_page_id() && mtl_get_profile_page_id() > 0) {
            mtl_render_profile_public_block();
        }
        ?>
        <div class="page-content-body"><?php the_content(); ?></div>
    </article>
<?php endwhile; endif; ?>

<?php get_footer(); ?>
