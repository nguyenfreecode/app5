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

Vui lòng xem tệp [LICENSE](LICENSE) để biết thêm chi tiết.

## Cộng đồng

Các doanh nghiệp được chào đón tham gia đóng góp, phát triển và xây dựng hệ sinh thái ứng dụng App5 mã nguồn mở.
