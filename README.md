# UniFind

**Hệ thống tìm kiếm đồ thất lạc trong trường đại học.**

UniFind là website giúp sinh viên đăng tin **cần tìm đồ** khi bị mất đồ, hoặc đăng tin **tìm chủ** khi nhặt được đồ. Sinh viên tìm kiếm tin của nhau và liên hệ trực tiếp để trao trả. Quản trị viên kiểm duyệt tin đăng, xử lý báo cáo vi phạm và quản lý tài khoản.

## Tính năng

**Sinh viên**
- Đăng ký, đăng nhập, đăng xuất.
- Tìm kiếm tin theo từ khóa; lọc theo loại tin, danh mục, địa điểm, thời gian đăng.
- Đăng tin cần tìm / tìm chủ, kèm ảnh và cách liên hệ.
- Xem chi tiết tin và cách liên hệ của người đăng.
- Quản lý tin của mình: đánh dấu đã tìm thấy / đã trả đồ, đóng tin, gia hạn, xóa.
- Báo cáo tin vi phạm.
- Xem hồ sơ, sửa họ và tên, đổi mật khẩu.

**Quản trị viên**
- Xem thống kê tổng quan.
- Ẩn, hiện lại hoặc xóa tin đăng.
- Xử lý báo cáo vi phạm.
- Khóa hoặc mở khóa tài khoản sinh viên.

## Công nghệ

- PHP 8
- MySQL
- HTML, CSS, JavaScript
- Chạy trên XAMPP (Apache + MySQL)

## Cài đặt

1. Chép thư mục `UniFind` vào thư mục `htdocs` của XAMPP (ví dụ `C:\xampp\htdocs\UniFind`).
2. Mở XAMPP Control Panel, bật **Apache** và **MySQL**.
3. Mở `http://localhost/phpmyadmin`, chọn **Nhập (Import)** và nhập tệp `database/unifind.sql`.
4. Mở `config/config.php` và kiểm tra thông tin kết nối (mặc định của XAMPP: người dùng `root`, mật khẩu để trống).
5. Truy cập `http://localhost/UniFind/`.

## Tài khoản dùng thử

| Vai trò | Tên đăng nhập | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin` | `Admin@123` |
| Sinh viên | `minh` | `Matkhau123` |

Hãy đổi mật khẩu mẫu trước khi đưa hệ thống cho người khác sử dụng.

## Cấu trúc thư mục

```
UniFind/
├── index.php                  Cổng vào website
├── auth/                      Tài khoản
│   ├── login.php              Đăng nhập
│   ├── register.php           Đăng ký
│   └── logout.php             Đăng xuất
├── user/                      Khu sinh viên
│   ├── index.php              Trang chủ, tìm kiếm và bộ lọc
│   ├── detail.php             Chi tiết tin, báo cáo tin
│   ├── post.php               Đăng tin
│   ├── my-items.php           Tin của tôi
│   └── profile.php            Hồ sơ cá nhân, đổi mật khẩu
├── admin/                     Khu quản trị
│   ├── index.php              Tổng quan, thống kê
│   ├── posts.php              Quản lý tin đăng
│   ├── post.php               Chi tiết một tin
│   ├── reports.php            Xử lý báo cáo vi phạm
│   └── users.php              Quản lý tài khoản sinh viên
├── includes/                  Mã dùng chung
│   ├── init.php               Khởi tạo mỗi lần mở trang
│   ├── functions.php          Các hàm dùng chung
│   ├── header.php             Đầu trang, menu sinh viên
│   ├── footer.php             Cuối trang sinh viên
│   ├── header_plain.php       Đầu trang không menu (đăng nhập, đăng ký, lỗi)
│   ├── auth_hero.php          Khối giới thiệu ở trang đăng nhập, đăng ký
│   ├── admin_header.php       Đầu trang, menu quản trị
│   ├── admin_footer.php       Cuối trang quản trị
│   ├── error_page.php         Trang báo lỗi
│   └── icons.php              Biểu tượng
├── config/
│   └── config.php             Cấu hình kết nối
├── database/
│   └── unifind.sql            Cơ sở dữ liệu và dữ liệu mẫu
├── assets/
│   ├── css/                   Giao diện
│   ├── js/                    Xử lý phía trình duyệt (app.js, auth.js)
│   └── img/                   Logo và hình ảnh
└── uploads/                   Ảnh người dùng tải lên
```

## Nhóm thực hiện

Nhóm 2:

- Nguyễn Hữu Nhân
- Lê Minh Quân
- Lê Vũ Hoài Niệm (nhóm trưởng)
- Nguyễn Huỳnh Quốc Tịnh