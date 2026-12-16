# App5

**Nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở**

App5 là nền tảng ứng dụng quản lý doanh nghiệp được xây dựng theo kiến trúc mô-đun (Modular Architecture), giúp tổ chức quản lý tập trung dữ liệu, người dùng, phân quyền và các hoạt động vận hành trên một hệ thống thống nhất.

App5 hướng đến khả năng triển khai linh hoạt, hoạt động trong mạng nội bộ, hỗ trợ nhiều công ty, chi nhánh, bộ phận và nhóm, đồng thời cho phép mở rộng thành hệ thống quản lý ERP theo nhu cầu thực tế.

---

## 1. Bài toán cần giải quyết

Trong quá trình vận hành, nhiều doanh nghiệp gặp phải các vấn đề:

- Dữ liệu quản lý phân tán trên nhiều phần mềm, bảng tính và hệ thống riêng lẻ.
- Mỗi công ty, chi nhánh hoặc bộ phận sử dụng quy trình quản lý khác nhau.
- Khó kiểm soát quyền truy cập và phạm vi dữ liệu của từng nhân viên.
- Khó theo dõi lịch sử thao tác và các thay đổi dữ liệu.
- Thiếu cơ chế quản lý quy trình công việc và phê duyệt tập trung.
- Chi phí bản quyền phần mềm quản lý doanh nghiệp cao.
- Phụ thuộc vào dịch vụ Cloud hoặc kết nối Internet để vận hành.
- Khó tùy chỉnh phần mềm theo quy trình đặc thù của doanh nghiệp.

## 2. Giải pháp của App5

App5 cung cấp một nền tảng quản lý tập trung, cho phép doanh nghiệp:

- Quản lý nhiều công ty trên cùng một hệ thống.
- Tổ chức dữ liệu theo cấu trúc Công ty → Chi nhánh → Bộ phận → Nhóm.
- Quản lý tập trung người dùng, vai trò và quyền hạn.
- Kiểm soát quyền truy cập theo từng chức năng và phạm vi tổ chức.
- Theo dõi nhật ký thao tác và lịch sử thay đổi dữ liệu.
- Xây dựng quy trình công việc và phê duyệt.
- Phát triển thêm các module nghiệp vụ mà không phải xây dựng lại nền tảng.
- Triển khai hoàn toàn trong mạng nội bộ, không bắt buộc kết nối Internet.
- Không cần nhân sự vận hành chuyên nghiệp.
- Không tốn nhiều tài nguyên.
- Không yêu cầu chi phí.

Mục tiêu là giúp doanh nghiệp chủ động sở hữu, triển khai và phát triển hệ thống quản lý của mình.

## 3. Đối tượng sử dụng

App5 hướng đến:

- Doanh nghiệp có nhiều công ty thành viên.
- Doanh nghiệp có nhiều chi nhánh, văn phòng và bộ phận.
- Tổ chức cần quản lý tập trung người dùng và phân quyền.
- Doanh nghiệp muốn xây dựng hệ thống quản lý nội bộ riêng.
- Đơn vị phát triển phần mềm muốn mở rộng nền tảng thành các ứng dụng nghiệp vụ hoặc ERP.

## 4. Các tính năng chính

- Quản lý nhiều công ty.
- Quản lý nhiều chi nhánh, bộ phận và nhóm.
- Kiến trúc ứng dụng theo mô-đun.
- Quản lý cơ sở dữ liệu tập trung.
- Xác thực và quản lý người dùng.
- Phân quyền truy cập theo vai trò (RBAC).
- Phân quyền theo phạm vi tổ chức.
- Quản lý quy trình công việc (Workflow) và phê duyệt (Approval).
- Nhật ký thao tác (Operation Log).
- Nhật ký thay đổi dữ liệu (Data Change Log).
- Xóa mềm (Soft Delete) và khôi phục dữ liệu.
- Phân trang có thể cấu hình.
- Hỗ trợ đa ngôn ngữ.
- Hỗ trợ triển khai nội bộ và hoạt động ngoại tuyến (Offline).

## 5. Yêu cầu sử dụng

