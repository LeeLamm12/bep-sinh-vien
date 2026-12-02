
<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$fullname = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($fullname === '' || $username === '' ||
        $password === '' || $confirm === '') {
        $error = 'Vui lòng nhập đầy đủ thông tin.';

    } elseif (mb_strlen($fullname, 'UTF-8') > 100) {
        $error = 'Họ tên không được quá 100 ký tự.';

    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username)) {
        $error = 'Tên đăng nhập phải có 4-50 ký tự, chỉ gồm chữ, số hoặc dấu gạch dưới.';

    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';

    } elseif ($password !== $confirm) {
        $error = 'Mật khẩu xác nhận không khớp.';

    } else {
        // Kiểm tra tên đăng nhập đã tồn tại chưa
        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE username = ?"
        );

        $stmt->bind_param('s', $username);
        $stmt->execute();

        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = 'Tên đăng nhập đã tồn tại.';

        } else {
            // Băm mật khẩu trước khi lưu
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $conn->prepare(
                    "INSERT INTO users
                     (username, password, fullname, role, is_locked)
                     VALUES (?, ?, ?, 'user', 0)"
                );

                $stmt->bind_param(
                    'sss',
                    $username,
                    $hashed,
                    $fullname
                );

                $stmt->execute();
                $stmt->close();

                $_SESSION['flash'] = 'Đăng ký thành công! Hãy đăng nhập.';

                header('Location: login.php');
                exit;

            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $error = 'Tên đăng nhập đã tồn tại.';
                } else {
                    throw $e;
                }
            }
        }
    }
}

$page_title = 'Đăng ký';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">

                <h2 class="text-center mb-4">Đăng ký tài khoản</h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <?= h($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="mb-3">
                        <label class="form-label">Họ và tên</label>

                        <input
                            type="text"
                            name="fullname"
                            class="form-control"
                            maxlength="100"
                            value="<?= h($fullname) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tên đăng nhập</label>

                        <input
                            type="text"
                            name="username"
                            class="form-control"
                            minlength="4"
                            maxlength="50"
                            value="<?= h($username) ?>"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Mật khẩu</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="6"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Xác nhận mật khẩu</label>

                        <input
                            type="password"
                            name="confirm"
                            class="form-control"
                            required
                        >
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        Đăng ký
                    </button>
                </form>

                <p class="text-center mt-3 mb-0">
                    Đã có tài khoản?
                    <a href="login.php">Đăng nhập</a>
                </p>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
