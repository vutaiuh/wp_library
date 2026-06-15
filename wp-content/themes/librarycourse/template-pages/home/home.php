<?php
?>

<!-- HERO -->
<section class="lib-hero">
    <div>
        <div class="hero-badge">
            <span class="hero-badge-dot"></span>
            <?php echo esc_html(get_theme_mod('lib_hero_badge', 'Thư viện mở · ' . date('Y'))); ?>
        </div>
        <h1><?php echo wp_kses(get_theme_mod('lib_hero_title', 'Tri thức trong <em>tầm tay</em> bạn'), ['em' => []]); ?></h1>
        <p class="hero-sub"><?php echo esc_html(get_theme_mod('lib_hero_sub', 'Tìm kiếm, đặt mượn và theo dõi sách một cách dễ dàng. Hơn 12,000 đầu sách thuộc mọi lĩnh vực — tất cả chỉ với vài cú click.')); ?></p>
        <div class="hero-btns">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                Tìm sách ngay
            </a>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="btn-secondary">Xem danh mục</a>
        </div>
    </div>

    <div class="hero-card">
        <div class="hero-card-label">Tra cứu nhanh</div>
        <div class="hero-search-bar">
            <svg class="hero-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <span>Nhập tên sách, tác giả, ISBN…</span>
        </div>
        <?php
        // Lấy 3 sách mới nhất từ CPT 'book'
        $recent_books = new WP_Query([
            'post_type'      => 'book',
            'posts_per_page' => 3,
            'post_status'    => 'publish',
        ]);
        $cover_colors = ['#cc785c', '#5db8a6', '#8e8b82'];
        $i = 0;
        ?>
        <div class="book-list">
            <?php if ($recent_books->have_posts()) : while ($recent_books->have_posts()) : $recent_books->the_post();
                $status          = get_field('book_status');
                $author          = get_field('author');
                $publisher       = get_field('publisher');
                $available       = (int) get_field('available_copies');
                $is_avail        = ($status === 'Active' && $available > 0);
                $short_title     = mb_substr(get_the_title(), 0, 2, 'UTF-8');
                $color           = $cover_colors[$i % count($cover_colors)];
                $i++;
            ?>
            <div class="book-item">
                <div class="book-cover" style="background:<?php echo esc_attr($color); ?>;">
                    <?php echo esc_html($short_title); ?>
                </div>
                <div class="book-info">
                    <div class="book-title"><?php the_title(); ?></div>
                    <div class="book-author">
                        <?php echo esc_html($author); ?>
                        <?php if ($publisher) echo ' · ' . esc_html($publisher); ?>
                    </div>
                </div>
                <span class="book-status <?php echo $is_avail ? 'status-avail' : 'status-out'; ?>">
                    <?php echo $is_avail ? 'Còn sách' : 'Đang mượn'; ?>
                </span>
            </div>
            <?php endwhile; wp_reset_postdata();
            else : // Fallback nếu chưa có sách ?>
            <div class="book-item">
                <div class="book-cover" style="background:#cc785c;">VH</div>
                <div class="book-info">
                    <div class="book-title">Dế Mèn Phiêu Lưu Ký</div>
                    <div class="book-author">Tô Hoài · NXB Kim Đồng</div>
                </div>
                <span class="book-status status-avail">Còn sách</span>
            </div>
            <div class="book-item">
                <div class="book-cover" style="background:#5db8a6;">KH</div>
                <div class="book-info">
                    <div class="book-title">Vật Lý Đại Cương Tập 1</div>
                    <div class="book-author">Lương Duyên Bình · NXB GD</div>
                </div>
                <span class="book-status status-avail">Còn sách</span>
            </div>
            <div class="book-item">
                <div class="book-cover" style="background:#8e8b82;">LS</div>
                <div class="book-info">
                    <div class="book-title">Đại Cương Lịch Sử Việt Nam</div>
                    <div class="book-author">Trương Hữu Quýnh · NXB GD</div>
                </div>
                <span class="book-status status-out">Đang mượn</span>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- STATS -->
