# App5 ERP

**Nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở**

App5 là nền tảng quản lý doanh nghiệp được xây dựng theo kiến trúc **Modular Monolith**, giúp doanh nghiệp quản lý tập trung dữ liệu, người dùng, phân quyền, quy trình và các hoạt động nghiệp vụ trên một hệ thống thống nhất.

App5 hướng đến khả năng triển khai linh hoạt, hoạt động hoàn toàn trong mạng nội bộ (Offline/LAN), hỗ trợ nhiều công ty, chi nhánh, bộ phận và nhóm, đồng thời cho phép mở rộng thành hệ thống ERP theo nhu cầu thực tế của doanh nghiệp.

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

App5 cung cấp một nền tảng quản lý tập trung, giúp doanh nghiệp:

- Sử dụng nền tảng mã nguồn mở, không mất chi phí bản quyền phần mềm.
- Triển khai trên hạ tầng sẵn có của doanh nghiệp.
- Quản lý nhiều công ty trên cùng một hệ thống.
- Tổ chức dữ liệu theo cấu trúc Công ty → Chi nhánh → Bộ phận → Nhóm.
- Quản lý tập trung người dùng, vai trò và quyền hạn.
- Kiểm soát quyền truy cập theo chức năng và phạm vi tổ chức.
- Theo dõi nhật ký thao tác và lịch sử thay đổi dữ liệu.
- Xây dựng và quản lý quy trình công việc, phê duyệt.
- Phát triển thêm các module nghiệp vụ mà không phải xây dựng lại nền tảng.
- Chủ động quản lý dữ liệu và hệ thống trong mạng nội bộ, không bắt buộc kết nối Internet.

Mục tiêu là giúp doanh nghiệp chủ động sở hữu, triển khai, tùy chỉnh và phát triển hệ thống quản lý của mình.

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
- Xác thực hai lớp (TOTP) tùy chọn, có mã QR và mã dự phòng, chạy offline.
- Chống dò mật khẩu theo IP và theo tài khoản.
- Phân quyền truy cập theo vai trò (RBAC).
- Phân quyền theo phạm vi tổ chức.
- Quản lý quy trình công việc (Workflow).
- Quản lý phê duyệt (Approval).
- Quản lý thông báo tập trung (Notification).
- Quản lý quy tắc đánh số chứng từ (Numbering).
- Quản lý tập tin và tài liệu.
- Nhập và xuất dữ liệu.
- Quản lý email và hàng đợi gửi email.
- Sao lưu và phục hồi dữ liệu.
- Giám sát hệ thống (Monitoring).
- Tìm kiếm tập trung (Search).
- Bộ nhớ đệm tập trung (Cache).
- Báo cáo và phân tích dữ liệu (Report).
- Trợ lý AI: hỏi đáp dữ liệu, dự báo, trích xuất tài liệu; có engine nội bộ chạy offline.
- Tích hợp hệ thống ngoài qua REST (Integration).
- Cổng API dùng API key/token (API).
- Lập lịch tác vụ tự động (Scheduler).
- Trường dữ liệu tùy chỉnh (Custom Fields).
- Chính sách bảo mật và phát hiện bất thường (Security).
- Bảo trì hệ thống (Maintenance).
- Nhật ký thao tác (Operation Log).
- Nhật ký thay đổi dữ liệu (Data Change Log).
- Xóa mềm (Soft Delete) và khôi phục dữ liệu.
- Hỗ trợ đa ngôn ngữ.
- Triển khai nội bộ, hoạt động ngoại tuyến (Offline).

---

## 5. Công nghệ sử dụng

| Thành phần | Công nghệ / Phiên bản |
|---|---|
| Backend Framework | Phalcon 5.24 |
| Ngôn ngữ lập trình | PHP 8.5 |
| Database | MariaDB 10.11 (môi trường phát triển hiện chạy MySQL 8.0.18) |
| Frontend | AdminLTE 4.10.5 |
| CSS Framework | Bootstrap (tích hợp trong assets) |
| Icons | Bootstrap Icons |
| Mã QR | qrcode-generator (MIT), đặt tại `public/assets/qrcode` |
| Kiến trúc | Modular Monolith |
| Web Server | Apache |
| Môi trường triển khai | XAMPP / LAMP |
| Hệ điều hành | Windows / Linux |

### 5.1. PHP Extensions

Các PHP extensions cần thiết:

- `phalcon`
- `gd`
- `mbstring`
- `pdo_mysql`
- `zip` (phục vụ đọc/ghi XLSX)
- `openssl` (mã hóa mật khẩu SMTP, API key và bí mật kết nối)
- `curl` (bắt buộc cho SYS020; nên có cho COM006 khi gọi mô hình AI bên ngoài)

Công cụ dòng lệnh tùy chọn, chỉ cần khi COM006 đọc PDF hoặc ảnh (phải có trong `PATH` và PHP được phép dùng `proc_open`):

- `pdftotext`, `pdftoppm` (Poppler): đọc PDF.
- `tesseract` (kèm gói ngôn ngữ `vie`): OCR ảnh và PDF quét.

Apache cần bật `mod_rewrite` và cấu hình `AllowOverride All`.

### 5.2. Yêu cầu hạ tầng

App5 có thể triển khai trên máy tính cá nhân, máy chủ nội bộ hoặc máy chủ Linux.

Khuyến nghị:

- Máy chủ có khả năng chạy Apache, PHP và MariaDB.
- Dung lượng lưu trữ phù hợp với dữ liệu và nhật ký phát sinh.
- Có mạng LAN nếu nhiều người dùng truy cập đồng thời.
- Có cơ chế sao lưu cơ sở dữ liệu và dữ liệu hệ thống.
- Thư mục `storage/` có quyền đọc và ghi phù hợp.

Cấu hình máy chủ cụ thể phụ thuộc vào số lượng người dùng, mức độ truy cập đồng thời và khối lượng dữ liệu.

### 5.3. Khả năng hoạt động Offline

App5 được thiết kế để vận hành trong mạng nội bộ mà không bắt buộc kết nối Internet:

- AdminLTE, Bootstrap, Bootstrap Icons và thư viện mã QR được lưu trực tiếp trong `public/assets`.
- Không phụ thuộc CDN.
- CAPTCHA được tạo nội bộ bằng GD.
- Cache sử dụng hệ thống tập tin, không cần Redis hoặc Memcached.
- Email có thể sử dụng SMTP nội bộ hoặc chế độ ghi nhật ký.
- Monitoring có thể theo dõi hệ thống nội bộ.
- Các chức năng nghiệp vụ cốt lõi không yêu cầu dịch vụ Cloud.
- AI mặc định dùng engine nội bộ, không gửi dữ liệu ra ngoài; có thể nối Ollama trong mạng LAN. Chỉ cần Internet khi bật nhà cung cấp Cloud.

---

## 6. Kiến trúc hệ thống

App5 sử dụng kiến trúc **Modular Monolith**, gồm một ứng dụng và một cơ sở dữ liệu tập trung.

Các module được tổ chức độc lập theo từng lĩnh vực, sử dụng chung các thành phần nền tảng.

### 6.1. Cấu trúc tổ chức

**Công ty → Chi nhánh → Bộ phận → Nhóm**

Mỗi dữ liệu nghiệp vụ được gắn với phạm vi tổ chức tương ứng thông qua `node_id` để kiểm soát truy cập.

### 6.2. Phân nhóm module

- `sys`: Nhóm module hệ thống, cung cấp các chức năng dùng chung trên toàn nền tảng.
- `com`: Nhóm module dùng chung giữa các nghiệp vụ (thông báo, tìm kiếm, tập tin, tài liệu, báo cáo, AI).
- `bsn`: Nhóm module nghiệp vụ, triển khai các hoạt động quản lý và vận hành doanh nghiệp.

