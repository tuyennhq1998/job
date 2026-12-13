<?php
if (session_status() === PHP_SESSION_NONE) session_start();
error_reporting(0);
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Check if SEO admin is logged in
if (!isset($_SESSION['seo_admin_id'])) {
    header('Location: ?home=blog-admin-login');
    exit;
}

// Database connection
require_once __DIR__ . '/config/database.php';


// Helper function to check if current user is SEO admin
function is_seo_admin() {
    return isset($_SESSION['seo_admin_username']) && $_SESSION['seo_admin_username'] === 'seo_admin';
}

// Check if user is SEO admin - only seo_admin can access user management
if (!is_seo_admin()) {
    header('Location: ?home=blog-admin');
    exit;
}
// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?home=blog-admin-login');
    exit;
}

// Handle form submission for user management
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_user' || $action === 'update_user') {
        $user_username = trim($_POST['username'] ?? '');
        $user_email = trim($_POST['email'] ?? '');
        $user_full_name = trim($_POST['full_name'] ?? '');
        $user_status = $_POST['status'] ?? 'active';

        if (empty($user_username) || empty($user_email)) {
            $message = 'Vui lòng nhập đầy đủ tên đăng nhập và email.';
            $message_type = 'danger';
        } else {
            // Check if username or email already exists
            $check_query = "SELECT id FROM seo_accounts WHERE (username = ? OR email = ?) AND id != ?";
            $check_stmt = $pdo->prepare($check_query);
            $check_stmt->execute([$user_username, $user_email, $_POST['user_id'] ?? 0]);

            if ($check_stmt->rowCount() > 0) {
                $message = 'Tên đăng nhập hoặc email đã tồn tại.';
                $message_type = 'danger';
            } else {
                $password = password_hash('password', PASSWORD_DEFAULT); // Default password

                if ($action === 'create_user') {
                    $stmt = $pdo->prepare("
                        INSERT INTO seo_accounts (username, password, email, full_name, status, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                    ");
                    $result = $stmt->execute([$user_username, $password, $user_email, $user_full_name, $user_status]);

                    if ($result) {
                        $message = 'Tài khoản SEO đã được tạo thành công!';
                        $message_type = 'success';
                    } else {
                        $message = 'Có lỗi xảy ra khi tạo tài khoản.';
                        $message_type = 'danger';
                    }
                } elseif ($action === 'update_user') {
                    $user_id = (int)$_POST['user_id'];
                    $stmt = $pdo->prepare("
                        UPDATE seo_accounts SET
                            username = ?, email = ?, full_name = ?, status = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$user_username, $user_email, $user_full_name, $user_status, $user_id]);

                    if ($result) {
                        $message = 'Tài khoản SEO đã được cập nhật thành công!';
                        $message_type = 'success';
                    } else {
                        $message = 'Có lỗi xảy ra khi cập nhật tài khoản.';
                        $message_type = 'danger';
                    }
                }
            }
        }
    } elseif ($action === 'delete_user') {
        $user_id = (int)$_POST['user_id'];
        $stmt = $pdo->prepare("DELETE FROM seo_accounts WHERE id = ?");
        $result = $stmt->execute([$user_id]);

        if ($result) {
            $message = 'Tài khoản SEO đã được xóa thành công!';
            $message_type = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi xóa tài khoản.';
            $message_type = 'danger';
        }
    } elseif ($action === 'reset_password') {
        $user_id = (int)$_POST['user_id'];
        $new_password = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE seo_accounts SET password = ?, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$new_password, $user_id]);

        if ($result) {
            $message = 'Mật khẩu đã được reset về "password"!';
            $message_type = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi reset mật khẩu.';
            $message_type = 'danger';
        }
    }
}

// Get users for management
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$users_per_page = 10;
$offset = ($page - 1) * $users_per_page;

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT * FROM seo_accounts WHERE 1=1";

$params = [];
if (!empty($search)) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY created_at DESC LIMIT $users_per_page OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total users count for pagination
$count_query = "SELECT COUNT(*) FROM seo_accounts WHERE 1=1";
$count_params = [];
if (!empty($search)) {
    $count_query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
}
if (!empty($status_filter)) {
    $count_query .= " AND status = ?";
    $count_params[] = $status_filter;
}

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($count_params);
$total_users = $count_stmt->fetchColumn();
$total_pages = ceil($total_users / $users_per_page);

// Get user for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM seo_accounts WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/theme-override.css">

