<?php

while (have_posts()) : the_post();

    $isbn             = get_field('isbn');
    $author           = get_field('author');
    $publisher        = get_field('publisher');
    $publish_year     = get_field('publish_year');
    $description      = get_field('description');
    $cover_image      = get_field('cover_image');
    $total_copies     = get_field('total_copies');
    $available_copies = get_field('available_copies');
    $book_status      = get_field('book_status');
    $location         = get_field('location');

    $is_available = ($book_status === 'Active' && $available_copies > 0);
?>

<main class="book-single">
    <div class="container">

        <nav class="book-breadcrumb">
            <a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a>
            <span>/</span>
            <a href="<?php echo esc_url(get_post_type_archive_link('book')); ?>">Sách</a>
            <span>/</span>
            <span><?php the_title(); ?></span>
        </nav>

        <div class="book-detail">

            <!-- Cover -->
            <div class="book-detail-cover">
                <?php if ($cover_image) : ?>
                    <img
                        src="<?php echo esc_url($cover_image['sizes']['medium'] ?? $cover_image['url']); ?>"
                        alt="<?php echo esc_attr($cover_image['alt'] ?: get_the_title()); ?>">
                <?php else : ?>
                    <div class="book-detail-cover-placeholder">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 4h16v16H4z" stroke="#cc785c" stroke-width="1.5" fill="none"/>
                            <path d="M8 4v16M4 8h4" stroke="#cc785c" stroke-width="1.5"/>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div class="book-detail-info">

                <span class="book-status-badge <?php echo $is_available ? 'is-available' : 'is-unavailable'; ?>">
                    <?php echo $is_available ? 'Còn sách để mượn' : 'Hiện không có sẵn'; ?>
                </span>

                <h1 class="book-detail-title"><?php the_title(); ?></h1>

                <?php if ($author) : ?>
                    <p class="book-detail-author">Tác giả: <strong><?php echo esc_html($author); ?></strong></p>
                <?php endif; ?>

                <dl class="book-detail-specs">
                    <?php if ($publisher) : ?>
                        <div class="spec-item">
                            <dt>Nhà xuất bản</dt>
                            <dd><?php echo esc_html($publisher); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($publish_year) : ?>
                        <div class="spec-item">
                            <dt>Năm xuất bản</dt>
                            <dd><?php echo esc_html($publish_year); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($isbn) : ?>
                        <div class="spec-item">
                            <dt>Mã ISBN</dt>
                            <dd><?php echo esc_html($isbn); ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($location) : ?>
                        <div class="spec-item">
                            <dt>Vị trí / Kệ</dt>
                            <dd><?php echo esc_html($location); ?></dd>
                        </div>
                    <?php endif; ?>

                    <div class="spec-item">
                        <dt>Số lượng</dt>
                        <dd><?php echo intval($available_copies); ?> / <?php echo intval($total_copies); ?> bản còn trống</dd>
                    </div>
                </dl>

                <div class="book-detail-actions">
                    <?php if ($is_available && is_user_logged_in()) : ?>
                        <a href="<?php echo esc_url( library_get_borrow_url( get_post() ) ); ?>" class="btn-primary">
                            Mượn sách
                        </a>
                    <?php elseif (!$is_available) : ?>
                        <button type="button" class="btn-disabled" disabled>
                            Hết sách
                        </button>
                    <?php else : ?>
                        <a href="<?php echo esc_url(wp_login_url(get_permalink())); ?>" class="btn-primary">
                            Đăng nhập để mượn sách
                        </a>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <?php if ($description) : ?>
        <div class="book-detail-description">
            <h2>Mô tả</h2>
            <div class="description-content">
                <?php echo wp_kses_post($description); ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
</main>

<?php endwhile; ?>