### 6.3. Nguyên tắc kiến trúc

- Các module được tổ chức độc lập, có phạm vi chức năng rõ ràng.
- Các chức năng dùng chung được xây dựng tại `app/core`.
- Module nghiệp vụ sử dụng lại các dịch vụ hệ thống thay vì tự xây dựng lại.
- Cơ sở dữ liệu được quản lý tập trung.
- Bảng dữ liệu được phân biệt bằng tiền tố module.
- Quyền truy cập và phạm vi dữ liệu được kiểm tra ở Backend.
- Giao diện được tổ chức thống nhất theo AdminLTE.

---

## 7. Cài đặt trên XAMPP (Windows)

### Bước 1. Chuẩn bị môi trường

Cài đặt XAMPP có phiên bản PHP tương thích PHP 8.5 và MariaDB 10.11.

Cấu hình các PHP extensions trong `php.ini`:

```ini
extension=phalcon
extension=gd
extension=mbstring
extension=pdo_mysql
extension=zip
extension=openssl
extension=curl
```

Bật `mod_rewrite` trong Apache và cấu hình `AllowOverride All` cho thư mục `htdocs`.

### Bước 2. Đưa mã nguồn vào thư mục

Giải nén mã nguồn vào:

```text
C:\xampp\htdocs\app5
```

### Bước 3. Tạo cơ sở dữ liệu và nạp dữ liệu mẫu

Mở Command Prompt và chạy:

```bash
C:\xampp\mysql\bin\mysql -u root < database\schema.sql

C:\xampp\mysql\bin\mysql -u root < database\seed.sql
```

`schema.sql` và `seed.sql` đã bao gồm SYS001–SYS025 (trừ 008, 010, 011, 012, 016, 018, 019, 023), COM001–COM008 và BSN001, không cần chạy thêm các file `upgrade_*.sql`.

**Cảnh báo:** `schema.sql` xóa và tạo lại các bảng (`DROP TABLE`). Chỉ dùng khi cài mới; với hệ thống đang có dữ liệu, xem mục 16.

### Bước 4. Cấu hình kết nối

Chỉnh sửa thông tin kết nối cơ sở dữ liệu tại:

```text
app/config/config.php
```

Kiểm tra:

- `db.username`
- `db.password`
- `app_url`: địa chỉ thật của hệ thống (ví dụ `https://erp.congty.local`), dùng cho liên kết trong email đặt lại mật khẩu. Nếu để `null`, liên kết lấy theo header `Host` do người gửi yêu cầu quyết định (không an toàn).
- `hsts`: số giây HSTS, `0` là tắt; chỉ bật khi toàn bộ máy chủ chạy HTTPS.

### Bước 5. Khởi động ứng dụng

Bật Apache và MariaDB trong XAMPP.

Truy cập:

<http://localhost/app5>

### Lưu ý

- Thư mục `storage/` (sessions, cache, logs) phải có quyền ghi.
- Khi triển khai thực tế, đặt `debug => false`.
- Thay đổi mật khẩu mặc định của các tài khoản mẫu.
- Trên Linux, cấu hình DocumentRoot trỏ vào `app5/public`; khi đó `base_uri` tự nhận là `/`.

---

## 8. Tài khoản mẫu

| Tài khoản | Mật khẩu | Vai trò | Ghi chú |
|---|---|---|---|
| `admin` | `Admin@123` | Quản trị hệ thống | Cho phép Internet |
| `xyz.admin` | `XyzAdmin@123` | Quản trị công ty XYZ | Phân quyền theo node |
| `manager.hcm` | `Manager@123` | Quản lý | Chi nhánh HCM, chỉ LAN |
| `staff.it` | `Staff@123` | Nhân viên | Phòng CNTT, chỉ LAN |
| `auditor` | `Auditor@123` | Kiểm toán nhật ký | Chỉ xem SYS005 |
| `abc.admin` | `AbcAdmin@123` | Quản trị công ty ABC | Workflow/Approval demo |
| `locked.user` | `Locked@123` | Tài khoản khóa | Minh họa tài khoản bị khóa |

Có thể đăng nhập bằng tên đăng nhập, email hoặc mã nhân viên.

Khi cài mới bằng `seed.sql`, các tài khoản này **phải đổi mật khẩu ở lần đăng nhập đầu**. Cơ sở dữ liệu đã cài từ trước không tự bật yêu cầu này.

**Cảnh báo:** Các tài khoản trên chỉ phục vụ mục đích thử nghiệm. Phải thay đổi mật khẩu trước khi đưa vào sử dụng thực tế.

---

## 9. Cấu trúc mã nguồn

```text
app/
  config/
    config.php
    modules.php
    hooks.php
    groups.php
    attachables.php
    entities.php
    search.php
    cache.php
    reports.php
    customfields.php
    scheduler.php

  core/
    Bootstrap
    Repo
    Auth
    Acl
    Lang
    Format
    Logger
    Csrf
    Captcha
    Mailer
    Workflow
    Approval
    Notify
    Numbering
    Cache
    Search
    Files
    Documents
    BaseController
    CrudController
    Report/
    Io/
    Mail/
    Backup/
    Monitor/
    Ai/
    Integration/
    Api/
    Scheduler/
    CustomFields/
    Security/        (Sec.php, Totp.php)
    Maint/

  modules/
    sys001/
    sys002/
    sys003/
    ...
    sys025/
    com001/
    ...
    com008/
    bsn001/

  views/
    layouts/
    crud/
    ...

database/
  schema.sql
  seed.sql
  upgrade_sys006_sys007.sql
  upgrade_sys008_sys009.sql
  upgrade_sys010_sys012.sql
  upgrade_sys013_sys014.sql
  upgrade_sys015_sys016.sql
  upgrade_sys017_sys018.sql
  upgrade_sys019.sql
  upgrade_sys019_gemini.sql
  upgrade_sys020_sys025.sql
  upgrade_bsn001.sql
  upgrade_sys003_totp.sql
  upgrade_com001_com002.sql
  upgrade_com003_com004.sql
  upgrade_com005_com006.sql
  upgrade_com007_com008.sql
  upgrade_menu_app_groups.sql
  *_schema.sql            (cấu trúc bảng tách riêng theo module)

public/
  index.php
  assets/

bin/
  cron.php
  auto_cron.bat

storage/
  sessions/
  cache/
  files/
  backups/
  logs/
```

---

## 10. Các module (SYS, COM, BSN)

App5 hiện có 17 module hệ thống cung cấp nền tảng, 8 module dùng chung, và module nghiệp vụ đầu tiên BSN001 (Sản phẩm) làm mẫu tích hợp Workflow và Approval.

### 10.1. Quản lý ngôn ngữ và tổ chức

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS001 | Ngôn ngữ | `sys001languages`, `sys001keys`, `sys001translations` | Hỗ trợ đa ngôn ngữ (vi, en, zh-TW); ngôn ngữ mặc định và ngôn ngữ riêng từng người dùng; quản lý từ khóa, bản dịch; nhập/xuất JSON; định dạng ngày, số và tiền tệ theo ngôn ngữ. |
| SYS002 | Cây tổ chức | `sys002nodes` | Quản lý Công ty → Chi nhánh → Bộ phận → Nhóm trong một bảng; quan hệ cha-con, mã, trạng thái, chuyển nhánh và tự cập nhật path/level. |