<div class="lib-stats">
    <div class="lib-stats-inner">
        <?php
        // Đếm tổng số sách từ CPT
        $total_books   = wp_count_posts('book')->publish;
        $total_members = count_users()['total_users'];
        ?>
        <div>
            <div class="stat-num"><?php echo number_format($total_books ?: 12400); ?></div>
            <div class="stat-label">Đầu sách</div>
        </div>
        <div>
            <div class="stat-num"><?php echo number_format($total_members ?: 3200); ?></div>
            <div class="stat-label">Thành viên</div>
        </div>
        <div>
            <div class="stat-num">840</div>
            <div class="stat-label">Lượt mượn / tháng</div>
        </div>
        <div>
            <div class="stat-num">98%</div>
            <div class="stat-label">Hài lòng</div>
        </div>
    </div>
</div>

<!-- FEATURES -->
<section class="lib-features">
    <div class="section-eyebrow">Tính năng</div>
    <h2 class="section-h2">Mọi thứ bạn cần từ một thư viện hiện đại</h2>
    <div class="feature-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <h3>Tra cứu thông minh</h3>
            <p>Tìm theo tên sách, tác giả, ISBN, hoặc vị trí kệ. Kết quả theo thời gian thực với trạng thái sách cập nhật.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <h3>Đặt mượn trước</h3>
            <p>Đặt giữ sách đang được mượn. Hệ thống thông báo tự động khi sách sẵn sàng cho bạn nhận.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            </div>
            <h3>Lịch sử & nhắc hạn</h3>
            <p>Xem toàn bộ lịch sử mượn trả. Nhận nhắc nhở trước ngày hạn trả để tránh phạt trễ hạn.</p>
        </div>
    </div>
</section>

