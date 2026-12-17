# App5 ERP

**Nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở**

App5 là nền tảng quản lý doanh nghiệp được xây dựng theo kiến trúc mô-đun (Modular Monolith), giúp doanh nghiệp quản lý tập trung dữ liệu, người dùng, phân quyền, quy trình và các hoạt động nghiệp vụ trên một hệ thống thống nhất.

App5 hướng đến khả năng triển khai linh hoạt, hoạt động hoàn toàn trong mạng nội bộ, hỗ trợ nhiều công ty, chi nhánh, bộ phận và nhóm, đồng thời cho phép mở rộng thành hệ thống ERP theo nhu cầu thực tế của doanh nghiệp.

**Công nghệ:** PHP 8.5 · Phalcon 5.23 · MariaDB 10.11 · AdminLTE 4.10.5 · Apache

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
- Quản lý thông báo và tự động đánh số chứng từ.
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
- Quản lý thông báo (Notification).
- Tự động đánh số chứng từ (Numbering).
- Nhật ký thao tác (Operation Log).
- Nhật ký thay đổi dữ liệu (Data Change Log).
- Xóa mềm (Soft Delete) và khôi phục dữ liệu.
- Phân trang có thể cấu hình.
- Hỗ trợ đa ngôn ngữ.
- Triển khai nội bộ, hoạt động ngoại tuyến (Offline).

## 5. Yêu cầu sử dụng

### 5.1. Yêu cầu nghiệp vụ

Doanh nghiệp triển khai App5 nên xác định trước:

- Danh sách công ty cần quản lý.
- Cấu trúc chi nhánh, bộ phận và nhóm.
- Danh sách người dùng và mã nhân viên.
- Các vai trò và phạm vi trách nhiệm.
- Quyền truy cập tương ứng với từng vị trí công việc.
- Các loại chứng từ và quy trình nghiệp vụ cần quản lý.
- Các cấp phê duyệt và điều kiện phê duyệt.
- Quy tắc đánh số chứng từ theo từng loại nghiệp vụ.

### 5.2. Yêu cầu hạ tầng

App5 có thể triển khai trên máy tính cá nhân, máy chủ nội bộ hoặc máy chủ Linux.

Khuyến nghị:

- Máy chủ có khả năng chạy Apache, PHP và MariaDB.
- Dung lượng lưu trữ phù hợp với dữ liệu và nhật ký phát sinh.
- Có mạng LAN nếu nhiều người dùng truy cập đồng thời.
- Có cơ chế sao lưu cơ sở dữ liệu và dữ liệu hệ thống.
- Thư mục `storage/` có quyền đọc và ghi phù hợp.

Cấu hình máy chủ cụ thể phụ thuộc vào số lượng người dùng, mức độ truy cập đồng thời và khối lượng dữ liệu.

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

### 5.4. PHP Extensions

Các PHP extensions cần thiết:

- `phalcon`
- `gd`
- `mbstring`
- `pdo_mysql`

Apache cần bật `mod_rewrite` và cấu hình `AllowOverride All`.

### 5.5. Yêu cầu vận hành

- Không bắt buộc kết nối Internet khi vận hành nội bộ.
- AdminLTE, Bootstrap và Bootstrap Icons được lưu trữ trực tiếp trong `public/assets`.
- Không phụ thuộc CDN.
- CAPTCHA được tạo nội bộ bằng GD.
- Thư mục `storage/` phải có quyền đọc và ghi.
- Nên sao lưu cơ sở dữ liệu định kỳ.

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

Các module cấp hệ thống được sử dụng chung trên toàn nền tảng. Các module nghiệp vụ có thể sử dụng lại những chức năng nền tảng như phân quyền, Workflow, Approval, Notification và Numbering.

## 8. Cài đặt trên XAMPP (Windows)

### Bước 1. Chuẩn bị môi trường

Cài đặt XAMPP có phiên bản PHP tương thích PHP 8.5 và MariaDB 10.11.

Cấu hình các PHP extensions trong `php.ini`:

