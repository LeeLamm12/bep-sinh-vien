-- =====================================================================
-- CSDL v5 - Bếp Sinh Viên (Đề tài 3: website đặt món ăn online)
-- 4 bảng: users, foods, orders, order_details
-- Quan hệ:  users 1-N orders  |  orders 1-N order_details  |  foods 1-N order_details
-- Tài khoản demo (mật khẩu chung: 123456): admin, lelam, ngochan, tuankiet, trieukhang, hongy, tram (trieukhang đang bị khóa)
-- =====================================================================
CREATE DATABASE IF NOT EXISTS food_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE food_shop;

DROP TABLE IF EXISTS order_details;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS foods;
DROP TABLE IF EXISTS users;

-- ---------- Bảng users: lưu cả admin và khách (phân biệt bằng cột role) ----------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,            -- tên đăng nhập, không được trùng
    password VARCHAR(255) NOT NULL,                  -- mật khẩu đã băm bằng password_hash
    fullname VARCHAR(100) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    is_locked TINYINT(1) NOT NULL DEFAULT 0,         -- 1 = bị khóa, không đăng nhập được
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Bảng foods ----------
CREATE TABLE foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,      -- Ăn sáng / Ăn trưa / Ăn chiều / Đồ uống
    price DECIMAL(12,0) NOT NULL,
    image VARCHAR(255) NOT NULL,        -- đường dẫn ảnh trong thư mục images/ (để trống nếu chưa có ảnh)
    description TEXT,
    stock INT NOT NULL DEFAULT 0,       -- số lượng còn trong kho; 0 = hết hàng
    is_hidden TINYINT(1) NOT NULL DEFAULT 0   -- 1 = ngừng bán, không hiện cho khách
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Bảng orders: mỗi đơn thuộc về 1 tài khoản ----------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    total DECIMAL(12,0) NOT NULL,
    status ENUM('Chờ duyệt','Đã duyệt','Đang giao','Hoàn thành','Đã hủy') NOT NULL DEFAULT 'Chờ duyệt',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)       -- không xóa user đã có đơn (chỉ khóa tài khoản)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Bảng order_details: mỗi món trong đơn là 1 dòng ----------
