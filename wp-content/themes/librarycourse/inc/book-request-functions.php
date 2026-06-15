<?php
/**
 * Book Request page — backend logic
 * ----------------------------------
 * Copy the contents below into your active theme's functions.php
 * (or into a small site-specific plugin). It provides:
 *
 *   1. A safety-net registration for the `book_request` CPT, in case it
 *      is not already registered elsewhere (ACF field group "Book Request"
 *      assumes this post type exists).
 *   2. Conditional enqueue of book-request.css / book-request.js only on
 *      the page using the "Đề xuất sách mới (Book Request)" template.
 *   3. AJAX handler for the "Ủng hộ" (vote) button.
 *   4. Form handler that creates a new `book_request` post from the
 *      front-end submission form.
 *
 * Adjust paths in wp_enqueue_style / wp_enqueue_script to match where you
 * place the /assets/css and /assets/js folders inside your theme.
 */

/* --------------------------------------------------------------------
 * 1. Fallback CPT registration
 * ------------------------------------------------------------------ */
add_action( 'init', 'bookreq_register_post_type' );
function bookreq_register_post_type() {
	if ( post_type_exists( 'book_request' ) ) {
		return;
	}

	register_post_type( 'book_request', array(
		'label'        => 'Đề xuất sách',
		'labels'       => array(
			'name'          => 'Đề xuất sách',
			'singular_name' => 'Đề xuất sách',
			'add_new_item'  => 'Thêm đề xuất',
			'edit_item'     => 'Sửa đề xuất',
			'search_items'  => 'Tìm đề xuất',
		),
		'public'       => true,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-book-alt',
		'supports'     => array( 'title' ),
		'has_archive'  => false,
		'rewrite'      => false,
		'show_in_rest' => false,
	) );
}

/* --------------------------------------------------------------------
 * 2. Conditional asset enqueue
 * ------------------------------------------------------------------ */
add_action( 'wp_enqueue_scripts', 'bookreq_enqueue_assets' );
function bookreq_enqueue_assets() {
	if ( ! is_page( 'book-request' ) ) {
		return;
	}

	$theme_uri = get_template_directory_uri();
	$theme_dir = get_template_directory();

	wp_enqueue_style(
		'bookreq-style',
		$theme_uri . '/assets/css/book-request.css',
		array( 'library-books-style' ),
		filemtime( $theme_dir . '/assets/css/book-request.css' )
	);

	wp_enqueue_script(
		'bookreq-script',
		$theme_uri . '/assets/js/book-request.js',
		array(),
		filemtime( $theme_dir . '/assets/js/book-request.js' ),
		true
	);

	wp_localize_script(
		'bookreq-script',
		'bookReqData',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'bookreq_vote_nonce' ),
			'loginUrl'   => wp_login_url( get_permalink() ),
			'isLoggedIn' => is_user_logged_in(),
		)
	);
}

/* --------------------------------------------------------------------
 * 3. AJAX vote handler — "Ủng hộ"
 * ------------------------------------------------------------------ */
add_action( 'wp_ajax_bookreq_vote', 'bookreq_handle_vote' );
add_action( 'wp_ajax_nopriv_bookreq_vote', 'bookreq_handle_vote_guest' );

function bookreq_handle_vote_guest() {
	wp_send_json_error( array( 'message' => 'Bạn cần đăng nhập để ủng hộ đề xuất này.' ) );
}

function bookreq_handle_vote() {
	check_ajax_referer( 'bookreq_vote_nonce', 'nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$user_id = get_current_user_id();

	if ( ! $post_id || 'book_request' !== get_post_type( $post_id ) ) {
		wp_send_json_error( array( 'message' => 'Không tìm thấy đề xuất này.' ) );
	}

	if ( ! $user_id ) {
		wp_send_json_error( array( 'message' => 'Bạn cần đăng nhập để ủng hộ đề xuất này.' ) );
	}

	$voters = get_post_meta( $post_id, '_bookreq_voters', true );
	if ( ! is_array( $voters ) ) {
		$voters = array();
	}

	if ( in_array( $user_id, $voters, true ) ) {
		wp_send_json_error( array( 'message' => 'Bạn đã ủng hộ đề xuất này rồi.' ) );
	}

	$voters[] = $user_id;
	update_post_meta( $post_id, '_bookreq_voters', $voters );

	$count = (int) get_field( 'like_count', $post_id );
	$count++;
	update_field( 'like_count', $count, $post_id );

	wp_send_json_success( array( 'count' => $count ) );
}

/* --------------------------------------------------------------------
 * 4. Front-end submission handler — "Gửi đề xuất"
 * ------------------------------------------------------------------ */
add_action( 'admin_post_bookreq_submit', 'bookreq_handle_submit' );
add_action( 'admin_post_nopriv_bookreq_submit', 'bookreq_handle_submit_nopriv' );

function bookreq_handle_submit_nopriv() {
	wp_safe_redirect( add_query_arg( 'bookreq', 'login', wp_get_referer() ) );
	exit;
}

function bookreq_handle_submit() {
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( add_query_arg( 'bookreq', 'login', wp_get_referer() ) );
		exit;
	}

	if (
		! isset( $_POST['bookreq_nonce'] ) ||
		! wp_verify_nonce( $_POST['bookreq_nonce'], 'bookreq_submit' )
	) {
		wp_die( 'Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.' );
	}

	$title  = isset( $_POST['requested_tittle'] ) ? sanitize_text_field( wp_unslash( $_POST['requested_tittle'] ) ) : '';
	$author = isset( $_POST['author'] ) ? sanitize_text_field( wp_unslash( $_POST['author'] ) ) : '';
	$reason = isset( $_POST['request_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['request_reason'] ) ) : '';

	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect = remove_query_arg( 'bookreq', $redirect );

	if ( '' === $title ) {
		wp_safe_redirect( add_query_arg( 'bookreq', 'error', $redirect ) . '#bookreq-form' );
		exit;
	}

	$post_id = wp_insert_post( array(
		'post_type'   => 'book_request',
		'post_title'  => $title,
		'post_status' => 'publish',
	) );

	if ( $post_id && ! is_wp_error( $post_id ) ) {
		update_field( 'requested_id', get_current_user_id(), $post_id );
		update_field( 'requested_tittle', $title, $post_id );
		update_field( 'author', $author, $post_id );
		update_field( 'request_reason', $reason, $post_id );
		update_field( 'like_count', 0, $post_id );
		update_field( 'request_status', 'Pending', $post_id );

		wp_safe_redirect( add_query_arg( 'bookreq', 'success', $redirect ) . '#bookreq-form' );
	} else {
		wp_safe_redirect( add_query_arg( 'bookreq', 'error', $redirect ) . '#bookreq-form' );
	}

	exit;
}