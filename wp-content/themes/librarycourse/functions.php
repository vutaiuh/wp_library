<?php
/**
 * Functions and definitions
 */
require get_stylesheet_directory() . '/inc/book-request-functions.php';
require_once get_template_directory() . '/inc/shortcodes/register-form.php';
require_once get_template_directory() . '/inc/shortcodes/login-form.php';
function library_enqueue_assets() {

    wp_enqueue_style(
        'bootstrap',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css',
        [],
        null
    );

    wp_enqueue_style(
        'library-style',
        get_template_directory_uri() . '/assets/css/style.css',
        ['bootstrap'],
        filemtime(get_template_directory() . '/assets/css/style.css')
    );
    wp_enqueue_style(
        'library-books-style',
        get_template_directory_uri() . '/assets/css/books-style.css',
        ['library-style'],
        filemtime(get_template_directory() . '/assets/css/books-style.css')
    );
    if (is_page('borrow') && get_query_var('book_slug')) {
        wp_enqueue_style(
            'library-book-borrow-style',
            get_template_directory_uri() . '/assets/css/book-borrow.css',
            ['library-style'],
            filemtime(get_template_directory() . '/assets/css/book-borrow.css')
        );
    }
    if (is_front_page()) {
        wp_enqueue_style(
            'library-home-style',
            get_template_directory_uri() . '/assets/css/home.css',
            ['library-style'],
            filemtime(get_template_directory() . '/assets/css/home.css')
        );
    }

    wp_enqueue_script(
        'bootstrap',
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js',
        [],
        null,
        true
    );
}

add_action('wp_enqueue_scripts', 'library_enqueue_assets');
function librarycourse_setup() {

    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');

    add_theme_support('html5', [
        'search-form',
        'comment-form',
        'gallery',
        'caption'
    ]);

    register_nav_menus([
        'primary' => 'Main Menu',
        'footer'  => 'Footer Menu'
    ]);

    add_image_size('book-thumb', 300, 450, true);
}

add_action('after_setup_theme', 'librarycourse_setup');

// Thêm class Bootstrap cho menu item
add_filter('nav_menu_css_class', function ($classes, $item, $args) {
    if ($args->theme_location === 'primary') {
        $classes[] = 'nav-item';
    }
    return $classes;
}, 10, 3);

add_filter('nav_menu_link_attributes', function ($atts, $item, $args) {
    if ($args->theme_location === 'primary') {
        $atts['class'] = isset($atts['class'])
            ? $atts['class'] . ' nav-link'
            : 'nav-link';
    }
    return $atts;
}, 10, 3);
add_action('pre_get_posts', function ($query) {

    if (
        !is_admin()
        && $query->is_main_query()
        && is_post_type_archive('book')
    ) {
        $query->set('posts_per_page', 4);
    }

});

function library_get_borrow_url($book) {
    if (is_numeric($book)) {
        $book = get_post($book);
    }

    if (!$book || $book->post_type !== 'book') {
        return home_url('/borrow/');
    }

    return home_url('/book/' . $book->post_name . '/borrow/');
}

add_action('init', function () {
    add_rewrite_rule(
        '^book/([^/]+)/borrow/?$',
        'index.php?pagename=borrow&book_slug=$matches[1]',
        'top'
    );
});

add_filter('query_vars', function ($vars) {
    $vars[] = 'book_slug';
    return $vars;
});
