<?php
/**
 * Template for displaying 404 pages (Not Found).
 */

status_header( 404 );
nocache_headers();

get_header();
?>

<main id="primary" class="site-main">
	<div class="lib-register-wrap lib-404-wrap">
		<div class="lib-register-form lib-404-card">
			<div class="lib-form-header lib-404-header">
				<p class="lib-404-code" aria-hidden="true">404</p>
				<h1 class="lib-title">Không tìm thấy trang</h1>
				<p class="lib-subtitle">
					Trang bạn đang tìm có thể đã bị xóa, đổi tên hoặc tạm thời không khả dụng.
				</p>
			</div>

			<div class="lib-404-actions">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="lib-btn lib-btn--primary">
					Về trang chủ
				</a>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'book' ) ?: home_url( '/' ) ); ?>" class="lib-link">
					Xem danh mục sách
				</a>
			</div>
		</div>
	</div>
</main>

<?php
get_footer();
