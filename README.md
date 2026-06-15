# Library Management System — WordPress

Hệ thống quản lý thư viện xây dựng trên WordPress, gồm:

- **Plugin** [`wp-content/plugins/library-cron/`](wp-content/plugins/library-cron/) — CPT, roles, cron quá hạn, admin
- **Theme** [`wp-content/themes/librarycourse/`](wp-content/themes/librarycourse/) — giao diện front-end, login/register, mượn sách

Chạy local: `http://localhost:8080` (Docker Compose, port `8080`).

---

## Yêu cầu

| Thành phần | Ghi chú |
|---|---|
| WordPress 6.x | Docker image trong `docker/` |
| PHP 8.x | Kèm trong container |
| MySQL 8 | Service `db` trong `docker-compose.yml` |
| ACF Pro | Field groups cho Book, User, Borrow, Settings |
| Action Scheduler | Đi kèm WPForms / WooCommerce — dùng cho cron job |
| WP-CLI | Chạy Action Scheduler trong container |

---

## Cấu trúc Plugin — `library-cron`

```
wp-content/plugins/library-cron/
└── library-cron.php          # Toàn bộ logic plugin (single-file)
```

### Chức năng chính

| Module | Mô tả |
|---|---|
| **CPT** | `book`, `borrow_transaction`, `fine`, `book_request` |
| **Taxonomy** | `book_category` (slug: `book-category`) |
| **Roles** | `library_member`, `librarian` |
| **Admin menu** | `Library` → Books, Transactions, Fines, Requests, Settings |
| **ACF Options** | `Library Settings` — `borrow_days`, `fine_per_day`, `ten_thu_vien` |
| **Cron overdue** | Hook `library_check_overdue_action` — đánh dấu quá hạn + gửi email |
| **Auto code** | `BT-000001`, `FINE-000001` khi tạo transaction/fine |
| **Due date** | Tự tính `due_date` = `issue_date` + `borrow_days` khi lưu transaction |

### CPT & permalink

| Post type | Public | Archive URL |
|---|---|---|
| `book` | Có | `/book/` |
| `borrow_transaction` | Không (chỉ admin) | — |
| `fine` | Không | — |
| `book_request` | Không (UI admin) | — |

### Kích hoạt plugin

1. Vào **Plugins → Library Cron Overdue → Activate**
2. Plugin tự: đăng ký CPT, tạo roles, `flush_rewrite_rules()`
3. Schedule cron job qua Action Scheduler

---

## Cấu trúc Theme — `librarycourse`

```
wp-content/themes/librarycourse/
├── style.css                         # Theme metadata
├── functions.php                     # Enqueue assets, rewrite rules, helpers
├── header.php / footer.php
├── index.php                         # Trang chủ (fallback + guard 404)
├── page.php                          # Router page theo slug
├── single.php                        # Router single theo post type
├── archive.php                       # Router archive theo post type
├── 404.php                           # Trang không tồn tại
│
├── inc/
│   ├── book-request-functions.php    # CPT fallback, AJAX vote, form submit
│   └── shortcodes/
│       ├── register-form.php         # Shortcode + handler đăng ký
│       └── login-form.php            # Shortcode + handler đăng nhập
│
├── template-pages/
│   ├── home/home.php                 # Nội dung trang chủ
│   ├── page-default.php              # Page mặc định (không có template riêng)
│   └── pages/
│       ├── page-login.php            # /login
│       ├── page-register.php         # /register
│       ├── page-borrow.php           # /book/{slug}/borrow/
│       └── page-book-request.php     # /book-request
│
├── template-parts/
│   ├── archive-default.php
│   ├── single-default.php
│   └── book/
│       ├── archive-book.php          # Archive sách
│       └── single-book.php           # Chi tiết sách
│
└── assets/
    ├── css/                          # style.css, home.css, books-style.css, ...
    └── js/                           # book-request.js
```

### Design tokens (CSS)

Theme dùng palette thống nhất trong `:root` (`style.css`):

- Primary: `#cc785c`
- Canvas: `#faf9f5`
- Font display: EB Garamond · Font body: Inter

Các form login/register/404 tái sử dụng class `.lib-register-wrap`, `.lib-register-form`, `.lib-btn--primary`.

---

## Flow Login / Register

### Đăng ký (`/register`)

```mermaid
sequenceDiagram
    participant U as User
    participant P as Page /register
    participant TR as template_redirect
    participant WP as WordPress

    U->>P: POST form đăng ký
    P->>TR: lib_handle_register_submit()
    TR->>TR: Validate + nonce
    alt Có lỗi
        TR->>P: Lưu state vào $GLOBALS, render lại form
    else Thành công
        TR->>WP: wp_insert_user(role=library_member)
        TR->>WP: update_field ACF (phone, course, ...)
        TR->>U: Redirect /login/?registered=1
    end
```

**Chi tiết:**

