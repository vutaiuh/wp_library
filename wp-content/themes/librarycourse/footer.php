<footer class="site-footer">
    <div class="container">

        <div class="footer-top">

            <div class="footer-brand">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-logo">
                    📚<?php bloginfo('name'); ?></span>
                </a>
                <p class="footer-tagline">
                    Hệ thống quản lý thư viện hiện đại,<br>
                    giúp bạn tra cứu và mượn sách dễ dàng.
                </p>
            </div>

            <nav class="footer-nav" aria-label="Footer menu">
                <?php
               wp_nav_menu([
                    'theme_location' => 'footer',
                    'container'      => false,
                    'menu_class'     => 'footer-menu',
                ]);
                ?>
            </nav>

        </div>

        <hr class="footer-divider">

        <div class="footer-bottom">
            <p class="footer-copyright">
                © <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. All rights reserved.
            </p>
            <small class="footer-powered">
                Powered by WordPress
            </small>
        </div>

    </div>
</footer>

<?php wp_footer(); ?>

</body>
</html>