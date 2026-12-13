<?php
if (session_status() === PHP_SESSION_NONE) session_start();
error_reporting(0);
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/config/database.php';

// Handle login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $login_error = 'Vui lòng nhập đầy đủ thông tin đăng nhập.';
    } else {
        // Check SEO account
        $stmt = $pdo->prepare("SELECT * FROM seo_accounts WHERE username = ? AND status = 'active'");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['seo_admin_id'] = $user['id'];
            $_SESSION['seo_admin_username'] = $user['username'];
            $_SESSION['seo_admin_full_name'] = $user['full_name'];

            // Update last login
            $pdo->prepare("UPDATE seo_accounts SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

            header('Location: ?home=blog-admin');
            exit;
        } else {
            $login_error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập SEO Admin - Blog Proxy VN</title>
    <link rel="stylesheet" href="style/tieutran/app-assets/css/bootstrap.css">
    <link rel="stylesheet" href="style/tieutran/app-assets/css/bootstrap-extended.css">
    <link rel="stylesheet" href="style/tieutran/app-assets/css/colors.css">
    <link rel="stylesheet" href="style/tieutran/app-assets/css/components.css">
    <link rel="stylesheet" href="style/tieutran/app-assets/vendors/css/extensions/sweetalert2.min.css">
    <link rel="shortcut icon" type="image/x-icon" href="css/proxyvnico.ico">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,500,600" rel="stylesheet">
	<link rel="stylesheet" href="css/theme-override.css">
</head>
<body class="vertical-layout vertical-menu-modern 2-columns navbar-floating footer-static" data-open="click" data-menu="vertical-menu-modern" data-col="2-columns">

<div class="container-fluid">
    <div class="row justify-content-center align-items-center" style="min-height: 100vh; background: #ffffff;">
        <div class="col-md-4 col-sm-6">
            <div class="card" style="border: none; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden;">
                <div class="card-header text-center" style="background: #00918d; color: white; border: none; padding: 30px 20px;">
                    <img src="css/proxyvietnamvip.png" alt="Proxy VN" style="width: 80px; margin-bottom: 15px;">
                    <h4 class="mb-0">SEO Admin Login</h4>
                    <p class="mb-0" style="font-size: 14px; opacity: 0.9;">Quản lý nội dung Blog</p>
                </div>

                <div class="card-body" style="padding: 30px;">
                    <?php if ($login_error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Lỗi!</strong> <?php echo htmlspecialchars($login_error); ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="username" style="font-weight: 600; color: #333;">Tên đăng nhập</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="background: #f8f9fa; border-color: #dee2e6;"><i class="fa fa-user"></i></span>
                                </div>
                                <input type="text" class="form-control" id="username" name="username" required
                                       style="border-left: none; border-radius: 0 5px 5px 0;"
                                       placeholder="Nhập tên đăng nhập">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password" style="font-weight: 600; color: #333;">Mật khẩu</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" style="background: #f8f9fa; border-color: #dee2e6;"><i class="fa fa-lock"></i></span>
                                </div>
                                <input type="password" class="form-control" id="password" name="password" required
                                       style="border-left: none; border-radius: 0 5px 5px 0;"
                                       placeholder="Nhập mật khẩu">
                            </div>
                        </div>

                        <div class="form-group form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember" style="font-size: 14px; color: #666;">Ghi nhớ đăng nhập</label>
                        </div>

                        <button type="submit" class="btn btn-block" style="background: #00918d; color: white; border: none; border-radius: 25px; padding: 12px; font-weight: 600; font-size: 16px;">
                            <i class="fa fa-sign-in"></i> Đăng nhập
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <a href="?home=blog" style="color: #00918d; text-decoration: none; font-size: 14px;">
                            <i class="fa fa-arrow-left"></i> Quay lại Blog
                        </a>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3">
                <small style="color: rgba(255,255,255,0.8);">
                    © 2024 Công Ty TNHH PROXY VN. All rights reserved.
                </small>
            </div>
        </div>
    </div>
</div>

<script src="style/tieutran/app-assets/js/core/app-menu.js"></script>
<script src="style/tieutran/app-assets/js/core/app.js"></script>

<script>
// Hide header and menu for admin login page
$(document).ready(function() {
    // Hide header navbar
    $('.header-navbar, .main-menu, .nav-fixed').hide();

    // Adjust body padding to account for hidden header
    $('body').css({
        'background-color': '#ffffff',
        'color': '#000000'
    });

    // Hide any floating nav or fixed elements
    $('.floating-nav, .navbar-shadow').hide();
});
</script>

<style>
body {
    font-family: 'Montserrat', sans-serif;
    background-color: #ffffff !important;
    color: #000000 !important;
}

/* Force white background and black text for inputs with high specificity */
.card .card-body input, .card .card-body select, .card .card-body .form-control {
    background-color: #ffffff !important;
    color: #000000 !important;
    border: 1px solid #dee2e6 !important;
}

.card .card-body input:focus, .card .card-body .form-control:focus {
    background-color: #ffffff !important;
    color: #000000 !important;
    border-color: #00918d !important;
}

.card {
    animation: slideInUp 0.5s ease-out;
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-control:focus {
    border-color: #00918d;
    box-shadow: 0 0 0 0.2rem rgba(0, 145, 141, 0.25);
}

.btn:hover {
    background: #007a77 !important;
    transform: translateY(-1px);
    transition: all 0.3s ease;
}
</style>

</body>
</html>
