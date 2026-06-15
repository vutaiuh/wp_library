<?php
/**
 * Default Page Template Part
 */

if (have_posts()) :
    while (have_posts()) :
        the_post();
?>

<main id="primary" class="site-main">
    <div class="container">

        <article
            id="post-<?php the_ID(); ?>"
            <?php post_class('page-content'); ?>
        >

            <header class="entry-header">
                <h1 class="entry-title">
                    <?php the_title(); ?>
                </h1>
            </header>

            <?php if (has_post_thumbnail()) : ?>
                <div class="entry-thumbnail">
                    <?php the_post_thumbnail('large'); ?>
                </div>
            <?php endif; ?>

            <div class="entry-content">
                <?php the_content(); ?>
            </div>

        </article>

    </div>
</main>

<?php
    endwhile;
endif;