<?php
// ===== checkout.php: ĐẶT HÀNG - nhập thông tin nhận hàng và lưu đơn vào CSDL =====
// Người phụ trách: Lam.
require_once __DIR__ . '/config.php';        // Require_one: yêu cầu, bắt buộc phải có một lần - __DIR__ . '/config.php'  // = "C:\xampp\htdocs\bep-sinh-vien/config.php"
require_login();                             // Chưa đăng nhập thì chuyển sang login.php
$user_id = (int)($_SESSION['user_id'] ?? 0); // Lấy id người dùng từ session, nếu không có thì mặc định 0

// 1. Đọc giỏ hàng trong session ([food_id => số_lượng]) rồi lấy tên, giá từ CSDL.
//    Giá luôn lấy từ CSDL, không tin dữ liệu từ trình duyệt.
$items = [];
$total = 0;
$stmt  = $conn->prepare('SELECT id, name, price FROM foods WHERE id = ?');
foreach (($_SESSION['cart'] ?? []) as $food_id => $qty) {
    $food_id = (int)$food_id;
    $qty     = (int)$qty;
    if ($qty < 1) {
        continue;
    }
    $stmt->bind_param('i', $food_id); // gán giá trị cho dấu ? trong câu SQL
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        continue;                                 // món không còn trong CSDL thì bỏ qua
    }
    $row['qty']      = $qty;
    $row['subtotal'] = $row['price'] * $qty;      // thành tiền = giá x số lượng
    $total          += $row['subtotal'];          // cộng dồn thành tổng tiền
    $items[]         = $row;
}

// Giỏ trống thì không cho đặt hàng
if (empty($items)) {
    $_SESSION['flash'] = 'Giỏ hàng đang trống, hãy chọn món trước nhé.';
    header('Location: cart.php');
    exit;
}

$errors  = [];
$name    = $_SESSION['fullname'] ?? '';
$phone   = '';
$address = '';

// Nếu là POST (bấm nút Xác nhận đặt hàng) thì xử lý dữ liệu nhập
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['customer_name'] ?? '');
    $phone   = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
    $address = trim($_POST['address'] ?? '');

    // 2. Kiểm tra dữ liệu nhập (kiểm tra ở máy chủ)
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Vui lòng nhập họ tên (tối đa 100 ký tự).';
    }
    if (!preg_match('/^0\d{9}$/', $phone)) {
        $errors[] = 'Số điện thoại gồm 10 chữ số và bắt đầu bằng số 0.';
    }
    if ($address === '' || mb_strlen($address) > 255) {
        $errors[] = 'Vui lòng nhập địa chỉ nhận hàng (tối đa 255 ký tự).';
    }

    // 3. Hợp lệ thì lưu đơn bằng TRANSACTION: hoặc xong hết các bước, hoặc không lưu gì.
    //    Các bước: thêm 1 dòng vào orders, rồi với mỗi món: trừ tồn kho + thêm 1 dòng vào order_details.
    if (!$errors) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('INSERT INTO orders (user_id, customer_name, address, phone, total) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('isssd', $user_id, $name, $address, $phone, $total);
            $stmt->execute();
            $order_id = $conn->insert_id;         // mã của đơn vừa tạo

            // Trừ tồn: chỉ trừ được khi còn đủ hàng (stock >= số lượng) và món chưa bị ẩn
            $upd = $conn->prepare('UPDATE foods SET stock = stock - ? WHERE id = ? AND stock >= ? AND is_hidden = 0');
            $ins = $conn->prepare('INSERT INTO order_details (order_id, food_id, food_name, price, quantity) VALUES (?, ?, ?, ?, ?)');

            $ok = true;
            foreach ($items as $it) {
                $qty = $it['qty'];
                $fid = $it['id'];
                $upd->bind_param('iii', $qty, $fid, $qty);
                $upd->execute();
                if ($upd->affected_rows === 0) {  // không có dòng nào bị trừ = hết hàng hoặc không đủ
                    $errors[] = 'Món "' . $it['name'] . '" đã hết hàng hoặc không đủ số lượng. Hãy giảm số lượng trong giỏ.';
                    $ok = false;
                    break;
                }
                $ins->bind_param('iisdi', $order_id, $fid, $it['name'], $it['price'], $qty);
                $ins->execute();
            }

            if ($ok) {
                $conn->commit();                  // xong hết: lưu thật
            } else {
                $conn->rollback();                // có món hết hàng: hoàn tác tất cả (kể cả các món đã trừ)
            }
        } catch (Throwable $e) {
            $conn->rollback();                    // lỗi bất ngờ (ví dụ mất kết nối): hoàn tác
            $errors[] = 'Không đặt được hàng, vui lòng thử lại.';
        }

        if (!$errors) {
            $_SESSION['cart'] = [];               // đặt xong thì làm trống giỏ
            header('Location: order_success.php?id=' . $order_id);
            exit;
        }
    }
}

$page_title = 'Đặt hàng';
require_once __DIR__ . '/header.php';
?>

<h1 class="page-title">Đặt hàng</h1>

<div class="cart-layout">
    <!-- onsubmit: chạy js khi bấm gửi, khóa nút sau lần bấm đầu để không tạo hai đơn khi bấm đúp -->
    <form class="panel" method="post" action="checkout.php" novalidate
          onsubmit="this.querySelector('button[type=submit]').disabled = true;">
        <h2>Thông tin nhận hàng</h2>

        <?php if ($errors): ?>
            <div class="error-box">
                <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?> 
        <!-- Mảng có phần tử lỗi thì mới vẽ khung lỗi, mở đầu trang thì &errors rỗng nên không hiện gì, foreach mỗi câu lỗi in ra một -->

        <div class="field">
            <label for="customer_name">Họ và tên</label>
            <input id="customer_name" type="text" name="customer_name" class="form-control" value="<?= h($name) ?>" placeholder="Ví dụ: Nguyễn Văn An" required>
        </div>
        <div class="field">
            <label for="phone">Số điện thoại</label>
            <input id="phone" type="tel" name="phone" class="form-control" value="<?= h($phone) ?>" placeholder="Ví dụ: 0912345678" required>
        </div>
        <div class="field">
            <label for="address">Địa chỉ nhận hàng</label>
            <textarea id="address" name="address" class="form-control" rows="3" placeholder="Số nhà, đường, phường/xã, quận/huyện" required><?= h($address) ?></textarea>
        </div>

        <button type="submit" class="btn-add btn-wide">Xác nhận đặt hàng</button>
        <a class="back-link mt-3" href="cart.php">&larr; Quay lại giỏ hàng</a>
    </form>

    <!-- Mô tả đơn hàng -->
    <aside class="summary">
        <h2>Đơn của bạn</h2>
        <?php foreach ($items as $it): ?>
            <div class="summary-line">
                <span><?= h($it['name']) ?> × <?= (int)$it['qty'] ?></span>
                <span><?= money($it['subtotal']) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="summary-total">
            <span>Tổng tiền</span>
            <strong><?= money($total) ?></strong>
        </div>
    </aside>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
