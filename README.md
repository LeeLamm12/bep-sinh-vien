# Bếp Sinh Viên

Website đặt món ăn online (PHP + MySQL) - Bài tập lớn môn Lập trình Web PHP, Đại học Đồng Tháp.

## Cài đặt và chạy

1. Cài XAMPP (PHP 8.3), bật **Apache** và **MySQL**.
2. Đặt thư mục dự án vào `C:\xampp\htdocs\bep-sinh-vien`.
3. Mở http://localhost/phpmyadmin, tab **Import**, chọn file `database.sql` (file tự tạo database `food_shop`).
4. Mở http://localhost/bep-sinh-vien/ trên trình duyệt.

Import lại `database.sql` bất cứ lúc nào sẽ xóa các bảng cũ và nạp lại dữ liệu mẫu.

## Tài khoản demo (mật khẩu chung: 123456)

| Tên đăng nhập | Vai trò | Ghi chú |
|---|---|---|
| admin | Quản trị | |
| an, binh, chi | Khách | Có đơn hàng mẫu |
| dung | Khách | Đang bị khóa |

## Cấu trúc và người phụ trách

| File | Phụ trách | Việc |
|---|---|---|
| `database.sql`, `config.php`, `functions.php`, `checkout.php`, `order_success.php`, `README.md` | Lam | CSDL, hàm dùng chung, đặt hàng |
| `register.php`, `login.php`, `logout.php`, `auth.php` | Khang | Tài khoản và phân quyền |
| `index.php`, `product.php`, `my_orders.php` | Kiệt | Danh sách món, chi tiết, đơn của tôi |
| `admin_foods.php`, `admin_users.php` | Y | Quản lý món và người dùng |
| `admin_orders.php` | Trâm | Quản lý đơn hàng |
| `cart.php`, `header.php`, `footer.php`, `style.css` | Hân | Giỏ hàng, giao diện chung |

Thư mục `images/` chứa ảnh món ăn, `uploads/` chứa ảnh admin tải lên (không đưa lên Git).

## Quy tắc làm việc

- Mỗi người một nhánh `feature/...`, chỉ sửa file của mình, không push thẳng vào `main`.
- Xong một chức năng thì tạo Pull Request cho Lam gộp vào `main`.

## Tình trạng

Đã hoàn thành các chức năng: đăng ký/đăng nhập, danh sách và chi tiết món, giỏ hàng, đặt hàng, đơn của tôi, quản lý món, người dùng, đơn hàng.