### 5.1. Yêu cầu nghiệp vụ

Doanh nghiệp triển khai App5 nên xác định trước:

- Danh sách công ty cần quản lý.
- Cấu trúc chi nhánh, bộ phận và nhóm.
- Danh sách người dùng và mã nhân viên.
- Các vai trò và phạm vi trách nhiệm.
- Quyền truy cập tương ứng với từng vị trí công việc.
- Các quy trình nghiệp vụ cần quản lý và phê duyệt.

### 5.2. Yêu cầu hạ tầng

App5 có thể triển khai trên máy tính cá nhân, máy chủ nội bộ hoặc máy chủ Linux.

Khuyến nghị:

- Máy chủ có khả năng chạy Apache, PHP và MariaDB.
- Có ổ cứng đủ dung lượng lưu trữ dữ liệu và nhật ký.
- Có mạng LAN nếu nhiều người dùng truy cập đồng thời.
- Có cơ chế sao lưu cơ sở dữ liệu và dữ liệu hệ thống.
- Có quyền ghi dữ liệu vào thư mục storage.

Cấu hình máy chủ cụ thể phụ thuộc vào số lượng người dùng, mức độ đồng thời và khối lượng dữ liệu.

### 5.3. Yêu cầu phần mềm

| Thành phần | Phiên bản |
|---|---|
| Hệ điều hành | Windows / Linux |
| PHP | 8.5.x |
| Phalcon | 5.23.x |
| MariaDB | 10.11.x |
| Apache | Hỗ trợ mod_rewrite |
| AdminLTE | 4.10.5 |
| Bootstrap | Tích hợp trong assets |

### 5.4. Yêu cầu PHP Extensions

Các PHP extensions cần thiết:

- phalcon
- gd
- mbstring
- pdo_mysql

Ngoài ra, cần cấu hình Apache hỗ trợ `mod_rewrite` và `AllowOverride All`.

### 5.5. Yêu cầu vận hành

- Không bắt buộc kết nối Internet khi vận hành nội bộ.
- Các thư viện giao diện được lưu trữ trực tiếp trong `public/assets`.
- Không phụ thuộc CDN.
- CAPTCHA được tạo nội bộ bằng GD.
- Thư mục `storage/` phải có quyền đọc và ghi phù hợp.
- Nên sao lưu cơ sở dữ liệu định kỳ.

---

## 6. Công nghệ sử dụng

- Backend: Phalcon PHP 5.23
- Ngôn ngữ lập trình: PHP 8.5
- Database: MariaDB 10.11
- Frontend: AdminLTE 4.10.5
- Kiến trúc: Modular Monolith
- Web Server: Apache
- Môi trường triển khai: XAMPP / LAMP
- Hệ điều hành: Windows / Linux

## 7. Kiến trúc hệ thống

Hệ thống được thiết kế theo mô hình Modular Monolith, sử dụng một ứng dụng và một cơ sở dữ liệu tập trung.

Các module được tổ chức độc lập theo từng lĩnh vực nghiệp vụ, có quy ước đặt tên bảng và cấu trúc mã nguồn thống nhất.

Dữ liệu nghiệp vụ được tổ chức theo cấu trúc:

**Công ty → Chi nhánh → Bộ phận → Nhóm**

Mỗi dữ liệu nghiệp vụ được gắn với phạm vi tổ chức tương ứng để kiểm soát truy cập.

Các module cấp hệ thống được sử dụng chung trên toàn nền tảng.

## 8. Cài đặt trên XAMPP (Windows)

### Bước 1. Chuẩn bị môi trường

Cài đặt XAMPP có phiên bản PHP tương thích với PHP 8.5 và MariaDB 10.11.

Cấu hình các PHP extensions trong `php.ini`:

- phalcon
- gd
- mbstring
- pdo_mysql

Bật `mod_rewrite` trong Apache và cấu hình `AllowOverride All` cho thư mục ứng dụng.

### Bước 2. Đưa mã nguồn vào thư mục

Giải nén mã nguồn vào:

`C:\xampp\htdocs\app5`