```ini
extension=phalcon
extension=gd
extension=mbstring
extension=pdo_mysql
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

Các thông số cần kiểm tra:

- `db.username`
- `db.password`

### Bước 5. Khởi động ứng dụng

Bật Apache và MariaDB trong XAMPP.

Truy cập:

http://localhost/app5

### Lưu ý

- Thư mục `storage/` (sessions, cache, logs) phải có quyền ghi.
- Khi triển khai thực tế, đặt `debug => false`.
- Thay đổi mật khẩu mặc định của các tài khoản mẫu.
- Trên Linux, cấu hình DocumentRoot trỏ vào `app5/public`; khi đó `base_uri` tự nhận là `/`.

### Nâng cấp CSDL từ phiên bản 5 module

Nếu đang sử dụng cơ sở dữ liệu của phiên bản 5 module, thực hiện import lần lượt:

```text
database/upgrade_sys006_sys007.sql
database/upgrade_sys008_sys009.sql
```

Các file nâng cấp được thiết kế để có thể chạy lại an toàn. Phần dữ liệu mẫu ở cuối file là tùy chọn.

Từ điển ngôn ngữ tự làm mới sau khi import, không cần xóa `storage/cache`.

## 9. Tài khoản mẫu

| Tài khoản | Mật khẩu | Vai trò | Ghi chú |
|---|---|---|---|
| `admin` | `Admin@123` | Quản trị hệ thống | Cho phép Internet |
| `xyz.admin` | `XyzAdmin@123` | Quản trị công ty | Chỉ công ty XYZ |
| `manager.hcm` | `Manager@123` | Quản lý | Chi nhánh HCM |
| `staff.it` | `Staff@123` | Nhân viên | Phòng CNTT |
| `auditor` | `Auditor@123` | Kiểm toán nhật ký | Chỉ xem SYS005 |
| `abc.admin` | `AbcAdmin@123` | Quản trị công ty | Quản lý quy trình/phê duyệt demo |
| `locked.user` | `Locked@123` | Tài khoản khóa | Minh họa tài khoản bị khóa |

Có thể đăng nhập bằng tên đăng nhập, email hoặc mã nhân viên.

**Cảnh báo:** Các tài khoản trên chỉ phục vụ mục đích thử nghiệm. Phải thay đổi mật khẩu trước khi đưa vào sử dụng thực tế.

## 10. Cấu trúc mã nguồn

```text
app/
  config/
    config.php          Kết nối database, mail và cấu hình hệ thống
    modules.php         Đăng ký module, chức năng và thao tác
    hooks.php           Khai báo callback nghiệp vụ

  core/
    Bootstrap
    Repo                CRUD, Soft Delete, Audit, Data Log
    Auth                Xác thực người dùng
    Acl                 Kiểm soát quyền truy cập
    Lang                Quản lý ngôn ngữ
    Format              Định dạng dữ liệu
    Logger              Nhật ký hệ thống
    Csrf                Bảo vệ CSRF
    Captcha             CAPTCHA
    Mailer              Gửi email
    BaseController      Xác thực, CSRF, kiểm tra quyền
    CrudController      CRUD dùng chung
    Workflow            Xử lý quy trình
    Approval            Xử lý phê duyệt
    Notify              Xử lý thông báo
    Numbering           Đánh số chứng từ

  modules/
    sys001/
    sys002/
    sys003/
    sys004/
    sys005/
    sys006/
    sys007/
    sys008/
    sys009/

  views/
    layouts/            Giao diện AdminLTE
    crud/               Form và danh sách dùng chung
    ...                 View của từng module

database/
  schema.sql
  seed.sql
  upgrade_sys006_sys007.sql
  upgrade_sys008_sys009.sql

public/
  index.php
  assets/               Tài nguyên giao diện offline

storage/
  sessions/
  cache/
  logs/