### 10.2. Quản lý người dùng, phân quyền và kiểm soát

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS003 | Người dùng | `sys003users`, `sys003user_nodes`, `sys003sessions`, `sys003login_history`, `sys003password_resets`, `sys003recovery_codes`, `sys003settings` | Tạo, sửa, khóa, mở khóa; đăng nhập, đăng xuất; CAPTCHA; quên mật khẩu qua email; quản lý phiên đăng nhập có thời hạn và có thể thu hồi; kiểm soát LAN/Internet theo tài khoản; hồ sơ cá nhân, lịch sử đăng nhập; người dùng thuộc một hoặc nhiều node; xác thực hai lớp tùy chọn; tài khoản cấp mới phải đổi mật khẩu ở lần đăng nhập đầu. |
| SYS004 | Phân quyền | `sys004roles`, `sys004permissions`, `sys004role_permissions`, `sys004user_roles` | Quản lý vai trò và kế thừa vai trò; quyền `module.chức_năng.thao_tác` (Xem/Thêm/Sửa/Xóa/Duyệt); ma trận quyền; gán nhiều vai trò theo phạm vi node; kiểm tra quyền tại Backend và Frontend. |
| SYS005 | Nhật ký | `sys005operation_logs`, `sys005data_logs` | Operation Log và Data Change Log; lưu dữ liệu trước/sau dạng JSON; tìm kiếm, lọc, xuất CSV; trigger MariaDB hỗ trợ chặn UPDATE/DELETE. |

### 10.3. Workflow, Approval và Numbering

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS006 | Quy trình (Workflow) | `sys006workflows`, `sys006steps`, `sys006transitions`, `sys006instances`, `sys006tasks`, `sys006arrivals`, `sys006history` | Thiết kế quy trình theo loại chứng từ và phạm vi đơn vị; hỗ trợ Bắt đầu, Công việc, Phê duyệt, Rẽ nhánh điều kiện, Tách song song, Hợp nhất, Kết thúc; chuyển tiếp có điều kiện; giao người xử lý theo người gửi/người dùng/vai trò/đơn vị; kiểm tra thiết kế trước khi kích hoạt; sao chép phiên bản; theo dõi lượt chạy, lịch sử và Công việc của tôi. |
| SYS007 | Phê duyệt (Approval) | `sys007policies`, `sys007policy_levels`, `sys007requests`, `sys007request_levels`, `sys007history` | Chính sách theo loại chứng từ; nhiều cấp phê duyệt tuần tự; ngưỡng số tiền; người duyệt theo người dùng/vai trò/đơn vị; chế độ một người hoặc tất cả; Duyệt/Từ chối/Yêu cầu chỉnh sửa và gửi lại; hủy yêu cầu; chặn tự duyệt; hộp thư Chờ tôi duyệt và lịch sử đầy đủ. |
| SYS009 | Đánh số (Numbering) | `sys009rules`, `sys009counters`, `sys009issued` | Quy tắc mã với tiền tố, hậu tố, `{NODE}`, ngày `YYYY/YY/MM/DD`, ký tự ngăn cách, độ dài số, số bắt đầu, bước tăng; đặt lại theo năm/tháng/ngày; phạm vi công ty/đơn vị; cấp số nguyên tử, duy nhất; xem bộ đếm, đặt số kế tiếp và lịch sử mã đã cấp. |

### 10.4. Email, sao lưu và giám sát

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS013 | Email | `sys013accounts`, `sys013templates`, `sys013template_langs`, `sys013batches`, `sys013messages`, `sys013attempts`, `sys013settings` | Quản lý tài khoản SMTP; mã hóa mật khẩu AES-256-GCM; SSL/STARTTLS; hạn mức/ngày; kiểm tra kết nối; chế độ ghi nhật ký; mẫu email đa ngôn ngữ; hàng đợi gửi tự động, thử lại, gửi hàng loạt, hẹn giờ; lịch sử và chi tiết từng lần gửi; tích hợp Notification. |
| SYS014 | Sao lưu & Phục hồi (Backup & Recovery) | `sys014schedules`, `sys014backups`, `sys014restores` | Sao lưu CSDL, tập tin hoặc toàn bộ thành ZIP; bao gồm `database.sql`, `files/`, `manifest.json` có SHA-256; sao lưu thủ công/theo lịch; giữ N bản gần nhất; kiểm tra toàn vẹn và kiểm tra sâu bằng CSDL tạm; tải lên/tải về; phục hồi có bản sao lưu an toàn, chế độ bảo trì và tự quay về nếu lỗi. Chỉ quản trị hệ thống toàn quyền được sử dụng. |
| SYS015 | Giám sát (Monitoring) | `sys015settings`, `sys015metrics`, `sys015perf`, `sys015slow`, `sys015checks`, `sys015incidents` | Theo dõi CPU, RAM, ổ đĩa, CSDL, thư mục lưu trữ, lỗi ứng dụng, thời gian phản hồi theo module và request chậm; dashboard thời gian thực; các phép kiểm tra có ngưỡng cảnh báo/nghiêm trọng; tự mở và đóng sự cố; gửi thông báo và email; lưu lịch sử tài nguyên và sự cố. |

### 10.5. Bộ nhớ đệm

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS017 | Bộ nhớ đệm (Cache) | `sys017settings`, `sys017namespaces`, `sys017stats`, `sys017rules`, `sys017logs` | Cache tập trung trên tập tin, không cần Redis/Memcached; TTL theo namespace; bật/tắt và giới hạn số mục; giới hạn dung lượng toàn cục; tự xóa khi bảng nguồn thay đổi; xem/xóa từng mục; làm mới và dọn theo quy tắc; thống kê hit/miss; tích hợp cấu hình hệ thống, RBAC và báo cáo. |

### 10.6. Tích hợp, API và tác vụ tự động

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS020 | Tích hợp (Integration) | `sys020settings`, `sys020connections`, `sys020jobs`, `sys020runs`, `sys020inbox` | Kết nối REST với xác thực Basic/Bearer/API key; kiểm tra kết nối; đồng bộ đẩy (push) từ nguồn dữ liệu báo cáo hoặc kéo (pull) về hộp dữ liệu nhận; ánh xạ trường; chạy thủ công hoặc định kỳ; tự thử lại với thời gian chờ tăng dần; lịch sử và cảnh báo khi thất bại. |
| SYS021 | API | `sys021settings`, `sys021apis`, `sys021keys`, `sys021tokens`, `sys021logs` | Công bố API JSON chỉ đọc theo phiên bản; chọn trường được phép trả về; API key gắn với một người dùng và theo quyền của người đó; token ngắn hạn; giới hạn tần suất, hạn mức ngày, IP cho phép và ngày hết hạn theo key; nhật ký gọi API. |
| SYS022 | Lập lịch (Scheduler) | `sys022settings`, `sys022tasks`, `sys022runs` | Lập lịch theo khoảng phút, ngày, tuần, tháng, một lần hoặc chạy thủ công; tham số tác vụ; thử lại với thời gian chờ tăng dần; lịch sử kết quả; cảnh báo quản trị khi thất bại. |

### 10.7. Bảo mật và bảo trì

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS024 | Bảo mật (Security) | `sys024settings`, `sys024iprules`, `sys024events`, `sys024pwhistory` | Độ phức tạp, thời hạn và lịch sử mật khẩu; giới hạn phiên đồng thời; danh sách IP cho phép/chặn theo CIDR; phát hiện đăng nhập sai dồn dập, IP lạ, ngoài giờ và xóa hàng loạt; xử lý sự kiện bảo mật; quản lý phiên; kiểm kê bí mật và xoay khóa mã hóa. |
| SYS025 | Bảo trì (Maintenance) | `sys025settings`, `sys025windows`, `sys025logs` | Lịch bảo trì ở chế độ thông báo hoặc chặn truy cập; báo trước cho người dùng; kiểm tra sức khỏe hệ thống sau bảo trì bằng bộ kiểm tra của SYS015; dọn tập tin tạm và phiên cũ; lịch sử bảo trì và nâng cấp. |