### Bước 3. Tạo cơ sở dữ liệu

Mở Command Prompt và chạy:

```bash
C:\xampp\mysql\bin\mysql -u root < database\schema.sql

C:\xampp\mysql\bin\mysql -u root < database\seed.sql
```

### Bước 4. Cấu hình kết nối

Chỉnh sửa thông tin kết nối cơ sở dữ liệu tại:

`app/config/config.php`

Các thông số cần kiểm tra:

- db.username
- db.password

### Bước 5. Khởi động ứng dụng

Bật Apache và MariaDB trong XAMPP.

Truy cập:

http://localhost/app5

**Lưu ý:**

- Thư mục `storage/` (sessions, cache, logs) phải có quyền ghi.
- Khi triển khai thực tế, đặt `debug => false`.
- Thay đổi mật khẩu mặc định của các tài khoản mẫu.
- Trên Linux, cấu hình DocumentRoot trỏ vào `app5/public`; khi đó `base_uri` tự nhận là `/`.

---

## 9. Tài khoản mẫu

| Tài khoản | Mật khẩu | Vai trò | Ghi chú |
|---|---|---|---|
| `admin` | `Admin@123` | Quản trị hệ thống | Toàn quyền |
| `xyz.admin` | `XyzAdmin@123` | Quản trị công ty | Chỉ công ty XYZ |
| `manager.hcm` | `Manager@123` | Quản lý | Chi nhánh HCM |
| `staff.it` | `Staff@123` | Nhân viên | Bộ phận CNTT |
| `auditor` | `Auditor@123` | Kiểm toán | Chỉ xem SYS005 |
| `locked.user` | `Locked@123` | Tài khoản khóa | Minh họa tài khoản bị khóa |

Có thể đăng nhập bằng tên đăng nhập, email hoặc mã nhân viên.

**Cảnh báo:** Các tài khoản trên chỉ phục vụ mục đích thử nghiệm. Phải thay đổi mật khẩu trước khi sử dụng thực tế. Không sử dụng các mật khẩu mẫu này cho hệ thống công khai.

---

## 10. Các module hệ thống

App5 hiện có 5 module hệ thống cốt lõi:

| Module | Bảng dữ liệu | Nội dung chính |
|---|---|---|
| SYS001 – Ngôn ngữ | `sys001languages`, `sys001keys`, `sys001translations` | Đa ngôn ngữ (vi, en, zh-TW), ngôn ngữ mặc định, ngôn ngữ riêng từng người dùng, quản lý từ khóa và bản dịch, xuất/nhập JSON, định dạng ngày, số và tiền tệ. |
| SYS002 – Cây tổ chức | `sys002nodes` | Quản lý Công ty → Chi nhánh → Bộ phận → Nhóm trong một bảng; quan hệ cha-con, mã, trạng thái, chuyển nhánh và tự cập nhật path/level. |
| SYS003 – Người dùng | `sys003users`, `sys003user_nodes`, `sys003sessions`, `sys003login_history`, `sys003password_resets`, `sys003settings` | Tạo, sửa, khóa, mở khóa; đăng nhập, đăng xuất; CAPTCHA; quên mật khẩu qua email; quản lý phiên đăng nhập; kiểm soát LAN/Internet theo tài khoản; hồ sơ và lịch sử đăng nhập. |
| SYS004 – Phân quyền | `sys004roles`, `sys004permissions`, `sys004role_permissions`, `sys004user_roles` | Vai trò, quyền theo module.chức_năng.thao_tác, ma trận quyền, gán nhiều vai trò theo phạm vi tổ chức, kiểm tra quyền ở Backend và Frontend. |
| SYS005 – Nhật ký | `sys005operation_logs`, `sys005data_logs` | Operation Log và Data Change Log, lưu dữ liệu trước/sau dạng JSON, tìm kiếm, lọc, xuất CSV và trigger MariaDB hỗ trợ kiểm soát UPDATE/DELETE. |

---

## 11. Quy ước phát triển module nghiệp vụ mới

Ví dụ: Phát triển module `bsn001`.

