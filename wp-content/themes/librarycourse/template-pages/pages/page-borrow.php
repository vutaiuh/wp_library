<?php
/**
 * Page template for /book/{slug}/borrow/
 *
 * Cần: user đã đăng nhập + sách hợp lệ + sách còn available
 */

// ── 1. Guard: phải đăng nhập ────────────────────────────────────────────────
function library_get_borrow_book() {
    $book_slug = get_query_var('book_slug');

    if (!$book_slug && isset($_GET['book_slug'])) {
        $book_slug = sanitize_title(wp_unslash($_GET['book_slug']));
    }

    if (!$book_slug) {
        return null;
    }

    $books = get_posts([
        'post_type'      => 'book',
        'name'           => $book_slug,
        'posts_per_page' => 1,
        'post_status'    => 'publish',
    ]);

    return !empty($books) ? $books[0] : null;
}
$book = library_get_borrow_book();
$return_url = $book ? library_get_borrow_url( $book ) : get_permalink();
if ( ! is_user_logged_in() ) {
    wp_redirect( wp_login_url( $return_url ) );
    exit;
}

// ── 2. Lấy thông tin sách ───────────────────────────────────────────────────
$book_id = $book ? $book->ID : 0;

if ( ! $book || $book->post_type !== 'book' ) {
    wp_redirect( get_post_type_archive_link( 'book' ) );
    exit;
}

$isbn             = get_field( 'isbn',             $book_id );
$author           = get_field( 'author',           $book_id );
$publisher        = get_field( 'publisher',        $book_id );
$publish_year     = get_field( 'publish_year',     $book_id );
$cover_image      = get_field( 'cover_image',      $book_id );
$total_copies     = get_field( 'total_copies',     $book_id );
$available_copies = get_field( 'available_copies', $book_id );
$book_status      = get_field( 'book_status',      $book_id );
$location         = get_field( 'location',         $book_id );

$is_available = ( $book_status === 'Active' && intval( $available_copies ) > 0 );

if ( ! $is_available ) {
    wp_redirect( get_permalink( $book_id ) );
    exit;
}

// ── 3. Lấy thông tin người dùng ─────────────────────────────────────────────
$current_user    = wp_get_current_user();
$user_id         = $current_user->ID;
$member_phone    = get_field( 'phone',                'user_' . $user_id );
$member_course   = get_field( 'course',               'user_' . $user_id );
$member_year     = get_field( 'year_of_study',        'user_' . $user_id );
$borrowed_count  = intval( get_field( 'borrowed_books_count', 'user_' . $user_id ) );

$borrow_limit = absint(get_field('max_borrow_limit', 'option')) ?: 3;
$slots_left   = max( 0, $borrow_limit - $borrowed_count );

$d = absint(get_field('borrow_days', 'option')) ?: 5;
$fine_per_day = absint(get_field('fine_per_day', 'option')) ?: 1000;

// ── 4. Xử lý POST ───────────────────────────────────────────────────────────
$success      = false;
$errors       = [];
$transaction_id = null;

