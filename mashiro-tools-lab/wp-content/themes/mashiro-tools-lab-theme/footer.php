    </div>
</main>
<footer class="site-footer">
    <div class="container">
        <?php
        $mtl_x_profile_url = 'https://x.com/hanatsukiyo151';
        $mtl_x_banner_path = get_template_directory() . '/assets/images/x-header-mashiro-tools-lab-titled.png';
        $mtl_x_banner_url = '';
        if (file_exists($mtl_x_banner_path)) {
            $mtl_x_banner_url = get_template_directory_uri() . '/assets/images/x-header-mashiro-tools-lab-titled.png' . '?v=' . filemtime($mtl_x_banner_path);
        }
        ?>
        <div class="site-footer__inner">
            <a class="mtl-x-banner mtl-x-banner--footer" href="<?php echo esc_url($mtl_x_profile_url); ?>" target="_blank" rel="me noopener noreferrer" aria-label="<?php esc_attr_e('Xで @hanatsukiyo151 をフォローする', 'mashiro-tools-lab-theme'); ?>">
                <?php if ($mtl_x_banner_url !== '') : ?>
                    <img class="mtl-x-banner__image" src="<?php echo esc_url($mtl_x_banner_url); ?>" alt="<?php esc_attr_e('ましろAIツール研究所 Xアカウント @hanatsukiyo151', 'mashiro-tools-lab-theme'); ?>">
                <?php else : ?>
                    <span class="mtl-x-banner__fallback"><?php esc_html_e('Xで @hanatsukiyo151 をフォロー', 'mashiro-tools-lab-theme'); ?></span>
                <?php endif; ?>
                <span class="mtl-x-banner__meta"><?php esc_html_e('X（旧Twitter）でも更新情報をお届けしています', 'mashiro-tools-lab-theme'); ?></span>
            </a>
            <p>&copy; <?php echo esc_html(gmdate('Y')); ?> <?php bloginfo('name'); ?></p>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