### 10.8. Module dùng chung

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| COM001 | Thông báo (Notification) | `com001notifications`, `com001recipients` | Chuông thông báo và hộp thư; chưa đọc/đã đọc, lọc, ẩn; gửi thủ công đến người dùng/vai trò/đơn vị (kèm đơn vị con)/toàn hệ thống; kiểm soát phạm vi; theo dõi tỷ lệ đã đọc; thu hồi và khôi phục; thông báo đa ngôn ngữ tự phát sinh từ Workflow, Approval và các chức năng hệ thống. |
| COM002 | Tìm kiếm (Search) | `com002settings`, `com002sources`, `com002index`, `com002saved`, `com002logs` | Tìm kiếm tập trung nhiều module; chế độ thông minh/chính xác/chứa/nâng cao; không phân biệt dấu tiếng Việt; lọc theo loại/đơn vị/ngày; gợi ý khi gõ; lưu bộ lọc; nhật ký từ khóa không có kết quả; kết quả luôn tuân thủ quyền truy cập của người dùng; chỉ mục cập nhật qua cron hoặc từ module nghiệp vụ. |
| COM003 | Tập tin (File) | `com003types`, `com003files`, `com003acl`, `com003access_logs` | Kho tập tin tập trung ngoài web root (`storage/files`), tên ngẫu nhiên; tải lên nhiều tập tin; tải về/xem trước; xóa mềm và khôi phục; quản lý loại tập tin, đuôi và dung lượng tối đa; chặn file thực thi, kiểm tra đuôi kép và MIME; chia sẻ theo người dùng/vai trò/đơn vị với quyền xem, tải, quản lý; nhật ký truy cập; tập tin đính kèm kế thừa quyền bản ghi cha. |
| COM004 | Tài liệu (Document) | `com004categories`, `com004documents`, `com004versions`, `com004acl`, `com004history` | Danh mục dạng cây; soạn thảo trực tiếp hoặc đính kèm tập tin; mỗi lần lưu tạo phiên bản; xem lại và khôi phục bằng cách tạo phiên bản mới; quản lý lịch sử; tự cấp số bằng SYS009; phân loại công khai/nội bộ/mật; chia sẻ xem/sửa/chia sẻ/duyệt; luồng nháp → chờ duyệt → đã duyệt → lưu trữ; tìm kiếm và lọc. |
| COM005 | Báo cáo (Report) | `com005settings`, `com005templates`, `com005access`, `com005runs` | Xây dựng mẫu báo cáo dùng chung; chọn nguồn dữ liệu, cột, bộ lọc, tham số, nhóm, thống kê, sắp xếp và biểu đồ; hỗ trợ dữ liệu tổng hợp xuyên module; không sử dụng SQL tự do; luôn áp dụng quyền xem của module nguồn; chia sẻ mẫu; xuất Excel/PDF/CSV/JSON; lịch sử chạy và cache kết quả qua SYS017. |
| COM006 | AI | `com006settings`, `com006models`, `com006model_roles`, `com006quotas`, `com006usage`, `com006conversations`, `com006messages`, `com006schemas`, `com006docs` | Hỏi đáp và tra cứu dữ liệu theo quyền người dùng; phân tích và dự báo chuỗi thời gian theo tháng; nhận diện loại tài liệu và trích xuất trường theo lược đồ (mẫu có sẵn: hóa đơn, hợp đồng, đơn đặt hàng); quản lý mô hình `builtin`, OpenAI và tương thích, Ollama, Anthropic, Google Gemini; giới hạn mô hình theo vai trò; hạn mức yêu cầu/ngày, token/tháng, chi phí/tháng; thống kê sử dụng và chi phí. |
| COM007 | Nhập/Xuất (Import/Export) | `com007jobs`, `com007job_rows` | Nhập CSV/TSV/JSON/XLSX; chạy thử xác thực, báo lỗi từng dòng và xuất báo cáo lỗi; nhập trong giao dịch với chế độ chỉ thêm/chỉ cập nhật/thêm-hoặc-cập nhật; xử lý lỗi theo cấu hình; xuất CSV/TSV/XLSX/PDF/JSON theo phạm vi quyền; tập tin mẫu; lưu lịch sử và tập tin nguồn/kết quả qua COM003. |
| COM008 | Trường tùy chỉnh (Custom Fields) | `com008fields`, `com008values` | Thêm trường mà không đổi cấu trúc bảng; các kiểu văn bản, văn bản dài, số, ngày, danh sách, hộp kiểm, email, điện thoại; bắt buộc, giá trị mặc định, thứ tự, gợi ý; điều kiện hiển thị `ma=giá trị` hoặc `ma!=giá trị`. |

### 10.9. Module nghiệp vụ mẫu

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| BSN001 | Sản phẩm | `bsn001settings`, `bsn001node_settings`, `bsn001products` | Quản lý sản phẩm theo đơn vị; tìm kiếm, lọc trạng thái, xóa mềm và khôi phục; gửi duyệt, gửi lại, thu hồi; cấu hình từng đơn vị có cần phê duyệt hay không. |

**Cách xử lý khi gửi duyệt**

| Chế độ | Điều kiện | Kết quả |
|---|---|---|
| `none` | Đơn vị không cần phê duyệt | Sản phẩm được duyệt ngay |
| `workflow` | Cần phê duyệt, bật "dùng quy trình" và có quy trình Active phù hợp | Chạy qua SYS006 |
| `approval` | Cần phê duyệt, các trường hợp còn lại | Gửi thẳng đến SYS007 |

- Cấu hình của đơn vị được kế thừa từ đơn vị cha gần nhất có thiết lập; nếu không có thì dùng giá trị mặc định của module.
- Trạng thái: `draft`, `pending`, `approved`, `rejected`, `revision`, `cancelled`.
- Chỉ sửa được khi ở trạng thái nháp, bị từ chối, yêu cầu chỉnh sửa hoặc đã hủy. Không xóa được khi đang chờ duyệt.
- Mã sản phẩm là duy nhất trên toàn hệ thống, kể cả sản phẩm đã xóa mềm.
- Kết quả được trả về qua `Svc::onApproval` và `Svc::onWorkflow`, khai báo trong `app/config/hooks.php`.

Dữ liệu mẫu: chính sách `BSN001_PRODUCT` (Quản lý duyệt; giá từ 10 triệu thêm cấp Quản trị công ty), quy trình `WF_BSN001_PRODUCT` (Duyệt → Kiểm tra dữ liệu chuẩn → Kết thúc), sản phẩm `SP-001`, `SP-002`.

BSN001 hiện chưa tích hợp đánh số (SYS009), tập tin đính kèm (COM003), nhập/xuất (COM007), tìm kiếm (COM002), báo cáo (COM005) và trường tùy chỉnh (COM008).

---

## 11. Các chức năng dùng chung giữa các module

### 11.1. Workflow và Approval

Các module nghiệp vụ sử dụng trực tiếp chức năng Workflow và Approval mà không phải tự xây dựng lại cơ chế xử lý.

**Khởi chạy Workflow:**

```php
$instanceId = \App\Core\Workflow::start([
    'doc_type' => 'bsn001.orders',
    'doc_id'   => $id,
    'title'    => 'Đơn hàng #1',
    'node_id'  => $nodeId,
    'payload'  => [
        'amount' => 15000000
    ]
]);
```

**Gửi yêu cầu Approval:**

```php
$requestId = \App\Core\Approval::submit([
    'doc_type' => 'bsn001.orders',
    'doc_id'   => $id,
    'title'    => 'Đơn hàng #1',
    'amount'   => 15000000,
    'node_id'  => $nodeId
]);
```

**Kiểm tra trạng thái:**

```php
$status = \App\Core\Approval::status(
    'bsn001.orders',
    $id
);
```

