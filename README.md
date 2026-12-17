# App5 ERP

**Nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã nguồn mở**

App5 là nền tảng quản lý doanh nghiệp được xây dựng theo kiến trúc
**Modular Monolith**, giúp quản lý tập trung dữ liệu, người dùng, phân
quyền, cơ cấu tổ chức, quy trình và các hoạt động nghiệp vụ trên một hệ
thống thống nhất.

App5 hướng đến triển khai linh hoạt trên hạ tầng của doanh nghiệp, hoạt
động hoàn toàn trong mạng nội bộ và không bắt buộc kết nối Internet. Hệ
thống hỗ trợ nhiều công ty, chi nhánh, bộ phận và nhóm; đồng thời cung
cấp nền tảng để mở rộng thành hệ thống ERP theo nhu cầu thực tế.

**Công nghệ:** PHP 8.5 · Phalcon 5.23 · MariaDB 10.11 · AdminLTE 4.10.5
· Apache

**Kiến trúc:** Modular Monolith · Một ứng dụng · Một cơ sở dữ liệu tập
trung · Hỗ trợ Offline

> AdminLTE, Bootstrap và Bootstrap Icons được lưu sẵn trong
> `public/assets`, không tải tài nguyên từ CDN. CAPTCHA được tạo nội bộ
> bằng PHP GD.

------------------------------------------------------------------------

## Mục lục