CREATE TABLE order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    food_name VARCHAR(150) NOT NULL,    -- lưu sẵn tên và giá lúc đặt
    price DECIMAL(12,0) NOT NULL,
    quantity INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id)  REFERENCES foods(id)      -- món đã có đơn thì không xóa được, chỉ ẩn (is_hidden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- DỮ LIỆU MẪU
-- =====================================================================

-- 7 tài khoản: admin và 6 thành viên nhóm (mật khẩu chung 123456; trieukhang đang bị khóa để demo)
INSERT INTO users (id, username, password, fullname, role, is_locked) VALUES
(1, 'admin',      '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Quản trị viên', 'admin', 0),
(2, 'lelam',      '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Sơn Lê Lam', 'user', 0),
(3, 'ngochan',    '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Võ Ngọc Hân', 'user', 0),
(4, 'tuankiet',   '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Nguyễn Phương Tuấn Kiệt', 'user', 0),
(5, 'trieukhang', '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Nguyễn Triệu Khang', 'user', 1),
(6, 'hongy',      '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Nguyễn Hồng Y', 'user', 0),
(7, 'tram',       '$2y$10$3XybfbyxJJzRuzUgVvwanedzallKHLHyZKu9WbzODSJw3VefmqGm6', 'Trần Thị Ngọc Trâm', 'user', 0);

-- 41 món (40 món đang bán = đúng 5 trang x 8 món; 1 món ẩn). Có 1 món hết hàng, 1 món còn 1 phần.
-- Phân bố: Ăn sáng 10, Ăn trưa 10, Ăn chiều 11 (1 món ẩn), Đồ uống 10.
-- Tất cả 41 món đều đã có ảnh trong thư mục images/.
INSERT INTO foods (id, name, category, price, image, description, stock, is_hidden) VALUES
(1,  'Bánh mì trứng ốp la', 'Ăn sáng', 15000, 'images/banhmitrungopla.png', 'Bánh mì nướng giòn kẹp trứng ốp la, chả lụa, đồ chua và rau thơm. Gọn nhẹ, ăn nhanh trước giờ vào lớp.', 40, 0),
(2,  'Xôi gà xé', 'Ăn sáng', 20000, 'images/xoigaxe.jpg', 'Xôi nếp dẻo thơm ăn cùng gà xé, hành phi và chút nước mắm chua ngọt. No lâu, giá mềm.', 30, 0),
(3,  'Hủ tiếu thịt bằm', 'Ăn sáng', 30000, 'images/hutieuthitbam.jpg', 'Sợi hủ tiếu dai mềm trong nước dùng ngọt xương, thêm thịt bằm, hẹ và giá. Một tô nóng cho buổi sáng.', 25, 0),
(4,  'Bánh mì thịt nướng', 'Ăn sáng', 20000, 'images/banhmithitnuong.jpg', 'Thịt heo nướng thơm ướp sả, kẹp cùng dưa leo, đồ chua và nước sốt đậm vị.', 35, 0),
(5,  'Bánh cuốn nóng', 'Ăn sáng', 25000, 'images/banhcuonnong.jpg', 'Bánh cuốn mỏng mềm cuốn nhân thịt, ăn kèm chả lụa, hành phi và nước chấm.', 20, 0),
(6,  'Cháo thịt bằm', 'Ăn sáng', 22000, 'images/chaothitbam.jpg', 'Cháo nóng sánh mịn nấu cùng thịt bằm, hành lá và tiêu. Ấm bụng buổi sáng.', 20, 0),
(7,  'Cơm tấm sườn bì chả', 'Ăn trưa', 35000, 'images/comtamsuonbicha.jpg', 'Cơm tấm với sườn nướng, bì, chả trứng, dưa leo và chén nước mắm pha. Món quen thuộc của dân học trò.', 50, 0),
(8,  'Cơm gà chiên giòn', 'Ăn trưa', 35000, 'images/comgachiengion.jpg', 'Đùi gà chiên vàng giòn ăn cùng cơm trắng, dưa chua và nước chấm. Giòn ngoài, mềm trong.', 30, 0),
(9,  'Cơm chiên dương châu', 'Ăn trưa', 30000, 'images/comchienduongchau.jpg', 'Cơm chiên tơi hạt với trứng, lạp xưởng, đậu Hà Lan và cà rốt. Nóng hổi, đủ no cho buổi chiều.', 30, 0),
(10, 'Mì xào bò rau củ', 'Ăn trưa', 35000, 'images/mixaoboraucu.jpg', 'Mì xào cùng thịt bò, cải và cà rốt, nêm đậm đà. Ăn nhanh, ít phải chờ.', 25, 0),
(11, 'Bún riêu cua', 'Ăn trưa', 38000, 'images/bunrieucua.jpg', 'Nước dùng chua nhẹ từ cà chua, riêu cua béo, thêm đậu hũ chiên và rau sống.', 0, 0),
(12, 'Cơm cá kho tộ', 'Ăn trưa', 35000, 'images/comcakhoto.jpg', 'Cá kho tộ đậm đà ăn cùng cơm trắng và canh rau. Món cơm nhà quen thuộc.', 15, 0),
(13, 'Bún thịt nướng chả giò', 'Ăn chiều', 35000, 'images/bunthitnuongchagio.jpg', 'Bún tươi, thịt nướng, chả giò giòn, rau sống và đậu phộng, rưới nước mắm chua ngọt.', 25, 0),
(14, 'Bánh tráng trộn', 'Ăn chiều', 20000, 'images/banhtrangtron.jpg', 'Bánh tráng trộn xoài, trứng cút, khô bò, rau răm và sa tế. Món ăn vặt cay cay sau giờ học.', 40, 0),
(15, 'Gỏi cuốn tôm thịt (2 cuốn)', 'Ăn chiều', 20000, 'images/goicuontomthit.jpg', 'Gỏi cuốn tôm, thịt, bún và rau sống, chấm tương đậu phộng. Nhẹ bụng, ít dầu mỡ.', 30, 0),
(16, 'Khoai tây chiên lắc phô mai', 'Ăn chiều', 25000, 'images/khoaitaychienlacphomai.jpg', 'Khoai tây chiên vàng giòn lắc bột phô mai. Hợp để chia nhau khi ngồi học nhóm.', 1, 0),
(17, 'Bánh xèo', 'Ăn chiều', 30000, 'images/banhxeo.jpg', 'Bánh xèo giòn rụm nhân tôm thịt, cuốn rau sống và chấm nước mắm chua ngọt.', 20, 0),
(18, 'Nem chua rán', 'Ăn chiều', 25000, 'images/nemchuran.jpg', 'Nem chua rán vàng giòn, chấm tương ớt. Ăn vặt đúng điệu.', 30, 0),
(19, 'Chè thái', 'Ăn chiều', 20000, 'images/chethai.png', 'Chè thái nhiều topping, mát lạnh. (Món đang tạm ngừng bán.)', 10, 1),
(20, 'Trà sữa trân châu', 'Đồ uống', 25000, 'images/trasuatrantrau.jpg', 'Trà sữa béo nhẹ, trân châu đen dai ngọt. Uống lạnh rất đã.', 60, 0),
(21, 'Trà đào cam sả', 'Đồ uống', 25000, 'images/tradaocamxa.jpg', 'Trà thơm mùi sả, đào miếng và cam tươi. Chua ngọt thanh mát.', 40, 0),
(22, 'Cà phê sữa đá', 'Đồ uống', 18000, 'images/caphesuada.jpg', 'Cà phê pha phin đậm vị, sữa đặc và đá. Giúp tỉnh táo khi ôn bài.', 50, 0),
(23, 'Nước cam ép', 'Đồ uống', 20000, 'images/nuocamep.jpg', 'Cam tươi vắt, ít đường, nhiều vitamin C.', 30, 0),
(24, 'Sinh tố bơ', 'Đồ uống', 28000, 'images/sinhtobo.jpg', 'Bơ sáp xay nhuyễn với sữa đặc, béo mịn.', 20, 0),
(25, 'Nước mía', 'Đồ uống', 12000, 'images/nuocmia.jpg', 'Nước mía ép tươi, thêm chút tắc, mát và rẻ.', 50, 0),
-- ----- 16 món mới (id 26-41), đã gắn ảnh -----
-- Ăn sáng (4 món)
(26, 'Bánh mì xíu mại', 'Ăn sáng', 18000, 'images/banhmixiumai.jpg', 'Bánh mì giòn kèm xíu mại viên mềm trong sốt cà chua đậm vị, thêm hành ngò. Ăn nóng rất hợp buổi sáng.', 30, 0),
(27, 'Bánh bao nhân thịt', 'Ăn sáng', 15000, 'images/banhbaonhanthit.jpg', 'Bánh bao nóng hổi, vỏ mềm xốp, nhân thịt heo, trứng cút và nấm mèo. Tiện mang theo lên giảng đường.', 30, 0),
(28, 'Bún mọc', 'Ăn sáng', 30000, 'images/bunmoc.jpg', 'Nước dùng xương ngọt thanh, mọc viên dai mềm, giò và hành phi thơm. Nhẹ bụng mà đủ no.', 20, 0),
(29, 'Xôi bắp', 'Ăn sáng', 12000, 'images/xoibap.jpg', 'Xôi bắp dẻo thơm, rắc đậu phộng rang, dừa nạo và chút muối mè. Rẻ, nhanh, hợp túi tiền sinh viên.', 40, 0),
-- Ăn trưa (4 món)
(30, 'Cơm thịt kho trứng', 'Ăn trưa', 32000, 'images/comthitkhotrung.jpg', 'Thịt ba chỉ kho mềm, trứng kho thấm màu, ăn cùng cơm trắng và dưa cải. Đậm đà kiểu cơm nhà.', 30, 0),
(31, 'Bún bò Huế', 'Ăn trưa', 38000, 'images/bunbohue.jpg', 'Nước dùng cay nhẹ thơm sả, sợi bún to, thịt bò, giò heo và rau sống ăn kèm.', 25, 0),
(32, 'Mì trộn trứng xúc xích', 'Ăn trưa', 22000, 'images/mitrontrungxucxich.jpg', 'Mì trộn sốt cay ngọt, thêm trứng ốp la, xúc xích chiên và rau cải. Nhanh gọn, giá mềm.', 35, 0),
(33, 'Cơm gà xối mỡ', 'Ăn trưa', 38000, 'images/comgaxoimo.png', 'Gà chiên da giòn rụm ăn cùng cơm vàng, dưa leo và nước mắm gừng. Giòn thơm, ăn là ghiền.', 25, 0),
-- Ăn chiều (4 món)
(34, 'Bắp xào tép hành', 'Ăn chiều', 18000, 'images/bapxaotephanh.jpg', 'Bắp ngọt xào bơ cùng tép khô, hành lá và chút ớt. Món ăn vặt thơm lừng sau giờ học.', 30, 0),
(35, 'Cá viên chiên', 'Ăn chiều', 20000, 'images/cavienchien.jpg', 'Cá viên chiên vàng giòn, chấm tương ớt hoặc tương đen. Ăn vặt cổ điển của học sinh sinh viên.', 40, 0),
(36, 'Bánh tráng nướng', 'Ăn chiều', 20000, 'images/banhtrangnuong.jpg', 'Bánh tráng nướng giòn phủ trứng, hành lá, xúc xích và sốt. Nóng giòn, thơm phức.', 30, 0),
(41, 'Chè khúc bạch', 'Ăn chiều', 22000, 'images/chekhucbach.jpg', 'Khúc bạch mát lạnh, vị sữa béo nhẹ, kèm trái cây và hạnh nhân. Ăn vặt ngọt thanh sau giờ học.', 20, 0),
-- Đồ uống (4 món)
(37, 'Sữa chua đánh đá', 'Đồ uống', 15000, 'images/suachuadanhda.jpg', 'Sữa chua đánh mịn với đá bào, chua ngọt mát lạnh. Giải nhiệt cực nhanh.', 40, 0),
(38, 'Nước dừa tươi', 'Đồ uống', 18000, 'images/nuocduatuoi.jpg', 'Nước dừa tươi ngọt thanh, kèm chút cơm dừa non. Đặc sản miền Tây mát lành.', 30, 0),
(39, 'Trà tắc', 'Đồ uống', 12000, 'images/tratac.jpg', 'Trà đá vắt tắc tươi, chua nhẹ thanh mát. Món uống rẻ nhất, bán chạy nhất.', 60, 0),
(40, 'Sinh tố xoài', 'Đồ uống', 25000, 'images/sinhtoxoai.jpg', 'Xoài chín xay cùng sữa đặc và đá, thơm béo mịn. Xoài Cao Lãnh nên rất ngọt.', 25, 0);

-- 14 đơn mẫu, đủ 5 trạng thái: Chờ duyệt (3), Đã duyệt (2), Đang giao (2), Hoàn thành (5), Đã hủy (2)
INSERT INTO orders (id, user_id, customer_name, address, phone, total, status, created_at) VALUES
(1,  2, 'Sơn Lê Lam',               'Ký túc xá, Đại học Đồng Tháp',          '0900000001',  60000, 'Hoàn thành', '2026-11-20 11:30:00'),
(2,  3, 'Võ Ngọc Hân',              '24 Trương Định, Cao Lãnh',              '0900000002',  50000, 'Hoàn thành', '2026-11-21 07:15:00'),
(3,  4, 'Nguyễn Phương Tuấn Kiệt',  '73 Thiên Hộ Dương, Cao Lãnh',           '0900000003',  55000, 'Hoàn thành', '2026-11-22 17:40:00'),
(4,  6, 'Nguyễn Hồng Y',            '46 Cách Mạng Tháng Tám, Cao Lãnh',      '0900000005',  40000, 'Hoàn thành', '2026-11-23 06:50:00'),
(5,  7, 'Trần Thị Ngọc Trâm',       '19 Đốc Binh Kiều, Cao Lãnh',            '0900000006', 106000, 'Hoàn thành', '2026-11-24 12:05:00'),
(6,  3, 'Võ Ngọc Hân',              '24 Trương Định, Cao Lãnh',              '0900000002',  55000, 'Đang giao',  '2026-11-26 07:20:00'),
(7,  4, 'Nguyễn Phương Tuấn Kiệt',  '73 Thiên Hộ Dương, Cao Lãnh',           '0900000003',  55000, 'Đang giao',  '2026-11-26 11:45:00'),
(8,  7, 'Trần Thị Ngọc Trâm',       '19 Đốc Binh Kiều, Cao Lãnh',            '0900000006',  80000, 'Đã duyệt',   '2026-11-27 11:10:00'),
(9,  5, 'Nguyễn Triệu Khang',       '31 Nguyễn Trãi, Cao Lãnh',              '0900000004',  40000, 'Đã duyệt',   '2026-11-27 06:55:00'),
(10, 2, 'Sơn Lê Lam',               'Ký túc xá, Đại học Đồng Tháp',          '0900000001',  65000, 'Chờ duyệt',  '2026-11-28 16:30:00'),
(11, 6, 'Nguyễn Hồng Y',            '46 Cách Mạng Tháng Tám, Cao Lãnh',      '0900000005',  58000, 'Chờ duyệt',  '2026-11-28 17:10:00'),
(12, 3, 'Võ Ngọc Hân',              '24 Trương Định, Cao Lãnh',              '0900000002',  35000, 'Đã hủy',     '2026-11-25 11:00:00'),
(13, 5, 'Nguyễn Triệu Khang',       '31 Nguyễn Trãi, Cao Lãnh',              '0900000004',  40000, 'Đã hủy',     '2026-11-25 07:00:00'),
(14, 2, 'Sơn Lê Lam',               'Ký túc xá, Đại học Đồng Tháp',          '0900000001',  50000, 'Chờ duyệt',  '2026-11-29 09:05:00');

INSERT INTO order_details (order_id, food_id, food_name, price, quantity) VALUES
(1,  7,  'Cơm tấm sườn bì chả', 35000, 1), (1, 20, 'Trà sữa trân châu', 25000, 1),
(2,  1,  'Bánh mì trứng ốp la', 15000, 2), (2, 23, 'Nước cam ép', 20000, 1),
(3,  13, 'Bún thịt nướng chả giò', 35000, 1), (3, 14, 'Bánh tráng trộn', 20000, 1),
(4,  2,  'Xôi gà xé', 20000, 2),
(5,  8,  'Cơm gà chiên giòn', 35000, 2), (5, 22, 'Cà phê sữa đá', 18000, 2),
(6,  3,  'Hủ tiếu thịt bằm', 30000, 1), (6, 21, 'Trà đào cam sả', 25000, 1),
(7,  10, 'Mì xào bò rau củ', 35000, 1), (7, 23, 'Nước cam ép', 20000, 1),
(8,  9,  'Cơm chiên dương châu', 30000, 1), (8, 20, 'Trà sữa trân châu', 25000, 2),
(9,  4,  'Bánh mì thịt nướng', 20000, 2),
(10, 15, 'Gỏi cuốn tôm thịt (2 cuốn)', 20000, 2), (10, 16, 'Khoai tây chiên lắc phô mai', 25000, 1),
(11, 17, 'Bánh xèo', 30000, 1), (11, 24, 'Sinh tố bơ', 28000, 1),
(12, 7,  'Cơm tấm sườn bì chả', 35000, 1),
(13, 20, 'Trà sữa trân châu', 25000, 1), (13, 1, 'Bánh mì trứng ốp la', 15000, 1),
(14, 18, 'Nem chua rán', 25000, 2);
