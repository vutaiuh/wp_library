<?php
$paged = (get_query_var('paged')) ? get_query_var('paged') : (get_query_var('page') ? get_query_var('page') : 1);
$args = [
    'post_type'      => 'book',
    'posts_per_page' => 4,
    'paged'          => $paged,
];
$search_term  = isset($_GET['books_search']) ? sanitize_text_field($_GET['books_search']) : '';
$book_status  = isset($_GET['book_status'])  ? sanitize_text_field($_GET['book_status'])  : '';

if ( $search_term ) {
    $args['meta_query'] = array_merge(
        isset($args['meta_query']) ? $args['meta_query'] : [],
        [
            'relation' => 'OR',
            [
                'key'     => 'author',
                'value'   => $search_term,
                'compare' => 'LIKE',
            ],
            [
                'key'     => 'isbn',
                'value'   => $search_term,
                'compare' => 'LIKE',
            ],
        ]
    );
    // Vẫn giữ tìm theo title
    $args['s'] = $search_term;
}

if ( $book_status ) {
    $args['meta_query'] = [
        [
            'key'     => 'book_status',
            'value'   => $book_status,
            'compare' => '=',
        ],
    ];
}

$query = new WP_Query( $args );
?>
<main class="books-page">
    <div class="container">

        <div class="books-header">
            <h1 class="books-title">Danh mục sách</h1>
            <p class="books-subtitle">
                Tra cứu và mượn sách từ thư viện trực tuyến của chúng tôi.
            </p>
        </div>

        <!-- Filter / Search bar -->
       <form class="books-filter" method="get" action="<?php echo esc_url( get_post_type_archive_link('book') ); ?>">
            <input
                type="search"
                name="books_search"
                class="form-control books-search"
                placeholder="Tìm theo tên sách, tác giả, ISBN..."
                value="<?php echo esc_attr(get_search_query()); ?>">

            <select name="book_status" class="form-select books-status-filter">
                <option value="">Tất cả trạng thái</option>
                <option value="Active">Còn sách</option>
                <option value="Deactivated">Hết sách / Ngừng</option>
            </select>

            <button type="submit" class="btn-primary">Tìm kiếm</button>
        </form>

        <?php if ($query->have_posts()) : ?>

            <div class="books-grid">
                <?php while ($query->have_posts()) : $query->the_post();;
                    $isbn             = get_field('isbn');
                    $author           = get_field('author');
                    $publisher        = get_field('publisher');
                    $publish_year     = get_field('publish_year');
                    $cover_image      = get_field('cover_image');
                    $total_copies     = get_field('total_copies');
                    $available_copies = get_field('available_copies');
                    $book_status      = get_field('book_status');
                    $location         = get_field('location');

                    $is_available = ($book_status === 'Active' && $available_copies > 0);
                ?>

                <article class="book-card">
                    <a href="<?php the_permalink(); ?>" class="book-card-cover">
                        <?php if ($cover_image) : ?>
                            <img
                                src="<?php echo esc_url($cover_image['sizes']['medium'] ?? $cover_image['url']); ?>"
                                alt="<?php echo esc_attr($cover_image['alt'] ?: get_the_title()); ?>"
                                loading="lazy">
                        <?php else : ?>
                            <div class="book-card-cover-placeholder">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M4 4h16v16H4z" stroke="#cc785c" stroke-width="1.5" fill="none"/>
                                    <path d="M8 4v16M4 8h4" stroke="#cc785c" stroke-width="1.5"/>
                                </svg>
                            </div>
                        <?php endif; ?>

                        <span class="book-status-badge <?php echo $is_available ? 'is-available' : 'is-unavailable'; ?>">
                            <?php echo $is_available ? 'Còn sách' : 'Hết sách'; ?>
                        </span>
                    </a>

                    <div class="book-card-body">
                        <h3 class="book-card-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>

                        <?php if ($author) : ?>
                            <p class="book-card-author"><?php echo esc_html($author); ?></p>
                        <?php endif; ?>

                        <div class="book-card-meta">
                            <?php if ($publisher) : ?>
                                <span class="meta-item"><?php echo esc_html($publisher); ?></span>
                            <?php endif; ?>
                            <?php if ($publish_year) : ?>
                                <span class="meta-item"><?php echo esc_html($publish_year); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="book-card-footer">
                            <span class="book-copies">
                                <?php echo intval($available_copies); ?>/<?php echo intval($total_copies); ?> bản
                            </span>

                            <?php if ($location) : ?>
                                <span class="book-location" title="Vị trí trên kệ">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z" stroke="currentColor" stroke-width="1.5"/>
                                        <circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.5"/>
                                    </svg>
                                    <?php echo esc_html($location); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <?php endwhile; ?>
            </div>
            <?php wp_reset_postdata(); ?>
            <div class="books-pagination">
                <?php
                    echo paginate_links([
                        'total'      => $query->max_num_pages,
                        'current'    => $paged,
                        'prev_text'  => '&larr; Trước',
                        'next_text'  => 'Sau &rarr;',
                    ]);
                    ?>
            </div>

        <?php else : ?>

            <div class="books-empty">
                <p>Không tìm thấy sách nào phù hợp.</p>
            </div>

        <?php endif; ?>

    </div>
</main>