<!-- HOW IT WORKS (dark) -->
<section class="lib-dark-band">
    <div class="lib-dark-band-inner">
        <div>
            <div class="dark-eyebrow">Quy trình</div>
            <h2 class="dark-h2">Mượn sách chỉ trong 3 bước</h2>
            <p class="dark-sub">Từ tìm kiếm đến cầm sách trên tay — nhanh, rõ ràng và không cần xếp hàng chờ đợi.</p>
            <div>
                <div class="step">
                    <div class="step-num">1</div>
                    <div class="step-text">
                        <h4>Tìm và kiểm tra sách</h4>
                        <p>Tra cứu đầu sách muốn mượn, xem trạng thái sẵn có và vị trí kệ trong thư viện.</p>
                    </div>
                </div>
                <div class="step">
                    <div class="step-num">2</div>
                    <div class="step-text">
                        <h4>Gửi yêu cầu mượn</h4>
                        <p>Đăng nhập tài khoản thành viên và gửi yêu cầu mượn trực tiếp trên hệ thống.</p>
                    </div>
                </div>
                <div class="step">
                    <div class="step-num">3</div>
                    <div class="step-text">
                        <h4>Nhận sách tại quầy</h4>
                        <p>Đến thư viện, xuất trình mã xác nhận và nhận sách. Hạn trả mặc định 14 ngày.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Borrow status mockup — hiển thị sách đang mượn của user hiện tại -->
        <div class="borrow-card">
            <div class="borrow-card-header">
                <span class="borrow-card-title">Đang mượn</span>
                <?php if (is_user_logged_in()) :
                    $current_user = wp_get_current_user();
                    $borrowed = (int) get_user_meta($current_user->ID, 'borrowed_books_count', true);
                ?>
                <span class="badge-coral"><?php echo $borrowed; ?> quyển</span>
                <?php else : ?>
                <span class="badge-coral">3 quyển</span>
                <?php endif; ?>
            </div>

            <?php
            // Lấy book_request đang active của user
            $borrow_args = [
                'post_type'      => 'book_request',
                'posts_per_page' => 3,
                'post_status'    => 'publish',
                'meta_query'     => [
                    ['key' => 'status', 'value' => 'Borrowed', 'compare' => '='],
                ],
            ];
            if (is_user_logged_in()) {
                $borrow_args['meta_query'][] = [
                    'key'   => 'requested_id',
                    'value' => get_current_user_id(),
                ];
            }
            $borrows = new WP_Query($borrow_args);
            $borrow_colors = ['#cc785c', '#5db8a6', '#e8a55a'];
            $j = 0;

            if ($borrows->have_posts()) :
                while ($borrows->have_posts()) : $borrows->the_post();
                    $due_date  = get_field('due_date');
                    $book_post = get_field('book_id'); // relationship field
                    $title     = $book_post ? get_the_title($book_post) : get_the_title();
                    $is_over   = $due_date && strtotime($due_date) < time();
                    $color     = $borrow_colors[$j % count($borrow_colors)];
                    $short     = mb_substr($title, 0, 2, 'UTF-8');
                    $j++;
            ?>
            <div class="borrow-book-row">
                <div class="borrow-book-cover" style="background:<?php echo esc_attr($color); ?>;">
                    <?php echo esc_html($short); ?>
                </div>
                <div class="borrow-meta">
                    <div class="borrow-title"><?php echo esc_html($title); ?></div>
                    <div class="borrow-due <?php echo $is_over ? 'overdue' : ''; ?>">
                        <?php echo $is_over ? 'Quá hạn · ' : 'Hạn trả: '; ?>
                        <?php echo esc_html(date('d/m/Y', strtotime($due_date))); ?>
                    </div>
                </div>
                <span class="borrow-action">Gia hạn</span>
            </div>
            <?php endwhile; wp_reset_postdata();
            else : // Fallback demo ?>
            <div class="borrow-book-row">
                <div class="borrow-book-cover" style="background:#cc785c;">DM</div>
                <div class="borrow-meta">
                    <div class="borrow-title">Dế Mèn Phiêu Lưu Ký</div>
                    <div class="borrow-due">Hạn trả: 20/06/2026</div>
                </div>
                <span class="borrow-action">Gia hạn</span>
            </div>
            <div class="borrow-book-row">
                <div class="borrow-book-cover" style="background:#5db8a6;">GT</div>
                <div class="borrow-meta">
                    <div class="borrow-title">Giải Tích 1</div>
                    <div class="borrow-due">Hạn trả: 25/06/2026</div>
                </div>
                <span class="borrow-action">Gia hạn</span>
            </div>
            <div class="borrow-book-row">
                <div class="borrow-book-cover" style="background:#e8a55a;">LS</div>
                <div class="borrow-meta">
                    <div class="borrow-title">Lịch Sử Văn Minh Thế Giới</div>
                    <div class="borrow-due overdue">Quá hạn · 10/06/2026</div>
                </div>
                <span class="borrow-action">Gia hạn</span>
            </div>
            <?php endif; ?>

            <hr class="borrow-divider">
            <div class="borrow-summary">
                <div class="borrow-sum-item">
                    <div class="borrow-sum-num">3</div>
                    <div class="borrow-sum-label">Đang mượn</div>
                </div>
                <div class="borrow-sum-item">
                    <div class="borrow-sum-num">2</div>
                    <div class="borrow-sum-label">Lượt gia hạn</div>
                </div>
                <div class="borrow-sum-item">
                    <div class="borrow-sum-num">1</div>
                    <div class="borrow-sum-label">Quá hạn</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CORAL CTA -->
<div class="lib-cta">
    <div class="lib-cta-inner">
        <div>
            <h2>Sẵn sàng khám phá kho sách?</h2>
            <p>Đăng ký thành viên miễn phí và bắt đầu mượn ngay hôm nay.</p>
        </div>
        <a href="<?php echo esc_url(wp_registration_url()); ?>" class="btn-cream">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
            Đăng ký miễn phí
        </a>
    </div>
</div>