Quy trình và chính sách phê duyệt đang Active sẽ được xác định theo `doc_type` và đơn vị.

**Nhận kết quả:**

Khai báo callback tại `app/config/hooks.php`:

- Approval: `'doc_type' => 'Lớp::phươngThức'`, nhận `array $request, string $result`.
- Workflow: `'wf:doc_type' => 'Lớp::phươngThức'`, nhận `array $instance, string $status`.

Dữ liệu mẫu:

- Chính sách: `DEMO_EXPENSE`, `DEMO_L1`.
- Workflow: `WF_PURCHASE`.
- Loại quy trình: `demo.purchase`.
- Luồng xử lý: Phê duyệt → Nếu từ 10 triệu thì kiểm tra ngân sách và pháp lý song song → Thực hiện.

### 11.2. Notification

Gửi thông báo đến người dùng:

```php
\App\Core\Notify::toUsers(
    [3, 5],
    [
        'title' => 'Đơn hàng mới',
        'body' => '...',
        'category' => 'business',
        'level' => 'info',
        'link' => 'bsn001/orders/view/9'
    ]
);
```

Gửi theo đối tượng:

```php
\App\Core\Notify::toAudience('role', $roleId, [...]);
```

Các đối tượng hỗ trợ: `user`, `role`, `node` (bao gồm đơn vị con), `all`.

Thông báo sự kiện đa ngôn ngữ:

```php
\App\Core\Notify::event(
    $userIds,
    'nt.task_assigned',
    [
        'title' => '..',
        'step' => '..'
    ]
);
```

Nội dung hiển thị theo ngôn ngữ của người nhận.

### 11.3. Numbering

Cấp số chứng từ:

```php
$code = \App\Core\Numbering::next(
    'bsn001.orders',
    $nodeId,
    ['doc_id' => $id]
);
```

Ví dụ mã: `PO-202612-00001`.

Lưu ý:

- Gọi Numbering trong cùng giao dịch tạo chứng từ.
- Nếu giao dịch rollback thì số được trả lại, không bị thủng số.
- Quy tắc đặt lại phải có đủ thành phần ngày để tránh trùng mã.
- Sau khi đã cấp số, không thay đổi số bắt đầu, bước tăng hoặc chu kỳ đặt lại.

### 11.4. File và tập tin đính kèm

Tập tin được lưu ngoài web root tại `storage/files`.

Để tích hợp tập tin đính kèm với module nghiệp vụ:

1. Khai báo đối tượng trong `app/config/attachables.php`.

```php
'bsn001orders' => [
    'view' => fn($id, $uid) => bool,
    'edit' => fn($id, $uid) => bool,
    'node' => fn($id) => nodeId
]
```

2. Trong view:

```php
<?php
$this->partial('partials/attachments', [
    'refType' => 'bsn001orders',
    'refId' => $id,
    'back' => 'bsn001/orders/view/'.$id
]);
?>
```

3. Trong code có thể sử dụng:

```php
Files::store($_FILES['x'], [
    'ref_type' => 'bsn001orders',
    'ref_id' => $id,
    'node_id' => $nodeId
]);

Files::forRef($type, $id);

Files::can($file, 'download');
```

Tập tin đính kèm chỉ được xem/tải khi người dùng có quyền xem bản ghi cha.

### 11.5. Document

- Quyền xem/sửa/chia sẻ/duyệt được kiểm tra theo từng tài liệu qua `Documents::perms($doc)`.
- Thay đổi nội dung sử dụng `Documents::addVersion()`.
- Khôi phục nội dung tạo phiên bản mới.
- Phê duyệt tài liệu sử dụng quyền `com004.documents.approve`, không đi qua SYS007.
- Có thể sử dụng SYS009 để tự động cấp số tài liệu theo loại `com004.documents`.

### 11.6. Import/Export

Để tích hợp thêm đối tượng nhập/xuất:

- Viết lớp kế thừa `App\Core\Io\IoEntity`.
- Khai báo cột, khóa tự nhiên, phương thức `load`, `check`, `insert`, `update`.
- Đăng ký đối tượng trong `app/config/entities.php`.
- Tham khảo `app/core/Io/NodesEntity.php`.

Dữ liệu nhập luôn đi qua `check()` để đảm bảo quyền và điều kiện nghiệp vụ.

### 11.7. API (SYS021)

Xác thực bằng header `Authorization: Bearer <key hoặc token>` hoặc `X-API-Key: <key>`.

| Phương thức | Đường dẫn | Chức năng |
|---|---|---|
| GET | `/sys021/gateway` | Danh sách API mà key được dùng |
| POST | `/sys021/gateway/token` | Đổi key lấy token ngắn hạn (mặc định 3600 giây) |
| GET | `/sys021/gateway/data/{version}/{code}` | Đọc dữ liệu |

Tham số đọc dữ liệu: `page`, `size`, `fields`, `sort` (thêm `-` phía trước để giảm dần), `filter[trường]=giá trị`.

```bash
curl -H "X-API-Key: ak_..." "http://localhost/app5/sys021/gateway/data/v1/users?page=1&size=20&sort=-username"
```

- CSDL chỉ lưu SHA-256 của key, vì vậy phải lưu lại key ngay khi tạo.
- API hiện chỉ hỗ trợ đọc và truy cập tối đa 5.000 dòng đầu của mỗi truy vấn.
- Lỗi có dạng `{"error":{"code":"...","status":401}}`; vượt giới hạn trả về 429 kèm `Retry-After`.
- API mẫu: `users`, `nodes`, `documents` (phiên bản `v1`).

### 11.8. Integration (SYS020)

- **Push** lấy dữ liệu từ nguồn của COM005 theo quyền của người dùng được chọn (`run_as`), gửi theo lô dạng JSON.
- **Pull** đọc mảng JSON (hoặc mảng trong `items`, `data`, `results`) và lưu vào `sys020inbox`. Dữ liệu kéo về không tự ghi vào bảng nghiệp vụ; module nghiệp vụ phải tự xử lý.
- Ánh xạ trường (dùng cho push): mỗi dòng một cặp `trường_nguồn = trường_đích`.
- Lỗi kết nối, HTTP 5xx, 408 và 429 được thử lại; các lỗi 4xx khác được coi là lỗi cấu hình và không thử lại.

### 11.9. Scheduler (SYS022)

Để thêm tác vụ, khai báo phương thức tĩnh nhận `array $params` và trả về chuỗi kết quả trong `app/config/scheduler.php`:

```php
'bsn001.daily' => [\App\Modules\Bsn001\Jobs::class, 'daily', 'sch.h.bsn001_daily'],
```

Phần tử thứ ba là khóa dịch. Sau đó tạo tác vụ trong SYS022; tham số có dạng `ten=gia tri`, phân cách bằng `;` hoặc xuống dòng. Ném exception để báo thất bại.

### 11.10. Custom Fields (COM008)

1. Khai báo đối tượng trong `app/config/customfields.php`: mã => [bảng, khóa dịch, quyền sửa giá trị].
2. Với Controller kế thừa `CrudController`, đặt `protected string $cfEntity = 'ma_doi_tuong';` để trường tự hiển thị, kiểm tra và lưu cùng form.
3. Với form tự viết, dùng `CustomFields::render()`, `validate()` và `save()`.

Người dùng, đơn vị và danh mục tài liệu đã tích hợp vào form. Tài liệu và yêu cầu phê duyệt hiện nhập giá trị tại màn hình COM008.

### 11.11. AI (COM006)

```php
$model = \App\Core\Ai\Ai::pickModel($userId, $modelId);

if ($model && $model['provider'] !== 'builtin') {
    $r = \App\Core\Ai\Ai::call($userId, $model, 'summary', [
        ['role' => 'user', 'content' => \App\Core\Ai\Ai::mask($text)]
    ]);
    // $r['text'], $r['in'], $r['out'], $r['cost'], $r['ms']
}
```