1. Shortcode `[library_register_form]` render form
2. Submit xử lý ở `template_redirect` (trước khi output HTML) — đảm bảo redirect hoạt động
3. Tạo user role `library_member`, lưu ACF user fields
4. Thành công → redirect `/login/?registered=1`
5. Đã đăng nhập → redirect về `/`

### Đăng nhập (`/login`)

```mermaid
sequenceDiagram
    participant U as User
    participant P as Page /login
    participant TR as template_redirect
    participant WP as WordPress

    U->>P: POST form đăng nhập
    P->>TR: lib_handle_login_submit()
    TR->>WP: wp_signon()
    alt Sai thông tin
        TR->>P: Hiển thị lỗi trên form
    else Thành công
        TR->>U: Redirect redirect_to hoặc /
    end
```

**Chi tiết:**

1. Shortcode `[library_login_form]` render form
2. `wp_signon()` + nonce `lib_login_action`
3. Hỗ trợ `redirect_to` (query string hoặc hidden field)
4. `?registered=1` → hiển thị thông báo đăng ký thành công
5. Đã đăng nhập → redirect về `/`

### Liên kết trong theme

Header dùng URL custom (không dùng `wp-login.php`):

```php
home_url('/login')
home_url('/register')
```

---

## Permalink `/login` & `/register`

Theme **không** dùng `wp-login.php` mặc định. Cần tạo Page trong WordPress Admin:

| Page | Slug bắt buộc | Template tự động |
|---|---|---|
| Đăng nhập | `login` | `template-pages/pages/page-login.php` |
| Đăng ký | `register` | `template-pages/pages/page-register.php` |
| Mượn sách | `borrow` | `template-pages/pages/page-borrow.php` |
| Đề xuất sách | `book-request` | `template-pages/pages/page-book-request.php` |

### Cơ chế routing page

`page.php` đọc slug của page hiện tại và load template tương ứng:

```php
$slug = get_post_field('post_name', get_queried_object_id());
$page_template = "template-pages/pages/page-{$slug}.php";
```

Nếu không có file `page-{slug}.php` → fallback `template-pages/page-default.php`.

### Rewrite rule mượn sách

Trong `functions.php`:

```
/book/{book-slug}/borrow/  →  pagename=borrow&book_slug={book-slug}
```

Helper: `library_get_borrow_url($book)` → URL mượn sách.

**Sau khi thêm/sửa rewrite:** Vào **Settings → Permalinks → Save** (flush rules).

---

## Template Hierarchy

### Page

| URL / điều kiện | Template |
|---|---|
| Trang chủ `/` | `index.php` → `template-pages/home/home.php` |
| Page có `page-{slug}.php` | `page.php` → `template-pages/pages/page-{slug}.php` |
| Page không có template riêng | `page.php` → `template-pages/page-default.php` |
| `/book/{slug}/borrow/` | `page-borrow.php` (load trực tiếp, không header/footer wrapper) |

### Archive

| URL | Template |
|---|---|
| `/book/` | `archive.php` → `template-parts/book/archive-book.php` |
| Archive khác | `archive.php` → `template-parts/archive-default.php` |

`pre_get_posts`: archive `book` hiển thị **4 sách/trang**.

### Single

| Post type | Template |
|---|---|
| `book` | `single.php` → `template-parts/book/single-book.php` |
| Khác | `single.php` → `template-parts/single-default.php` |

### 404

| Điều kiện | Template |
|---|---|
| URL không tồn tại | `404.php` (HTTP 404) |
| Fallback an toàn | `index.php` kiểm tra `is_404()` → include `404.php` |

`404.php` dùng cùng tone màu với login/register, có nút về trang chủ và xem danh mục sách.

---

## Cron Job — Overdue Checker

### Mục đích

Chạy định kỳ để:

1. Tìm `borrow_transaction` có `status = Issued` và `due_date < hôm nay`
2. Cập nhật `status → Overdue`
3. Gửi email cảnh báo tới member
4. Ghi log vào post meta `_overdue_email_log`

### Hook & lịch chạy

| Thông số | Giá trị |
|---|---|
| Action hook | `library_check_overdue_action` |
| Scheduler | WooCommerce Action Scheduler (`as_schedule_recurring_action`) |
| Interval | **300 giây** (5 phút) — cấu hình trong `library-cron.php` |
| Worker | Supervisor trong Docker chạy `wp action-scheduler run` mỗi 5 phút |

### Cấu hình Docker

File `docker/supervisord.conf`:

```ini
[program:action-scheduler]
command=/bin/sh -c "sleep 30 && while true; do wp action-scheduler run --allow-root --path=/var/www/html --batch-size=50 --quiet; sleep 300; done"
```

Container `wordpress` chạy Apache + Action Scheduler worker song song.

### ACF Settings cần thiết

Trong **Library → Settings**:

| Field | Dùng cho |
|---|---|
| `borrow_days` | Tính `due_date` khi tạo phiếu mượn |
| `fine_per_day` | Tính phạt trong email + admin UI |
| `ten_thu_vien` | Tên hiển thị trong email |