if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['borrow_nonce'] ) ) {

    if ( ! wp_verify_nonce( $_POST['borrow_nonce'], 'borrow_book_' . $book_id ) ) {
        $errors[] = 'Yêu cầu không hợp lệ. Vui lòng thử lại.';
    }

    if ( $slots_left <= 0 ) {
        $errors[] = 'Bạn đã đạt giới hạn ' . $borrow_limit . ' cuốn sách mượn đồng thời.';
    }

    $issue_date = sanitize_text_field( $_POST['issue_date'] ?? '' );
    $duration   = intval( $_POST['duration'] ?? 5 );
    $note       = sanitize_textarea_field( $_POST['note'] ?? '' );
    $agreed     = isset( $_POST['agree_terms'] );

    if ( ! $issue_date || ! strtotime( $issue_date ) ) {
        $errors[] = 'Vui lòng chọn ngày nhận sách hợp lệ.';
    }
    if ( ! in_array( $duration, [$d] ) ) {
        $errors[] = 'Thời hạn mượn không hợp lệ.';
    }
    if ( ! $agreed ) {
        $errors[] = 'Bạn cần đồng ý với điều khoản mượn sách.';
    }

    if ( empty( $errors ) ) {
        $tz    = wp_timezone();
        $issue = DateTimeImmutable::createFromFormat( 'Y-m-d', $issue_date, $tz );

        if ( ! $issue ) {
            $errors[] = 'Vui lòng chọn ngày nhận sách hợp lệ.';
        } else {
            $issue     = $issue->setTime( 0, 0, 0 );
            $due       = $issue->modify( '+' . $duration . ' days' );
            $issue_ymd = $issue->format( 'Ymd' );
            $due_ymd   = $due->format( 'Ymd' );

            // Tạo borrow_transaction post
            $transaction_id = wp_insert_post( [
                'post_type'   => 'borrow_transaction',
                'post_status' => 'publish',
                'post_title'  => sprintf( 'Mượn: %s – %s', $book->post_title, $current_user->display_name ),
            ] );

            if ( $transaction_id && ! is_wp_error( $transaction_id ) ) {
                $GLOBALS['library_borrow_due_ymd'] = $due_ymd;

                // ACF date fields lưu raw Ymd (vd: 20260615)
                update_field( 'member_id',   $user_id,         $transaction_id );
                update_field( 'book_id',     $book_id,         $transaction_id );
                update_field( 'issue_date',  $issue_ymd,       $transaction_id );
                update_field( 'due_date',    $due_ymd,         $transaction_id );
                update_field( 'return_date', '',               $transaction_id );
                update_field( 'status',      'Issued',         $transaction_id );

                unset( $GLOBALS['library_borrow_due_ymd'] );

                if ( $note ) {
                    update_post_meta( $transaction_id, 'borrow_note', $note );
                }

                // Giảm available_copies trên sách
                update_field( 'available_copies', intval( $available_copies ) - 1, $book_id );

                // Tăng borrowed_books_count trên user
                update_field( 'borrowed_books_count', $borrowed_count + 1, 'user_' . $user_id );

                $success = true;
            } else {
                $errors[] = 'Có lỗi xảy ra khi tạo giao dịch. Vui lòng thử lại.';
            }
        }
    }
}
get_header();
?>


