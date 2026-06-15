<?php

$slug = get_post_field('post_name', get_queried_object_id());
$page_template = "template-pages/pages/page-{$slug}.php";

if (locate_template($page_template)) {
    // Templates that redirect before output must load outside the header/footer wrapper.
    if ($slug === 'borrow') {
        include locate_template($page_template);
        return;
    }

    get_header();
    get_template_part('template-pages/pages/page', $slug);
    get_footer();
    return;
}

get_header();
get_template_part('template-pages/page', 'default');
get_footer();