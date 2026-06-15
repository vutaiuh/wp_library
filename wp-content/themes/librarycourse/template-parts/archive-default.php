<?php if (have_posts()) : ?>

    <main class="archive-page">
        <div class="container">

            <header class="archive-header">
                <h1><?php the_archive_title(); ?></h1>

                <?php the_archive_description(
                    '<div class="archive-description">',
                    '</div>'
                ); ?>
            </header>

            <div class="archive-posts">

                <?php while (have_posts()) : the_post(); ?>

                    <article <?php post_class('archive-item'); ?>>

                        <h2>
                            <a href="<?php the_permalink(); ?>">
                                <?php the_title(); ?>
                            </a>
                        </h2>

                        <?php if (has_post_thumbnail()) : ?>
                            <a href="<?php the_permalink(); ?>">
                                <?php the_post_thumbnail('medium'); ?>
                            </a>
                        <?php endif; ?>

                        <?php the_excerpt(); ?>

                    </article>

                <?php endwhile; ?>

            </div>

            <?php
            the_posts_pagination([
                'prev_text' => '&larr; Previous',
                'next_text' => 'Next &rarr;',
            ]);
            ?>

        </div>
    </main>

<?php else : ?>

    <main class="archive-page">
        <div class="container">
            <p>No posts found.</p>
        </div>
    </main>

<?php endif; ?>