- `Ai::call()` tự kiểm tra bật/tắt, hạn mức và ghi nhận chi phí; ném `AiException` khi lỗi.
- `Ai::call()` không tự che dữ liệu: gọi `Ai::mask()` để che email và số điện thoại trước khi gửi ra ngoài.
- Chatbot chỉ đọc dữ liệu người dùng được phép xem, không có khả năng ghi. Nếu mô hình ngoài lỗi, chatbot trả lời bằng kết quả nội bộ.
- Dự báo dùng phương pháp thống kê (tuyến tính, trung bình trượt, Holt, mùa vụ), không cần mô hình ngoài.
- Các mô hình ngoài trong dữ liệu mẫu đang tắt; cần nhập API key (nếu có), kiểm tra tên mô hình rồi bật.

---

## 12. Cron, Email, Backup, Security và Maintenance

Các chức năng nền cần chạy định kỳ được xử lý bởi:

```text
bin/cron.php
```

### 12.1. Cấu hình Cron

Các tác vụ gồm:

- Gửi email theo hàng đợi.
- Thử gửi lại email thất bại.
- Gửi email theo lịch.
- Sao lưu dữ liệu theo lịch.
- Thu thập số liệu Monitoring.
- Cập nhật chỉ mục Search.
- Gộp thống kê và chạy quy tắc Cache.
- Dọn lịch sử báo cáo.
- Dọn lịch sử AI.
- Chạy các tác vụ đến hạn của Scheduler (SYS022).

Tác vụ SYS022 có sẵn trong dữ liệu mẫu:

| Mã | Lịch | Chức năng |
|---|---|---|
| `INT_TICK` | Mỗi phút | Chạy tích hợp đến hạn (SYS020) |
| `MAINT_TICK` | Mỗi phút | Cập nhật lịch bảo trì, gửi thông báo trước (SYS025) |
| `SEC_SCAN` | 15 phút | Quét hành vi bất thường (SYS024) |
| `API_PURGE`, `INT_PURGE`, `SCH_PURGE` | Hằng ngày, 02:00–02:20 | Dọn nhật ký và lịch sử |
| `MAINT_CLEANUP` | Hằng ngày, 02:30 | Dọn dữ liệu tạm |

Tắt các tác vụ này sẽ làm phần tự động tương ứng ngừng chạy.

**Windows – Task Scheduler**

Thiết lập chạy mỗi phút:

```bash
C:\xampp\php\php.exe C:\xampp\htdocs\app5\bin\cron.php
```

**Linux – Crontab**

```bash
* * * * * php /đường/dẫn/app5/bin/cron.php
```

Không có cron thì email vẫn có thể gửi ngay sau mỗi yêu cầu nếu được bật trong SYS013, nhưng email hẹn giờ, thử lại và sao lưu theo lịch sẽ không hoạt động đúng theo thiết kế.

### 12.2. Email từ module nghiệp vụ

```php
\App\Core\Mail\Mail::fromTemplate(
    'MA_MAU',
    [
        [
            'email' => 'user@example.com',
            'name' => 'User',
            'lang' => 'vi'
        ]
    ],
    ['bien' => 'gia tri']
);
```

Hoặc sử dụng:

```php
Mail::enqueue([...]);
```

Mẫu email gắn với khóa thông báo (`event`) có thể tự động sử dụng khi `Notify::event()` phát sinh thông báo tương ứng.

### 12.3. Cấu hình địa chỉ hệ thống

Điền địa chỉ hệ thống trong SYS013, ví dụ:

```text
http://erp.congty.local/app5
```

Để các liên kết trong email gửi từ cron được tạo chính xác.

### 12.4. Lưu ý về Backup

- File sao lưu nằm tại `storage/backups`, bị chặn truy cập trực tiếp qua web.
- Bản sao lưu chứa dữ liệu của tất cả công ty, chỉ quản trị toàn quyền được phép truy cập.
- Không sao lưu `config.php` và khóa `storage/.appkey`.
- Phải tự lưu trữ hai thành phần này ở nơi an toàn.
- Mất khóa `.appkey` sẽ phải nhập lại mật khẩu SMTP.
- Khóa này cũng mã hóa API key của mô hình AI (COM006) và bí mật kết nối (SYS020); mất khóa thì phải nhập lại cả hai.
- Phục hồi cần quyền CREATE/DROP trên CSDL.
- Kiểm tra sâu cần thêm quyền CREATE DATABASE.
- Phục hồi chỉ ghi đè các bảng có trong bản sao lưu; các bảng `sys014*` không bị ảnh hưởng.

### 12.5. Xoay khóa mã hóa (SYS024)

- Chức năng xoay khóa mã hóa lại bí mật của SYS013, COM006, SYS020 bằng khóa mới và giữ khóa cũ tại `storage/.appkey.bak.<thời gian>`.
- Sao lưu CSDL trước khi xoay khóa và lưu lại `storage/.appkey` mới ở nơi an toàn.
- Bí mật trong bản sao lưu CSDL tạo trước khi xoay chỉ giải mã được bằng khóa cũ; giữ khóa cũ chừng nào còn cần các bản đó.
- Không đưa `storage/.appkey` và các file `.appkey.bak.*` lên Git (`.gitignore` đã loại trừ các file này).

### 12.6. Chế độ bảo trì (SYS025)

- Chế độ `block` trả về HTTP 503 cho người dùng đã đăng nhập, trừ quản trị hệ thống toàn quyền.
- Cổng API không bị chặn bởi chế độ này; tắt API trong cài đặt SYS021 nếu cần.
- Việc chặn áp dụng theo thời gian đã đặt (có thể trễ khoảng 30 giây do cache); thông báo trước và kiểm tra sau bảo trì cần cron.

---

## 13. Quy ước phát triển module nghiệp vụ mới

Ví dụ phát triển module `bsn001`. Có thể tham khảo mã nguồn thực tế tại `app/modules/bsn001` và `app/views/bsn001`.

### Bước 1. Tạo cấu trúc module

```text
app/modules/bsn001/
    Module.php
    Controllers/
```

Khai báo module trong `Bootstrap::$modules` và `app/config/modules.php`.

### Bước 2. Quy ước bảng dữ liệu

Bảng nghiệp vụ cần có:

| Cột | Ý nghĩa |
|---|---|
| `node_id` | Phạm vi tổ chức |
| `created_at` | Thời gian tạo |
| `created_by` | Người tạo |
| `updated_at` | Thời gian cập nhật |
| `updated_by` | Người cập nhật |
| `deleted_at` | Thời gian xóa mềm |
| `deleted_by` | Người thực hiện xóa |

### Bước 3. Xây dựng Controller

Controller kế thừa `CrudController`, khai báo:

- `$permFunc`
- `fields()`
- `columns()`

### Bước 4. Kiểm soát phạm vi dữ liệu

Sử dụng `scopeWhere()` với:

```php
di('acl')->scopeSql(
    'bsn001.products.view',
    't.node_id'
);
```

Đảm bảo dữ liệu được lọc theo công ty, chi nhánh, bộ phận và nhóm.

### Bước 5. Đồng bộ quyền

Vào:

**Phân quyền → Quyền → Đồng bộ quyền**

Sau đó gán quyền cho các vai trò tương ứng.

### Bước 6. Ghi dữ liệu

Mọi thao tác ghi dữ liệu sử dụng:

```php
Repo::insert();
Repo::update();
Repo::softDelete();
```

Các thao tác này tích hợp cơ chế xóa mềm, Audit và Data Change Log.

---

## 14. Quy ước tổ chức menu hệ thống

