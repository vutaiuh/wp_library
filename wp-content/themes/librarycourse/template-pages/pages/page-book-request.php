<?php
/**
 * Template Name: Đề xuất sách mới (Book Request)
 */



/* --------------------------------------------------------------------
 * Labels & badge classes for request_status
 * ------------------------------------------------------------------ */
$status_labels = array(
	'Pending'  => 'Đang chờ duyệt',
	'Approved' => 'Đã duyệt',
	'Rejected' => 'Từ chối',
);
$status_classes = array(
	'Pending'  => 'badge-pending',
	'Approved' => 'badge-approved',
	'Rejected' => 'badge-rejected',
);

/* --------------------------------------------------------------------
 * Filter (status tabs) & sort
 * ------------------------------------------------------------------ */
$allowed_status = array( 'Pending', 'Approved', 'Rejected' );
$current_status = ( isset( $_GET['status'] ) && in_array( $_GET['status'], $allowed_status, true ) )
	? sanitize_text_field( $_GET['status'] )
	: '';

$current_sort = ( isset( $_GET['sort'] ) && 'likes' === $_GET['sort'] ) ? 'likes' : 'newest';

$paged = get_query_var( 'paged' )
	? get_query_var( 'paged' )
	: ( isset( $_GET['bpage'] ) ? max( 1, intval( $_GET['bpage'] ) ) : 1 );

$query_args = array(
	'post_type'      => 'book_request',
	'post_status'    => 'publish',
	'posts_per_page' => 9,
	'paged'          => $paged,
);

if ( 'likes' === $current_sort ) {
	$query_args['orderby']  = 'meta_value_num';
	$query_args['meta_key'] = 'like_count';
	$query_args['order']    = 'DESC';
} else {
	$query_args['orderby'] = 'date';
	$query_args['order']   = 'DESC';
}

if ( $current_status ) {
	$query_args['meta_query'] = array(
		array(
			'key'   => 'request_status',
			'value' => $current_status,
		),
	);
}

$book_requests = new WP_Query( $query_args );

/* --------------------------------------------------------------------
 * Submission feedback
 * ------------------------------------------------------------------ */
$notice      = '';
$notice_type = '';

if ( isset( $_GET['bookreq'] ) ) {
	switch ( $_GET['bookreq'] ) {
		case 'success':
			$notice      = 'Cảm ơn bạn! Đề xuất sách của bạn đã được gửi tới thư viện và đang chờ duyệt.';
			$notice_type = 'success';
			break;
		case 'error':
			$notice      = 'Đã có lỗi xảy ra. Vui lòng nhập Tên sách (bắt buộc) và thử lại.';
			$notice_type = 'error';
			break;
		case 'login':
			$notice      = 'Bạn cần đăng nhập bằng tài khoản bạn đọc để gửi đề xuất sách.';
			$notice_type = 'error';
			break;
	}
}

/* --------------------------------------------------------------------
 * URL helpers for tabs / sort (preserve other query args)
 * ------------------------------------------------------------------ */
$base_url = remove_query_arg( array( 'status', 'sort', 'bpage', 'bookreq' ) );

function bookreq_tab_url( $base_url, $status, $sort ) {
	$url = $base_url;
	if ( $status ) {
		$url = add_query_arg( 'status', $status, $url );
	}
	if ( 'likes' === $sort ) {
		$url = add_query_arg( 'sort', 'likes', $url );
	}
	return esc_url( $url . '#bookreq-list' );
}
?>

