# app5 ERP — 7 module hệ thống (sys001 – sys007)

PHP 8.5 + Phalcon 5.23 · MariaDB 10.11 · AdminLTE 4.10.5 · Modular Monolith · chạy hoàn toàn offline
(AdminLTE, Bootstrap, Bootstrap Icons đã nằm sẵn trong `public/assets`, không gọi CDN; CAPTCHA tự sinh bằng GD).

## Cài đặt trên XAMPP (Windows)

1. Giải nén vào `C:\xampp\htdocs\app5`.
2. Bật extension `phalcon`, `gd`, `mbstring`, `pdo_mysql` trong `php.ini`; bật `mod_rewrite` của Apache và `AllowOverride All` cho `htdocs`.
3. Tạo CSDL và nạp dữ liệu mẫu:
   ```
   C:\xampp\mysql\bin\mysql -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql -u root < database\seed.sql
   ```
4. Sửa kết nối trong `app/config/config.php` (`db.username`, `db.password`).
5. Mở <http://localhost/app5>.

Thư mục `storage/` (sessions, cache, logs) phải ghi được. Khi chạy thật: đặt `debug => false`.
Trên Linux: trỏ DocumentRoot vào `app5/public` (khi đó `base_uri` tự nhận là `/`).

## Tài khoản mẫu

| Tài khoản | Mật khẩu | Vai trò | Ghi chú |
|---|---|---|---|
| `admin` | `Admin@123` | Quản trị hệ thống (toàn quyền) | cho phép Internet |
| `xyz.admin` | `XyzAdmin@123` | Quản trị công ty (chỉ công ty XYZ) | minh họa phân quyền theo node |
| `manager.hcm` | `Manager@123` | Quản lý (chi nhánh HCM) | chỉ mạng nội bộ |
| `staff.it` | `Staff@123` | Nhân viên (phòng CNTT) | chỉ mạng nội bộ |
| `auditor` | `Auditor@123` | Kiểm toán nhật ký | chỉ xem sys005 |
| `abc.admin` | `AbcAdmin@123` | Quản trị công ty (công ty ABC) | quản lý quy trình/phê duyệt demo |
| `locked.user` | `Locked@123` | — | tài khoản bị khóa |

Đăng nhập bằng tên đăng nhập, email hoặc mã nhân viên. Đổi mật khẩu các tài khoản này trước khi đưa vào sử dụng.

## Cấu trúc

```
app/
  config/        config.php (kết nối, mail, ...), modules.php (đăng ký module/chức năng/thao tác)
  core/          Bootstrap, Repo (xóa mềm + audit + data log), Auth, Acl, Lang, Format, Logger, Csrf, Captcha, Mailer,
                 BaseController (xác thực/CSRF/kiểm tra quyền), CrudController (CRUD dùng chung)
  modules/sysNNN/ Module.php + Controllers/
  views/         layouts (AdminLTE), crud/ (form + danh sách dùng chung), thư mục view của từng module
database/        schema.sql, seed.sql
public/          index.php, assets/ (offline)
storage/         sessions, cache, logs
```

## Các module

| Module | Bảng | Nội dung chính |
|---|---|---|
| sys001 Ngôn ngữ | `sys001languages/keys/translations` | Nhiều ngôn ngữ (vi, en, zh-TW), ngôn ngữ mặc định, ngôn ngữ riêng từng người dùng, quản lý từ khóa + bản dịch, xuất/nhập JSON, định dạng ngày/số/tiền tệ theo ngôn ngữ |
| sys002 Cây tổ chức | `sys002nodes` | Công ty → Chi nhánh → Bộ phận → Nhóm trong 1 bảng; cha–con, mã, trạng thái, chuyển nhánh (tự cập nhật path/level) |
| sys003 Người dùng | `sys003users/user_nodes/sessions/login_history/password_resets/settings` | Tạo/sửa/khóa/mở khóa, đăng nhập/đăng xuất, CAPTCHA, quên mật khẩu qua email, phiên có thời hạn và thu hồi được, LAN/Internet theo tài khoản, hồ sơ cá nhân, lịch sử đăng nhập, user thuộc 1+ node |
| sys004 Phân quyền | `sys004roles/permissions/role_permissions/user_roles` | Vai trò (kế thừa), quyền `module.chức_năng.thao_tác` (Xem/Thêm/Sửa/Xóa/Duyệt), ma trận quyền, gán nhiều vai trò theo phạm vi node, kiểm tra ở backend (BaseController) và frontend (`can()` trong view) |
| sys005 Nhật ký | `sys005operation_logs/data_logs` | Operation Log + Data Change Log (trước/sau dạng JSON), tìm kiếm/lọc/xuất CSV; trigger MariaDB chặn UPDATE/DELETE |
| sys006 Quy trình | `sys006workflows/steps/transitions/instances/tasks/arrivals/history` | Thiết kế quy trình theo loại chứng từ (+ phạm vi đơn vị): bước Bắt đầu/Công việc/Phê duyệt/Rẽ nhánh điều kiện/Tách song song/Hợp nhất/Kết thúc; chuyển tiếp có điều kiện và nhánh mặc định; giao người xử lý theo người gửi/người dùng/vai trò/đơn vị; kiểm tra thiết kế trước khi kích hoạt; sao chép phiên bản; theo dõi lượt chạy + lịch sử; "Công việc của tôi" |
| sys007 Phê duyệt | `sys007policies/policy_levels/requests/request_levels/history` | Chính sách theo loại chứng từ: nhiều cấp tuần tự, ngưỡng số tiền, người duyệt theo người dùng/vai trò/đơn vị, chế độ 1 người/tất cả; gửi yêu cầu, Duyệt / Từ chối / Yêu cầu chỉnh sửa → gửi lại (vòng mới), hủy; chặn tự duyệt; hộp thư "Chờ tôi duyệt"; lịch sử đầy đủ |

