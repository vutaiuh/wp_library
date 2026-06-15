<?php

get_header();

$post_type = get_post_type();

if (
    locate_template(
        "template-parts/{$post_type}/single-{$post_type}.php"
    )
) {
    get_template_part("template-parts/{$post_type}/single", $post_type);
} else {
    get_template_part('template-parts/single','default');
}
get_footer();