<?php

get_header();

$template = 'template-parts/'.get_post_type().'/single';
get_template_part(
    $template,
    get_post_type()
);

get_footer();