<article <?php post_class('card software-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <a class="software-card__thumb" href="<?php the_permalink(); ?>">
            <?php
            the_post_thumbnail('medium_large', [
                'class' => 'software-card__thumb-img',
                'alt' => esc_attr(get_the_title()),
            ]);
            ?>
        </a>
    <?php endif; ?>
    <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
    <?php if (has_excerpt()) : ?>
        <p><?php echo esc_html(get_the_excerpt()); ?></p>
    <?php else : ?>
        <p><?php esc_html_e('簡易紹介文は「抜粋」に入力してください。', 'mashiro-tools-lab-theme'); ?></p>
    <?php endif; ?>
    <div class="software-card__footer">
        <?php mtl_render_purchase_buttons(get_the_ID()); ?>
        <?php
        $mtl_card_os = get_the_terms(get_the_ID(), 'software_os');
        if ($mtl_card_os && !is_wp_error($mtl_card_os)) :
            ?>
            <span class="software-card__os">
                <span class="software-card__os-label"><?php esc_html_e('対応OS', 'mashiro-tools-lab-theme'); ?></span>
                <?php echo esc_html(implode('、', wp_list_pluck($mtl_card_os, 'name'))); ?>
            </span>
        <?php endif; ?>
    </div>
</article>
