<?php
// cart.php - Giỏ hàng. Giỏ lưu trong $_SESSION['cart'] = [food_id => số_lượng]
require_once __DIR__ . '/config.php';
require_login();

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
} //Nếu chưa có giỏ thì tạo giỏ rỗng

// Lấy 1 món từ CSDL (giá, tồn kho, trạng thái ẩn luôn đọc từ CSDL)
function get_food($conn, $id) {
    $stmt = $conn->prepare("SELECT id, name, price, image, stock, is_hidden FROM foods WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc(); // null nếu không có
}

// ---------- 1. Xử lý thao tác: add, plus, minus, remove, clear ----------
$action = $_GET['action'] ?? '';     // $_GET lấy dữ liệu từ URL, ví dụ: cart.php?action=add&id=123
$id     = (int)($_GET['id'] ?? 0);   // ép về số nguyên
// GHI LOG ĐỂ DEBUG: in ra các biến action và id
dbg('action', $action);
dbg('id', $id);

if ($action !== '') {
    $cart = $_SESSION['cart']; // copy giỏ từ session ra biến tạm để thao tác

    if ($action === 'add' || $action === 'plus') {
        $food = get_food($conn, $id);
        if (!$food || $food['is_hidden'] == 1) {
            $_SESSION['flash'] = 'Món không tồn tại hoặc đã ngừng bán.';
        } else {
            // 'add' nhận số lượng từ trang chi tiết (qty, 1..20); 'plus' luôn cộng 1
            $add = ($action === 'add') ? max(1, min(20, (int)($_GET['qty'] ?? 1))) : 1; // số lượng thêm vào giỏ, giới hạn 1..20
            $now = $cart[$id] ?? 0;
            if ($now + $add > $food['stock']) {
                $_SESSION['flash'] = 'Món "' . $food['name'] . '" chỉ còn ' . $food['stock'] . ' phần.';
            } else {
                $cart[$id] = $now + $add;
                if ($action === 'add') {
                    $_SESSION['flash'] = 'Đã thêm ' . $add . ' "' . $food['name'] . '" vào giỏ.';
                }
            }
            // GHI LOG ĐỂ DEBUG: in ra các biến add, now, stock
            dbg('add', $add);
            dbg('now', $now);
            dbg('stock', $food['stock'] ?? null);
        }
    } elseif ($action === 'minus') {
        if (isset($cart[$id])) {
            $cart[$id]--;
            if ($cart[$id] <= 0) {
                unset($cart[$id]);   // giảm về 0 thì bỏ món
            }
        }
    } elseif ($action === 'remove') {
        unset($cart[$id]);
    } elseif ($action === 'clear') {
        $cart = [];
    }

    $_SESSION['cart'] = $cart;
    // GHI LOG ĐỂ DEBUG: in ra giỏ hàng sau khi thao tác
    dbg('cart after', $cart);
    header('Location: cart.php');   // xong thì chuyển trang cart.php để tránh submit lại khi F5
    exit;
}

// ---------- 2. Đọc lại giỏ từ CSDL để hiển thị ----------
$items = [];
$total = 0;
$notes = [];

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);                   //array_keys: lấy ra các key (id món) từ mảng $_SESSION['cart']
    $marks = implode(',', array_fill(0, count($ids), '?')); // tạo ra chuỗi "?, ?, ?, ..." để dùng trong câu lệnh SQL
    $stmt = $conn->prepare("SELECT id, name, price, image, stock, is_hidden FROM foods WHERE id IN ($marks)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);// str_repeat: tạo ra chuỗi "i" lặp lại count($ids) lần, ...$ids: unpack mảng $ids thành các tham số riêng lẻ
    $stmt->execute();
    $rows = [];
    foreach ($stmt->get_result() as $r) {
        $rows[$r['id']] = $r; // tạo mảng $rows với key là id món, value là thông tin món
    }

    foreach ($_SESSION['cart'] as $fid => $qty) {
        $f = $rows[$fid] ?? null;
        if (!$f || $f['is_hidden'] == 1 || $f['stock'] <= 0) {
            // món bị ẩn / hết hàng / không còn: loại khỏi giỏ
            $notes[] = 'Đã bỏ "' . ($f['name'] ?? 'một món') . '" khỏi giỏ vì không còn bán hoặc hết hàng.';
            unset($_SESSION['cart'][$fid]);
            continue;
        }
        if ($qty > $f['stock']) {
            // tồn kho giảm xuống thấp hơn số khách đang giữ
            $qty = $f['stock'];
            $_SESSION['cart'][$fid] = $qty;
            $notes[] = 'Món "' . $f['name'] . '" chỉ còn ' . $f['stock'] . ' phần, đã chỉnh lại số lượng.';
        }
        $f['qty']      = $qty;
        $f['subtotal'] = $f['price'] * $qty;   // thành tiền
        $total        += $f['subtotal'];
        $items[]       = $f;
    }
}

if ($notes) {
    $_SESSION['flash'] = implode(' ', $notes);   // Có ghi chú thì hiển thị thông báo
}
// GHI LOG ĐỂ DEBUG: dữ liệu hiển thị giỏ hàng
dbg('items', $items);
dbg('total', $total);
dbg('notes', $notes);

$page_title = 'Giỏ hàng';
require __DIR__ . '/header.php';
?>

<h1 class="page-title">Giỏ hàng của bạn</h1>

<?php if (empty($items)): ?>
    <div class="alert alert-info">Giỏ hàng đang trống.</div>
    <a href="index.php" class="btn btn-primary">Quay lại thực đơn</a>
<?php else: ?>  
    <!-- Bảng hiển thị các món trong giỏ hàng -->
    <div class="table-responsive cart-card">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Món</th>
                    <th class="text-end">Giá</th>
                    <th class="text-center">Số lượng</th>
                    <th class="text-end">Thành tiền</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <?php if ($it['image']): ?>
                                <!-- Cột image đã chứa sẵn thư mục (giống index.php), nên không thêm "images/" -->
                                <img src="<?= h($it['image']) ?>" alt="" class="cart-img me-2">
                            <?php endif; ?>
                            <span><?= h($it['name']) ?></span>
                        </div>
                    </td>
                    <td class="text-end"><?= money($it['price']) ?></td>
                    <td class="text-center text-nowrap">
                        <a href="cart.php?action=minus&id=<?= (int)$it['id'] ?>" class="btn btn-sm btn-outline-secondary">-</a>
                        <span class="mx-2"><?= (int)$it['qty'] ?></span>
                        <a href="cart.php?action=plus&id=<?= (int)$it['id'] ?>" class="btn btn-sm btn-outline-secondary">+</a>
                    </td>
                    <td class="text-end"><?= money($it['subtotal']) ?></td>
                    <td class="text-end">
                        <a href="cart.php?action=remove&id=<?= (int)$it['id'] ?>" class="btn btn-sm btn-outline-danger">Xóa</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Tổng tiền</th>
                    <th class="text-end"><?= money($total) ?></th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Các nút hành động -->
    <div class="d-flex justify-content-between flex-wrap gap-2 mt-3">
        <div>
            <a href="index.php" class="btn btn-outline-primary">Tiếp tục chọn món</a>
            <a href="cart.php?action=clear" class="btn btn-outline-danger">Xóa cả giỏ</a>
        </div>
        <a href="checkout.php" class="btn btn-primary">Đặt hàng</a>
    </div>

    <!-- Đóng nhánh if/else ở trên -->
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
