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
- Nhật ký thao tác (Operation Log).
- Nhật ký thay đổi dữ liệu (Data Change Log).
- Xóa mềm (Soft Delete) và khôi phục dữ liệu.
- Hỗ trợ đa ngôn ngữ.
- Triển khai nội bộ, hoạt động ngoại tuyến (Offline).

---

## 5. Công nghệ sử dụng

| Thành phần | Công nghệ / Phiên bản |
|---|---|
| Backend Framework | Phalcon 5.23 |
| Ngôn ngữ lập trình | PHP 8.5 |
| Database | MariaDB 10.11 |
| Frontend | AdminLTE 4.10.5 |
| CSS Framework | Bootstrap (tích hợp trong assets) |
| Icons | Bootstrap Icons |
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

- AdminLTE, Bootstrap và Bootstrap Icons được lưu trực tiếp trong `public/assets`.
- Không phụ thuộc CDN.
- CAPTCHA được tạo nội bộ bằng GD.
- Cache sử dụng hệ thống tập tin, không cần Redis hoặc Memcached.
- Email có thể sử dụng SMTP nội bộ hoặc chế độ ghi nhật ký.
- Monitoring có thể theo dõi hệ thống nội bộ.
- Các chức năng nghiệp vụ cốt lõi không yêu cầu dịch vụ Cloud.

---

## 6. Kiến trúc hệ thống

App5 sử dụng kiến trúc **Modular Monolith**, gồm một ứng dụng và một cơ sở dữ liệu tập trung.

Các module được tổ chức độc lập theo từng lĩnh vực, sử dụng chung các thành phần nền tảng.

### 6.1. Cấu trúc tổ chức

**Công ty → Chi nhánh → Bộ phận → Nhóm**

Mỗi dữ liệu nghiệp vụ được gắn với phạm vi tổ chức tương ứng thông qua `node_id` để kiểm soát truy cập.

### 6.2. Phân nhóm module

- `sys`: Nhóm module hệ thống, cung cấp các chức năng dùng chung trên toàn nền tảng.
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

### Bước 4. Cấu hình kết nối

Chỉnh sửa thông tin kết nối cơ sở dữ liệu tại:

```text
app/config/config.php
```

Kiểm tra:

- `db.username`
- `db.password`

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

  modules/
    sys001/
    sys002/
    sys003/
    ...
    sys018/
    bsn001/
    bsn002/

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

public/
  index.php
  assets/

bin/
  cron.php

storage/
  sessions/
  cache/
  files/
  backups/
  logs/
