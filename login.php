
<?php
require_once __DIR__ . '/config.php';

// Nếu đã đăng nhập thì chuyển trang theo quyền
if (is_logged_in()) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header('Location: admin_orders.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } else {
        // Tìm tài khoản theo username
        $stmt = $conn->prepare(
            "SELECT id, username, password, fullname, role, is_locked
             FROM users
             WHERE username = ?"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        // Kiểm tra tên đăng nhập và mật khẩu
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Sai tên đăng nhập hoặc mật khẩu';

        } elseif ((int)$user['is_locked'] === 1) {
            $error = 'Tài khoản của bạn đã bị khóa.';

        } else {
            // Đăng nhập thành công
            session_regenerate_id(true);

            // Lưu thông tin tài khoản vào session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];

            // Chuyển hướng theo vai trò
            if ($user['role'] === 'admin') {
                header('Location: admin_orders.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }
    }
}

$page_title = 'Đăng nhập';
require_once __DIR__ . '/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">

                    <h2 class="text-center mb-4">Đăng nhập</h2>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <?= h($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">
                                Tên đăng nhập
                            </label>

                            <input
                                type="text"
                                name="username"
                                class="form-control"
                                value="<?= h($username) ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Mật khẩu
                            </label>

                            <input
                                type="password"
                                name="password"
                                class="form-control"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >
                            Đăng nhập
                        </button>
                    </form>

                    <p class="text-center mt-3 mb-0">
                        Chưa có tài khoản?
                        <a href="register.php">
                            Đăng ký ngay
                        </a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
