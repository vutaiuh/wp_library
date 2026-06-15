<?php
/**
 * The template for displaying archive book
 */

get_header();

?>
<?php 
	if (is_post_type_archive('book')) {

		get_template_part('template-parts/book/archive-book');

	} else {

		get_template_part('template-parts/archive', 'default');

	}
?>


<?php get_footer(); ?>