<div class="bookreq-page">
	<div class="bookreq-container">

		<!-- ============================================================
		     Hero
		     ============================================================ -->
		<section class="bookreq-hero">
			<span class="bookreq-eyebrow">Thư viện số</span>
			<h1>Sách bạn cần,<br>thư viện sẽ có</h1>
			<p>
				Không tìm thấy đầu sách bạn muốn đọc? Gửi đề xuất cho thư viện và
				ủng hộ những đề xuất khác từ cộng đồng để cuốn sách sớm được bổ sung.
			</p>
			<div class="bookreq-hero-actions">
				<a href="#bookreq-form" class="btn btn-primary">Đề xuất sách mới</a>
				<a href="#bookreq-list" class="btn btn-secondary">Xem đề xuất từ cộng đồng</a>
			</div>
		</section>

		<!-- ============================================================
		     Submission form
		     ============================================================ -->
		<section class="bookreq-form-section" id="bookreq-form">

			<?php if ( $notice ) : ?>
				<div class="bookreq-notice <?php echo esc_attr( $notice_type ); ?>" style="max-width:640px; margin-left:auto; margin-right:auto;">
					<?php echo esc_html( $notice ); ?>
				</div>
			<?php endif; ?>

			<?php if ( is_user_logged_in() ) : ?>

				<div class="bookreq-card">
					<h2>Gửi đề xuất sách mới</h2>
					<p class="bookreq-card-sub">
						Cho thư viện biết bạn muốn đọc cuốn sách nào và vì sao — đề xuất
						của bạn sẽ hiển thị công khai để mọi người cùng ủng hộ.
					</p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="bookreq_submit">
						<?php wp_nonce_field( 'bookreq_submit', 'bookreq_nonce' ); ?>

						<div class="bookreq-field">
							<label for="bookreq_title">Tên sách <span class="req">*</span></label>
							<input
								type="text"
								id="bookreq_title"
								name="requested_tittle"
								class="bookreq-input"
								placeholder="Ví dụ: Atomic Habits"
								required
							>
						</div>

						<div class="bookreq-field">
							<label for="bookreq_author">Tác giả</label>
							<input
								type="text"
								id="bookreq_author"
								name="author"
								class="bookreq-input"
								placeholder="Ví dụ: James Clear"
							>
						</div>

						<div class="bookreq-field">
							<label for="bookreq_reason">Lý do đề xuất</label>
							<textarea
								id="bookreq_reason"
								name="request_reason"
								class="bookreq-textarea"
								placeholder="Vì sao thư viện nên bổ sung cuốn sách này? (môn học, chủ đề bạn quan tâm...)"
							></textarea>
						</div>

						<div class="bookreq-form-footer">
							<p>Đề xuất sẽ ở trạng thái <strong>Đang chờ duyệt</strong> cho đến khi thủ thư xem xét.</p>
							<button type="submit" class="btn btn-primary">Gửi đề xuất</button>
						</div>
					</form>
				</div>

			<?php else : ?>

				<div class="bookreq-login-required">
					<h2>Đăng nhập để gửi đề xuất</h2>
					<p>Bạn cần đăng nhập bằng tài khoản bạn đọc để đề xuất sách mới và ủng hộ các đề xuất khác.</p>
					<a class="btn btn-primary" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">Đăng nhập</a>
				</div>

			<?php endif; ?>

		</section>

		<!-- ============================================================
		     Community requests list
		     ============================================================ -->
		<section class="bookreq-list-section" id="bookreq-list">

			<div class="bookreq-list-header">
				<h2>Đề xuất từ cộng đồng</h2>

				<div class="bookreq-controls">
					<nav class="bookreq-tabs" aria-label="Lọc theo trạng thái">
						<a href="<?php echo bookreq_tab_url( $base_url, '', $current_sort ); ?>" class="<?php echo '' === $current_status ? 'active' : ''; ?>">Tất cả</a>
						<a href="<?php echo bookreq_tab_url( $base_url, 'Pending', $current_sort ); ?>" class="<?php echo 'Pending' === $current_status ? 'active' : ''; ?>">Đang chờ</a>
						<a href="<?php echo bookreq_tab_url( $base_url, 'Approved', $current_sort ); ?>" class="<?php echo 'Approved' === $current_status ? 'active' : ''; ?>">Đã duyệt</a>
						<a href="<?php echo bookreq_tab_url( $base_url, 'Rejected', $current_sort ); ?>" class="<?php echo 'Rejected' === $current_status ? 'active' : ''; ?>">Từ chối</a>
					</nav>

					<form method="get" action="">
						<?php if ( $current_status ) : ?>
							<input type="hidden" name="status" value="<?php echo esc_attr( $current_status ); ?>">
						<?php endif; ?>
						<select name="sort" class="bookreq-sort" onchange="this.form.submit()">
							<option value="newest" <?php selected( $current_sort, 'newest' ); ?>>Mới nhất</option>
							<option value="likes" <?php selected( $current_sort, 'likes' ); ?>>Được ủng hộ nhiều nhất</option>
						</select>
					</form>
				</div>
			</div>

			<?php if ( $book_requests->have_posts() ) : ?>

				<div class="bookreq-grid">
					<?php while ( $book_requests->have_posts() ) : $book_requests->the_post();

						$post_id    = get_the_ID();
						$title      = get_field( 'requested_tittle' );
						$title      = $title ? $title : get_the_title();
						$author     = get_field( 'author' );
						$reason     = get_field( 'request_reason' );
						$like_count = (int) get_field( 'like_count' );
						$status     = get_field( 'request_status' );
						$status     = $status ? $status : 'Pending';
						$requester  = get_field( 'requested_id' );

						$voters    = get_post_meta( $post_id, '_bookreq_voters', true );
						$voters    = is_array( $voters ) ? $voters : array();
						$has_voted = is_user_logged_in() && in_array( get_current_user_id(), $voters, true );

						$status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : $status;
						$status_class = isset( $status_classes[ $status ] ) ? $status_classes[ $status ] : 'badge-pending';
						?>

						<article class="bookreq-item">
							<div class="bookreq-item-header">
								<h3><?php echo esc_html( $title ); ?></h3>
								<span class="badge <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
							</div>

							<?php if ( $author ) : ?>
								<p class="bookreq-author">Tác giả: <?php echo esc_html( $author ); ?></p>
							<?php endif; ?>

							<?php if ( $reason ) : ?>
								<p class="bookreq-reason"><?php echo esc_html( wp_trim_words( $reason, 28 ) ); ?></p>
							<?php else : ?>
								<p class="bookreq-reason"></p>
							<?php endif; ?>

							<div class="bookreq-item-footer">
								<div class="bookreq-requester">
									<?php if ( is_array( $requester ) && ! empty( $requester['ID'] ) ) : ?>
										<?php echo get_avatar( $requester['ID'], 24 ); ?>
										<span>Đề xuất bởi <?php echo esc_html( $requester['display_name'] ); ?></span>
									<?php else : ?>
										<span>Đề xuất từ thư viện</span>
									<?php endif; ?>
								</div>

								<button
									type="button"
									class="bookreq-like<?php echo $has_voted ? ' liked' : ''; ?>"
									data-post-id="<?php echo esc_attr( $post_id ); ?>"
									<?php echo ( ! is_user_logged_in() || $has_voted ) ? 'disabled' : ''; ?>
									title="<?php echo $has_voted ? esc_attr__( 'Bạn đã ủng hộ đề xuất này' ) : esc_attr__( 'Ủng hộ đề xuất này' ); ?>"
								>
									<svg viewBox="0 0 24 24" aria-hidden="true">
										<path d="M12 21s-7-4.35-9.5-8.5C.5 9 2 5 6 5c2.2 0 3.7 1.2 6 3.5C14.3 6.2 15.8 5 18 5c4 0 5.5 4 3.5 7.5C19 16.65 12 21 12 21z"/>
									</svg>
									<span class="like-count"><?php echo esc_html( $like_count ); ?></span>
								</button>
							</div>
						</article>

					<?php endwhile; ?>
				</div>

				<?php
				$total_pages = $book_requests->max_num_pages;
				if ( $total_pages > 1 ) :
					?>
					<nav class="bookreq-pagination" aria-label="Phân trang đề xuất">
						<?php
						echo paginate_links( array(
							'base'      => add_query_arg( 'bpage', '%#%' ) . '#bookreq-list',
							'format'    => '',
							'current'   => $paged,
							'total'     => $total_pages,
							'prev_text' => '‹',
							'next_text' => '›',
							'type'      => 'plain',
						) );
						?>
					</nav>
				<?php endif; ?>

			<?php else : ?>

				<div class="bookreq-empty">
					<p>
						<?php if ( $current_status ) : ?>
							Chưa có đề xuất nào ở trạng thái “<?php echo esc_html( $status_labels[ $current_status ] ?? $current_status ); ?>”.
						<?php else : ?>
							Chưa có đề xuất nào. Hãy là người đầu tiên đề xuất một cuốn sách!
						<?php endif; ?>
					</p>
				</div>

			<?php endif; ?>
			<?php wp_reset_postdata(); ?>

		</section>

	</div>
</div>
