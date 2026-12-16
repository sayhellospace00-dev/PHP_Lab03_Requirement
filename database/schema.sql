-- FoundIt — PHPLab03
 
CREATE DATABASE IF NOT EXISTS foundit
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundit;
 
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS items;
 
-- Bảng người dùng: KHÔNG có cột password, chỉ lưu bản băm.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
CREATE TABLE items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description VARCHAR(1000) NOT NULL,
  category    VARCHAR(30) NOT NULL,
  location    VARCHAR(100) NOT NULL,
  found_date  DATE NOT NULL,
  status      ENUM('open', 'returned') NOT NULL DEFAULT 'open',
  photo       VARCHAR(100) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE,

  INDEX idx_items_user_id (user_id),
  INDEX idx_items_status (status),
  INDEX idx_items_found_date (found_date),
  INDEX idx_items_category (category)
) ENGINE=InnoDB;
 
-- Tài khoản mẫu (chỉ dùng để học):
--   admin   / Admin@123    (role admin)
--   fool    / Fool00@      (role admin)
--   student / Student@123  (role user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'admin@foundit.local',   'Quản trị viên', '$2y$10$OtTZQpnIwc0XB6fdDQa4P.fhbCoRJLh087rhg7.c.qvTO3MC1fvoS', 'admin'),
 ('fool',   'fool@foundit.local',   'Quản trị viên', '$2y$10$VYBLmgPei/AJhAiYgl.3NOGfK91gL/C3kSA2Xi3VAtyArLSGyTVd6', 'admin'),
 ('student', 'student@foundit.local', 'Nguyễn Văn An', '$2y$10$KoZRav1uYTsw9A76guL5MO299B2oR4S2dI919ZTijbfml8nh7m0wq', 'user'),
 ('lan',    'lan@foundit.local',    'Lê Thị Lan', '$2y$10$mtp7.I3yIt0MdiYSttTreO1L8VSClvwRS6OMsx.Ds6jBuxHRKq./m',   'user');
 
INSERT INTO items (user_id, title, description, category, location,
                found_date, status, photo) VALUES
(
    (SELECT id FROM users WHERE username = 'lan'),
    'Tai nghe không dây hồng',
    'Nhặt được một chiếc tai nghe không dây màu hồng tại thư viện. Chủ nhân vui lòng liên hệ để nhận lại.',
    'ĐỒ ĐIỆN TỬ',
    'Thư viện tầng 1',
    '2026-12-01',
    'open',
    'headphones.jpg'
),
(
    (SELECT id FROM users WHERE username = 'lan'),
    'Áo khoác xanh rêu',
    'Nhặt được một chiếc áo khoác màu xanh rêu tại nhà thi đấu. Người mất có thể liên hệ người đăng.',
    'QUẦN ÁO/BALO',
    'Nhà thi đấu',
    '2026-11-29',
    'open',
    'jacket.jpg'
),
(
    (SELECT id FROM users WHERE username = 'student'),
    'Sạc laptop 65W',
    'Nhặt được một bộ sạc laptop công suất 65W tại phòng máy C3.05.',
    'ĐỒ ĐIỆN TỬ',
    'Phòng máy C3.05',
    '2026-11-28',
    'open',
    'charger.jpg'
),
(
    (SELECT id FROM users WHERE username = 'lan'),
    'Bình nước giữ nhiệt xanh',
    'Nhặt được một bình nước giữ nhiệt màu xanh tại phòng học A2.01.',
    'KHÁC',
    'Phòng học A2.01',
    '2026-11-27',
    'open',
    'bottle.jpg'
),
(
    (SELECT id FROM users WHERE username = 'student'),
    'Ô gấp màu tím',
    'Nhặt được một chiếc ô gấp màu tím tại hội trường B.',
    'KHÁC',
    'Hội trường B',
    '2026-11-26',
    'open',
    'umbrella.jpg'
),
(
    (SELECT id FROM users WHERE username = 'student'),
    'Chùm chìa khóa 3 chiếc',
    'Nhặt được một chùm chìa khóa gồm 3 chiếc tại bãi xe cổng 2.',
    'KHÁC',
    'Bãi xe cổng 2',
    '2026-11-24',
    'open',
    'keys.jpg'
),
(
    (SELECT id FROM users WHERE username = 'lan'),
    'Thẻ sinh viên khoa CNTT',
    'Nhặt được một thẻ sinh viên khoa Công nghệ thông tin tại thư viện tầng 2.',
    'GIẤY TỜ/THẺ',
    'Thư viện tầng 2',
    '2026-11-22',
    'open',
    'student_card.jpg'
),
(
    (SELECT id FROM users WHERE username = 'student'),
    'Ví da nâu có thẻ ATM',
    'Nhặt được một chiếc ví da màu nâu có thẻ ATM bên trong tại căng tin khu A.',
    'VÍ/TIỀN',
    'Căng tin khu A',
    '2026-11-20',
    'open',
    'wallet.jpg'
);