```

---

## 10. Các module hệ thống (SYS001–SYS018)

App5 hiện có 18 module hệ thống cốt lõi. Các module này cung cấp nền tảng dùng chung cho những module nghiệp vụ được phát triển sau này.

### 10.1. Quản lý ngôn ngữ và tổ chức

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS001 | Ngôn ngữ | `sys001languages`, `sys001keys`, `sys001translations` | Hỗ trợ đa ngôn ngữ (vi, en, zh-TW); ngôn ngữ mặc định và ngôn ngữ riêng từng người dùng; quản lý từ khóa, bản dịch; nhập/xuất JSON; định dạng ngày, số và tiền tệ theo ngôn ngữ. |
| SYS002 | Cây tổ chức | `sys002nodes` | Quản lý Công ty → Chi nhánh → Bộ phận → Nhóm trong một bảng; quan hệ cha-con, mã, trạng thái, chuyển nhánh và tự cập nhật path/level. |

### 10.2. Quản lý người dùng, phân quyền và kiểm soát

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS003 | Người dùng | `sys003users`, `sys003user_nodes`, `sys003sessions`, `sys003login_history`, `sys003password_resets`, `sys003settings` | Tạo, sửa, khóa, mở khóa; đăng nhập, đăng xuất; CAPTCHA; quên mật khẩu qua email; quản lý phiên đăng nhập có thời hạn và có thể thu hồi; kiểm soát LAN/Internet theo tài khoản; hồ sơ cá nhân, lịch sử đăng nhập; người dùng thuộc một hoặc nhiều node. |
| SYS004 | Phân quyền | `sys004roles`, `sys004permissions`, `sys004role_permissions`, `sys004user_roles` | Quản lý vai trò và kế thừa vai trò; quyền `module.chức_năng.thao_tác` (Xem/Thêm/Sửa/Xóa/Duyệt); ma trận quyền; gán nhiều vai trò theo phạm vi node; kiểm tra quyền tại Backend và Frontend. |
| SYS005 | Nhật ký | `sys005operation_logs`, `sys005data_logs` | Operation Log và Data Change Log; lưu dữ liệu trước/sau dạng JSON; tìm kiếm, lọc, xuất CSV; trigger MariaDB hỗ trợ chặn UPDATE/DELETE. |

### 10.3. Workflow, Approval, Notification và Numbering

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS006 | Quy trình (Workflow) | `sys006workflows`, `sys006steps`, `sys006transitions`, `sys006instances`, `sys006tasks`, `sys006arrivals`, `sys006history` | Thiết kế quy trình theo loại chứng từ và phạm vi đơn vị; hỗ trợ Bắt đầu, Công việc, Phê duyệt, Rẽ nhánh điều kiện, Tách song song, Hợp nhất, Kết thúc; chuyển tiếp có điều kiện; giao người xử lý theo người gửi/người dùng/vai trò/đơn vị; kiểm tra thiết kế trước khi kích hoạt; sao chép phiên bản; theo dõi lượt chạy, lịch sử và Công việc của tôi. |
| SYS007 | Phê duyệt (Approval) | `sys007policies`, `sys007policy_levels`, `sys007requests`, `sys007request_levels`, `sys007history` | Chính sách theo loại chứng từ; nhiều cấp phê duyệt tuần tự; ngưỡng số tiền; người duyệt theo người dùng/vai trò/đơn vị; chế độ một người hoặc tất cả; Duyệt/Từ chối/Yêu cầu chỉnh sửa và gửi lại; hủy yêu cầu; chặn tự duyệt; hộp thư Chờ tôi duyệt và lịch sử đầy đủ. |
| SYS008 | Thông báo (Notification) | `sys008notifications`, `sys008recipients` | Chuông thông báo và hộp thư; chưa đọc/đã đọc, lọc, ẩn; gửi thủ công đến người dùng/vai trò/đơn vị (kèm đơn vị con)/toàn hệ thống; kiểm soát phạm vi; theo dõi tỷ lệ đã đọc; thu hồi và khôi phục; thông báo đa ngôn ngữ tự phát sinh từ Workflow, Approval và các chức năng hệ thống. |
| SYS009 | Đánh số (Numbering) | `sys009rules`, `sys009counters`, `sys009issued` | Quy tắc mã với tiền tố, hậu tố, `{NODE}`, ngày `YYYY/YY/MM/DD`, ký tự ngăn cách, độ dài số, số bắt đầu, bước tăng; đặt lại theo năm/tháng/ngày; phạm vi công ty/đơn vị; cấp số nguyên tử, duy nhất; xem bộ đếm, đặt số kế tiếp và lịch sử mã đã cấp. |

### 10.4. Tập tin, tài liệu và nhập/xuất

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS010 | Tập tin (File) | `sys010types`, `sys010files`, `sys010acl`, `sys010access_logs` | Kho tập tin tập trung ngoài web root (`storage/files`), tên ngẫu nhiên; tải lên nhiều tập tin; tải về/xem trước; xóa mềm và khôi phục; quản lý loại tập tin, đuôi và dung lượng tối đa; chặn file thực thi, kiểm tra đuôi kép và MIME; chia sẻ theo người dùng/vai trò/đơn vị với quyền xem, tải, quản lý; nhật ký truy cập; tập tin đính kèm kế thừa quyền bản ghi cha. |
| SYS011 | Tài liệu (Document) | `sys011categories`, `sys011documents`, `sys011versions`, `sys011acl`, `sys011history` | Danh mục dạng cây; soạn thảo trực tiếp hoặc đính kèm tập tin; mỗi lần lưu tạo phiên bản; xem lại và khôi phục bằng cách tạo phiên bản mới; quản lý lịch sử; tự cấp số bằng SYS009; phân loại công khai/nội bộ/mật; chia sẻ xem/sửa/chia sẻ/duyệt; luồng nháp → chờ duyệt → đã duyệt → lưu trữ; tìm kiếm và lọc. |
| SYS012 | Nhập/Xuất (Import/Export) | `sys012jobs`, `sys012job_rows` | Nhập CSV/TSV/JSON/XLSX; chạy thử xác thực, báo lỗi từng dòng và xuất báo cáo lỗi; nhập trong giao dịch với chế độ chỉ thêm/chỉ cập nhật/thêm-hoặc-cập nhật; xử lý lỗi theo cấu hình; xuất CSV/TSV/XLSX/PDF/JSON theo phạm vi quyền; tập tin mẫu; lưu lịch sử và tập tin nguồn/kết quả qua SYS010. |

### 10.5. Email, sao lưu và giám sát

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS013 | Email | `sys013accounts`, `sys013templates`, `sys013template_langs`, `sys013batches`, `sys013messages`, `sys013attempts`, `sys013settings` | Quản lý tài khoản SMTP; mã hóa mật khẩu AES-256-GCM; SSL/STARTTLS; hạn mức/ngày; kiểm tra kết nối; chế độ ghi nhật ký; mẫu email đa ngôn ngữ; hàng đợi gửi tự động, thử lại, gửi hàng loạt, hẹn giờ; lịch sử và chi tiết từng lần gửi; tích hợp Notification. |
| SYS014 | Sao lưu & Phục hồi (Backup & Recovery) | `sys014schedules`, `sys014backups`, `sys014restores` | Sao lưu CSDL, tập tin hoặc toàn bộ thành ZIP; bao gồm `database.sql`, `files/`, `manifest.json` có SHA-256; sao lưu thủ công/theo lịch; giữ N bản gần nhất; kiểm tra toàn vẹn và kiểm tra sâu bằng CSDL tạm; tải lên/tải về; phục hồi có bản sao lưu an toàn, chế độ bảo trì và tự quay về nếu lỗi. Chỉ quản trị hệ thống toàn quyền được sử dụng. |
| SYS015 | Giám sát (Monitoring) | `sys015settings`, `sys015metrics`, `sys015perf`, `sys015slow`, `sys015checks`, `sys015incidents` | Theo dõi CPU, RAM, ổ đĩa, CSDL, thư mục lưu trữ, lỗi ứng dụng, thời gian phản hồi theo module và request chậm; dashboard thời gian thực; các phép kiểm tra có ngưỡng cảnh báo/nghiêm trọng; tự mở và đóng sự cố; gửi thông báo và email; lưu lịch sử tài nguyên và sự cố. |

### 10.6. Tìm kiếm, bộ nhớ đệm và báo cáo

| Module | Tên | Bảng dữ liệu | Chức năng |
|---|---|---|---|
| SYS016 | Tìm kiếm (Search) | `sys016settings`, `sys016sources`, `sys016index`, `sys016saved`, `sys016logs` | Tìm kiếm tập trung nhiều module; chế độ thông minh/chính xác/chứa/nâng cao; không phân biệt dấu tiếng Việt; lọc theo loại/đơn vị/ngày; gợi ý khi gõ; lưu bộ lọc; nhật ký từ khóa không có kết quả; kết quả luôn tuân thủ quyền truy cập của người dùng; chỉ mục cập nhật qua cron hoặc từ module nghiệp vụ. |
| SYS017 | Bộ nhớ đệm (Cache) | `sys017settings`, `sys017namespaces`, `sys017stats`, `sys017rules`, `sys017logs` | Cache tập trung trên tập tin, không cần Redis/Memcached; TTL theo namespace; bật/tắt và giới hạn số mục; giới hạn dung lượng toàn cục; tự xóa khi bảng nguồn thay đổi; xem/xóa từng mục; làm mới và dọn theo quy tắc; thống kê hit/miss; tích hợp cấu hình hệ thống, RBAC và báo cáo. |
| SYS018 | Báo cáo (Report) | `sys018settings`, `sys018templates`, `sys018access`, `sys018runs` | Xây dựng mẫu báo cáo dùng chung; chọn nguồn dữ liệu, cột, bộ lọc, tham số, nhóm, thống kê, sắp xếp và biểu đồ; hỗ trợ dữ liệu tổng hợp xuyên module; không sử dụng SQL tự do; luôn áp dụng quyền xem của module nguồn; chia sẻ mẫu; xuất Excel/PDF/CSV/JSON; lịch sử chạy và cache kết quả qua SYS017. |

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
- Phê duyệt tài liệu sử dụng quyền `sys011.documents.approve`, không đi qua SYS007.
- Có thể sử dụng SYS009 để tự động cấp số tài liệu theo loại `sys011.documents`.

### 11.6. Import/Export

Để tích hợp thêm đối tượng nhập/xuất:

- Viết lớp kế thừa `App\Core\Io\IoEntity`.
- Khai báo cột, khóa tự nhiên, phương thức `load`, `check`, `insert`, `update`.
- Đăng ký đối tượng trong `app/config/entities.php`.
- Tham khảo `app/core/Io/NodesEntity.php`.

Dữ liệu nhập luôn đi qua `check()` để đảm bảo quyền và điều kiện nghiệp vụ.

---

## 12. Email, Backup, Monitoring, Search, Cache và Report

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
- Phục hồi cần quyền CREATE/DROP trên CSDL.
- Kiểm tra sâu cần thêm quyền CREATE DATABASE.
- Phục hồi chỉ ghi đè các bảng có trong bản sao lưu; các bảng `sys014*` không bị ảnh hưởng.

---

## 13. Quy ước phát triển module nghiệp vụ mới

Ví dụ phát triển module `bsn001`.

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

### 14.3. Kiểm soát hiển thị menu

- Module không có chức năng mà người dùng được phép xem sẽ tự động ẩn.
- Nhóm không có module được phép xem cũng tự động ẩn.
- Các chức năng bên trong module được lọc theo quyền truy cập.
- Có ô **Tìm menu...** để tìm nhanh theo tên module hoặc chức năng.

---

## 15. Các cơ chế bảo mật

Các cơ chế bảo mật đã được triển khai:

- Mật khẩu được băm bằng bcrypt.
- Khóa tạm tài khoản sau nhiều lần đăng nhập sai.
- CAPTCHA sử dụng một lần.
- CSRF cho mọi yêu cầu POST.
- Xuất CSV có cơ chế chống CSV Injection.
- Phiên đăng nhập lưu trong database (`sys003sessions`), có thể thu hồi.
- Đổi hoặc đặt lại mật khẩu sẽ thu hồi các phiên khác.
- Chống leo thang đặc quyền: chỉ cấp được quyền/vai trò mà người dùng đang có.
- Không cho phép người dùng tự gán vai trò cho chính mình.
- Token đặt lại mật khẩu được lưu dạng SHA-256, sử dụng một lần và có thời hạn.
- Mật khẩu SMTP được mã hóa AES-256-GCM.
- Tập tin được lưu ngoài web root.
- Sao lưu và phục hồi chỉ dành cho quản trị toàn quyền.
- Kiểm tra chống zip-slip khi phục hồi dữ liệu.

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
```

Các file nâng cấp được thiết kế để có thể chạy lại an toàn. Phần dữ liệu mẫu ở cuối file là tùy chọn.

Từ điển ngôn ngữ tự làm mới sau khi import, không cần xóa `storage/cache`.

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

---

## 18. Trạng thái dự án

**Đang trong giai đoạn phát triển.**

App5 hiện đã xây dựng 18 module hệ thống cốt lõi, bao gồm:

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