```

## 11. Các module hệ thống

App5 hiện có 9 module hệ thống cốt lõi, cung cấp nền tảng để phát triển các module nghiệp vụ khác.

| Module | Bảng dữ liệu | Nội dung chính |
|---|---|---|
| **SYS001 – Ngôn ngữ** | `sys001languages`, `sys001keys`, `sys001translations` | Hỗ trợ nhiều ngôn ngữ (vi, en, zh-TW), ngôn ngữ mặc định, ngôn ngữ riêng từng người dùng, quản lý từ khóa và bản dịch, xuất/nhập JSON, định dạng ngày, số và tiền tệ theo ngôn ngữ. |
| **SYS002 – Cây tổ chức** | `sys002nodes` | Quản lý Công ty → Chi nhánh → Bộ phận → Nhóm trong một bảng; quan hệ cha-con, mã, trạng thái, chuyển nhánh và tự cập nhật path/level. |
| **SYS003 – Người dùng** | `sys003users`, `sys003user_nodes`, `sys003sessions`, `sys003login_history`, `sys003password_resets`, `sys003settings` | Tạo, sửa, khóa, mở khóa; đăng nhập, đăng xuất; CAPTCHA; quên mật khẩu qua email; quản lý phiên đăng nhập có thời hạn và có thể thu hồi; kiểm soát LAN/Internet theo tài khoản; hồ sơ cá nhân, lịch sử đăng nhập; người dùng thuộc một hoặc nhiều node. |
| **SYS004 – Phân quyền** | `sys004roles`, `sys004permissions`, `sys004role_permissions`, `sys004user_roles` | Quản lý vai trò, kế thừa vai trò, quyền `module.chức_năng.thao_tác` (Xem/Thêm/Sửa/Xóa/Duyệt), ma trận quyền, gán nhiều vai trò theo phạm vi node, kiểm tra quyền tại Backend (BaseController) và Frontend (`can()` trong view). |
| **SYS005 – Nhật ký** | `sys005operation_logs`, `sys005data_logs` | Operation Log và Data Change Log; lưu dữ liệu trước/sau dạng JSON, tìm kiếm, lọc, xuất CSV; trigger MariaDB hỗ trợ chặn UPDATE/DELETE. |
| **SYS006 – Quy trình** | `sys006workflows`, `sys006steps`, `sys006transitions`, `sys006instances`, `sys006tasks`, `sys006arrivals`, `sys006history` | Thiết kế quy trình theo loại chứng từ và phạm vi đơn vị; hỗ trợ Bắt đầu, Công việc, Phê duyệt, Rẽ nhánh điều kiện, Tách song song, Hợp nhất và Kết thúc; chuyển tiếp có điều kiện và nhánh mặc định; giao người xử lý theo người gửi/người dùng/vai trò/đơn vị; kiểm tra thiết kế trước khi kích hoạt; sao chép phiên bản; theo dõi lượt chạy, lịch sử và danh sách Công việc của tôi. |
| **SYS007 – Phê duyệt** | `sys007policies`, `sys007policy_levels`, `sys007requests`, `sys007request_levels`, `sys007history` | Chính sách theo loại chứng từ; nhiều cấp phê duyệt tuần tự; ngưỡng số tiền; người duyệt theo người dùng/vai trò/đơn vị; chế độ một người hoặc tất cả; gửi yêu cầu, Duyệt/Từ chối/Yêu cầu chỉnh sửa và gửi lại theo vòng mới, hủy yêu cầu; chặn tự duyệt; hộp thư Chờ tôi duyệt và lịch sử đầy đủ. |
| **SYS008 – Thông báo** | `sys008notifications`, `sys008recipients` | Chuông thông báo và hộp thư; theo dõi chưa đọc/đã đọc, lọc, ẩn; gửi thủ công tới người dùng/vai trò/đơn vị (bao gồm đơn vị con)/toàn hệ thống với kiểm soát phạm vi; theo dõi tỷ lệ đã đọc; thu hồi (xóa mềm) và khôi phục; tự phát sinh thông báo đa ngôn ngữ khi có công việc được giao, yêu cầu cần duyệt, kết quả duyệt hoặc kết thúc quy trình. |
| **SYS009 – Đánh số** | `sys009rules`, `sys009counters`, `sys009issued` | Quản lý quy tắc sinh mã với tiền tố, hậu tố, mã đơn vị `{NODE}`, định dạng ngày `YYYY/YY/MM/DD`, ký tự ngăn cách, độ dài số, số bắt đầu và bước tăng; đặt lại theo năm/tháng/ngày; phạm vi công ty/đơn vị (quy tắc tại đơn vị sâu nhất được ưu tiên); cấp số nguyên tử, duy nhất theo từng quy tắc; xem bộ đếm, đặt số kế tiếp, xem lịch sử mã đã cấp và cấp số thủ công. |

## 12. Tích hợp Workflow và Approval vào module nghiệp vụ

Các module nghiệp vụ có thể sử dụng trực tiếp chức năng Workflow và Approval của hệ thống mà không cần tự xây dựng lại cơ chế xử lý quy trình hoặc phê duyệt.

### 12.1. Khởi chạy Workflow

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

Quy trình đang Active sẽ được xác định theo `doc_type` và đơn vị.

### 12.2. Gửi yêu cầu Approval

```php
$requestId = \App\Core\Approval::submit([
    'doc_type' => 'bsn001.orders',
    'doc_id'   => $id,
    'title'    => 'Đơn hàng #1',
    'amount'   => 15000000,
    'node_id'  => $nodeId
]);
```

Chính sách phê duyệt đang Active sẽ được xác định theo `doc_type` và đơn vị.

### 12.3. Kiểm tra trạng thái phê duyệt

```php
$status = \App\Core\Approval::status(
    'bsn001.orders',
    $id
);
```

### 12.4. Nhận kết quả từ Workflow và Approval

Các module nghiệp vụ nhận kết quả thông qua:

`app/config/hooks.php`

- Approval: `'doc_type' => 'Lớp::phươngThức'`

  Phương thức nhận `array $request, string $result`.

- Workflow: `'wf:doc_type' => 'Lớp::phươngThức'`

  Phương thức nhận `array $instance, string $status`.

### 12.5. Dữ liệu mẫu

Hệ thống cung cấp dữ liệu minh họa:

- Chính sách phê duyệt: `DEMO_EXPENSE`, `DEMO_L1`.
- Quy trình: `WF_PURCHASE`.
- Loại quy trình: `demo.purchase`.
- Luồng xử lý: Phê duyệt → Nếu từ 10 triệu thì kiểm tra ngân sách và pháp lý song song → Thực hiện.

Có thể tạo yêu cầu thử nghiệm tại menu **Phê duyệt → Yêu cầu phê duyệt**.

## 13. Tích hợp Notification và Numbering vào module nghiệp vụ

### 13.1. Gửi thông báo đến người dùng

```php
\App\Core\Notify::toUsers(
    [3, 5],
    [
        'title'    => 'Đơn hàng mới',
        'body'     => '...',
        'category' => 'business',
        'level'    => 'info',
        'link'     => 'bsn001/orders/view/9'
    ]
);
```

### 13.2. Gửi thông báo theo đối tượng nhận

```php
\App\Core\Notify::toAudience('role', $roleId, [...]);
```

Các loại đối tượng nhận:

- `user`: Người dùng.
- `role`: Vai trò.
- `node`: Đơn vị và các đơn vị con.
- `all`: Toàn hệ thống.

### 13.3. Tạo thông báo sự kiện đa ngôn ngữ

```php
\App\Core\Notify::event(
    $userIds,
    'nt.task_assigned',
    [
        'title' => '..',
        'step'  => '..'
    ]
);
```

Nội dung sử dụng khóa dịch `<key>.title` và `<key>.body`, hiển thị theo ngôn ngữ của người nhận.

Notification được thiết kế để không ném lỗi làm ảnh hưởng đến nghiệp vụ gọi nó.

**Lưu ý:** Đường dẫn trong thông báo chỉ được sử dụng cho liên kết nội bộ.

### 13.4. Tự động đánh số chứng từ

Gọi Numbering trong cùng giao dịch tạo chứng từ:

```php
$code = \App\Core\Numbering::next(
    'bsn001.orders',
    $nodeId,
    ['doc_id' => $id]
);
```

Ví dụ mã được sinh:

```text
PO-202612-00001
```

Nếu giao dịch bị rollback thì số được trả lại, tránh thủng số.

Các lưu ý đối với quy tắc đánh số:

- Chu kỳ đặt lại phải có đủ thành phần ngày trong định dạng ngày. Ví dụ đặt lại theo tháng cần có `YYYYMM`.
- Hệ thống từ chối cấu hình định dạng ngày không phù hợp nếu có nguy cơ sinh mã trùng.
- Sau khi đã cấp số, không thay đổi được số bắt đầu, bước tăng hoặc chu kỳ đặt lại.

## 14. Quy ước phát triển module nghiệp vụ mới

Ví dụ: Phát triển module `bsn001`.

### Bước 1. Tạo cấu trúc module

```text
app/modules/bsn001/
  Module.php
  Controllers/
