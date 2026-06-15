<?php
/**
 * Plugin Name: Library Cron Overdue
 */
/**
 * Library – Overdue Checker Cron Job
 *
 * Chạy mỗi ngày một lần:
 *  1. Tìm tất cả borrow_transaction có status = "Issued" và due_date < hôm nay
 *  2. Đổi status → "Overdue"
 *  3. Gửi email cảnh báo tới member
 *
 */

if (!defined('ABSPATH')) exit;

// ─────────────────────────────────────────────
// 1. SCHEDULE KHI PLUGIN ĐƯỢC KÍCH HOẠT
// ─────────────────────────────────────────────
register_activation_hook(__FILE__, function () {
    if (!function_exists('as_schedule_recurring_action')) {
        return;
    }
    // Xóa hết trước, rồi mới schedule 1 cái mới
    as_unschedule_all_actions('library_check_overdue_action');

    if (!as_next_scheduled_action('library_check_overdue_action')) {
        as_schedule_recurring_action(
            time(),
            300, // 5 phút
            'library_check_overdue_action'
        );
    }
});

// ─────────────────────────────────────────────
// 2. XÓA SCHEDULE KHI PLUGIN BỊ TẮT
// ─────────────────────────────────────────────
register_deactivation_hook(__FILE__, function () {
    as_unschedule_all_actions('library_check_overdue_action');
});
// ─────────────────────────────────────────────
// 3. HOOK XỬ LÝ JOB
// ─────────────────────────────────────────────
add_action('library_check_overdue_action', 'library_process_overdue_transactions');

// ─────────────────────────────────────────────
// 4. Hàm xử lý chính
// ─────────────────────────────────────────────
function library_process_overdue_transactions()
{
    $tz  = wp_timezone();
    $now = new DateTimeImmutable('today midnight', $tz); // 00:00:00 hôm nay

    // Lấy tất cả transaction đang ở trạng thái "Issued"
    // (chưa trả và chưa bị đánh dấu overdue)
    $query = new WP_Query([
        'post_type'      => 'borrow_transaction',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'meta_query'     => [
            // Lọc status = Issued
            [
                'key'     => 'status',
                'value'   => 'Issued',
                'compare' => '=',
            ],
            // Lọc due_date < hôm nay (ACF lưu Ymd, so sánh string được vì cùng format)
            [
                'key'     => 'due_date',
                'value'   => $now->format('Ymd'),
                'compare' => '<',
                'type'    => 'NUMERIC',
            ],
        ],
    ]);

    error_log('WP Timezone: ' . wp_timezone_string());
    error_log('Current WP Time: ' . current_time('mysql'));
    error_log('PHP Time: ' . date('Y-m-d H:i:s'));
    if (empty($query->posts)) {
        error_log('[CRON] Today = ' . $now->format('Ymd'));
        error_log('Không tìm thấy borrow_transaction quá hạn');
        return;
    }

    $library_name = get_field('ten_thu_vien', 'option') ?: get_bloginfo('name');
    $fine_per_day = (float) get_field('fine_per_day', 'option');

    foreach ($query->posts as $post_id) {

        // ── 4a. Cập nhật status → Overdue ──────────────────
        update_field('status', 'Overdue', $post_id);

        // ── 4b. Lấy thông tin cần thiết để gửi mail ────────
        $member_data = get_field('member_id', $post_id);   // ACF user field → array
        $book_post   = get_field('book_id', $post_id);     // ACF post_object → WP_Post
        $due_date_raw   = get_post_meta($post_id, 'due_date', true);   // Ymd
        $issue_date_raw = get_post_meta($post_id, 'issue_date', true); // Ymd

        // Lấy user object
        $user = null;
        if (!empty($member_data['ID'])) {
            $user = get_userdata($member_data['ID']);
        } elseif (is_numeric($member_data)) {
            $user = get_userdata((int) $member_data);
        }

        if (!$user || empty($user->user_email)) {
            continue; // Không có email thì bỏ qua
        }

        $due_date_obj = DateTimeImmutable::createFromFormat('Ymd', $due_date_raw, $tz);
        if (!$due_date_obj) {
            continue;
        }

        $now = new DateTimeImmutable('now', $tz);

        // 👉 CHỈ LẤY NGÀY (reset time về 00:00:00)
        $due = $due_date_obj->setTime(0, 0, 0);
        $today = $now->setTime(0, 0, 0);

        // 👉 tính số ngày trễ
        $days_late = 0;

        if ($today > $due) {
            $days_late = $due->diff($today)->days;
        }
        // Tính phạt dự kiến
        $estimated_fine = $days_late * $fine_per_day;

        // Tên sách
        $book_title = $book_post instanceof WP_Post
            ? $book_post->post_title
            : __('(Không xác định)', 'library');

        // Mã phiếu mượn
        $transaction_code = get_the_title($post_id); // BT-000XXX
        error_log('===== SEND OVERDUE EMAIL =====');
        error_log('user: ' . print_r($user, true));
        error_log('transaction_code: ' . $transaction_code);
        error_log('book_title: ' . $book_title);
        error_log('due_date: ' . $due_date_obj->format('d/m/Y'));
        error_log('days_late: ' . $days_late);
        error_log('estimated_fine: ' . $estimated_fine);
        error_log('fine_per_day: ' . $fine_per_day);
        error_log('library_name: ' . $library_name);
        // ── 4c. Soạn & gửi email ───────────────────────────
        $sent = library_send_overdue_email(
            $user,
            $transaction_code,
            $book_title,
            $due_date_obj->format('d/m/Y'),
            $days_late,
            $estimated_fine,
            $fine_per_day,
            $library_name
        );
        error_log('MAIL RESULT: ' . ($sent ? 'SUCCESS' : 'FAILED'));

        // ── 4d. (Tuỳ chọn) Ghi log ─────────────────────────
        library_overdue_log(
            $post_id,
            $user->ID,
            $days_late,
            $estimated_fine,
            $sent
        );
    }
}

