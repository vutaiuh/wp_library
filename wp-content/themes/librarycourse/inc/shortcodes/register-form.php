<?php
/**
 * Shortcode đăng ký thành viên thư viện (library_member)
 */

add_shortcode( 'library_register_form', 'lib_register_form_render' );

add_action( 'template_redirect', 'lib_handle_register_submit' );

function lib_handle_register_submit() {
	if ( ! is_page( 'register' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}

	if ( ! isset( $_POST['lib_register_nonce'] ) || ! wp_verify_nonce( $_POST['lib_register_nonce'], 'lib_register_action' ) ) {
		return;
	}

	$username      = sanitize_user( wp_unslash( $_POST['lib_username'] ?? '' ) );
	$email         = sanitize_email( wp_unslash( $_POST['lib_email'] ?? '' ) );
	$password      = $_POST['lib_password'] ?? '';
	$password2     = $_POST['lib_password_confirm'] ?? '';
	$full_name     = sanitize_text_field( wp_unslash( $_POST['lib_full_name'] ?? '' ) );
	$phone         = sanitize_text_field( wp_unslash( $_POST['lib_phone'] ?? '' ) );
	$course        = sanitize_text_field( wp_unslash( $_POST['lib_course'] ?? '' ) );
	$year_of_study = sanitize_text_field( wp_unslash( $_POST['lib_year_of_study'] ?? '' ) );
	$errors        = array();

	if ( empty( $username ) ) {
		$errors[] = 'Vui lòng nhập tên đăng nhập.';
	} elseif ( username_exists( $username ) ) {
		$errors[] = 'Tên đăng nhập đã tồn tại.';
	}

	if ( empty( $email ) || ! is_email( $email ) ) {
		$errors[] = 'Email không hợp lệ.';
	} elseif ( email_exists( $email ) ) {
		$errors[] = 'Email đã được sử dụng.';
	}

	if ( empty( $password ) || strlen( $password ) < 6 ) {
		$errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
	} elseif ( $password !== $password2 ) {
		$errors[] = 'Mật khẩu xác nhận không khớp.';
	}

	if ( empty( $full_name ) ) {
		$errors[] = 'Vui lòng nhập họ và tên.';
	}

	if ( empty( $phone ) ) {
		$errors[] = 'Vui lòng nhập số điện thoại.';
	}

	if ( ! empty( $errors ) ) {
		$GLOBALS['lib_register_form_state'] = array(
			'errors' => $errors,
			'old'    => array(
				'lib_username'      => $username,
				'lib_email'         => $email,
				'lib_full_name'     => $full_name,
				'lib_phone'         => $phone,
				'lib_course'        => $course,
				'lib_year_of_study' => $year_of_study,
			),
		);
		return;
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $username,
		'user_email'   => $email,
		'user_pass'    => $password,
		'display_name' => $full_name,
		'first_name'   => $full_name,
		'role'         => 'library_member',
	) );

	if ( is_wp_error( $user_id ) ) {
		$GLOBALS['lib_register_form_state'] = array(
			'errors' => array( $user_id->get_error_message() ),
			'old'    => array(
				'lib_username'      => $username,
				'lib_email'         => $email,
				'lib_full_name'     => $full_name,
				'lib_phone'         => $phone,
				'lib_course'        => $course,
				'lib_year_of_study' => $year_of_study,
			),
		);
		return;
	}

	update_field( 'phone', $phone, 'user_' . $user_id );
	update_field( 'course', $course, 'user_' . $user_id );
	update_field( 'year_of_study', $year_of_study, 'user_' . $user_id );
	update_field( 'borrowed_books_count', 0, 'user_' . $user_id );

	if ( ! empty( $_FILES['lib_profile_picture']['name'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( 'lib_profile_picture', 0 );
		if ( ! is_wp_error( $attachment_id ) ) {
			update_field( 'profile_picture', $attachment_id, 'user_' . $user_id );
		}
	}

	wp_safe_redirect( home_url( '/login/?registered=1' ) );
	exit;
}

function lib_register_form_render() {

	if ( is_user_logged_in() ) {
		wp_safe_redirect( home_url('/') );
        exit;
	}

	$state  = $GLOBALS['lib_register_form_state'] ?? array();
	$errors = $state['errors'] ?? array();
	$old    = $state['old'] ?? array();

	ob_start();
	?>

	<div class="lib-register-wrap">
        <?php if ( ! empty( $errors ) ) : ?>
            <div class="lib-alert lib-alert--error">
                <ul>
                    <?php foreach ( $errors as $err ) : ?>
                        <li><?php echo esc_html( $err ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="lib-register-form" method="post" enctype="multipart/form-data" novalidate>

            <div class="lib-form-header">
                <h2 class="lib-title">Đăng ký thành viên thư viện</h2>
                <p class="lib-subtitle">Tạo tài khoản để mượn sách và theo dõi tình trạng sách của bạn.</p>
            </div>

            <div class="lib-grid">

                <div class="lib-field">
                    <label for="lib_username">Tên đăng nhập <span class="lib-required">*</span></label>
                    <input type="text" id="lib_username" name="lib_username" value="<?php echo esc_attr( $old['lib_username'] ?? '' ); ?>" required>
                </div>

                <div class="lib-field">
                    <label for="lib_email">Email <span class="lib-required">*</span></label>
                    <input type="email" id="lib_email" name="lib_email" value="<?php echo esc_attr( $old['lib_email'] ?? '' ); ?>" required>
                </div>

                <div class="lib-field">
                    <label for="lib_password">Mật khẩu <span class="lib-required">*</span></label>
                    <input type="password" id="lib_password" name="lib_password" required>
                </div>

                <div class="lib-field">
                    <label for="lib_password_confirm">Xác nhận mật khẩu <span class="lib-required">*</span></label>
                    <input type="password" id="lib_password_confirm" name="lib_password_confirm" required>
                </div>

                <div class="lib-field lib-field--full">
                    <label for="lib_full_name">Họ và tên <span class="lib-required">*</span></label>
                    <input type="text" id="lib_full_name" name="lib_full_name" value="<?php echo esc_attr( $old['lib_full_name'] ?? '' ); ?>" required>
                </div>

                <div class="lib-field">
                    <label for="lib_phone">Số điện thoại <span class="lib-required">*</span></label>
                    <input type="tel" id="lib_phone" name="lib_phone" value="<?php echo esc_attr( $old['lib_phone'] ?? '' ); ?>" required>
                </div>

                <div class="lib-field">
                    <label for="lib_course">Khóa học</label>
                    <input type="text" id="lib_course" name="lib_course" value="<?php echo esc_attr( $old['lib_course'] ?? '' ); ?>" placeholder="VD: CNTT2024">
                </div>

                <div class="lib-field">
                    <label for="lib_year_of_study">Năm học</label>
                    <select id="lib_year_of_study" name="lib_year_of_study">
                        <option value="">— Chọn năm học —</option>
                        <option value="1" <?php selected( $old['lib_year_of_study'] ?? '', '1' ); ?>>Năm 1</option>
                        <option value="2" <?php selected( $old['lib_year_of_study'] ?? '', '2' ); ?>>Năm 2</option>
                        <option value="3" <?php selected( $old['lib_year_of_study'] ?? '', '3' ); ?>>Năm 3</option>
                        <option value="4" <?php selected( $old['lib_year_of_study'] ?? '', '4' ); ?>>Năm 4</option>
                    </select>
                </div>

                <div class="lib-field">
                    <label for="lib_profile_picture">Ảnh đại diện</label>
                    <input type="file" id="lib_profile_picture" name="lib_profile_picture" accept="image/*">
                </div>

            </div>

            <?php wp_nonce_field( 'lib_register_action', 'lib_register_nonce' ); ?>

            <div class="lib-form-footer">
                <button type="submit" class="lib-btn lib-btn--primary">Đăng ký</button>
                <a href="<?php echo esc_url( home_url( '/login' ) ); ?>" class="lib-link">Đã có tài khoản? Đăng nhập</a>
            </div>

        </form>

	</div>

	<?php
	return ob_get_clean();
}