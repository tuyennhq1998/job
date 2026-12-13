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
require_once __DIR__ . '/config/database.php';


// Helper function to check if current user is SEO admin
function is_seo_admin() {
    return isset($_SESSION['seo_admin_username']) && $_SESSION['seo_admin_username'] === 'seo_admin';
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?home=blog-admin-login');
    exit;
}

// Get categories
 $categories = $pdo->query("SELECT * FROM blog_categories WHERE is_active = TRUE ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
 $message = '';
 $message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_post' || $action === 'update_post') {
        $title = trim($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $excerpt = trim($_POST['excerpt'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $status = $_POST['status'] ?? 'draft';
        $seo_title = trim($_POST['seo_title'] ?? '');
        $seo_description = trim($_POST['seo_description'] ?? '');
        $seo_keywords = trim($_POST['seo_keywords'] ?? '');
        $featured_image = $_POST['current_featured_image'] ?? '';
        $publish_date = trim($_POST['publish_date'] ?? '');
        $is_nofollow = isset($_POST['is_nofollow']) ? 1 : 0;

        // Handle File Upload
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['featured_image']['tmp_name'];
            $fileName = $_FILES['featured_image']['name'];
            $fileSize = $_FILES['featured_image']['size'];
            $fileType = $_FILES['featured_image']['type'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));

            $allowedfileExtensions = array('jpg', 'gif', 'png', 'webp', 'jpeg');
            if (in_array($fileExtension, $allowedfileExtensions)) {
                $uploadFileDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadFileDir)) {
                    if (!mkdir($uploadFileDir, 0755, true)) {
                        $message = 'Không thể tạo thư mục uploads. Vui lòng kiểm tra quyền ghi.';
                        $message_type = 'danger';
                    }
                }
                
                $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
                $dest_path = $uploadFileDir . $newFileName;

                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    $featured_image = 'blog/uploads/' . $newFileName;
                } else {
                    $message = 'Có lỗi xảy ra khi upload ảnh.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'Chỉ chấp nhận file ảnh (jpg, png, gif, webp).';
                $message_type = 'danger';
            }
        }

        if (empty($title) || empty($content)) {
            $message = 'Vui lòng nhập đầy đủ tiêu đề và nội dung bài viết.';
            $message_type = 'danger';
        } else {
            $slug = trim($_POST['slug'] ?? '');
            if (empty($slug)) {
                $slug = $title;
            }
            
            $slug = trim(mb_strtolower($slug, 'UTF-8'));

            // Bảng chuyển ký tự có dấu sang không dấu
            $vietChar = [
                'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
                'd' => 'đ',
                'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
                'i' => 'í|ì|ỉ|ĩ|ị',
                'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
                'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
                'y' => 'ý|ỳ|ỷ|ỹ|ỵ'
            ];
            
            foreach ($vietChar as $nonAccent => $accent) {
                $slug = preg_replace("/($accent)/u", $nonAccent, $slug);
            }
            
            // Thay ký tự đặc biệt thành -
            $slug = preg_replace('/[^a-z0-9]+/u', '-', $slug);
            
            // Xóa dấu - dư
            $slug = trim($slug, '-');
            
            // Lưu slug gốc để check trùng
            $original_slug = $slug;

            // Ensure unique slug
            $counter = 1;
            while (true) {
                $existing = $pdo->prepare("SELECT id FROM blog_posts WHERE slug = ? AND id != ?");
                $existing->execute([$slug, $_POST['post_id'] ?? 0]);
                if ($existing->rowCount() == 0) break;
                $slug = $original_slug . '-' . $counter;
                $counter++;
            }

            // Handle publish date
            $published_at = null;
            if (!empty($publish_date)) {
                $published_at = date('Y-m-d H:i:s', strtotime($publish_date));
            } elseif ($status === 'published' && empty($publish_date)) {
                $published_at = date('Y-m-d H:i:s');
            }

            if ($action === 'create_post') {
                $stmt = $pdo->prepare("
                    INSERT INTO blog_posts (title, slug, content, excerpt, featured_image, category_id, author_id, status, seo_title, seo_description, seo_keywords, is_nofollow, published_at, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $result = $stmt->execute([$title, $slug, $content, $excerpt, $featured_image, $category_id, $_SESSION['seo_admin_id'], $status, $seo_title, $seo_description, $seo_keywords, $is_nofollow, $published_at]);

                if ($result) {
                    $message = 'Bài viết đã được tạo thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Có lỗi xảy ra khi tạo bài viết.';
                    $message_type = 'danger';
                }
            } elseif ($action === 'update_post') {
                $post_id = (int)$_POST['post_id'];
                try {
                    $stmt = $pdo->prepare("
                        UPDATE blog_posts SET
                            title = ?, slug = ?, content = ?, excerpt = ?, featured_image = ?,
                            category_id = ?, status = ?, seo_title = ?, seo_description = ?,
                            seo_keywords = ?, is_nofollow = ?, published_at = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$title, $slug, $content, $excerpt, $featured_image, $category_id, $status, $seo_title, $seo_description, $seo_keywords, $is_nofollow, $published_at, $post_id]);

                    if ($result) {
                        $message = 'Bài viết đã được cập nhật thành công!';
                        $message_type = 'success';
                    } else {
                        $message = 'Có lỗi xảy ra khi cập nhật bài viết.';
                        $message_type = 'danger';
                    }
                } catch (PDOException $e) {
                    $message = 'Lỗi database: ' . $e->getMessage();
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action === 'delete_post') {
        $post_id = (int)$_POST['post_id'];
        $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
        $result = $stmt->execute([$post_id]);

        if ($result) {
            $message = 'Bài viết đã được xóa thành công!';
            $message_type = 'success';
        } else {
            $message = 'Có lỗi xảy ra khi xóa bài viết.';
            $message_type = 'danger';
        }
    }
}

// Get posts for management
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $posts_per_page = 10;
 $offset = ($page - 1) * $posts_per_page;

 $search = $_GET['search'] ?? '';
 $status_filter = $_GET['status'] ?? '';

 $query = "
    SELECT bp.*, bc.name as category_name, a.full_name as author_name
    FROM blog_posts bp
    LEFT JOIN blog_categories bc ON bp.category_id = bc.id
    LEFT JOIN seo_accounts a ON bp.author_id = a.id
    WHERE 1=1
";

 $params = [];
if (!empty($search)) {
    $query .= " AND (bp.title LIKE ? OR bp.content LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND bp.status = ?";
    $params[] = $status_filter;
}

 $query .= " ORDER BY bp.created_at DESC LIMIT $posts_per_page OFFSET $offset";

 $stmt = $pdo->prepare($query);
 $stmt->execute($params);
 $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total posts count for pagination
 $count_query = "SELECT COUNT(*) FROM blog_posts bp WHERE 1=1";
 $count_params = [];
if (!empty($search)) {
    $count_query .= " AND (bp.title LIKE ? OR bp.content LIKE ?)";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
}
if (!empty($status_filter)) {
    $count_query .= " AND bp.status = ?";
    $count_params[] = $status_filter;
}

 $count_stmt = $pdo->prepare($count_query);
 $count_stmt->execute($count_params);
 $total_posts = $count_stmt->fetchColumn();
 $total_pages = ceil($total_posts / $posts_per_page);

// Get post for editing
 $edit_post = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_post = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get popup data
$popup = $pdo->query("SELECT * FROM blog_popups WHERE id = 1")->fetch(PDO::FETCH_ASSOC);

// Handle popup update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_popup') {
    $link_url = trim($_POST['link_url'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image_url = $_POST['current_popup_image'] ?? '';

    if (isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['popup_image']['tmp_name'];
        $fileName = $_FILES['popup_image']['name'];
        $uploadFileDir = __DIR__ . '/uploads/';
        $newFileName = 'popup_' . md5(time() . $fileName) . '.' . pathinfo($fileName, PATHINFO_EXTENSION);
        $dest_path = $uploadFileDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            $image_url = 'blog/uploads/' . $newFileName;
        }
    }

    $stmt = $pdo->prepare("UPDATE blog_popups SET image_url = ?, link_url = ?, is_active = ?, updated_at = NOW() WHERE id = 1");
    if ($stmt->execute([$image_url, $link_url, $is_active])) {
        $message = 'Cấu hình Popup đã được cập nhật!';
        $message_type = 'success';
        $popup = $pdo->query("SELECT * FROM blog_popups WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    } else {
        $message = 'Có lỗi xảy ra khi cập nhật Popup.';
        $message_type = 'danger';
    }
}
?>

<!-- TinyMCE CDN -->
<script src="https://cdn.tiny.cloud/1/l02o6fkr26gk21ln9ffowkkbb5i9mfa6zttkec9qswu7yysw/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<!-- Bootstrap 5 CSS (Use CDN for immediate modern look if not loaded in parent) -->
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
    .admin-card .card-body input:not(.form-check-input), 
    .admin-card .card-body textarea, 
    .admin-card .card-body select,
    .admin-card .card-body .form-control:not(.form-check-input), 
    .admin-card .card-body .form-select,
    .admin-card .card-body select option {
        background-color: #ffffff !important;
        color: #000000 !important;
        border: 1px solid #dee2e6 !important;
    }

    /* Restore Bootstrap checkbox/switch appearance */
    .admin-card .card-body .form-check-input {
        background-color: #ffffff !important;
        border: 1px solid #adb5bd !important;
    }

    .admin-card .card-body .form-switch .form-check-input {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='rgba%280, 0, 0, 0.25%29'/%3e%3c/svg%3e") !important;
        background-position: left center !important;
        background-repeat: no-repeat !important;
        background-size: contain !important;
    }
    
    .admin-card .card-body .form-check-input:checked {
        background-color: #00918d !important;
        border-color: #00918d !important;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e") !important;
    }

    .admin-card .card-body .form-switch .form-check-input:checked {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e") !important;
        background-position: right center !important;
        background-size: contain !important;
    }

    .admin-card .card-body input:focus:not(.form-check-input), 
    .admin-card .card-body textarea:focus, 
    .admin-card .card-body select:focus, 
    .admin-card .card-body .form-control:focus:not(.form-check-input), 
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
        /* Sticky sidebar instead of fixed to prevent misalignment */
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

    /* Fix for checkboxes and radios being distorted by global input styles */
    input[type="checkbox"], input[type="radio"], .form-check-input {
        width: 1.2em !important;
        height: 1.2em !important;
        margin-top: 0.3rem;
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
    .status-published { background-color: #d1e7dd; color: #0f5132; }
    .status-draft { background-color: #fff3cd; color: #664d03; }
    .status-archived { background-color: #e2e3e5; color: #41464b; }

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

    /* Image Preview */
    .img-preview-box {
        width: 100%;
        height: 200px;
        border: 2px dashed #ddd;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fafafa;
        overflow: hidden;
        cursor: pointer;
        transition: 0.3s;
    }
    .img-preview-box:hover {
        border-color: #00918d;
        background: #f0fcfc;
    }
    .img-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>

<!-- Script to Hide External Menu (Logic giữ nguyên) -->
<script>
document.addEventListener("DOMContentLoaded", function(event) {
    // Try to use jQuery if available, otherwise use Vanilla JS
    if (typeof $ !== 'undefined') {
        $('.header-navbar, .main-menu, .nav-fixed').hide();
        $('body').css({'padding-top': '0', 'margin-top': '0', 'background-color': '#ffffff', 'color': '#000000'});
    } else {
        // Vanilla JS fallback
        var elements = document.querySelectorAll('.header-navbar, .main-menu, .nav-fixed');
        elements.forEach(function(el) {
            if(el) el.style.display = 'none';
        });
        document.body.style.paddingTop = '0';
        document.body.style.marginTop = '0';
        document.body.style.backgroundColor = '#ffffff';
        document.body.style.color = '#000000';
    }

    // Hide any floating elements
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
        <!-- Sidebar (Sticky, not Fixed) -->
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
            
            <?php if (isset($_GET['action']) && $_GET['action'] === 'create' || $edit_post): ?>
                <!-- Create/Edit Post Form -->
                <form method="POST" action="?home=blog-admin<?php echo isset($_GET['edit']) ? '&edit=' . (int)$_GET['edit'] : ''; ?><?php echo (isset($_GET['action']) && $_GET['action'] === 'create') ? '&action=create' : ''; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?php echo $edit_post ? 'update_post' : 'create_post'; ?>">
                    <?php if ($edit_post): ?>
                        <input type="hidden" name="post_id" value="<?php echo $edit_post['id']; ?>">
                    <?php endif; ?>

                    <div class="row">
                        <!-- Left: Content Editor -->
                        <div class="col-lg-9">
                            <div class="admin-card">
                                <div class="card-header-admin">
                                    <h5><i class="fa fa-edit me-2"></i> <?php echo $edit_post ? 'Chỉnh sửa bài viết' : 'Viết bài mới'; ?></h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Tiêu đề bài viết <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-lg" name="title" id="title" required
                                               value="<?php echo htmlspecialchars($edit_post['title'] ?? ''); ?>"
                                               placeholder="Nhập tiêu đề hấp dẫn...">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Slug (URL)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-muted">/blog/</span>
                                            <input type="text" class="form-control" id="slug" name="slug"
                                                   value="<?php echo isset($edit_post['slug']) ? $edit_post['slug'] : ''; ?>">
                                        </div>
                                        <div class="form-text">Slug sẽ tự động tạo từ tiêu đề.</div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Tóm tắt ngắn</label>
                                        <textarea class="form-control" name="excerpt" rows="3" placeholder="Mô tả ngắn gọn để hiển thị ở danh sách..."><?php echo htmlspecialchars($edit_post['excerpt'] ?? ''); ?></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Nội dung chi tiết <span class="text-danger">*</span></label>
                                        <textarea id="content" name="content"><?php echo htmlspecialchars($edit_post['content'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Settings -->
                        <div class="col-lg-3">
                            <!-- Publish Card -->
                            <div class="admin-card">
                                <div class="card-header-admin">
                                    <h5><i class="fa fa-globe me-2"></i> Xuất bản</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label">Trạng thái</label>
                                        <select class="form-select" name="status">
                                            <option value="draft" <?php echo (isset($edit_post['status']) && $edit_post['status'] === 'draft') ? 'selected' : ''; ?>>Bản nháp</option>
                                            <option value="published" <?php echo (isset($edit_post['status']) && $edit_post['status'] === 'published') ? 'selected' : ''; ?>>Công khai</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Danh mục</label>
                                        <select class="form-select" name="category_id">
                                            <option value="">-- Chọn danh mục --</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>"
                                                        <?php echo (isset($edit_post['category_id']) && $edit_post['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Lên lịch đăng</label>
                                        <input type="datetime-local" class="form-control" name="publish_date"
                                               value="<?php echo isset($edit_post['published_at']) && $edit_post['published_at'] ? date('Y-m-d\TH:i', strtotime($edit_post['published_at'])) : ''; ?>">
                                    </div>

                                    <hr>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary-teal btn-lg">
                                            <i class="fa fa-save me-2"></i> <?php echo $edit_post ? 'Cập nhật bài viết' : 'Đăng bài viết'; ?>
                                        </button>
                                        <a href="?home=blog-admin" class="btn btn-outline-secondary">Quay lại</a>
                                    </div>
                                </div>
                            </div>

                            <!-- Featured Image Card -->
                            <div class="admin-card">
                                <div class="card-header-admin">
                                    <h5><i class="fa fa-image me-2"></i> Ảnh đại diện</h5>
                                </div>
                                <div class="card-body">
                                    <input type="hidden" name="current_featured_image" value="<?php echo htmlspecialchars($edit_post['featured_image'] ?? ''); ?>">
                                    
                                    <div class="img-preview-box mb-3" onclick="document.getElementById('featured_image').click()">
                                        <?php if (!empty($edit_post['featured_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($edit_post['featured_image']); ?>" id="preview-img">
                                        <?php else: ?>
                                            <div class="text-center text-muted">
                                                <i class="fa fa-cloud-upload-alt fa-2x mb-2"></i>
                                                <p class="mb-0 small">Click để tải ảnh lên</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <input type="file" class="form-control d-none" id="featured_image" name="featured_image" accept="image/*">
                                    
                                    <?php if (!empty($edit_post['featured_image'])): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="removeImage()">Xóa ảnh hiện tại</button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- SEO Card -->
                            <div class="admin-card">
                                <div class="card-header-admin">
                                    <h5><i class="fa fa-search me-2"></i> SEO Meta</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <input type="text" class="form-control form-control-sm mb-2" name="seo_title" placeholder="SEO Title" value="<?php echo htmlspecialchars($edit_post['seo_title'] ?? ''); ?>">
                                        <textarea class="form-control form-control-sm" name="seo_description" rows="2" placeholder="SEO Description"><?php echo htmlspecialchars($edit_post['seo_description'] ?? ''); ?></textarea>
                                        <input type="text" class="form-control form-control-sm mt-2" name="seo_keywords" placeholder="Keywords (cách nhau dấu phẩy)" value="<?php echo htmlspecialchars($edit_post['seo_keywords'] ?? ''); ?>">
                                        <div class="form-check form-switch mt-3">
                                            <input class="form-check-input" type="checkbox" name="is_nofollow" id="is_nofollow" <?php echo (isset($edit_post['is_nofollow']) && $edit_post['is_nofollow']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label fw-bold" for="is_nofollow">NoFollow</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

            <?php elseif (isset($_GET['action']) && $_GET['action'] === 'ads'): ?>
                <!-- Sidebar Ad Management -->
                <div class="row">
                    <div class="col-lg-6 mx-auto">
                        <div class="admin-card">
                            <div class="card-header-admin">
                                <h5><i class="fa fa-rectangle-ad me-2"></i> Cấu hình Quảng cáo Sidebar</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="?home=blog-admin&action=ads" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="update_popup">
                                    <input type="hidden" name="current_popup_image" value="<?php echo htmlspecialchars($popup['image_url'] ?? ''); ?>">

                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Hình ảnh Banner (Tỉ lệ 3x4)</label>
                                        <div class="img-preview-box mb-3" onclick="document.getElementById('ad_image_ctrl').click()" style="height: 350px;">
                                            <?php if (!empty($popup['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($popup['image_url']); ?>" id="preview-ad-img" style="width: 100%; height: 100%; object-fit: contain;">
                                            <?php else: ?>
                                                <div class="text-center text-muted">
                                                    <i class="fa fa-cloud-upload-alt fa-3x mb-2"></i>
                                                    <p class="mb-0">Click để tải ảnh Quảng cáo</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <input type="file" class="form-control d-none" id="ad_image_ctrl" name="popup_image" accept="image/*">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Link khi click vào ảnh</label>
                                        <input type="url" class="form-control" name="link_url" value="<?php echo htmlspecialchars($popup['link_url'] ?? ''); ?>" placeholder="https://proxy.vn">
                                    </div>

                                    <div class="mb-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active_ad" <?php echo ($popup['is_active'] ?? 0) ? 'checked' : ''; ?>>
                                            <label class="form-check-label fw-bold" for="is_active_ad">Kích hoạt Quảng cáo</label>
                                        </div>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary-teal btn-lg">
                                            <i class="fa fa-save me-2"></i> Lưu cấu hình
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const adInput = document.getElementById('ad_image_ctrl');
                    const adPreview = document.querySelector('.img-preview-box');
                    if(adInput && adPreview) {
                        adInput.addEventListener('change', function(e) {
                            const file = e.target.files[0];
                            if(file) {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    adPreview.innerHTML = `<img src="${e.target.result}" id="preview-ad-img" style="width: 100%; height: 100%; object-fit: contain;">`;
                                };
                                reader.readAsDataURL(file);
                            }
                        });
                    }
                });
                </script>

            <?php else: ?>
                <!-- Posts List -->
                <div class="admin-card">
                    <div class="card-header-admin">
                        <h5><i class="fa fa-list me-2"></i> Danh sách bài viết</h5>
                        <a href="?home=blog-admin&action=create" class="btn btn-primary-teal btn-sm">
                            <i class="fa fa-plus me-1"></i> Tạo mới
                        </a>
                    </div>
                    <div class="card-body">
                        <!-- Search & Filter -->
                        <form method="GET" action="" class="row g-2 mb-4">
                            <input type="hidden" name="home" value="blog-admin">
                            <div class="col-md-5">
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fa fa-search"></i></span>
                                    <input type="text" class="form-control" name="search" placeholder="Tìm kiếm tiêu đề, nội dung..."
                                           value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="draft" <?php echo $status_filter === 'draft' ? 'selected' : ''; ?>>Bản nháp</option>
                                    <option value="published" <?php echo $status_filter === 'published' ? 'selected' : ''; ?>>Công khai</option>
                                    <option value="archived" <?php echo $status_filter === 'archived' ? 'selected' : ''; ?>>Lưu trữ</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-secondary w-100">Lọc</button>
                            </div>
                        </form>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-custom table-hover align-middle">
                                <thead>
                                <tr>
                                    <th width="50">ID</th>
                                    <th width="80">Ảnh</th>
                                    <th>Tiêu đề</th>
                                    <th width="120">Danh mục</th>
                                    <th width="100">Trạng thái</th>
                                    <th width="100">Lượt xem</th>
                                    <th width="120">Ngày tạo</th>
                                    <th width="100" class="text-end">Tác vụ</th>
                                </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($posts)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                <i class="fa fa-inbox fa-2x mb-2"></i><br>Chưa có bài viết nào
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($posts as $post): ?>
                                            <tr>
                                                <td class="fw-bold text-muted">#<?php echo $post['id']; ?></td>
                                                <td>
                                                    <?php if ($post['featured_image']): ?>
                                                        <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="img" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px;">
                                                    <?php else: ?>
                                                        <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 50px; height: 35px; border-radius: 4px; font-size: 10px;">No Img</div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($post['title']); ?></div>
                                                    <small class="text-muted text-truncate d-block" style="max-width: 250px;"><?php echo htmlspecialchars(strip_tags(substr($post['excerpt']?:$post['content'], 0, 60))); ?>...</small>
                                                </td>
                                                <td><span class="badge bg-light text-secondary border"><?php echo htmlspecialchars($post['category_name'] ?: '-'); ?></span></td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $post['status']; ?>">
                                                        <?php echo $post['status'] == 'published' ? 'Công khai' : ($post['status'] == 'draft' ? 'Nháp' : 'Lưu trữ'); ?>
                                                    </span>
                                                </td>
                                                <td><small><?php echo number_format($post['view_count'] ?? 0); ?></small></td>
                                                <td><small><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></small></td>
                                                <td class="text-end">
                                                    <div class="btn-group justify-content-end">
                                                        <a href="?home=blog-admin&edit=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary" title="Sửa"><i class="fa fa-pen"></i></a>
                                                        <a href="blogs/<?php echo htmlspecialchars($post['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-info" title="Xem"><i class="fa fa-eye"></i></a>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePost(<?php echo $post['id']; ?>, '<?php echo htmlspecialchars(addslashes($post['title'])); ?>')" title="Xóa"><i class="fa fa-trash"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav class="mt-3 d-flex justify-content-center">
                                <ul class="pagination pagination-sm">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item"><a class="page-link" href="?home=blog-admin&page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">&laquo;</a></li>
                                    <?php endif; ?>
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?home=blog-admin&page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item"><a class="page-link" href="?home=blog-admin&page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">&raquo;</a></li>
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
                Bạn có chắc chắn muốn xóa bài viết "<strong id="deletePostTitle"></strong>" không?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">Xóa luôn</button>
            </div>
        </div>
    </div>
</div>

<!-- JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto Slug
    const titleInput = document.getElementById('title');
    const slugInput = document.getElementById('slug');
    let slugEdited = false;
    
    // Nếu đang sửa bài viết và đã có slug, coi như đã edit để không tự đè
    if (slugInput && slugInput.value !== '') {
        slugEdited = true;
    }

    function toSlug(str) {
        return str
            .toLowerCase()
            // Chuyển tiếng Việt có dấu thành không dấu
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            // Đặc biệt cho đ/Đ
            .replace(/đ/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '') // bỏ ký tự đặc biệt
            .trim()
            .replace(/\s+/g, '-')        // khoảng trắng thành -
            .replace(/-+/g, '-');        // gộp nhiều -
    }
    
    if (slugInput) {
        slugInput.addEventListener('input', function() {
            slugEdited = true;
            // Nếu xóa hết slug thì cho phép auto lại
            if (this.value === '') slugEdited = false;
        });
    }

    if (titleInput && slugInput) {
        titleInput.addEventListener('input', function () {
                slugInput.value = toSlug(this.value);
        });
    }

    // Image Preview
    const fileInput = document.getElementById('featured_image');
    const previewBox = document.querySelector('.img-preview-box');
    if(fileInput && previewBox) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if(file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewBox.innerHTML = `<img src="${e.target.result}" id="preview-img">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }
});

function removeImage() {
    const previewBox = document.querySelector('.img-preview-box');
    const hiddenInput = document.querySelector('input[name="current_featured_image"]');
    if(previewBox) {
        previewBox.innerHTML = `
            <div class="text-center text-muted">
                <i class="fa fa-cloud-upload-alt fa-2x mb-2"></i>
                <p class="mb-0 small">Click để tải ảnh lên</p>
            </div>
        `;
    }
    if(hiddenInput) hiddenInput.value = "";
}

// TinyMCE Init
// tinymce.init({
//     selector: '#content',
//     height: 450,
//     menubar: false,
//     plugins: 'lists link image code table media',
//     toolbar: 'undo redo | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | forecolor backcolor | code',
//     content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',
//     branding: false
// });
tinymce.init({
  selector: '#content',
  height: 450,
  menubar: true,

  plugins: `
    advlist autolink lists link image charmap preview anchor
    searchreplace visualblocks code fullscreen
    insertdatetime media table help wordcount
    directionality emoticons
  `,

  toolbar: `
    undo redo | blocks fontfamily fontsize |
    bold italic underline strikethrough |
    forecolor backcolor removeformat |
    alignleft aligncenter alignright alignjustify |
    bullist numlist outdent indent |
    link image media table |
    charmap emoticons |
    insertdatetime anchor |
    searchreplace visualblocks code fullscreen preview |
    ltr rtl
  `,

  content_style: 'body { font-family: Helvetica, Arial, sans-serif; font-size:14px }',
  branding: false,
  images_upload_url: 'blog/upload-image.php',
  automatic_uploads: true,
  image_advtab: true,
  file_picker_types: 'image',
  relative_urls: false,
  remove_script_host: false
});


// Delete Logic
function deletePost(postId, postTitle) {
    document.getElementById('deletePostTitle').textContent = postTitle;
    const myModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    myModal.show();

    document.getElementById('confirmDelete').onclick = function() {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = window.location.href;
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_post';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'post_id';
        idInput.value = postId;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    };
}
</script>