-   [1. Tổng quan](#1-tổng-quan)
-   [2. Bài toán và giải pháp](#2-bài-toán-và-giải-pháp)
-   [3. Đối tượng sử dụng](#3-đối-tượng-sử-dụng)
-   [4. Tính năng chính](#4-tính-năng-chính)
-   [5. Kiến trúc hệ thống](#5-kiến-trúc-hệ-thống)
-   [6. Công nghệ và yêu cầu hệ thống](#6-công-nghệ-và-yêu-cầu-hệ-thống)
-   [7. Cài đặt trên XAMPP (Windows)](#7-cài-đặt-trên-xampp-windows)
-   [8. Cấu trúc mã nguồn](#8-cấu-trúc-mã-nguồn)
-   [9. Chín module hệ thống](#9-chín-module-hệ-thống)
-   [10. Tích hợp Workflow và
    Approval](#10-tích-hợp-workflow-và-approval)
-   [11. Tích hợp Notification và
    Numbering](#11-tích-hợp-notification-và-numbering)
-   [12. Phát triển module nghiệp vụ
    mới](#12-phát-triển-module-nghiệp-vụ-mới)
-   [13. Tài khoản mẫu](#13-tài-khoản-mẫu)
-   [14. Bảo mật và vận hành](#14-bảo-mật-và-vận-hành)
-   [15. Nâng cấp cơ sở dữ liệu](#15-nâng-cấp-cơ-sở-dữ-liệu)
-   [16. Menu và phân nhóm module](#16-menu-và-phân-nhóm-module)
-   [17. Trạng thái và lộ trình](#17-trạng-thái-và-lộ-trình)
-   [18. Đóng góp](#18-đóng-góp)
-   [19. Giấy phép](#19-giấy-phép)
-   [20. Cộng đồng](#20-cộng-đồng)

------------------------------------------------------------------------

## 1. Tổng quan

App5 được định hướng là nền tảng ứng dụng quản lý nội bộ doanh nghiệp mã
nguồn mở. Hệ thống cung cấp các chức năng nền tảng dùng chung để những
module nghiệp vụ có thể phát triển độc lập nhưng vẫn tuân theo một cơ
chế xác thực, phân quyền, kiểm soát dữ liệu và vận hành thống nhất.

Các module hệ thống được dùng chung trên toàn nền tảng. Dữ liệu nghiệp
vụ được tổ chức theo phạm vi công ty, chi nhánh, bộ phận và nhóm.

## 2. Bài toán và giải pháp

### Bài toán

Doanh nghiệp thường gặp những vấn đề sau:

-   Dữ liệu quản lý phân tán trên nhiều phần mềm, bảng tính và hệ thống
    riêng lẻ.
-   Mỗi công ty, chi nhánh hoặc bộ phận sử dụng quy trình quản lý khác
    nhau.
-   Khó kiểm soát quyền truy cập và phạm vi dữ liệu của từng nhân viên.
-   Khó theo dõi lịch sử thao tác và thay đổi dữ liệu.
-   Thiếu cơ chế quản lý quy trình công việc và phê duyệt tập trung.
-   Chi phí bản quyền phần mềm quản lý doanh nghiệp cao.
-   Phụ thuộc vào dịch vụ Cloud hoặc kết nối Internet để vận hành.
-   Khó tùy chỉnh phần mềm theo quy trình đặc thù của doanh nghiệp.

### Giải pháp

App5 cung cấp nền tảng quản lý tập trung, cho phép doanh nghiệp:

-   Sử dụng nền tảng mã nguồn mở, chủ động triển khai và tùy chỉnh.
-   Tận dụng hạ tầng sẵn có của doanh nghiệp.
-   Quản lý nhiều công ty trên cùng một hệ thống.
-   Tổ chức dữ liệu theo cấu trúc **Công ty → Chi nhánh → Bộ phận →
    Nhóm**.
-   Quản lý tập trung người dùng, vai trò và quyền hạn.
-   Kiểm soát quyền theo chức năng và phạm vi tổ chức.
-   Theo dõi nhật ký thao tác và lịch sử thay đổi dữ liệu.
-   Thiết kế và quản lý quy trình công việc, phê duyệt.
-   Quản lý thông báo và tự động đánh số chứng từ.
-   Mở rộng thêm module nghiệp vụ mà không phải xây dựng lại nền tảng.
-   Vận hành trong mạng nội bộ, không bắt buộc kết nối Internet.

## 3. Đối tượng sử dụng

-   Doanh nghiệp có nhiều công ty thành viên.
-   Doanh nghiệp có nhiều chi nhánh, văn phòng và bộ phận.
-   Tổ chức cần quản lý tập trung người dùng và phân quyền.
-   Doanh nghiệp muốn xây dựng hệ thống quản lý nội bộ riêng.
-   Đơn vị phát triển phần mềm muốn mở rộng nền tảng thành ứng dụng
    nghiệp vụ hoặc ERP.

## 4. Tính năng chính

-   Quản lý nhiều công ty, chi nhánh, bộ phận và nhóm.
-   Kiến trúc ứng dụng theo module.
-   Cơ sở dữ liệu tập trung.
-   Xác thực và quản lý người dùng.
-   Phân quyền truy cập theo vai trò (RBAC).
-   Phân quyền theo phạm vi tổ chức.
-   Workflow và Approval dùng chung cho module nghiệp vụ.
-   Notification và Numbering dùng chung.
-   Operation Log và Data Change Log.
-   Soft Delete và khôi phục dữ liệu.
-   Phân trang dữ liệu.
-   Hỗ trợ đa ngôn ngữ.
-   Triển khai nội bộ, hỗ trợ vận hành Offline.

## 5. Kiến trúc hệ thống

App5 sử dụng mô hình **Modular Monolith**: một ứng dụng, một cơ sở dữ
liệu tập trung, các module được tổ chức độc lập theo lĩnh vực chức năng
và tuân thủ quy ước chung.

### Cấu trúc tổ chức

**Công ty → Chi nhánh → Bộ phận → Nhóm**

Mỗi bản ghi nghiệp vụ cần gắn với phạm vi tổ chức phù hợp thông qua
`node_id`. Cơ chế ACL kiểm soát dữ liệu mà người dùng được phép xem hoặc
thao tác.

### Nguyên tắc tổ chức

-   Các module hệ thống (`sys`) được dùng chung trên toàn nền tảng.
-   Module nghiệp vụ (`bsn`, hoặc prefix nghiệp vụ khác) sử dụng các
    dịch vụ nền tảng.
-   Một database chứa toàn bộ bảng; tên bảng dùng prefix để phân biệt
    module.
-   Các thao tác dữ liệu tuân theo cơ chế audit, soft delete và data
    log.
-   Module nghiệp vụ không tự xây dựng lại các chức năng nền tảng như
    xác thực, phân quyền, Workflow, Approval, Notification và Numbering.

## 6. Công nghệ và yêu cầu hệ thống

### Công nghệ

  Thành phần              Phiên bản / lựa chọn
  ----------------------- ---------------------------------
  Hệ điều hành            Windows / Linux
  PHP                     8.5.x
  Phalcon                 5.23.x
  MariaDB                 10.11.x
  Apache                  Có hỗ trợ `mod_rewrite`
  Frontend                AdminLTE 4.10.5
  CSS framework           Bootstrap tích hợp trong assets
  Kiến trúc               Modular Monolith
  Môi trường triển khai   XAMPP / LAMP

### PHP extensions

Các extension cần bật trong `php.ini`:

``` ini
extension=phalcon
extension=gd
extension=mbstring
extension=pdo_mysql
```

Apache cần bật `mod_rewrite` và cấu hình `AllowOverride All` cho thư mục
`htdocs` (hoặc thư mục triển khai tương ứng).

### Hạ tầng khuyến nghị

App5 có thể triển khai trên máy tính cá nhân, máy chủ nội bộ hoặc máy
chủ Linux. Hạ tầng thực tế phụ thuộc vào số lượng người dùng, mức độ
truy cập đồng thời và khối lượng dữ liệu.

Khuyến nghị:

-   Máy chủ chạy được Apache, PHP và MariaDB đúng phiên bản tương thích.
-   Có dung lượng lưu trữ phù hợp với dữ liệu và nhật ký phát sinh.
-   Có mạng LAN nếu nhiều người dùng truy cập đồng thời.
-   Có cơ chế sao lưu cơ sở dữ liệu và dữ liệu hệ thống.
-   Thư mục `storage/` có quyền đọc và ghi phù hợp.

### Khả năng Offline

-   Không bắt buộc kết nối Internet khi vận hành nội bộ.
-   AdminLTE, Bootstrap và Bootstrap Icons được lưu tại `public/assets`.
-   Không phụ thuộc CDN.
-   CAPTCHA được tạo nội bộ bằng GD.
-   Email có thể cấu hình qua SMTP nội bộ; nếu chưa bật, nội dung email
    được ghi vào log.

## 7. Cài đặt trên XAMPP (Windows)

### Bước 1. Chuẩn bị môi trường

Cài đặt XAMPP có PHP tương thích PHP 8.5 và MariaDB 10.11.

Bật các extension trong `php.ini`:

``` ini
extension=phalcon
extension=gd
extension=mbstring
extension=pdo_mysql
```

Bật `mod_rewrite` trong Apache và cấu hình `AllowOverride All` cho
`htdocs`.

### Bước 2. Đưa mã nguồn vào thư mục

Giải nén mã nguồn vào:

``` text
C:\xampp\htdocs\app5
```

### Bước 3. Tạo cơ sở dữ liệu và nạp dữ liệu mẫu

Mở Command Prompt tại thư mục dự án hoặc sử dụng đường dẫn đầy đủ:

``` bat
C:\xampp\mysql\bin\mysql -u root < database\schema.sql
C:\xampp\mysql\bin\mysql -u root < database\seed.sql
```

Nếu tài khoản MariaDB có mật khẩu, bổ sung tham số `-p` và nhập mật khẩu
khi được yêu cầu.

### Bước 4. Cấu hình kết nối

Chỉnh sửa:

``` text
app/config/config.php
```

Kiểm tra các thông số:

-   `db.username`
-   `db.password`

Đồng thời rà soát cấu hình ứng dụng và email phù hợp với môi trường
triển khai.

### Bước 5. Khởi động ứng dụng

Bật Apache và MariaDB trong XAMPP, sau đó truy cập:

**http://localhost/app5**

### Lưu ý sau cài đặt

-   Thư mục `storage/` (sessions, cache, logs) phải có quyền ghi.
-   Khi triển khai thực tế, đặt `debug => false`.
-   Thay đổi mật khẩu của toàn bộ tài khoản mẫu.
-   Thiết lập sao lưu định kỳ cho database và dữ liệu cần thiết.
-   Trên Linux, cấu hình DocumentRoot trỏ vào `app5/public`; khi đó
    `base_uri` tự nhận là `/`.

## 8. Cấu trúc mã nguồn

Cấu trúc tổng quát:

``` text
app/
  config/
    config.php          Kết nối database, mail và cấu hình hệ thống
    modules.php         Đăng ký module, chức năng và thao tác
    hooks.php           Khai báo callback nghiệp vụ
    groups.php          Khai báo nhóm menu (nếu tùy chỉnh)

  core/
    Bootstrap            Khởi tạo ứng dụng và module
    Repo                 CRUD, Soft Delete, Audit, Data Change Log
    Auth                 Xác thực người dùng
    Acl                  Kiểm soát quyền truy cập và phạm vi dữ liệu
    Lang                 Quản lý ngôn ngữ
    Format               Định dạng dữ liệu
    Logger               Nhật ký hệ thống
    Csrf                 Bảo vệ CSRF
    Captcha              CAPTCHA
    Mailer               Gửi email
    BaseController       Xác thực, CSRF và kiểm tra quyền
    CrudController       CRUD dùng chung
    Workflow             Xử lý quy trình
    Approval             Xử lý phê duyệt
    Notify               Xử lý thông báo
    Numbering            Đánh số chứng từ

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
    layouts/             Giao diện AdminLTE
    crud/                Form và danh sách dùng chung
    ...                  View của từng module

database/
  schema.sql
  seed.sql
  upgrade_sys006_sys007.sql
  upgrade_sys008_sys009.sql

public/
  index.php
  assets/                Tài nguyên giao diện chạy Offline

storage/
  sessions/
  cache/
  logs/
```

## 9. Chín module hệ thống

App5 hiện có 9 module hệ thống cốt lõi, cung cấp nền tảng để phát triển
các module nghiệp vụ khác.

  ---------------------------------------------------------------------------------
  Module                  Bảng dữ liệu                Nội dung chính
  ----------------------- --------------------------- -----------------------------
  **SYS001 -- Ngôn ngữ**  `sys001languages`,          Hỗ trợ nhiều ngôn ngữ (vi,
                          `sys001keys`,               en, zh-TW); ngôn ngữ mặc định
                          `sys001translations`        và ngôn ngữ riêng từng người
                                                      dùng; quản lý từ khóa, bản
                                                      dịch; xuất/nhập JSON; định
                                                      dạng ngày, số và tiền tệ theo
                                                      ngôn ngữ.

  **SYS002 -- Cây tổ      `sys002nodes`               Quản lý Công ty → Chi nhánh →
  chức**                                              Bộ phận → Nhóm trong một
                                                      bảng; quan hệ cha-con, mã,
                                                      trạng thái, chuyển nhánh và
                                                      tự cập nhật `path`/`level`.

  **SYS003 -- Người       `sys003users`,              Tạo, sửa, khóa, mở khóa; đăng
  dùng**                  `sys003user_nodes`,         nhập, đăng xuất; CAPTCHA;
                          `sys003sessions`,           quên mật khẩu qua email; quản
                          `sys003login_history`,      lý phiên đăng nhập có thời
                          `sys003password_resets`,    hạn và có thể thu hồi; kiểm
                          `sys003settings`            soát LAN/Internet theo tài
                                                      khoản; hồ sơ cá nhân, lịch sử
                                                      đăng nhập; người dùng thuộc
                                                      một hoặc nhiều node.

  **SYS004 -- Phân        `sys004roles`,              Quản lý vai trò và kế thừa
  quyền**                 `sys004permissions`,        vai trò; quyền theo dạng
                          `sys004role_permissions`,   `module.chức_năng.thao_tác`
                          `sys004user_roles`          (Xem/Thêm/Sửa/Xóa/Duyệt); ma
                                                      trận quyền; gán nhiều vai trò
                                                      theo phạm vi node; kiểm tra
                                                      quyền tại Backend
                                                      (`BaseController`) và
                                                      Frontend (`can()` trong
                                                      view).

  **SYS005 -- Nhật ký**   `sys005operation_logs`,     Operation Log và Data Change
                          `sys005data_logs`           Log; lưu dữ liệu trước/sau
                                                      dạng JSON; tìm kiếm, lọc,
                                                      xuất CSV; trigger MariaDB hỗ
                                                      trợ chặn `UPDATE`/`DELETE`.

  **SYS006 -- Quy trình** `sys006workflows`,          Thiết kế quy trình theo loại
                          `sys006steps`,              chứng từ và phạm vi đơn vị;
                          `sys006transitions`,        hỗ trợ Bắt đầu, Công việc,
                          `sys006instances`,          Phê duyệt, Rẽ nhánh điều
                          `sys006tasks`,              kiện, Tách song song, Hợp
                          `sys006arrivals`,           nhất và Kết thúc; chuyển tiếp
                          `sys006history`             có điều kiện và nhánh mặc
                                                      định; giao người xử lý theo
                                                      người gửi/người dùng/vai
                                                      trò/đơn vị; kiểm tra thiết kế
                                                      trước khi kích hoạt; sao chép
                                                      phiên bản; theo dõi lượt
                                                      chạy, lịch sử và danh sách
                                                      Công việc của tôi.

  **SYS007 -- Phê duyệt** `sys007policies`,           Chính sách theo loại chứng
                          `sys007policy_levels`,      từ; nhiều cấp phê duyệt tuần
                          `sys007requests`,           tự; ngưỡng số tiền; người
                          `sys007request_levels`,     duyệt theo người dùng/vai
                          `sys007history`             trò/đơn vị; chế độ một người
                                                      hoặc tất cả; gửi yêu cầu,
                                                      Duyệt/Từ chối/Yêu cầu chỉnh
                                                      sửa và gửi lại theo vòng mới,
                                                      hủy yêu cầu; chặn tự duyệt;
                                                      hộp thư Chờ tôi duyệt và lịch
                                                      sử đầy đủ.

  **SYS008 -- Thông báo** `sys008notifications`,      Chuông thông báo và hộp thư;
                          `sys008recipients`          theo dõi chưa đọc/đã đọc,
                                                      lọc, ẩn; gửi thủ công tới
                                                      người dùng/vai trò/đơn vị
                                                      (bao gồm đơn vị con)/toàn hệ
                                                      thống với kiểm soát phạm vi;
                                                      theo dõi tỷ lệ đã đọc; thu
                                                      hồi (xóa mềm) và khôi phục;
                                                      tự phát sinh thông báo đa
                                                      ngôn ngữ khi có công việc
                                                      được giao, yêu cầu cần duyệt,
                                                      kết quả duyệt hoặc kết thúc
                                                      quy trình.

  **SYS009 -- Đánh số**   `sys009rules`,              Quản lý quy tắc sinh mã với
                          `sys009counters`,           tiền tố, hậu tố, mã đơn vị
                          `sys009issued`              `{NODE}`, định dạng ngày
                                                      `YYYY/YY/MM/DD`, ký tự ngăn
                                                      cách, độ dài số, số bắt đầu
                                                      và bước tăng; đặt lại theo
                                                      năm/tháng/ngày; phạm vi công
                                                      ty/đơn vị (quy tắc tại đơn vị
                                                      sâu nhất được ưu tiên); cấp
                                                      số nguyên tử, duy nhất theo
                                                      từng quy tắc; xem bộ đếm, đặt
                                                      số kế tiếp, xem lịch sử mã đã
                                                      cấp và cấp số thủ công.
  ---------------------------------------------------------------------------------

### Phạm vi sử dụng

Các module hệ thống được dùng chung trên toàn nền tảng. Dữ liệu của các
module nghiệp vụ cần được giới hạn theo phạm vi tổ chức thông qua ACL;
quyền hệ thống và quyền nghiệp vụ được kiểm tra tại Backend.

## 10. Tích hợp Workflow và Approval

Các module nghiệp vụ có thể sử dụng trực tiếp Workflow và Approval của
hệ thống, không cần tự xây dựng lại cơ chế xử lý quy trình hoặc phê
duyệt.

### 10.1. Khởi chạy Workflow

Quy trình đang Active được xác định theo `doc_type` và đơn vị:

``` php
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

### 10.2. Gửi yêu cầu Approval

Chính sách phê duyệt đang Active được xác định theo `doc_type` và đơn
vị:

``` php
$requestId = \App\Core\Approval::submit([
    'doc_type' => 'bsn001.orders',
    'doc_id'   => $id,
    'title'    => 'Đơn hàng #1',
    'amount'   => 15000000,
    'node_id'  => $nodeId
]);
```

### 10.3. Kiểm tra trạng thái phê duyệt

``` php
$status = \App\Core\Approval::status(
    'bsn001.orders',
    $id
);
```

### 10.4. Nhận kết quả từ Workflow và Approval

Module nghiệp vụ nhận kết quả thông qua:

``` text
app/config/hooks.php
```

-   **Approval:** khai báo callback theo dạng
    `'doc_type' => 'Lớp::phươngThức'`. Phương thức nhận
    `array $request, string $result`.
-   **Workflow:** khai báo callback theo dạng
    `'wf:doc_type' => 'Lớp::phươngThức'`. Phương thức nhận
    `array $instance, string $status`.

### 10.5. Dữ liệu mẫu

Hệ thống có dữ liệu minh họa:

-   Chính sách phê duyệt: `DEMO_EXPENSE`, `DEMO_L1`.
-   Quy trình: `WF_PURCHASE`.
-   Loại quy trình: `demo.purchase`.
-   Luồng xử lý: Phê duyệt → nếu từ 10 triệu thì kiểm tra ngân sách và
    pháp lý song song → thực hiện.

Có thể tạo yêu cầu thử nghiệm tại menu **Phê duyệt → Yêu cầu phê
duyệt**.

## 11. Tích hợp Notification và Numbering

### 11.1. Gửi thông báo đến người dùng

``` php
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

### 11.2. Gửi thông báo theo đối tượng nhận

``` php
\App\Core\Notify::toAudience('role', $roleId, [...]);
```

Các loại đối tượng nhận:

-   `user`: Người dùng.
-   `role`: Vai trò.
-   `node`: Đơn vị và các đơn vị con.
-   `all`: Toàn hệ thống.

### 11.3. Tạo thông báo sự kiện đa ngôn ngữ

``` php
\App\Core\Notify::event(
    $userIds,
    'nt.task_assigned',
    [
        'title' => '..',
        'step'  => '..'
    ]
);
```

Nội dung sử dụng khóa dịch `<key>.title` và `<key>.body`, hiển thị theo
ngôn ngữ của người nhận.

Notification được thiết kế để không ném lỗi làm ảnh hưởng đến nghiệp vụ
gọi nó.

> Đường dẫn trong thông báo chỉ được sử dụng cho liên kết nội bộ.

### 11.4. Tự động đánh số chứng từ

Gọi Numbering trong cùng giao dịch tạo chứng từ:

``` php
$code = \App\Core\Numbering::next(
    'bsn001.orders',
    $nodeId,
    ['doc_id' => $id]
);
```

Ví dụ mã được sinh:

``` text
PO-202612-00001
```

Nếu giao dịch bị rollback thì số được trả lại, tránh thủng số.

**Lưu ý đối với quy tắc đánh số:**

-   Chu kỳ đặt lại phải có đủ thành phần ngày trong định dạng ngày. Ví
    dụ, đặt lại theo tháng cần có `YYYYMM`.
-   Hệ thống từ chối cấu hình định dạng ngày không phù hợp nếu có nguy
    cơ sinh mã trùng.
-   Sau khi đã cấp số, không thay đổi được số bắt đầu, bước tăng hoặc
    chu kỳ đặt lại.

## 12. Phát triển module nghiệp vụ mới

Ví dụ phát triển module `bsn001`.

### Bước 1. Tạo cấu trúc module

``` text
app/modules/bsn001/
  Module.php
  Controllers/
```

Khai báo module trong `Bootstrap::$modules` và `app/config/modules.php`.

### Bước 2. Quy ước bảng dữ liệu

Bảng nghiệp vụ cần có:

-   `node_id`: Phạm vi tổ chức.
-   `created_at`, `created_by`: Thông tin tạo.
-   `updated_at`, `updated_by`: Thông tin cập nhật.
-   `deleted_at`, `deleted_by`: Thông tin xóa mềm.

Tên bảng cần tuân theo quy ước prefix module của dự án.

### Bước 3. Xây dựng Controller

Controller kế thừa `CrudController`, khai báo các thành phần phù hợp:

-   `$permFunc`
-   `fields()`
-   `columns()`

### Bước 4. Kiểm soát phạm vi dữ liệu

Sử dụng `scopeWhere()` với ACL để lọc dữ liệu theo phạm vi tổ chức:

``` php
di('acl')->scopeSql(
    'bsn001.products.view',
    't.node_id'
);
```

Đảm bảo dữ liệu được lọc theo công ty, chi nhánh, bộ phận và nhóm. Không
chỉ ẩn dữ liệu ở giao diện; truy vấn Backend phải áp dụng phạm vi quyền.

### Bước 5. Đồng bộ quyền

Vào:

**Phân quyền → Quyền → Đồng bộ quyền**

Sau đó gán các quyền tương ứng cho vai trò.

Quyền có dạng `module.chức_năng.thao_tác`, ví dụ `bsn001.products.view`.

### Bước 6. Ghi dữ liệu

Các thao tác ghi dữ liệu sử dụng các phương thức Repo:

``` php
Repo::insert();
Repo::update();
Repo::softDelete();
```

Các thao tác này được tích hợp cơ chế xóa mềm, Audit và Data Change Log.

### Bước 7. Sử dụng dịch vụ hệ thống

Module nghiệp vụ có thể sử dụng lại:

-   `Workflow`: Khởi chạy và theo dõi quy trình.
-   `Approval`: Gửi và kiểm tra yêu cầu phê duyệt.
-   `Notify`: Gửi thông báo.
-   `Numbering`: Sinh mã chứng từ tự động.

Nhờ đó, module nghiệp vụ không cần tự xây dựng lại các chức năng nền
tảng.

## 13. Tài khoản mẫu

  -----------------------------------------------------------------------
  Tài khoản         Mật khẩu          Vai trò           Ghi chú
  ----------------- ----------------- ----------------- -----------------
  `admin`           `Admin@123`       Quản trị hệ thống Toàn quyền; cho
                                                        phép Internet

  `xyz.admin`       `XyzAdmin@123`    Quản trị công ty  Chỉ công ty XYZ

  `manager.hcm`     `Manager@123`     Quản lý           Chi nhánh HCM;
                                                        chỉ mạng nội bộ

  `staff.it`        `Staff@123`       Nhân viên         Phòng CNTT; chỉ
                                                        mạng nội bộ

  `auditor`         `Auditor@123`     Kiểm toán nhật ký Chỉ xem SYS005

  `abc.admin`       `AbcAdmin@123`    Quản trị công ty  Công ty ABC; quản
                                                        lý quy trình/phê
                                                        duyệt demo

  `locked.user`     `Locked@123`      ---               Tài khoản bị khóa
  -----------------------------------------------------------------------

Có thể đăng nhập bằng tên đăng nhập, email hoặc mã nhân viên.

> **Cảnh báo bảo mật:** Các tài khoản trên chỉ phục vụ mục đích thử
> nghiệm. Hãy thay đổi mật khẩu trước khi đưa hệ thống vào sử dụng thực
> tế.

## 14. Bảo mật và vận hành

### Các cơ chế bảo mật đã triển khai

-   Mật khẩu được băm bằng bcrypt.
-   Khóa tạm tài khoản sau nhiều lần đăng nhập sai.
-   CAPTCHA sử dụng một lần.
-   CSRF cho mọi yêu cầu POST.
-   Xuất CSV có cơ chế chống CSV Injection.
-   Phiên đăng nhập lưu trong database (`sys003sessions`), có thể thu
    hồi.
-   Đổi hoặc đặt lại mật khẩu sẽ thu hồi các phiên khác.
-   Chống leo thang đặc quyền: chỉ cấp được quyền/vai trò mà người thao
    tác đang có.
-   Không cho phép người dùng tự gán vai trò cho chính mình.
-   Token đặt lại mật khẩu được lưu dạng SHA-256, sử dụng một lần và có
    thời hạn.

### Cấu hình email

Mặc định email được tắt:

``` php
mail.enabled = false;
```

Khi chưa bật SMTP, nội dung email được ghi vào:

``` text
storage/logs/mail.log
```

Có thể cấu hình SMTP nội bộ tại:

``` text
app/config/config.php
```

### Lưu ý khi triển khai thực tế

-   Đặt `debug => false`.
-   Thay đổi toàn bộ mật khẩu mẫu.
-   Không để lộ file cấu hình, log hoặc dữ liệu nội bộ ra ngoài web
    root.
-   Giới hạn quyền truy cập thư mục `storage/`.
-   Thiết lập sao lưu và kiểm tra khả năng phục hồi dữ liệu.
-   Rà soát cấu hình Apache, PHP, MariaDB và quyền truy cập mạng.
-   Kiểm thử bảo mật tổng thể trước khi đưa hệ thống vào vận hành chính
    thức.

Các cơ chế đã triển khai không thay thế cho việc kiểm thử bảo mật tổng
thể và quy trình vận hành an toàn.

## 15. Nâng cấp cơ sở dữ liệu

Nếu đang sử dụng cơ sở dữ liệu của phiên bản 5 module, import lần lượt:

``` text
database/upgrade_sys006_sys007.sql
database/upgrade_sys008_sys009.sql
```

Các file nâng cấp được thiết kế để có thể chạy lại an toàn. Phần dữ liệu
mẫu ở cuối file là tùy chọn.

Từ điển ngôn ngữ tự làm mới sau khi import; không cần xóa
`storage/cache`.

## 16. Menu và phân nhóm module

Menu bên trái có 3 cấp:

**Nhóm → Module → Chức năng**

Nhóm của module mặc định được xác định từ phần prefix của mã module:

-   `sys001` đến `sys009` → nhóm `sys` (Hệ thống).
-   `bsn001` trở đi → nhóm `bsn` (Nghiệp vụ).

Vì vậy, khi thêm module mới theo quy ước prefix, thông thường không cần
cấu hình nhóm riêng.

Muốn đặt module vào nhóm khác:

1.  Thêm `'group' => 'ten'` vào khai báo module trong
    `app/config/modules.php`.
2.  Khai báo nhóm (icon, nhãn) trong `app/config/groups.php`.
3.  Thêm khóa dịch `group.ten`.

Nhóm/module chứa chức năng mà người dùng không có quyền xem sẽ tự ẩn. Ô
**Tìm menu...** phía trên menu dùng để lọc nhanh theo tên chức năng hoặc
module.

## 17. Trạng thái và lộ trình

**Trạng thái dự án: Đang trong giai đoạn phát triển.**

App5 hiện đã xây dựng 9 module hệ thống nền tảng: Ngôn ngữ, Cây tổ chức,
Người dùng, Phân quyền, Nhật ký, Workflow, Approval, Notification và
Numbering.

### Tiến độ

-   [x] Xây dựng kiến trúc hệ thống cốt lõi.
-   [x] Xác thực và quản lý người dùng.
-   [x] Phân quyền truy cập theo vai trò (RBAC).
-   [x] Quản lý nhiều công ty.
-   [x] Quản lý chi nhánh, bộ phận và nhóm.
-   [x] Quản lý nhật ký thao tác và lịch sử thay đổi dữ liệu.
-   [x] Quản lý quy trình công việc (Workflow).
-   [x] Quản lý phê duyệt (Approval).
-   [x] Quản lý thông báo (Notification).
-   [x] Tự động đánh số chứng từ (Numbering).
-   [ ] Phát triển các module nghiệp vụ dùng chung.
-   [ ] Phát triển các module nghiệp vụ ERP.
-   [ ] Hoàn thiện tài liệu và dữ liệu mẫu.
-   [ ] Kiểm thử và tối ưu triển khai thực tế.

Giai đoạn tiếp theo tập trung vào phát triển các module nghiệp vụ và
hoàn thiện nền tảng để có thể triển khai trong môi trường doanh nghiệp
thực tế.

## 18. Đóng góp

App5 hoan nghênh sự tham gia của cộng đồng lập trình viên và doanh
nghiệp.

Bạn có thể đóng góp thông qua:

-   Báo cáo lỗi (Bug Report).
-   Đề xuất tính năng (Feature Request).
-   Cải thiện mã nguồn.
-   Hoàn thiện tài liệu.
-   Phát triển module mới.
-   Kiểm thử và đánh giá bảo mật.

Vui lòng đọc `CONTRIBUTING.md` trước khi gửi Pull Request (nếu tệp này
có trong repository).

## 19. Giấy phép

App5 được phát hành theo **Apache License 2.0**.

Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## 20. Cộng đồng

App5 được phát triển với định hướng trở thành nền tảng ứng dụng quản lý
nội bộ doanh nghiệp mã nguồn mở dành cho cộng đồng Việt Nam.

Chúng tôi chào đón các lập trình viên, doanh nghiệp và tổ chức cùng tham
gia đóng góp, sử dụng và phát triển hệ sinh thái App5.

**App5 -- Nền tảng quản lý doanh nghiệp do cộng đồng cùng xây dựng.**