### Trigger thủ công (dev / debug)

Chỉ user có quyền `manage_options`:

```
http://localhost:8080/?library_run_overdue=1&secret=YOUR_SECRET
```

Secret được định nghĩa trong `wp-config.php`:

```php
define('LIBRARY_CRON_SECRET', 'mat_khau_bi_mat');
```

Log ghi vào PHP error log (`error_log`) và post meta `_overdue_email_log`.

### Kích hoạt / tắt cron

| Hành động | Kết quả |
|---|---|
| Activate plugin | Schedule `library_check_overdue_action` |
| Deactivate plugin | `as_unschedule_all_actions()` — xóa toàn bộ schedule |

> **Lưu ý:** Plugin cần Action Scheduler (`as_schedule_recurring_action`). Nếu không có plugin nào cung cấp (WPForms, WooCommerce), cron sẽ không được schedule khi activate.

---

## Guideline cho Dev

### 1. Thêm page mới

1. Tạo Page trong WP Admin với slug cố định (vd: `my-page`)
2. Tạo file `template-pages/pages/page-my-page.php`
3. `page.php` tự load theo convention `page-{slug}.php`
4. Nếu page cần redirect trước output (như `borrow`): thêm slug vào điều kiện đặc biệt trong `page.php`

### 2. Thêm shortcode / form handler

- Đặt logic trong `inc/shortcodes/`
- `require_once` trong `functions.php`
- **Luôn xử lý POST ở `template_redirect`**, không xử lý redirect trong shortcode render (headers đã gửi)
- Dùng `$GLOBALS` hoặc transient để truyền lỗi / old input về form

### 3. Enqueue CSS/JS

- CSS global: `assets/css/style.css` (enqueue trong `functions.php`)
- CSS theo page: dùng `is_page()`, `is_front_page()`, `get_query_var()` để enqueue có điều kiện
- Version bằng `filemtime()` để cache-bust

### 4. Login URL thống nhất

Dùng `home_url('/login')` thay vì `wp_login_url()` ở front-end để giữ UI custom.

Khi cần redirect sau login, truyền `redirect_to`:

```php
home_url('/login?redirect_to=' . urlencode($return_url))
```

### 5. ACF & User fields

Đăng ký lưu ACF trên user (`user_{id}`):

- `phone`, `course`, `year_of_study`, `profile_picture`, `borrowed_books_count`

### 6. Roles

| Role | Quyền |
|---|---|
| `library_member` | `read` — đăng ký qua form, mượn sách front-end |
| `librarian` | Quản lý nội dung trong admin |
| `administrator` | Full quyền + trigger cron thủ công |

### 7. Flush rewrite

Chạy lại khi:

- Activate/deactivate plugin `library-cron`
- Sửa `add_rewrite_rule()` trong `functions.php`

```bash
# Trong container
wp rewrite flush --allow-root
```

Hoặc: **Settings → Permalinks → Save Changes**.

### 8. Debug cron

```bash
# Xem scheduled actions
wp action-scheduler list --hook=library_check_overdue_action --allow-root

# Chạy queue ngay
wp action-scheduler run --allow-root --batch-size=50

# Xem log
docker exec wordpress_app tail -f /var/log/supervisor/action-scheduler.log
```

### 9. Quy ước code

- Prefix function: `lib_` (theme), `library_` (plugin)
- Sanitize input: `sanitize_text_field`, `sanitize_email`, `sanitize_user`
- Output: `esc_html`, `esc_attr`, `esc_url`
- Nonce cho mọi form POST
- Không hardcode URL — dùng `home_url()`, `get_permalink()`, `get_post_type_archive_link()`

### 10. Chạy project local

```bash
docker compose up -d
```

| Service | URL |
|---|---|
| WordPress | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |

---

## Sơ đồ tổng quan

```mermaid
flowchart TB
    subgraph Theme["librarycourse (Theme)"]
        FE[Front-end UI]
        LR[Login / Register]
        BR[Borrow flow]
        BRQ[Book Request]
    end

    subgraph Plugin["library-cron (Plugin)"]
        CPT[CPT + Roles]
        CRON[Overdue Cron]
        ACF[ACF Settings]
    end

    subgraph Infra["Docker"]
        AP[Apache :8080]
        AS[Action Scheduler Worker]
        DB[(MySQL)]
    end

    FE --> CPT
    LR --> CPT
    BR --> CPT
    CRON --> AS
    AS --> CRON
    AP --> FE
    DB --> AP
```

---

## Checklist triển khai mới

- [ ] Activate plugin **Library Cron Overdue**
- [ ] Activate theme **Library Course**
- [ ] Import ACF field groups
- [ ] Tạo pages: `login`, `register`, `borrow`, `book-request`
- [ ] Cấu hình **Library → Settings** (`borrow_days`, `fine_per_day`)
- [ ] Flush permalinks
- [ ] Kiểm tra Action Scheduler worker đang chạy trong container
- [ ] Test flow: `/register` → `/login` → mượn sách → cron overdue