// ─────────────────────────────────────────────
// 5. Hàm gửi email
// ─────────────────────────────────────────────
function library_send_overdue_email(
    WP_User $user,
    string $transaction_code,
    string $book_title,
    string $due_date_formatted,
    int    $days_late,
    float  $estimated_fine,
    float  $fine_per_day,
    string $library_name
): bool {

    $to      = $user->user_email;
    $subject = sprintf(
        '[%s] Cảnh báo: Sách quá hạn trả – %s',
        $library_name,
        $transaction_code
    );

    // ── HTML body ──────────────────────────────────────────
    $display_name = $user->display_name ?: $user->user_login;

    $fine_note = $fine_per_day > 0
        ? sprintf(
            '<p>Phí phạt hiện tại: <strong>%s VNĐ/ngày × %d ngày = %s VNĐ</strong> (tính đến hôm nay).</p>',
            number_format($fine_per_day, 0, ',', '.'),
            $days_late,
            number_format($estimated_fine, 0, ',', '.')
          )
        : '';

    $body = sprintf(
        '<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<style>
  body  { font-family: Arial, sans-serif; color: #333; font-size: 15px; }
  .box  { border: 1px solid #e0e0e0; border-radius: 6px; padding: 24px; max-width: 560px; margin: 20px auto; }
  .hdr  { background: #c0392b; color: #fff; padding: 16px 24px; border-radius: 6px 6px 0 0; margin: -24px -24px 20px; }
  table { width: 100%%; border-collapse: collapse; margin: 16px 0; }
  td    { padding: 8px 12px; border-bottom: 1px solid #f0f0f0; }
  td:first-child { font-weight: bold; width: 45%%; }
  .warn { background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; padding: 12px 16px; margin: 16px 0; }
  .footer { font-size: 12px; color: #999; margin-top: 20px; }
</style>
</head>
<body>
<div class="box">
  <div class="hdr">⚠️ Thông báo sách quá hạn trả</div>

  <p>Xin chào <strong>%s</strong>,</p>

  <p>Thư viện <strong>%s</strong> ghi nhận bạn có phiếu mượn sách đã <strong>quá hạn trả</strong>. 
  Vui lòng đến thư viện để trả sách trong thời gian sớm nhất.</p>

  <table>
    <tr><td>Mã phiếu mượn</td><td>%s</td></tr>
    <tr><td>Tên sách</td><td>%s</td></tr>
    <tr><td>Hạn trả</td><td>%s</td></tr>
    <tr><td>Số ngày trễ</td><td><span style="color:#c0392b;font-weight:bold">%d ngày</span></td></tr>
  </table>

  %s

  <div class="warn">
    ⏰ Phí phạt sẽ tiếp tục tăng mỗi ngày cho đến khi bạn trả sách. 
    Nếu đã trả sách, vui lòng liên hệ thủ thư để cập nhật trạng thái.
  </div>

  <p>Trân trọng,<br><strong>%s</strong></p>

  <p class="footer">Email này được gửi tự động. Vui lòng không trả lời trực tiếp.</p>
</div>
</body>
</html>',
        esc_html($display_name),
        esc_html($library_name),
        esc_html($transaction_code),
        esc_html($book_title),
        esc_html($due_date_formatted),
        $days_late,
        $fine_note,
        esc_html($library_name)
    );

    $headers = [
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . $library_name . ' <' . get_option('admin_email') . '>',
    ];
    error_log('MAIL TO: ' . $to);
    error_log('MAIL SUBJECT: ' . $subject);
    return wp_mail($to, $subject, $body, $headers);
}

// ─────────────────────────────────────────────
// 6. Ghi log (tuỳ chọn – lưu vào post meta)
// ─────────────────────────────────────────────
function library_overdue_log(
    int   $post_id,
    int   $user_id,
    int   $days_late,
    float $estimated_fine,
    bool  $email_sent
): void {
    $logs   = get_post_meta($post_id, '_overdue_email_log', true);
    $logs   = is_array($logs) ? $logs : [];
    $logs[] = [
        'date'           => current_time('Y-m-d H:i:s'),
        'user_id'        => $user_id,
        'days_late'      => $days_late,
        'estimated_fine' => $estimated_fine,
        'email_sent'     => $email_sent,
    ];
    update_post_meta($post_id, '_overdue_email_log', $logs);
}

// ─────────────────────────────────────────────
// 7. (Dev only) Trigger thủ công qua URL
//    Truy cập: /?library_run_overdue=1&secret=YOUR_SECRET
// ─────────────────────────────────────────────
add_action('init', function () {
    if (!isset($_GET['library_run_overdue']) || !isset($_GET['secret'])) {
        return;
    }

    if (!current_user_can('manage_options')) {
        wp_die('❌ Không có quyền.');
    }

    $secret = defined('LIBRARY_CRON_SECRET') ? LIBRARY_CRON_SECRET : 'change_me_123';

    if ($_GET['secret'] !== $secret) {
        wp_die('❌ Sai secret key.');
    }

    library_process_overdue_transactions();
    wp_die('✅ Overdue check completed.');
});
//  function

add_action('init', 'library_register_post_types');

function library_register_post_types()
{
    register_post_type('book', [
        'labels' => [
            'name'               => 'Books',
            'singular_name'      => 'Book',
            'add_new'            => 'Add Book',
            'add_new_item'       => 'Add New Book',
            'edit_item'          => 'Edit Book',
            'new_item'           => 'New Book',
            'view_item'          => 'View Book',
            'search_items'       => 'Search Books',
            'not_found'          => 'No books found',
            'menu_name'          => 'Books',
        ],

        'public'        => true,
        'show_in_menu'  => 'library-management',
        'has_archive'   => true,
        'show_in_rest'  => true,

        'rewrite' => [
            'slug' => 'book',
            'with_front' => false,
        ],

        'supports' => [
            'title',
            'thumbnail'
        ]
    ]);

    register_post_type('borrow_transaction', [
        'labels' => [
            'name'               => 'Borrow Transactions',
            'singular_name'      => 'Borrow Transaction',
            'add_new'            => 'Add Transaction',
            'add_new_item'       => 'Add New Transaction',
            'edit_item'          => 'Edit Transaction',
            'new_item'           => 'New Transaction',
            'view_item'          => 'View Transaction',
            'search_items'       => 'Search Transactions',
            'menu_name'          => 'Borrow Transactions',
        ],

        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => 'library-management',
        'show_in_rest'  => true,
        'supports' => false
    ]);

    register_post_type('fine', [
        'labels' => [
            'name'               => 'Fines',
            'singular_name'      => 'Fine',
            'add_new'            => 'Add Fine',
            'add_new_item'       => 'Add New Fine',
            'edit_item'          => 'Edit Fine',
            'new_item'           => 'New Fine',
            'view_item'          => 'View Fine',
            'search_items'       => 'Search Fines',
            'menu_name'          => 'Fines',
        ],

        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => 'library-management',
        'show_in_rest'  => true,
        'supports' => false
    ]);

    register_post_type('book_request', [
        'labels' => [
            'name'               => 'Book Requests',
            'singular_name'      => 'Book Request',
            'add_new'            => 'Add Request',
            'add_new_item'       => 'Add New Request',
            'edit_item'          => 'Edit Request',
            'new_item'           => 'New Request',
            'view_item'          => 'View Request',
            'search_items'       => 'Search Requests',
            'menu_name'          => 'Book Requests',
        ],

        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => 'library-management',
        'show_in_rest'  => true,
        'supports'      => ['title']
    ]);

    register_taxonomy('book_category', ['book'], [
        'labels' => [
            'name'              => 'Book Categories',
            'singular_name'     => 'Book Category',
            'search_items'      => 'Search Categories',
            'all_items'         => 'All Categories',
            'edit_item'         => 'Edit Category',
            'update_item'       => 'Update Category',
            'add_new_item'      => 'Add New Category',
            'new_item_name'     => 'New Category Name',
            'menu_name'         => 'Categories',
        ],

        'public'            => true,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_rest'      => true,
        'hierarchical'      => true,
        'rewrite' => [
            'slug' => 'book-category'
        ],

        // 'meta_box_cb' => false,
    ]);
}
add_action('admin_menu', 'library_admin_menu');

function library_admin_menu()
{
    add_menu_page(
        'Library Management',
        'Library',
        'manage_options',
        'library-management',
        '__return_null',
        'dashicons-book-alt',
        25
    );
	add_submenu_page(
        'library-management',
        'Book Categories',
        'Book Categories',
        'manage_categories',
        'edit-tags.php?taxonomy=book_category&post_type=book'
    );
}
register_activation_hook(
    __FILE__,
    'library_activate'
);

function library_activate()
{
    library_register_post_types();
    library_create_roles();
    flush_rewrite_rules();
}

function library_create_roles()
{
    add_role(
        'librarian',
        'Librarian',
        [
			'read'            => true,
			'upload_files'    => true,
			'edit_posts'      => true,
			'publish_posts'   => true,
			'delete_posts'    => true,
		]
    );

    add_role(
        'library_member',
        'Library Member',
        [
            'read' => true,
        ]
    );
}
add_action('acf/init', 'library_register_options_page');

function library_register_options_page()
{
    if (!function_exists('acf_add_options_page')) {
        return;
    }

    acf_add_options_page([
        'page_title'  => 'Library Settings',
        'menu_title'  => 'Settings',
        'menu_slug'   => 'library-settings',
        'parent_slug' => 'library-management',
        'capability'  => 'manage_options',
        'redirect'    => false,
    ]);
}
add_action(
    'save_post_borrow_transaction',
    'library_generate_post_code',
    20,
    3
);

add_action(
    'save_post_fine',
    'library_generate_post_code',
    20,
    3
);

function library_generate_post_code($post_id, $post, $update)
{
    if (wp_is_post_revision($post_id)) {
        return;
    }

    // if ($post->post_status === 'auto-draft') {
    //     return;
    // }
	if (wp_is_post_autosave($post_id)) {
        return;
    }


    if ($update) {
        return;
    }

    $prefixes = [
        'borrow_transaction' => 'BT',
        'fine'               => 'FINE',
    ];

    if (!isset($prefixes[$post->post_type])) {
        return;
    }

    wp_update_post([
        'ID'         => $post_id,
        'post_title' => $prefixes[$post->post_type]
            . '-'
            . str_pad($post_id, 6, '0', STR_PAD_LEFT),
    ]);
}
add_filter('acf/prepare_field/name=fine_amount', function ($field) {

    global $pagenow;

    if ($pagenow === 'post-new.php') {
        return false;
    }

    $field['readonly'] = 1;

    return $field;
});
add_filter('acf/prepare_field/name=return_date', function ($field) {

    global $pagenow;

    if ($pagenow === 'post-new.php') {
        return false;
    }
	$field['min_date'] = date('Y-m-d');
    return $field;
});
add_action('acf/input/admin_footer', function () { ?>
<script>
(function($){

    function lockReturnDate() {
        let today = new Date();
        today.setHours(0, 0, 0, 0);
        let issueDateVal = $('.acf-field[data-name="issue_date"] input').val();
        if (!issueDateVal) return;

        let issueDate = null;
        if (/^\d{8}$/.test(issueDateVal)) {
            let y = issueDateVal.substring(0, 4);
            let m = issueDateVal.substring(4, 6);
            let d = issueDateVal.substring(6, 8);
            issueDate = new Date(y, m - 1, d);
        } else if (/^\d{4}-\d{2}-\d{2}$/.test(issueDateVal)) {
            let parts = issueDateVal.split('-');
            issueDate = new Date(parts[0], parts[1] - 1, parts[2]);
        } else if (/^\d{2}\/\d{2}\/\d{4}$/.test(issueDateVal)) {
            let parts = issueDateVal.split('/');
            issueDate = new Date(parts[2], parts[1] - 1, parts[0]);
        }

        if (!issueDate || isNaN(issueDate.getTime())) {
            console.warn('Could not parse issue_date:', issueDateVal);
            return;
        }
        issueDate.setHours(0, 0, 0, 0);
        $('.acf-field[data-name="return_date"] input').each(function () {
            if (!$(this).hasClass('hasDatepicker')) return;
            $(this).datepicker('option', {
                minDate: issueDate,
                maxDate: today
            });
        });
    }

    acf.add_action('ready', lockReturnDate);
    acf.add_action('append', lockReturnDate);
    $(document).ready(lockReturnDate);

})(jQuery);
</script>
<?php });
add_filter('acf/prepare_field/name=due_date', function ($field) {

    global $pagenow;

    if ($pagenow === 'post-new.php') {
        return false;
    }

    $field['readonly'] = 1;

    return $field;
});
add_action('admin_head', function () {
	global $pagenow;
    if ($pagenow !== 'post.php') {
        return;
    }
    ?>
    <style>
        .acf-field[data-name="due_date"] .acf-date-picker input{
            pointer-events:none;
            background:#f0f0f0;
        }
		.acf-field[data-name="issue_date"] .acf-date-picker input{
            pointer-events:none;
            background:#f0f0f0;
        }
    </style>
    <?php
});
add_action('acf/save_post', function ($post_id) {

    if (get_post_type($post_id) !== 'borrow_transaction') {
        return;
    }

    // Lấy raw value (luôn là Ymd - ví dụ: 20250610)
    $issue_date_raw = get_post_meta($post_id, 'issue_date', true);
    if (!$issue_date_raw) return;

    $borrow_days = (int) get_field('borrow_days', 'option');
    if (!$borrow_days) $borrow_days = 1;

    $tz = wp_timezone();

    // Parse từ Ymd format mà ACF lưu trong DB
    $date = DateTimeImmutable::createFromFormat('Ymd', $issue_date_raw, $tz);

    if (!$date) {
        // Fallback: thử Y-m-d nếu field lưu khác format
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $issue_date_raw, $tz);
    }

    if (!$date) return;

    $date = $date->setTime(0, 0, 0);

    $due_date = $date->modify("+{$borrow_days} days");

    update_field('due_date', $due_date->format('Ymd'), $post_id);

}, 20);
add_action('acf/input/admin_footer', function () { 
	$fine_per_day = (float) get_field('fine_per_day', 'option');
?>

<script>
(function($){

	function parseACFDate(val) {
		if (!val) return null;

		val = val.trim();

		let d = null;

		// Ymd — 20250610
		if (/^\d{8}$/.test(val)) {
			d = new Date(
				parseInt(val.substring(0, 4), 10),
				parseInt(val.substring(4, 6), 10) - 1,
				parseInt(val.substring(6, 8), 10)
			);

		// YYYY-MM-DD — 2025-06-10
		} else if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
			let p = val.split('-');
			d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));

		// DD/MM/YYYY — 10/06/2025
		} else if (/^\d{2}\/\d{2}\/\d{4}$/.test(val)) {
			let p = val.split('/');
			d = new Date(parseInt(p[2], 10), parseInt(p[1], 10) - 1, parseInt(p[0], 10));
		}

		if (!d || isNaN(d.getTime())) {
			console.warn('parseACFDate: không parse được ->', val);
			return null;
		}

		d.setHours(0, 0, 0, 0);
		return d;
	}

    function calcFineUI() {

        let returnVal = $('.acf-field[data-name="return_date"] input').val();
        let dueVal    = $('.acf-field[data-name="due_date"] input').val();

        console.log('return_date raw:', returnVal);
        console.log('due_date raw:', dueVal);

        let returnDate = parseACFDate(returnVal);
        let dueDate    = parseACFDate(dueVal);

        if (!returnDate || !dueDate) return;

        let finePerDay = <?php echo json_encode($fine_per_day); ?>;

        let fine = 0;

        if (returnDate > dueDate) {
            let diff = Math.ceil((returnDate - dueDate) / (1000 * 60 * 60 * 24));
            fine = diff * finePerDay;
        }

        $('.acf-field[data-name="fine_amount"] input').val(fine);
    }

    acf.add_action('ready', calcFineUI);
    acf.add_action('append', calcFineUI);

    $(document).on('change',
        '.acf-field[data-name="return_date"] input, .acf-field[data-name="due_date"] input',
        calcFineUI
    );

    $(document).on('keyup change',
        'input[name="acf[field_fine_per_day]"]',
        calcFineUI
    );

})(jQuery);
</script>
<?php });