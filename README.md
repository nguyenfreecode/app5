# App5

**Nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở**

App5 là nền tảng quản lý doanh nghiệp được xây dựng theo kiến trúc mô-đun, giúp doanh nghiệp quản lý tập trung các hoạt động vận hành thông qua một hệ thống linh hoạt, dễ mở rộng và có khả năng đáp ứng nhiều quy mô doanh nghiệp khác nhau.

## Tầm nhìn

Mục tiêu của chúng tôi là xây dựng một nền tảng ứng dụng quản lý chuyên nghiệp, dễ tiếp cận, dễ cài đặt và triển khai, phù hợp với nhu cầu sử dụng của các doanh nghiệp ở nhiều quy mô khác nhau.

## Các tính năng chính

- Quản lý nhiều công ty
- Quản lý nhiều chi nhánh và nhóm
- Kiến trúc APP theo mô-đun
- Quản lý cơ sở dữ liệu tập trung
- Phân quyền truy cập theo vai trò (RBAC)
- Quản lý người dùng và quyền hạn
- Quản lý quy trình công việc (Workflow) và phê duyệt (Approval)
- Nhật ký thao tác và nhật ký thay đổi dữ liệu
- Xóa mềm (Soft Delete) và khôi phục dữ liệu
- Phân trang có thể cấu hình
- Hỗ trợ triển khai nội bộ, có khả năng hoạt động ngoại tuyến (Offline)

## Công nghệ sử dụng

- Backend: Phalcon PHP
- Cơ sở dữ liệu: MariaDB
- Frontend: AdminLTE
- Môi trường triển khai: XAMPP / LAMP
- Nền tảng hỗ trợ: Windows / Linux

## Kiến trúc hệ thống

Hệ thống được thiết kế theo mô hình cơ sở dữ liệu tập trung, sử dụng quy ước đặt tên bảng theo từng mô-đun và phân tách rõ ràng các lĩnh vực nghiệp vụ.

Dữ liệu nghiệp vụ được tổ chức theo cấu trúc công ty, chi nhánh và nhóm. Trong khi đó, các mô-đun cấp hệ thống được sử dụng chung trên toàn bộ nền tảng.

## Trạng thái dự án

**Đang trong giai đoạn phát triển ban đầu**

Dự án hiện đang được tích cực phát triển. Các tính năng, kiến trúc và tài liệu có thể được điều chỉnh, bổ sung trong quá trình phát triển.

## Lộ trình phát triển

- [x] Xây dựng kiến trúc hệ thống cốt lõi
- [x] Xác thực và quản lý người dùng
- [x] Phân quyền truy cập theo vai trò (RBAC)
- [x] Quản lý nhiều công ty
- [x] Quản lý chi nhánh và nhóm
- [ ] Quản lý quy trình công việc và phê duyệt
- [x] Nhật ký thao tác và lịch sử thay đổi dữ liệu
- [ ] Phát triển các mô-đun nghiệp vụ dùng chung
- [ ] Phát triển các mô-đun nghiệp vụ ERP
- [ ] Hoàn thiện tài liệu và dữ liệu mẫu
- [ ] Tối ưu hóa triển khai trong môi trường thực tế

## Đóng góp cho dự án

Chúng tôi hoan nghênh mọi đóng góp, đề xuất, báo cáo lỗi và yêu cầu bổ sung tính năng từ cộng đồng.

Vui lòng đọc hướng dẫn đóng góp trước khi gửi yêu cầu.

## Giấy phép

Dự án được phát hành theo giấy phép Apache License 2.0.



# app5 ERP — 5 module hệ thống (sys001 – sys005)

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


Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## Cộng đồng

Các doanh nghiệp được chào đón tham gia đóng góp, phát triển và xây dựng hệ sinh thái ứng dụng App5 mã nguồn mở.