<div class="borrow-page">
    <div class="borrow-inner">

        <!-- Breadcrumb -->
        <nav class="borrow-breadcrumb">
            <a href="<?php echo esc_url( home_url('/') ); ?>">Trang chủ</a>
            <span class="borrow-breadcrumb-sep">›</span>
            <a href="<?php echo esc_url( get_post_type_archive_link('book') ); ?>">Sách</a>
            <span class="borrow-breadcrumb-sep">›</span>
            <a href="<?php echo esc_url( get_permalink( $book_id ) ); ?>"><?php echo esc_html( $book->post_title ); ?></a>
            <span class="borrow-breadcrumb-sep">›</span>
            <span>Đăng ký mượn</span>
        </nav>

        <?php if ( $success ) : ?>

        <!-- ── SUCCESS STATE ── -->
        <?php
            $issue_stored = get_field('issue_date', $transaction_id);
            $due_stored   = get_field('due_date',   $transaction_id);
        ?>
        <div class="borrow-header">
            <div class="borrow-eyebrow">Đăng ký mượn sách</div>
            <h1 class="borrow-title">Yêu cầu đã gửi thành công</h1>
        </div>

        <div class="borrow-success">
            <div class="borrow-success-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M20 6L9 17l-5-5" stroke="#5db872" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="borrow-success-title">Yêu cầu đã được gửi</div>
            <p class="borrow-success-sub">Thủ thư sẽ xác nhận và chuẩn bị sách cho bạn. Vui lòng đến nhận đúng ngày đã chọn trong giờ mở cửa.</p>

            <dl class="borrow-success-detail">
                <div>
                    <dt>Sách mượn</dt>
                    <dd><?php echo esc_html( $book->post_title ); ?></dd>
                </div>
                <div>
                    <dt>Người mượn</dt>
                    <dd><?php echo esc_html( $current_user->display_name ); ?></dd>
                </div>
                <div>
                    <dt>Ngày nhận</dt>
                    <dd><?php echo esc_html( $issue_stored ); ?></dd>
                </div>
                <div>
                    <dt>Hạn trả</dt>
                    <dd><?php echo esc_html( $due_stored ); ?></dd>
                </div>
                <div>
                    <dt>Mã giao dịch</dt>
                    <dd>#<?php echo $transaction_id; ?></dd>
                </div>
                <div>
                    <dt>Trạng thái</dt>
                    <dd class="status-ok">Đang chờ xác nhận</dd>
                </div>
            </dl>

            <a href="<?php echo esc_url( get_post_type_archive_link('book') ); ?>" class="btn-borrow-on-dark">
                Quay về danh sách sách
            </a>
        </div>

        <?php else : ?>

        <!-- ── FORM STATE ── -->
        <div class="borrow-header">
            <div class="borrow-eyebrow">Đăng ký mượn sách</div>
            <h1 class="borrow-title">Xác nhận thông tin mượn</h1>
            <p class="borrow-subtitle">Kiểm tra lại thông tin trước khi gửi yêu cầu. Thủ thư sẽ xử lý trong vòng 24 giờ.</p>
        </div>

        <!-- Book summary -->
        <div class="borrow-book-card">
            <div class="borrow-book-cover">
                <?php if ( $cover_image ) : ?>
                    <img src="<?php echo esc_url( $cover_image['sizes']['medium'] ?? $cover_image['url'] ); ?>"
                        alt="<?php echo esc_attr( $cover_image['alt'] ?: $book->post_title ); ?>">
                <?php else : ?>
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
                        <path d="M4 4h16v16H4z" stroke="#cc785c" stroke-width="1.2" fill="none"/>
                        <path d="M8 4v16M4 8h4" stroke="#cc785c" stroke-width="1.2"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div class="borrow-book-info">
                <span class="borrow-status-badge available">Còn sách</span>
                <div class="borrow-book-title"><?php echo esc_html( $book->post_title ); ?></div>
                <?php if ( $author ) : ?>
                    <div class="borrow-book-author"><?php echo esc_html( $author ); ?></div>
                <?php endif; ?>
                <div class="borrow-book-meta">
                    <?php if ( $publisher || $publish_year ) : ?>
                        <span>
                            <svg width="13" height="13" viewBox="0 0 16 16" fill="none"><rect x="2" y="2" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.3"/><path d="M5 5h6M5 8h4" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                            <?php echo esc_html( implode(' · ', array_filter([$publisher, $publish_year]) ) ); ?>
                        </span>
                    <?php endif; ?>
                    <?php if ( $location ) : ?>
                        <span>
                            <svg width="13" height="13" viewBox="0 0 16 16" fill="none"><path d="M8 14s-5-3.5-5-7a5 5 0 1 1 10 0c0 3.5-5 7-5 7z" stroke="currentColor" stroke-width="1.3"/><circle cx="8" cy="7" r="1.5" stroke="currentColor" stroke-width="1.3"/></svg>
                            <?php echo esc_html( $location ); ?>
                        </span>
                    <?php endif; ?>
                    <span><?php echo intval($available_copies); ?> / <?php echo intval($total_copies); ?> bản còn trống</span>
                </div>
            </div>
        </div>

        <!-- Slot notice -->
        <div class="borrow-notice">
            Mỗi thành viên được mượn tối đa <strong><?php echo $borrow_limit; ?> cuốn</strong> cùng lúc.
            Bạn đang mượn <strong><?php echo $borrowed_count; ?> cuốn</strong> — còn
            <strong><?php echo $slots_left; ?> suất</strong>.
        </div>

        <!-- Errors -->
        <?php if ( ! empty( $errors ) ) : ?>
        <div class="borrow-errors">
            <p>Vui lòng kiểm tra lại:</p>
            <ul>
                <?php foreach ( $errors as $e ) : ?>
                    <li><?php echo esc_html( $e ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="post" id="borrowForm">
            <?php wp_nonce_field( 'borrow_book_' . $book_id, 'borrow_nonce' ); ?>

            <!-- Thông tin bạn đọc (readonly) -->
            <div class="borrow-section-label">Thông tin bạn đọc</div>

            <div class="borrow-form-row">
                <div class="borrow-form-group">
                    <label class="borrow-label">Họ và tên</label>
                    <input type="text" class="borrow-input" value="<?php echo esc_attr( $current_user->display_name ); ?>" readonly>
                </div>
                <div class="borrow-form-group">
                    <label class="borrow-label">Email</label>
                    <input type="text" class="borrow-input" value="<?php echo esc_attr( $current_user->user_email ); ?>" readonly>
                </div>
            </div>

            <div class="borrow-form-row">
                <?php if ( $member_course ) : ?>
                <div class="borrow-form-group">
                    <label class="borrow-label">Khóa học</label>
                    <input type="text" class="borrow-input" value="<?php echo esc_attr( $member_course ); ?>" readonly>
                </div>
                <?php endif; ?>
                <?php if ( $member_year ) : ?>
                <div class="borrow-form-group">
                    <label class="borrow-label">Năm học</label>
                    <?php
                    $year_labels = ['1'=>'Năm 1','2'=>'Năm 2','3'=>'Năm 3','4'=>'Năm 4'];
                    $year_display = $year_labels[ $member_year ] ?? $member_year;
                    ?>
                    <input type="text" class="borrow-input" value="<?php echo esc_attr( $year_display ); ?>" readonly>
                </div>
                <?php endif; ?>
            </div>

            <!-- Thời hạn mượn -->
            <div class="borrow-section-label" style="margin-top:32px">Thời hạn mượn</div>

            <div class="borrow-form-group">
                <label class="borrow-label" for="issue_date">Ngày nhận sách</label>
                <input type="date"
                    id="issue_date"
                    name="issue_date"
                    class="borrow-input"
                    style="max-width:220px"
                    value="<?php echo esc_attr( $_POST['issue_date'] ?? date('Y-m-d') ); ?>"
                    min="<?php echo date('Y-m-d'); ?>"
                    required>
                <p class="borrow-hint">Đến thư viện nhận sách trong giờ mở cửa: 8:00 – 17:00.</p>
            </div>

            <div class="borrow-form-group">
                <label class="borrow-label">Thời hạn mượn</label>
                <div class="borrow-duration-group">
                    <?php
                    $durations    = [$d => $d.' ngày'];
                    $sel_duration = intval( $_POST['duration'] ?? $d );
                    foreach ( $durations as $days => $label ) : ?>
                    <div class="borrow-duration-opt">
                        <input type="radio"
                            name="duration"
                            id="dur_<?php echo $days; ?>"
                            value="<?php echo $days; ?>"
                            <?php checked( $sel_duration, $days ); ?>>
                        <label for="dur_<?php echo $days; ?>"><?php echo $label; ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="borrow-form-group">
                <label class="borrow-label">Ngày trả dự kiến</label>
                <input type="text" id="due_display" class="borrow-input" style="max-width:220px" readonly placeholder="—">
            </div>

            <div class="borrow-form-group">
                <label class="borrow-label" for="note">Ghi chú <span>(không bắt buộc)</span></label>
                <textarea id="note" name="note" class="borrow-textarea"
                        placeholder="Yêu cầu đặc biệt hoặc thông tin thêm..."><?php echo esc_textarea( $_POST['note'] ?? '' ); ?></textarea>
            </div>

            <!-- Điều khoản -->
            <div class="borrow-section-label" style="margin-top:32px">Điều khoản mượn sách</div>
            <div class="borrow-terms-box">
                <h4>Nội quy mượn sách thư viện</h4>
                <ul>
                <li>
                        Sách mượn phải được trả đúng hạn.
                        Trả trễ sẽ bị tính phí
                        <?= number_format($fine_per_day, 0, ',', '.') ?> đ / ngày / cuốn.
                    </li>
                    <li>Không được viết, gạch chân, hay làm hỏng sách dưới bất kỳ hình thức nào.</li>
                    <li>Nếu làm mất hoặc hỏng sách, thành viên phải đền bù theo giá trị thực tế.</li>
                    <li>Sách chỉ được dùng cho mục đích học tập và nghiên cứu cá nhân.</li>
                    <li>Thư viện có quyền thu hồi quyền mượn nếu vi phạm nội quy.</li>
                </ul>
            </div>
            <div class="borrow-checkbox-row">
                <input type="checkbox" id="agree_terms" name="agree_terms" value="1"
                    <?php checked( isset($_POST['agree_terms']) ); ?>>
                <label for="agree_terms">
                    Tôi đã đọc và đồng ý với <a href="#">điều khoản mượn sách</a> của thư viện.
                </label>
            </div>

            <div class="borrow-actions">
                <button type="submit" class="btn-borrow-primary" id="submitBtn">
                    <svg width="15" height="15" viewBox="0 0 16 16" fill="none">
                        <path d="M3 8h10M9 5l4 3-4 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Gửi yêu cầu mượn
                </button>
                <a href="<?php echo esc_url( get_permalink( $book_id ) ); ?>" class="btn-borrow-secondary">
                    Huỷ
                </a>
            </div>
        </form>

        <?php endif; ?>

    </div><!-- /.borrow-inner -->
</div><!-- /.borrow-page -->

<script>
(function () {
    function calcDue() {
        var issue    = document.getElementById('issue_date');
        var display  = document.getElementById('due_display');
        var selected = document.querySelector('input[name="duration"]:checked');
        if (!issue || !issue.value || !selected) { display.value = ''; return; }

        var d = new Date(issue.value);
        d.setDate(d.getDate() + parseInt(selected.value, 10));

        var dd = String(d.getDate()).padStart(2,'0');
        var mm = String(d.getMonth()+1).padStart(2,'0');
        display.value = mm + '/' + dd + '/' + d.getFullYear();
    }

    document.getElementById('issue_date').addEventListener('change', calcDue);
    document.querySelectorAll('input[name="duration"]').forEach(function (r) {
        r.addEventListener('change', calcDue);
    });

    calcDue();
}());
</script>
<?php get_footer(); ?>