<style>
    /* Admin Panel Specific Styles */
    body {
        background-color: #ffffff !important;
        color: #000000 !important;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Force white background and black text for inputs with high specificity to beat global styles */
    .admin-card .card-body input, 
    .admin-card .card-body textarea, 
    .admin-card .card-body select,
    .admin-card .card-body .form-control, 
    .admin-card .card-body .form-select,
    .admin-card .card-body select option {
        background-color: #ffffff !important;
        color: #000000 !important;
        border: 1px solid #dee2e6 !important;
    }

    .admin-card .card-body input:focus, 
    .admin-card .card-body textarea:focus, 
    .admin-card .card-body select:focus, 
    .admin-card .card-body .form-control:focus, 
    .admin-card .card-body .form-select:focus {
        background-color: #ffffff !important;
        color: #000000 !important;
        border-color: #00918d !important;
    }

    .admin-container {
        max-width: 100%;
        padding-right: 15px;
        padding-left: 15px;
        margin-right: auto;
        margin-left: auto;
    }

    /* Sidebar Styling */
    .admin-sidebar {
        background: white;
        border-radius: 10px;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        padding: 0;
        overflow: hidden;
        position: sticky; 
        top: 20px;
        height: fit-content;
    }

    .sidebar-header {
        background: #00918d;
        color: white;
        padding: 20px;
        text-align: center;
    }

    .form-label, .form-text, label {
        color: #000000 !important;
    }

    /* Fix for checkboxes and radios */
    input[type="checkbox"], input[type="radio"], .form-check-input {
        width: 1.2em !important;
        height: 1.2em !important;
        cursor: pointer;
        position: relative;
        z-index: 10;
    }

    .form-check {
        position: relative;
        z-index: 10;
        cursor: pointer;
    }

    .sidebar-menu .nav-link {
        color: #555;
        font-weight: 500;
        padding: 12px 20px;
        border-radius: 0;
        transition: all 0.3s;
    }

    .sidebar-menu .nav-link:hover {
        background-color: #f8f9fa;
        color: #00918d;
        padding-left: 25px;
    }

    .sidebar-menu .nav-link.active {
        background-color: rgba(0, 145, 141, 0.1);
        color: #00918d;
        border-right: 4px solid #00918d;
    }

    .sidebar-menu .nav-link i {
        width: 25px;
        text-align: center;
        margin-right: 10px;
    }

    /* Content Card Styling */
    .admin-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        background: white;
        margin-bottom: 25px;
        overflow: hidden;
    }

    .card-header-admin {
        background-color: white;
        border-bottom: 1px solid #eee;
        padding: 15px 20px;
        font-weight: 600;
        color: #000000 !important;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header-admin h5 {
        margin: 0;
        font-size: 1.1rem;
    }

    .form-control:focus, .form-select:focus {
        border-color: #00918d;
        box-shadow: 0 0 0 0.2rem rgba(0, 145, 141, 0.25);
    }

    .btn-primary-teal {
        background-color: #00918d;
        border-color: #00918d;
        color: white;
    }
    .btn-primary-teal:hover {
        background-color: #007a77;
        border-color: #007a77;
        color: white;
    }

    /* Table Styling */
    .table-custom thead {
        background-color: #f8f9fa;
    }
    .table-custom th {
        font-weight: 600;
        font-size: 0.85rem;
        text-transform: uppercase;
        color: #6c757d;
        border-bottom: 2px solid #dee2e6;
    }
    .table-custom td {
        vertical-align: middle;
        font-size: 0.95rem;
        color: #495057;
    }

    /* Badge Status */
    .status-badge {
        font-size: 0.8rem;
        padding: 5px 10px;
        border-radius: 20px;
    }
    .status-active { background-color: #d1e7dd; color: #0f5132; }
    .status-inactive { background-color: #fff3cd; color: #664d03; }
    .status-suspended { background-color: #f8d7da; color: #842029; }

    /* Page Banner Fix */
    .page-banner {
        background: linear-gradient(135deg, #00918d 0%, #007a77 100%);
        color: white;
        padding: 30px 0;
        margin-bottom: 30px;
        border-radius: 0 0 10px 10px;
    }
    .page-banner h1 { margin: 0; font-size: 1.8rem; }
    .page-banner p { margin: 5px 0 0; opacity: 0.9; }
</style>

<!-- Script to Hide External Menu -->
<script>
document.addEventListener("DOMContentLoaded", function(event) {
    if (typeof $ !== 'undefined') {
        $('.header-navbar, .main-menu, .nav-fixed').hide();
        $('body').css({'padding-top': '0', 'margin-top': '0', 'background-color': '#ffffff', 'color': '#000000'});
    } else {
        var elements = document.querySelectorAll('.header-navbar, .main-menu, .nav-fixed');
        elements.forEach(function(el) {
            if(el) el.style.display = 'none';
        });
        document.body.style.paddingTop = '0';
        document.body.style.marginTop = '0';
        document.body.style.backgroundColor = '#ffffff';
        document.body.style.color = '#000000';
    }
    var floating = document.querySelectorAll('.floating-nav, .navbar-shadow');
    floating.forEach(function(el) {
        if(el) el.style.display = 'none';
    });
});
</script>

<!-- Page Banner -->
<section class="page-banner mb-4">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <h1>SEO Admin Panel</h1>
                <p>Quản lý nội dung Blog Proxy VN</p>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<div class="admin-container">
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show shadow-sm" role="alert">
            <i class="fa-solid <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> me-2"></i>
            <?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 col-md-3 mb-4">
            <div class="admin-sidebar">
                <div class="sidebar-header">
                    <h5 class="mb-0"><i class="fa fa-layer-group"></i> Menu</h5>
                </div>
                <nav class="nav flex-column sidebar-menu py-2">
                    <a class="nav-link <?php echo (!isset($_GET['home']) || $_GET['home'] === 'blog-admin') && !isset($_GET['action']) && !isset($_GET['edit']) ? 'active' : ''; ?>" href="?home=blog-admin">
                        <i class="fa fa-list"></i> Danh sách bài viết
                    </a>
                    <a class="nav-link <?php echo isset($_GET['action']) && $_GET['action'] === 'create' ? 'active' : ''; ?>" href="?home=blog-admin&action=create">
                        <i class="fa fa-plus"></i> Tạo bài viết mới
                    </a>
                    <a class="nav-link <?php echo (isset($_GET['home']) && $_GET['home'] === 'blog-admin-categories') ? 'active' : ''; ?>" href="?home=blog-admin-categories">
                        <i class="fa fa-layer-group"></i> Quản lý Danh mục
                    </a>
                    <?php if (is_seo_admin()): ?>

                    <a class="nav-link <?php echo (isset($_GET['home']) && $_GET['home'] === 'blog-admin-users') ? 'active' : ''; ?>" href="?home=blog-admin-users">
                        <i class="fa fa-users"></i> Quản lý User SEO
                    </a>
                    <a class="nav-link <?php echo isset($_GET['action']) && $_GET['action'] === 'ads' ? 'active' : ''; ?>" href="?home=blog-admin&action=ads">
                        <i class="fa fa-rectangle-ad"></i> Quản lý Quảng cáo
                    </a>
                    <?php endif; ?>
                    <a class="nav-link" href="?home=blog" target="_blank">
                        <i class="fa fa-external-link-alt"></i> Xem Website
                    </a>
                    
                    <div class="border-top my-2 mx-3"></div>
                    <a class="nav-link text-danger" href="?logout=1">
                        <i class="fa fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="col-lg-10 col-md-9">
            <?php if (isset($_GET['action']) && $_GET['action'] === 'create' || $edit_user): ?>
                <!-- Create/Edit User Form -->
                <div class="admin-card">
                    <div class="card-header-admin">
                        <h5><i class="fa fa-user-plus me-2"></i> <?php echo $edit_user ? 'Chỉnh sửa tài khoản SEO' : 'Tạo tài khoản SEO mới'; ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?home=blog-admin-users<?php echo isset($_GET['edit']) ? '&edit='.(int)$_GET['edit'] : ''; ?>">
                            <input type="hidden" name="action" value="<?php echo $edit_user ? 'update_user' : 'create_user'; ?>">
                            <?php if ($edit_user): ?>
                                <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                            <?php endif; ?>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Tên đăng nhập <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="username" required
                                           value="<?php echo htmlspecialchars($edit_user['username'] ?? ''); ?>"
                                           placeholder="Nhập tên đăng nhập">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" name="email" required
                                           value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>"
                                           placeholder="Nhập địa chỉ email">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Họ và tên</label>
                                    <input type="text" class="form-control" name="full_name"
                                           value="<?php echo htmlspecialchars($edit_user['full_name'] ?? ''); ?>"
                                           placeholder="Nhập họ và tên">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Trạng thái</label>
                                    <select class="form-select" name="status">
                                        <option value="active" <?php echo (isset($edit_user['status']) && $edit_user['status'] === 'active') ? 'selected' : ''; ?>>Hoạt động</option>
                                        <option value="inactive" <?php echo (isset($edit_user['status']) && $edit_user['status'] === 'inactive') ? 'selected' : ''; ?>>Không hoạt động</option>
                                        <option value="suspended" <?php echo (isset($edit_user['status']) && $edit_user['status'] === 'suspended') ? 'selected' : ''; ?>>Đã khóa</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-3 text-end">
                                <a href="?home=blog-admin-users" class="btn btn-outline-secondary me-2">
                                    <i class="fa fa-arrow-left"></i> Quay lại
                                </a>
                                <button type="submit" class="btn btn-primary-teal">
                                    <i class="fa fa-save"></i> <?php echo $edit_user ? 'Cập nhật' : 'Tạo tài khoản'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <!-- Users List -->
                <div class="admin-card">
                    <div class="card-header-admin">
                        <h5><i class="fa fa-users me-2"></i> Danh sách tài khoản SEO</h5>
                        <a href="?home=blog-admin-users&action=create" class="btn btn-primary-teal btn-sm">
                            <i class="fa fa-plus me-1"></i> Thêm mới
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Search & Filter -->
                        <form method="GET" action="" class="row g-2 mb-4">
                            <input type="hidden" name="home" value="blog-admin-users">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa fa-search"></i></span>
                                    <input type="text" class="form-control" name="search" placeholder="Tìm kiếm tên đăng nhập, email, họ tên..."
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Hoạt động</option>
                                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Không hoạt động</option>
                                    <option value="suspended" <?php echo $status_filter === 'suspended' ? 'selected' : ''; ?>>Đã khóa</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-secondary w-100">Lọc</button>
                            </div>
                        </form>

                        <!-- Table -->
                        <?php if (empty($users)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="fa fa-users fa-3x mb-3"></i>
                                <h5>Chưa có tài khoản SEO nào.</h5>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-custom table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th width="60">ID</th>
                                            <th>Tên đăng nhập</th>
                                            <th>Email</th>
                                            <th>Họ và tên</th>
                                            <th width="120">Trạng thái</th>
                                            <th width="120">Ngày tạo</th>
                                            <th width="150" class="text-end">Tác vụ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td class="fw-bold text-muted">#<?php echo $user['id']; ?></td>
                                                <td class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td><?php echo htmlspecialchars($user['full_name'] ?: '-'); ?></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $user['status']; ?>">
                                                        <?php
                                                            echo $user['status'] === 'active' ? 'Hoạt động' :
                                                                 ($user['status'] === 'inactive' ? 'Không H.Động' : 'Đã khóa');
                                                        ?>
                                                    </span>
                                                </td>
                                                <td><small><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></small></td>
                                                <td class="text-end">
                                                    <div class="btn-group">
                                                        <a href="?home=blog-admin-users&edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary" title="Sửa"><i class="fa fa-pen"></i></a>
                                                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>')" title="Reset Pass"><i class="fa fa-key"></i></button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>')" title="Xóa"><i class="fa fa-trash"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav class="mt-4 d-flex justify-content-center">
                                <ul class="pagination pagination-sm">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item"><a class="page-link" href="?home=blog-admin-users&page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">&laquo;</a></li>
                                    <?php endif; ?>
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?home=blog-admin-users&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item"><a class="page-link" href="?home=blog-admin-users&page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">&raquo;</a></li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Bạn có chắc chắn muốn xóa tài khoản "<strong id="deleteUserName"></strong>" không?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Xóa luôn</button>
            </div>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận reset mật khẩu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Bạn có chắc chắn muốn reset mật khẩu của tài khoản "<strong id="resetUserName"></strong>" về mặc định "password"?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-warning" id="confirmReset">Reset mật khẩu</button>
            </div>
        </div>
    </div>
</div>

<!-- JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
function deleteUser(userId, userName) {
    document.getElementById('deleteUserName').textContent = userName;
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    document.getElementById('confirmDelete').onclick = function() {
        submitForm({ action: 'delete_user', user_id: userId });
    };
    deleteModal.show();
}

function resetPassword(userId, userName) {
    document.getElementById('resetUserName').textContent = userName;
    const resetModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
    document.getElementById('confirmReset').onclick = function() {
        submitForm({ action: 'reset_password', user_id: userId });
    };
    resetModal.show();
}

function submitForm(params) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '?home=blog-admin-users';
    for (const key in params) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = params[key];
        form.appendChild(input);
    }
    document.body.appendChild(form);
    form.submit();
}
</script>
