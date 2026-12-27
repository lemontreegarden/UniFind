-- ============================================================================
-- UniFind - CSDL MySQL
-- Cách nhập (XAMPP): phpMyAdmin -> tab "Nhập (Import)" -> chọn file này -> Thực hiện.
-- File tự tạo CSDL unifind (nếu chưa có), xóa và tạo lại toàn bộ bảng + dữ liệu mẫu.
-- Nhập lại bất cứ lúc nào để đưa CSDL về bản mới nhất (dữ liệu cũ sẽ mất).
--
-- Tài khoản mẫu:
--   Quản trị : admin  / Admin@123
--   Sinh viên: minh   / Matkhau123
-- Mật khẩu được lưu dạng băm (password_hash), không có mật khẩu thô trong CSDL.
-- ============================================================================


CREATE DATABASE IF NOT EXISTS unifind CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE unifind;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS claim_images;
DROP TABLE IF EXISTS claims;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS login_attempts;
SET FOREIGN_KEY_CHECKS = 1;

-- Người dùng
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(30)  NOT NULL UNIQUE,          -- chữ thường, a-z 0-9 _
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,                 -- kết quả của password_hash()
    full_name     VARCHAR(100) NOT NULL,
    phone         VARCHAR(20)  NULL,
    role          VARCHAR(10)  NOT NULL DEFAULT 'student', -- student | admin
    status        VARCHAR(10)  NOT NULL DEFAULT 'active',  -- active | locked
    created_at    DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh mục đồ vật và địa điểm
CREATE TABLE categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE locations (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tin đăng (mất đồ / nhặt được)
CREATE TABLE posts (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        VARCHAR(10)  NOT NULL,                   -- lost | found
    title       VARCHAR(120) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    location_id INT UNSIGNED NOT NULL,
    event_date  DATE         NOT NULL,                   -- ngày mất / ngày nhặt
    description TEXT         NOT NULL,
    contact     VARCHAR(200) NOT NULL DEFAULT '',        -- cách liên hệ (SĐT / Zalo / link Facebook...)
    image       VARCHAR(255) NULL,                       -- đường dẫn ảnh (uploads/xxx.jpg)
    status      VARCHAR(10)  NOT NULL DEFAULT 'open',    -- open | returned | closed (tự đóng sau 30 ngày)
    visibility  VARCHAR(10)  NOT NULL DEFAULT 'visible', -- visible | hidden (quản trị ẩn)
    created_at  DATETIME     NOT NULL,
    FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_posts_list ON posts (visibility, status, created_at);
CREATE INDEX idx_posts_user ON posts (user_id);

-- Báo cáo tin vi phạm
CREATE TABLE reports (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,                    -- người báo cáo
    reason     VARCHAR(60)  NOT NULL,
    detail     TEXT         NOT NULL,
    status     VARCHAR(10)  NOT NULL DEFAULT 'pending',  -- pending | resolved | dismissed
    created_at DATETIME     NOT NULL,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_reports_status ON reports (status, created_at);

-- Ghi nhận đăng nhập sai (giới hạn dò mật khẩu)
CREATE TABLE login_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ident      VARCHAR(190) NOT NULL,
    ip         VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX idx_attempts ON login_attempts (ident, ip, created_at);

-- ---------------------------------------------------------------------------
-- Dữ liệu ban đầu
-- ---------------------------------------------------------------------------
INSERT INTO categories (name) VALUES
 ('Ví / Bóp'), ('Thẻ sinh viên / CCCD'), ('Điện thoại'), ('Chìa khóa'),
 ('Áo / Phụ kiện'), ('Balo / Túi'), ('Sách / Vở'), ('Tai nghe / Điện tử'),
 ('Kính'), ('Bình nước'), ('Khác');

INSERT INTO locations (name) VALUES
 ('Thư viện'), ('Giảng đường A'), ('Giảng đường B'), ('Căng tin'),
 ('Khuôn viên'), ('Nhà xe'), ('Ký túc xá'), ('Sân thể thao'), ('Khác');

INSERT INTO users (username, email, password_hash, full_name, phone, role, status, created_at) VALUES
 ('admin', 'admin@unifind.local', '$2y$10$cHGBLKizO2ysQYN.L3yfUO0lODcR/DA4m4ZjWPTzFkCgp85zZSIeS', 'Quản trị viên', NULL, 'admin', 'active', NOW()),
 ('minh',  'minh.nv@st.qnu.edu.vn', '$2y$10$6PCF0tn0m9vRLG3Fto3zF.g0lPycl5xch4VmRSOA3c8Dfdbr.GypK', 'Nguyễn Văn Minh', '0912345678', 'student', 'active', NOW());

INSERT INTO posts (user_id, type, title, category_id, location_id, event_date, description, contact, image, status, visibility, created_at) VALUES
 (2, 'found', 'Balo đen',         6, 1, CURDATE(), 'Nhặt được balo màu đen ở tầng 2 thư viện, bên trong có sách và hộp bút.', 'Zalo 0912345678', 'assets/img/balo.jpg',    'open', 'visible', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
 (2, 'found', 'Tai nghe AirPods', 8, 1, CURDATE(), 'Hộp tai nghe AirPods màu trắng, để quên trên bàn đọc sách.',                 'Zalo 0912345678', 'assets/img/airpods.jpg', 'open', 'visible', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
 (2, 'lost',  'Kính cận',         9, 2, CURDATE(), 'Mất kính cận gọng đen tròn sau giờ học ở giảng đường A. Ai thấy xin liên hệ giúp.', '0912345678', 'assets/img/kinh.jpg', 'open', 'visible', DATE_SUB(NOW(), INTERVAL 4 HOUR)),
 (2, 'found', 'Bình nước',       10, 5, CURDATE(), 'Bình nước nhựa trong, nắp xanh, nhặt được ở khuôn viên gần sân bóng.',     'facebook.com/minh.nv', 'assets/img/binh.jpg',    'open', 'visible', DATE_SUB(NOW(), INTERVAL 1 HOUR));
