<?php
if ( is_404() ) {
	include get_query_template( '404' );
	return;
}

get_header();
?>

<div class="container py-5">
<?php
    get_template_part('template-pages/home/home');
?>
</div>

<?php get_footer(); ?>