```

Khai báo module trong `Bootstrap::$modules` và `app/config/modules.php`.

### Bước 2. Quy ước bảng dữ liệu

Bảng nghiệp vụ cần có:

- `node_id`: Phạm vi tổ chức.
- `created_at`, `created_by`: Thông tin tạo.
- `updated_at`, `updated_by`: Thông tin cập nhật.
- `deleted_at`, `deleted_by`: Thông tin xóa mềm.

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

Các thao tác này được tích hợp cơ chế xóa mềm, Audit và Data Change Log.

### Bước 7. Sử dụng các dịch vụ hệ thống

Module nghiệp vụ có thể sử dụng lại:

- `Workflow`: Khởi chạy và theo dõi quy trình.
- `Approval`: Gửi và kiểm tra yêu cầu phê duyệt.
- `Notify`: Gửi thông báo.
- `Numbering`: Sinh mã chứng từ tự động.

Nhờ đó, các module nghiệp vụ không cần tự xây dựng lại những chức năng nền tảng này.

## 15. Các cơ chế bảo mật

Các cơ chế bảo mật đã được triển khai:

- Mật khẩu được băm bằng bcrypt.
- Khóa tạm tài khoản sau nhiều lần đăng nhập sai.
- CAPTCHA sử dụng một lần.
- CSRF cho mọi yêu cầu POST.
- Xuất CSV có cơ chế chống CSV Injection.
- Phiên đăng nhập lưu trong database (`sys003sessions`), có thể thu hồi.
- Đổi hoặc đặt lại mật khẩu sẽ thu hồi các phiên khác.
- Chống leo thang đặc quyền: chỉ cấp được quyền/vai trò mà mình đang có.
- Không cho phép người dùng tự gán vai trò cho chính mình.
- Token đặt lại mật khẩu được lưu dạng SHA-256, sử dụng một lần và có thời hạn.

### Cấu hình email

Mặc định:

```php
mail.enabled = false;
```

Khi chưa bật SMTP, nội dung email được ghi vào:

```text
storage/logs/mail.log
```

Có thể cấu hình SMTP nội bộ trong:

```text
app/config/config.php
```

**Lưu ý:** Các cơ chế trên là những chức năng bảo mật đã được triển khai, không thay thế việc kiểm thử bảo mật tổng thể trước khi đưa hệ thống vào vận hành thực tế.

## 16. Trạng thái dự án

**Đang trong giai đoạn phát triển.**

App5 hiện đã xây dựng 9 module hệ thống nền tảng, bao gồm ngôn ngữ, cây tổ chức, người dùng, phân quyền, nhật ký, Workflow, Approval, Notification và Numbering.

Giai đoạn tiếp theo tập trung vào phát triển các module nghiệp vụ và hoàn thiện nền tảng để có thể triển khai trong môi trường doanh nghiệp thực tế.

## 17. Lộ trình phát triển

- [x] Xây dựng kiến trúc hệ thống cốt lõi.
- [x] Xác thực và quản lý người dùng.
- [x] Phân quyền truy cập theo vai trò (RBAC).
- [x] Quản lý nhiều công ty.
- [x] Quản lý chi nhánh, bộ phận và nhóm.
- [x] Quản lý nhật ký thao tác và lịch sử thay đổi dữ liệu.
- [x] Quản lý quy trình công việc (Workflow).
- [x] Quản lý phê duyệt (Approval).
- [x] Quản lý thông báo (Notification).
- [x] Tự động đánh số chứng từ (Numbering).
- [ ] Phát triển các module nghiệp vụ dùng chung.
- [ ] Phát triển các module nghiệp vụ ERP.
- [ ] Hoàn thiện tài liệu và dữ liệu mẫu.
- [ ] Kiểm thử và tối ưu triển khai thực tế.

## 18. Đóng góp cho dự án

App5 hoan nghênh sự tham gia của cộng đồng lập trình viên và doanh nghiệp.

Bạn có thể đóng góp thông qua:

- Báo cáo lỗi (Bug Report).
- Đề xuất tính năng (Feature Request).
- Cải thiện mã nguồn.
- Hoàn thiện tài liệu.
- Phát triển module mới.
- Kiểm thử và đánh giá bảo mật.

Vui lòng đọc `CONTRIBUTING.md` trước khi gửi Pull Request.

## 19. Giấy phép

App5 được phát hành theo giấy phép **Apache License 2.0**.

Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## 20. Cộng đồng

App5 được phát triển với định hướng trở thành nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở dành cho cộng đồng Việt Nam.

Chúng tôi chào đón các lập trình viên, doanh nghiệp và tổ chức cùng tham gia đóng góp, sử dụng và phát triển hệ sinh thái App5.

**App5 – Nền tảng quản lý doanh nghiệp do cộng đồng cùng xây dựng.**