App5 sử dụng cấu trúc menu bên trái gồm 3 cấp:

**Nhóm → Module → Chức năng**

### 14.1. Nguyên tắc phân nhóm

Nhóm menu mặc định được xác định từ tiền tố mã module:

- `sys001`, `sys002`...: Nhóm Hệ thống (`sys`).
- `com001`, `com002`...: Nhóm Dùng chung (`com`).
- `bsn001`, `bsn002`...: Nhóm Nghiệp vụ (`bsn`).

Khi phát triển module mới, hệ thống có thể tự xác định nhóm theo tiền tố mà không cần cấu hình bổ sung.

### 14.2. Tùy chỉnh nhóm menu

Nếu module cần thuộc một nhóm riêng, khai báo:

```php
'group' => 'ten'
```

Trong `app/config/modules.php`.

Sau đó:

- Khai báo nhóm, icon và nhãn trong `app/config/groups.php`.
- Bổ sung khóa dịch `group.ten` trong từ điển ngôn ngữ.

### 14.3. Thứ tự hiển thị

- Nhóm trên header theo thứ tự khai báo trong `app/config/groups.php`: **Nghiệp vụ → Dùng chung → Hệ thống**. Khi chưa chọn nhóm, ứng dụng mở nhóm đầu tiên mà người dùng có quyền.
- Module trong sidebar theo thứ tự khai báo trong `app/config/modules.php`:
  - Dùng chung: Thông báo, Tập tin, Tài liệu, Tìm kiếm, Báo cáo, Nhập/Xuất, Trường tùy chỉnh, AI.
  - Hệ thống: Cơ cấu tổ chức, Người dùng, Phân quyền, Bảo mật, Quy trình, Phê duyệt, Đánh số, Ngôn ngữ, Email, Tích hợp, API, Tác vụ tự động, Giám sát, Nhật ký, Cache, Sao lưu & Phục hồi, Bảo trì.

### 14.4. Kiểm soát hiển thị menu

- Module không có chức năng mà người dùng được phép xem sẽ tự động ẩn.
- Nhóm không có module được phép xem cũng tự động ẩn.
- Các chức năng bên trong module được lọc theo quyền truy cập.
- Có ô **Tìm menu...** để tìm nhanh theo tên module hoặc chức năng.

---

## 15. Các cơ chế bảo mật

Các cơ chế bảo mật đã được triển khai:

