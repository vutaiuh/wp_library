<?php
/**
 * Shortcode đăng nhập thành viên thư viện
 */

add_shortcode( 'library_login_form', 'lib_login_form_render' );
add_action( 'template_redirect', 'lib_handle_login_submit' );

function lib_handle_login_submit() {
	if ( ! is_page( 'login' ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}

	if ( ! isset( $_POST['lib_login_nonce'] ) || ! wp_verify_nonce( $_POST['lib_login_nonce'], 'lib_login_action' ) ) {
		return;
	}

	$username = sanitize_user( wp_unslash( $_POST['lib_login_username'] ?? '' ) );
	$password = $_POST['lib_login_password'] ?? '';
	$remember = ! empty( $_POST['lib_login_remember'] );

	if ( empty( $username ) || empty( $password ) ) {
		$GLOBALS['lib_login_form_state'] = array(
			'error' => 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.',
			'old'   => array(
				'lib_login_username' => $username,
				'lib_login_remember' => $remember,
			),
		);
		return;
	}

	$user = wp_signon(
		array(
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		$GLOBALS['lib_login_form_state'] = array(
			'error' => 'Tên đăng nhập hoặc mật khẩu không đúng.',
			'old'   => array(
				'lib_login_username' => $username,
				'lib_login_remember' => $remember,
			),
		);
		return;
	}

	$redirect_to = home_url( '/' );
	if ( ! empty( $_POST['redirect_to'] ) ) {
		$redirect_to = wp_validate_redirect( wp_unslash( $_POST['redirect_to'] ), $redirect_to );
	}

	wp_safe_redirect( $redirect_to );
	exit;
}

function lib_login_form_render() {
	if ( is_user_logged_in() ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$state       = $GLOBALS['lib_login_form_state'] ?? array();
	$error       = $state['error'] ?? '';
	$old         = $state['old'] ?? array();
	$redirect_to = wp_unslash( $_GET['redirect_to'] ?? '' );
	$redirect_to = wp_validate_redirect( $redirect_to, home_url( '/' ) );

	ob_start();
	?>
	<div class="lib-register-wrap">
		<form class="lib-register-form lib-login-form" method="post" novalidate>
			<div class="lib-form-header">
				<h2 class="lib-title">Đăng nhập thư viện</h2>
				<p class="lib-subtitle">Đăng nhập để mượn sách và theo dõi lịch sử mượn trả.</p>
			</div>

			<?php if ( isset( $_GET['registered'] ) ) : ?>
				<div class="lib-alert lib-alert--success">
					Đăng ký thành công. Vui lòng đăng nhập để tiếp tục.
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $error ) ) : ?>
				<div class="lib-alert lib-alert--error">
					<?php echo esc_html( $error ); ?>
				</div>
			<?php endif; ?>

			<div class="lib-field">
				<label for="lib_login_username">Tên đăng nhập</label>
				<input type="text" id="lib_login_username" name="lib_login_username" value="<?php echo esc_attr( $old['lib_login_username'] ?? '' ); ?>" required>
			</div>

			<div class="lib-field">
				<label for="lib_login_password">Mật khẩu</label>
				<input type="password" id="lib_login_password" name="lib_login_password" required>
			</div>

			<div class="lib-login-remember">
				<label>
					<input type="checkbox" name="lib_login_remember" value="1" <?php checked( ! empty( $old['lib_login_remember'] ) ); ?>>
					Ghi nhớ đăng nhập
				</label>
			</div>

			<?php wp_nonce_field( 'lib_login_action', 'lib_login_nonce' ); ?>
			<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">

			<div class="lib-form-footer">
				<button type="submit" class="lib-btn lib-btn--primary">Đăng nhập</button>
				<a href="<?php echo esc_url( home_url( '/register' ) ); ?>" class="lib-link">Chưa có tài khoản? Đăng ký</a>
			</div>
		</form>
	</div>
	<?php
	return ob_get_clean();
}