## Dùng chung quy trình và phê duyệt từ module nghiệp vụ

```php
// Chạy quy trình (workflow đang active theo doc_type + đơn vị)
$instanceId = \App\Core\Workflow::start(['doc_type' => 'bsn001.orders', 'doc_id' => $id, 'title' => 'Đơn hàng #1',
    'node_id' => $nodeId, 'payload' => ['amount' => 15000000]]);

// Hoặc chỉ gửi phê duyệt (chính sách active theo doc_type + đơn vị)
$requestId = \App\Core\Approval::submit(['doc_type' => 'bsn001.orders', 'doc_id' => $id, 'title' => '...', 'amount' => 15000000, 'node_id' => $nodeId]);

$st = \App\Core\Approval::status('bsn001.orders', $id);   // trạng thái mới nhất
```

Kết quả trả về module nghiệp vụ qua `app/config/hooks.php`: `'doc_type' => 'Lớp::phươngThức'` (phê duyệt, nhận `array $request, string $result`) và `'wf:doc_type' => ...` (quy trình, nhận `array $instance, string $status`). Dữ liệu mẫu: chính sách `DEMO_EXPENSE`, `DEMO_L1` và quy trình `WF_PURCHASE` (`demo.purchase`: duyệt → từ 10 triệu kiểm tra ngân sách & pháp lý song song → thực hiện). Tạo yêu cầu thử tại menu *Phê duyệt → Yêu cầu phê duyệt*.

**Nâng cấp CSDL đang chạy từ bản 5 module:** import `database/upgrade_sys006_sys007.sql` (an toàn khi chạy lại; phần dữ liệu mẫu ở cuối là tùy chọn).

## Quy ước cho module nghiệp vụ mới (vd. bsn001)

1. Tạo `app/modules/bsn001/{Module.php,Controllers/}` và khai báo trong `Bootstrap::$modules` + `app/config/modules.php`.
2. Bảng nghiệp vụ có cột `node_id` và các cột audit (`created_at/by, updated_at/by, deleted_at/by`).
3. Controller kế thừa `CrudController` (đặt `$permFunc`, `fields()`, `columns()`), dùng `scopeWhere()` với
   `di('acl')->scopeSql('bsn001.products.view', 't.node_id')` để lọc dữ liệu theo công ty/chi nhánh/bộ phận/nhóm.
4. Vào **Phân quyền → Quyền → Đồng bộ quyền** để sinh quyền, rồi gán cho vai trò. Mọi thao tác ghi qua `Repo::insert/update/softDelete`
   đều tự có xóa mềm, audit và Data Change Log.

## Lưu ý bảo mật đã xử lý

- Mật khẩu bcrypt; khóa tạm sau N lần sai; CAPTCHA dùng một lần; CSRF cho mọi POST; xuất CSV chống CSV-injection.
- Phiên lưu ở DB (`sys003sessions`), thu hồi được; đổi/đặt lại mật khẩu sẽ thu hồi các phiên khác.
- Chống leo thang đặc quyền: chỉ cấp được quyền/vai trò mà mình đang có; không tự gán vai trò cho chính mình.
- Token đặt lại mật khẩu lưu dạng băm SHA-256, dùng một lần, có hạn.
- Cấu hình `mail.enabled=false` (mặc định) sẽ ghi email vào `storage/logs/mail.log`; bật SMTP nội bộ trong `config.php`.