- Mật khẩu được băm bằng bcrypt.
- Chống dò mật khẩu: sai `max_failed_attempts` lần (mặc định 5) từ một IP thì chặn IP đó với tài khoản đó; nhiều IP cùng dò thì khóa tạm tài khoản (`account_fail_max`, mặc định 20); một IP sai đủ `ip_fail_max` lần trong `ip_fail_window` phút thì bị chặn (mặc định 20 lần / 15 phút). Các trường hợp từ chối dùng chung một thông báo.
- Giới hạn yêu cầu đặt lại mật khẩu theo tài khoản và theo IP (`ip_reset_max`, mặc định 10 mỗi giờ); nội dung email chứa liên kết được xóa khỏi lịch sử sau khi gửi.
- Xác thực hai lớp TOTP (tùy chọn) tại **Hồ sơ → Xác thực hai lớp**: quét mã QR hoặc nhập khóa, lưu 10 mã dự phòng. Tắt hoặc tạo lại mã cần cả mật khẩu và mã; quản trị có quyền cao hơn hoặc ngang có thể tắt giúp khi người dùng mất thiết bị. Đồng hồ máy chủ lệch quá 30 giây sẽ làm mã bị từ chối.
- Đổi email trong hồ sơ cần nhập mật khẩu hiện tại.
- CAPTCHA sử dụng một lần.
- CSRF cho mọi yêu cầu POST.
- Xuất CSV có cơ chế chống CSV Injection.
- Phiên đăng nhập lưu trong database (`sys003sessions`), có thể thu hồi.
- Đổi hoặc đặt lại mật khẩu sẽ thu hồi các phiên khác.
- Chống leo thang đặc quyền: chỉ cấp được quyền/vai trò mà người dùng đang có; không sửa, khóa, xóa hay đặt lại mật khẩu của người có quyền cao hơn mình; API key và tác vụ tích hợp chỉ chạy dưới tên người mình quản lý được.
- Cấu hình dùng chung toàn hệ thống chỉ sửa được khi quyền có phạm vi toàn hệ thống.
- Tên action trên URL phải đúng chữ hoa/thường, tránh lách kiểm tra quyền.
- Header `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, CSP `frame-ancestors`; cookie phiên `HttpOnly`, `SameSite=Lax`, thêm `Secure` khi chạy HTTPS; HSTS tùy chọn.
- Không cho phép người dùng tự gán vai trò cho chính mình.
- Token đặt lại mật khẩu được lưu dạng SHA-256, sử dụng một lần và có thời hạn.
- Mật khẩu SMTP được mã hóa AES-256-GCM.
- Tập tin được lưu ngoài web root.
- Sao lưu và phục hồi chỉ dành cho quản trị toàn quyền.
- Kiểm tra chống zip-slip khi phục hồi dữ liệu.

Bổ sung từ COM006 và SYS020–SYS024:

- API key của mô hình AI và bí mật kết nối tích hợp cũng được mã hóa AES-256-GCM.
- Key và token của cổng API chỉ lưu dạng SHA-256; quyền theo người dùng gắn với key.
- Chính sách mật khẩu, giới hạn phiên, danh sách IP và cảnh báo hành vi bất thường cấu hình tại SYS024. Địa chỉ loopback luôn được phép để tránh tự khóa máy chủ.
- Chatbot che email và số điện thoại trong câu hỏi hiện tại và dữ liệu ngữ cảnh trước khi gửi đến mô hình ngoài (`mask_pii`, mặc định bật). Lịch sử hội thoại gửi kèm và văn bản tài liệu cần trích xuất chưa được che; với tài liệu nhạy cảm nên dùng engine nội bộ hoặc mô hình trong LAN.
- Kết nối AI và tích hợp chỉ cho phép HTTP/HTTPS, không theo chuyển hướng và chặn địa chỉ link-local/metadata.

### 15.1. Cấu hình Email

Mặc định:

```php
mail.enabled = false;
```

Khi chưa bật SMTP, nội dung email được ghi vào:

```text
storage/logs/mail.log
```

Có thể cấu hình SMTP nội bộ trong SYS013 hoặc `app/config/config.php` theo cơ chế dự phòng.

**Lưu ý:** Các cơ chế trên không thay thế việc kiểm thử bảo mật tổng thể trước khi đưa hệ thống vào vận hành thực tế.

---

## 16. Nâng cấp cơ sở dữ liệu

Nếu đang sử dụng cơ sở dữ liệu của phiên bản 5 module, thực hiện nâng cấp lần lượt:

```text
database/upgrade_sys006_sys007.sql
database/upgrade_sys008_sys009.sql
database/upgrade_sys010_sys012.sql
database/upgrade_sys013_sys014.sql
database/upgrade_sys015_sys016.sql
database/upgrade_sys017_sys018.sql
database/upgrade_sys019.sql
database/upgrade_sys020_sys025.sql
database/upgrade_bsn001.sql
database/upgrade_sys003_totp.sql
database/upgrade_com001_com002.sql
database/upgrade_com003_com004.sql
database/upgrade_com005_com006.sql
database/upgrade_com007_com008.sql
database/upgrade_menu_app_groups.sql
```

- `upgrade_sys003_totp.sql` (xác thực hai lớp) phải chạy **trước khi** dùng mã nguồn mới, nếu không đăng nhập có thể lỗi vì thiếu cột và bảng.
- Nếu đã cài một phần, chỉ chạy tiếp từ file tương ứng với module còn thiếu.
- `upgrade_sys019_gemini.sql` chỉ cần khi đã cài AI (SYS019, nay là COM006) từ trước lúc có Google Gemini; bản `upgrade_sys019.sql` hiện tại đã bao gồm.
- Dữ liệu mẫu trong `upgrade_sys006_sys007.sql` và `upgrade_bsn001.sql` dùng ID cố định cho chính sách và quy trình. Nếu hệ thống đã có chính sách hoặc quy trình tự tạo, hãy xóa phần `DU LIEU MAU` trước khi chạy để tránh cấp duyệt hoặc bước mẫu gắn nhầm vào bản ghi có sẵn.

`upgrade_com001_com002.sql` chuyển SYS008 thành COM001 và SYS016 thành COM002 (đổi tên bảng, giữ dữ liệu và quyền đã gán). Sau khi chạy file này, không chạy lại `upgrade_sys008_sys009.sql` và `upgrade_sys015_sys016.sql` vì sẽ tạo lại bảng cũ rỗng.

`upgrade_com003_com004.sql` (chạy sau file trên) chuyển SYS010 thành COM003 và SYS011 thành COM004. Sau đó không chạy lại `upgrade_sys010_sys012.sql`.

`upgrade_com005_com006.sql` (chạy sau file trên) chuyển SYS018 thành COM005 và SYS019 thành COM006. Sau đó không chạy lại `upgrade_sys017_sys018.sql` và `upgrade_sys019*.sql`.

`upgrade_com007_com008.sql` (chạy sau cùng) chuyển SYS012 thành COM007 và SYS023 thành COM008. Sau đó không chạy lại phần tương ứng trong `upgrade_sys010_sys012.sql` và `upgrade_sys020_sys025.sql`.

**Sau khi chạy các file `upgrade_com*`:** xóa cache (các file `*.cache` trong `storage/cache/data` và `storage/cache/lang_*.php`), nếu không người dùng có thể gặp lỗi 403 do cache quyền cũ.

Các file nâng cấp được thiết kế để có thể chạy lại an toàn. Phần dữ liệu mẫu ở cuối file là tùy chọn.

Nếu giao diện chưa hiện bản dịch mới sau khi import, xóa `storage/cache/lang_*.php`.

**Khuyến nghị:** Sao lưu cơ sở dữ liệu trước khi thực hiện bất kỳ thao tác nâng cấp nào trên hệ thống đang vận hành.

---

## 17. Một số giới hạn và lưu ý kỹ thuật

- Nhập dữ liệu tối đa 20.000 dòng mỗi lần.
- Dung lượng tải lên phụ thuộc `upload_max_filesize` và `post_max_size` trong `php.ini`.
- Đọc/ghi XLSX cần PHP extension `zip`.
- PDF sử dụng phông DejaVu Sans nhúng sẵn để hỗ trợ tiếng Việt; chữ Hán không có trong phông này.
- Search sử dụng chỉ mục để tối ưu truy vấn; có thể cấu hình `innodb_ft_min_token_size=2` trong `my.ini`.
- Cache lưu trên tập tin tại `storage/cache/data`, không yêu cầu Redis hoặc Memcached.
- Trên Windows, Monitoring lấy CPU/RAM qua PowerShell/WMI và cần bật `shell_exec` cho chức năng này.
- Các tác vụ định kỳ yêu cầu cấu hình cron mỗi phút.
- API (SYS021) chỉ đọc, tối đa 5.000 dòng đầu mỗi truy vấn.
- Tích hợp (SYS020) giới hạn số dòng mỗi lần chạy theo cài đặt `max_rows` (dữ liệu mẫu: 500) và phản hồi tối đa 4 MB.
- AI đọc tối đa 30 trang đầu của PDF có văn bản và OCR 3 trang đầu của PDF quét; văn bản tối đa 200.000 ký tự.
- `bin/auto_cron.bat` chạy `bin/cron.php` lặp lại mỗi 60 giây, dùng thay cho Task Scheduler khi thử nghiệm. File tự nhận thư mục cài đặt và cần `php` có trong `PATH`.

---

## 18. Trạng thái dự án

**Đang trong giai đoạn phát triển.**

App5 hiện đã xây dựng 17 module hệ thống, 8 module dùng chung và 1 module nghiệp vụ mẫu, bao gồm:

- Ngôn ngữ.
- Cây tổ chức.
- Người dùng.
- Phân quyền.
- Nhật ký.
- Workflow.
- Approval.
- Notification.
- Numbering.
- File.
- Document.
- Import/Export.
- Email.
- Backup & Recovery.
- Monitoring.
- Search.
- Cache.
- Report.
- AI.
- Integration.
- API.
- Scheduler.
- Custom Fields.
- Security.
- Maintenance.
- Sản phẩm (BSN001 – module nghiệp vụ mẫu).

Giai đoạn tiếp theo tập trung vào phát triển các module nghiệp vụ, mở rộng khả năng tích hợp và hoàn thiện nền tảng để có thể triển khai trong môi trường doanh nghiệp thực tế.

## 19. Lộ trình phát triển

- [x] Xây dựng kiến trúc hệ thống cốt lõi.
- [x] Xác thực và quản lý người dùng.
- [x] Phân quyền truy cập theo vai trò (RBAC).
- [x] Quản lý nhiều công ty.
- [x] Quản lý chi nhánh, bộ phận và nhóm.
- [x] Quản lý nhật ký thao tác và lịch sử thay đổi dữ liệu.
- [x] Quản lý quy trình công việc (Workflow).
- [x] Quản lý phê duyệt (Approval).
- [x] Quản lý thông báo và đánh số chứng từ.
- [x] Quản lý tập tin và tài liệu.
- [x] Nhập/Xuất dữ liệu.
- [x] Email và hàng đợi gửi email.
- [x] Sao lưu và phục hồi.
- [x] Giám sát hệ thống.
- [x] Tìm kiếm tập trung.
- [x] Bộ nhớ đệm.
- [x] Báo cáo.
- [x] Trợ lý AI.
- [x] Tích hợp hệ thống ngoài và cổng API.
- [x] Lập lịch tác vụ.
- [x] Gia cố đăng nhập và xác thực hai lớp (TOTP).
- [x] Tách nhóm module dùng chung (COM001–COM008).
- [x] Trường dữ liệu tùy chỉnh.
- [x] Chính sách bảo mật và bảo trì hệ thống.
- [x] Module nghiệp vụ mẫu (BSN001 – Sản phẩm).
- [ ] Phát triển các module nghiệp vụ dùng chung.
- [ ] Phát triển các module nghiệp vụ ERP.
- [ ] Hoàn thiện tài liệu và dữ liệu mẫu.
- [ ] Kiểm thử và tối ưu triển khai thực tế.

---

## 20. Đóng góp cho dự án

App5 hoan nghênh sự tham gia của cộng đồng lập trình viên và doanh nghiệp.

Bạn có thể đóng góp thông qua:

- Báo cáo lỗi (Bug Report).
- Đề xuất tính năng (Feature Request).
- Cải thiện mã nguồn.
- Hoàn thiện tài liệu.
- Phát triển module mới.
- Kiểm thử và đánh giá bảo mật.

Vui lòng đọc `CONTRIBUTING.md` trước khi gửi Pull Request.

## 21. Giấy phép

App5 được phát hành theo giấy phép **Apache License 2.0**.

Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## 22. Cộng đồng

App5 được phát triển với định hướng trở thành nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở dành cho cộng đồng Việt Nam.

Chúng tôi chào đón các lập trình viên, doanh nghiệp và tổ chức cùng tham gia đóng góp, sử dụng và phát triển hệ sinh thái App5.

**App5 – Nền tảng quản lý doanh nghiệp do cộng đồng cùng xây dựng.**