1. Tạo thư mục `app/modules/bsn001/` gồm `Module.php` và `Controllers/`.
2. Khai báo module trong `Bootstrap::$modules` và `app/config/modules.php`.
3. Bảng nghiệp vụ phải có `node_id` và các cột audit:
   - `created_at`, `created_by`
   - `updated_at`, `updated_by`
   - `deleted_at`, `deleted_by`
4. Controller kế thừa `CrudController`, khai báo `$permFunc`, `fields()` và `columns()`.
5. Sử dụng `scopeWhere()` và `di('acl')->scopeSql('bsn001.products.view', 't.node_id')` để lọc dữ liệu theo phạm vi tổ chức.
6. Vào **Phân quyền → Quyền → Đồng bộ quyền** để sinh quyền và gán quyền cho vai trò.
7. Mọi thao tác ghi dữ liệu sử dụng `Repo::insert/update/softDelete` để áp dụng cơ chế xóa mềm, audit và Data Change Log.

---

## 12. Các cơ chế bảo mật

Các cơ chế bảo mật đã được triển khai:

- Mật khẩu được băm bằng bcrypt.
- Khóa tạm tài khoản sau nhiều lần đăng nhập sai.
- CAPTCHA sử dụng một lần.
- CSRF cho các yêu cầu POST.
- Xuất CSV có cơ chế chống CSV Injection.
- Phiên đăng nhập lưu trong database (`sys003sessions`), có thể thu hồi.
- Đổi hoặc đặt lại mật khẩu sẽ thu hồi các phiên khác.
- Kiểm soát quyền cấp quyền và vai trò theo quyền hiện có.
- Không cho phép người dùng tự gán vai trò cho chính mình.
- Token đặt lại mật khẩu được lưu dưới dạng SHA-256, sử dụng một lần và có thời hạn.

### Cấu hình email

Mặc định `mail.enabled=false`.

Khi chưa bật SMTP, nội dung email được ghi vào:

`storage/logs/mail.log`

Có thể cấu hình SMTP nội bộ trong `app/config/config.php`.

---

## 13. Trạng thái dự án

**Đang trong giai đoạn phát triển**

App5 hiện đang tập trung hoàn thiện nền tảng hệ thống và các module nghiệp vụ dùng chung.

Các chức năng, kiến trúc và tài liệu có thể tiếp tục được điều chỉnh trong quá trình phát triển.

## 14. Lộ trình phát triển

- [x] Xây dựng kiến trúc hệ thống cốt lõi.
- [x] Xác thực và quản lý người dùng.
- [x] Phân quyền truy cập theo vai trò (RBAC).
- [x] Quản lý nhiều công ty.
- [x] Quản lý chi nhánh và nhóm.
- [ ] Quản lý quy trình công việc (Workflow).
- [ ] Quản lý phê duyệt (Approval).
- [x] Nhật ký thao tác và lịch sử thay đổi dữ liệu.
- [ ] Phát triển các module nghiệp vụ dùng chung.
- [ ] Phát triển các module nghiệp vụ ERP.
- [ ] Hoàn thiện tài liệu và dữ liệu mẫu.
- [ ] Tối ưu triển khai trong môi trường thực tế.

## 15. Đóng góp cho dự án

App5 hoan nghênh sự tham gia của cộng đồng lập trình viên và doanh nghiệp.

Bạn có thể đóng góp thông qua:

- Báo cáo lỗi (Bug Report).
- Đề xuất tính năng (Feature Request).
- Cải thiện mã nguồn.
- Hoàn thiện tài liệu.
- Phát triển module mới.
- Kiểm thử và đánh giá bảo mật.

Vui lòng đọc `CONTRIBUTING.md` trước khi gửi Pull Request.

## 16. Giấy phép

App5 được phát hành theo giấy phép **Apache License 2.0**.

Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## 17. Cộng đồng

App5 được phát triển với định hướng trở thành nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở dành cho cộng đồng Việt Nam.

Chúng tôi chào đón các lập trình viên, doanh nghiệp và tổ chức cùng tham gia đóng góp, sử dụng và phát triển hệ sinh thái App5.
