
<?php
require_once __DIR__ . '/config.php';
require_admin();

$page_title = 'Quản lý người dùng';
$error = '';

if (empty($_SESSION['admin_users_csrf'])) {
    $_SESSION['admin_users_csrf'] = bin2hex(random_bytes(32));
}

// Lấy ID Admin hiện tại từ session
$current_user_id = (int)($_SESSION['user']['id'] ?? 0);

// Xử lý khóa hoặc mở khóa tài khoản
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['admin_users_csrf'], $token)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ.');
    }

    if ($action === 'toggle_lock') {
        if (!$id || $id < 1) {
            $error = 'Mã người dùng không hợp lệ.';
        } elseif ($id === $current_user_id) {
            $error = 'Bạn không thể khóa tài khoản của chính mình.';
        } else {
            $stmt = $conn->prepare(
                'SELECT role, is_locked FROM users WHERE id = ?'
            );
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$user) {
                $error = 'Không tìm thấy tài khoản.';
            } elseif ($user['role'] === 'admin') {
                $error = 'Không được khóa hoặc mở khóa tài khoản Admin khác.';
            } else {
                $stmt = $conn->prepare(
                    'UPDATE users
                     SET is_locked = 1 - is_locked
                     WHERE id = ? AND role = ?'
                );
                $role = 'user';
                $stmt->bind_param('is', $id, $role);
                $stmt->execute();
                $stmt->close();

                $_SESSION['flash'] = 'Đã cập nhật trạng thái tài khoản.';
                header('Location: admin_users.php');
                exit;
            }
        }
    }
}

// Lấy danh sách người dùng
$users = $conn->query(
    'SELECT id, username, fullname, role, is_locked, created_at
     FROM users
     ORDER BY id DESC'
)->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Quản lý người dùng</h2>
    <a href="index.php" class="btn btn-success">
        &larr; Về trang chủ
    </a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger">
        <?= h($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="mb-3">
            Danh sách tài khoản (<?= count($users) ?>)
        </h4>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tên đăng nhập</th>
                        <th>Họ và tên</th>
                        <th>Vai trò</th>
                        <th>Trạng thái tài khoản</th>
                        <th>Ngày tạo</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= (int)$user['id'] ?></td>

                            <td><?= h($user['username']) ?></td>

                            <td><?= h($user['fullname']) ?></td>

                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="badge bg-primary">
                                        Admin
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        Khách hàng
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($user['is_locked']): ?>
                                    <span class="badge bg-danger">
                                        Đã khóa
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        Không bị khóa
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= h($user['created_at'] ?? '') ?>
                            </td>

                            <td>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span class="text-muted">
                                        Không thể thao tác
                                    </span>
                                <?php else: ?>
                                    <form method="post">
                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= h($_SESSION['admin_users_csrf']) ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="toggle_lock">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$user['id'] ?>">

                                        <button type="submit"
                                                class="btn btn-sm <?= $user['is_locked'] ? 'btn-success' : 'btn-danger' ?>"
                                                onclick="return confirm('Bạn có chắc muốn đổi trạng thái tài khoản này?')">
                                            <?= $user['is_locked'] ? 'Mở khóa' : 'Khóa' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/footer.php'; ?>
