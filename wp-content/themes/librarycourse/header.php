<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital@0;1&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php wp_body_open(); ?>

<header class="site-header">

    <nav class="navbar navbar-expand-lg">
        <div class="container">

            <a class="navbar-brand" href="<?php echo esc_url(home_url('/')); ?>">
                📚 <?php bloginfo('name'); ?>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMain">

                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">

                <?php
                wp_nav_menu([
                    'theme_location' => 'primary',
                    'container'      => false,
                    'menu_class'     => 'navbar-nav mx-auto'
                ]);
                ?>

                <form class="d-flex header-search">
                    <input
                        class="form-control"
                        type="search"
                        placeholder="Tìm sách...">
                </form>

               <div class="header-actions">
                   <?php if (is_user_logged_in()) : ?>

                    <?php $current_user = wp_get_current_user(); ?>

                    <div class="dropdown">

                        <button
                            class="btn btn-primary dropdown-toggle"
                            data-bs-toggle="dropdown">

                            Xin chào,
                            <?php echo esc_html($current_user->display_name); ?>

                        </button>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <!-- <li><hr class="dropdown-divider"></li> -->
                            <li>
                                <a class="dropdown-item text-danger"
                                href="<?php echo esc_url(wp_logout_url(home_url())); ?>">
                                    Đăng xuất
                                </a>
                            </li>
                        </ul>

                    </div>

                    <?php else : ?>
                        <a href="<?php echo esc_url(home_url('/login')); ?>" class="text-link me-3">
                            Đăng nhập
                        </a>
                        <a href="<?php echo esc_url(home_url('/register')); ?>" class="btn btn-primary">
                            Đăng ký
                        </a>
                    <?php endif; ?>
                </div>

            </div>

        </div>
    </nav>

</header>