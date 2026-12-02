# Bếp Sinh Viên

Website đặt món ăn online (PHP + MySQL) - Bài tập lớn môn Lập trình Web PHP, Đại học Đồng Tháp.

## Cài đặt và chạy

1. Cài XAMPP (PHP 8.3). Mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL** (cả hai sáng xanh).
2. Lấy mã nguồn vào thư mục `C:\xampp\htdocs`, tên thư mục phải là `bep-sinh-vien`:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/LeeLamm12/bep-sinh-vien.git
   ```
   (Hoặc tải ZIP từ GitHub, giải nén rồi đổi tên thư mục thành `bep-sinh-vien`.)
3. Kiểm tra thư mục `images/` đã có ảnh món ăn (có sẵn trong mã nguồn). Nếu chưa có thư mục `uploads/` thì tạo một thư mục rỗng tên `uploads` ngay trong `bep-sinh-vien` (Git không lưu thư mục rỗng).
4. Mở http://localhost/phpmyadmin, chọn tab **Import**, chọn file `database.sql` rồi bấm **Import**. File này tự tạo database `food_shop`, các bảng và dữ liệu mẫu.
5. Kết nối CSDL nằm trong `config.php`. Mặc định theo XAMPP: máy chủ `localhost`, user `root`, mật khẩu để trống, database `food_shop`. Nếu máy khác cấu hình thì sửa ở đó.
6. Mở http://localhost/bep-sinh-vien/ trên trình duyệt. Trang chủ hiện danh sách món là chạy thành công.

Import lại `database.sql` bất cứ lúc nào sẽ xóa các bảng cũ và nạp lại dữ liệu mẫu (14 đơn hàng, 25 món, 5 tài khoản).

### Lỗi thường gặp

- **"Kết nối CSDL thất bại"**: MySQL chưa Start hoặc chưa import `database.sql`.
- **Trang trắng, không báo gì**: lỗi PHP không hiện lên màn hình mà ghi vào file log của XAMPP (`C:\xampp\apache\logs\error.log`).
- **Không hiện ảnh món**: kiểm tra thư mục `images/` có đủ file và thư mục dự án đúng tên `bep-sinh-vien`.

## Tài khoản demo (mật khẩu chung: 123456)

| Tên đăng nhập | Vai trò | Ghi chú |
|---|---|---|
| admin | Quản trị | Đăng nhập xong vào trang quản lý đơn hàng |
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
