<?php
if (session_status() === PHP_SESSION_NONE) session_start();
error_reporting(0);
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
$message = '';
$message_type = '';

// Handle CRUD actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_category' || $action === 'update_category') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if (empty($name)) {
            $message = 'Vui lòng nhập tên danh mục.';
            $message_type = 'danger';
        } else {
            // Generate slug if empty
            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                $slug = preg_replace('/-+/', '-', $slug);
            }
            $original_slug = $slug;

            // Ensure unique slug
            $counter = 1;
            $cat_id = $_POST['category_id'] ?? 0;
            while (true) {
                $existing = $pdo->prepare("SELECT id FROM blog_categories WHERE slug = ? AND id != ?");
                $existing->execute([$slug, $cat_id]);
                if ($existing->rowCount() == 0) break;
                $slug = $original_slug . '-' . $counter;
                $counter++;
            }

            if ($action === 'create_category') {
                $stmt = $pdo->prepare("INSERT INTO blog_categories (name, slug, description, is_active, created_at) VALUES (?, ?, ?, ?, NOW())");
                if ($stmt->execute([$name, $slug, $description, $is_active])) {
                    $message = 'Danh mục đã được tạo thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Có lỗi xảy ra khi tạo danh mục.';
                    $message_type = 'danger';
                }
            } else {
                $stmt = $pdo->prepare("UPDATE blog_categories SET name = ?, slug = ?, description = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $slug, $description, $is_active, $cat_id])) {
                    $message = 'Danh mục đã được cập nhật thành công!';
                    $message_type = 'success';
                } else {
                    $message = 'Có lỗi xảy ra khi cập nhật danh mục.';
                    $message_type = 'danger';
                }
            }
        }
    } elseif ($action === 'delete_category') {
        $cat_id = (int)$_POST['category_id'];
        
        // Check if category has posts
        $check_posts = $pdo->prepare("SELECT COUNT(*) FROM blog_posts WHERE category_id = ?");
        $check_posts->execute([$cat_id]);
        if ($check_posts->fetchColumn() > 0) {
            $message = 'Không thể xóa danh mục đang có bài viết. Vui lòng chuyển bài viết sang danh mục khác trước.';
            $message_type = 'danger';
        } else {
            $stmt = $pdo->prepare("DELETE FROM blog_categories WHERE id = ?");
            if ($stmt->execute([$cat_id])) {
                $message = 'Danh mục đã được xóa thành công!';
                $message_type = 'success';
            } else {
                $message = 'Có lỗi xảy ra khi xóa danh mục.';
                $message_type = 'danger';
            }
        }
    }
}

// Get categories list
$categories = $pdo->query("SELECT * FROM blog_categories ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get category for editing
$edit_cat = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    foreach ($categories as $cat) {
        if ($cat['id'] == $edit_id) {
            $edit_cat = $cat;
            break;
        }
    }
}
?>

<!-- UI 100% Consistency with admin-panel.php -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="css/theme-override.css">
<style>
    /* Same styles as admin-panel.php */
    body { background-color: #ffffff !important; color: #000000 !important; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .admin-card .card-body input:not(.form-check-input), .admin-card .card-body textarea, .admin-card .card-body select, .admin-card .card-body select option, .admin-card .card-body .form-control:not(.form-check-input), .admin-card .card-body .form-select { background-color: #ffffff !important; color: #000000 !important; border: 1px solid #dee2e6 !important; }
    .admin-card .card-body .form-check-input { background-color: #ffffff !important; border: 1px solid #adb5bd !important; }
    .admin-card .card-body .form-switch .form-check-input { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='rgba%280, 0, 0, 0.25%29'/%3e%3c/svg%3e") !important; background-position: left center !important; background-repeat: no-repeat !important; background-size: contain !important; }
    .admin-card .card-body .form-check-input:checked { background-color: #00918d !important; border-color: #00918d !important; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='m6 10 3 3 6-6'/%3e%3c/svg%3e") !important; }
    .admin-card .card-body .form-switch .form-check-input:checked { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e") !important; background-position: right center !important; background-size: contain !important; }
    .admin-card .card-body input:focus:not(.form-check-input), .admin-card .card-body textarea:focus, .admin-card .card-body select:focus, .admin-card .card-body .form-control:focus:not(.form-check-input), .admin-card .card-body .form-select:focus { background-color: #ffffff !important; color: #000000 !important; border-color: #00918d !important; }
    .admin-container { max-width: 100%; padding: 0 15px; margin: 0 auto; }
    .admin-sidebar { background: white; border-radius: 10px; box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05); padding: 0; overflow: hidden; position: sticky; top: 20px; height: fit-content; }
    .sidebar-header { background: #00918d; color: white; padding: 20px; text-align: center; }
    .sidebar-menu .nav-link { color: #555; font-weight: 500; padding: 12px 20px; border-radius: 0; transition: all 0.3s; }
    .sidebar-menu .nav-link:hover { background-color: #f8f9fa; color: #00918d; padding-left: 25px; }
    .sidebar-menu .nav-link.active { background-color: rgba(0, 145, 141, 0.1); color: #00918d; border-right: 4px solid #00918d; }
    .sidebar-menu .nav-link i { width: 25px; text-align: center; margin-right: 10px; }
    .admin-card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075); background: white; margin-bottom: 25px; overflow: hidden; }
    .card-header-admin { background-color: white; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 600; color: #000000 !important; display: flex; justify-content: space-between; align-items: center; }
    .card-header-admin h5 { margin: 0; font-size: 1.1rem; }
    .btn-primary-teal { background-color: #00918d; border-color: #00918d; color: white; }
    .btn-primary-teal:hover { background-color: #007a77; border-color: #007a77; color: white; }
    .table-custom thead { background-color: #f8f9fa; }
    .table-custom th { font-weight: 600; font-size: 0.85rem; text-transform: uppercase; color: #6c757d; border-bottom: 2px solid #dee2e6; }
    .table-custom td { vertical-align: middle; font-size: 0.95rem; color: #495057; }
    .page-banner { background: linear-gradient(135deg, #00918d 0%, #007a77 100%); color: white; padding: 30px 0; margin-bottom: 30px; border-radius: 0 0 10px 10px; }
    .page-banner h1 { margin: 0; font-size: 1.8rem; }
    .page-banner p { margin: 5px 0 0; opacity: 0.9; }
    .status-badge { font-size: 0.8rem; padding: 5px 10px; border-radius: 20px; }
    .status-active { background-color: #d1e7dd; color: #0f5132; }
    .status-inactive { background-color: #f8d7da; color: #842029; }
    .form-label, .form-text, label { color: #000000 !important; }
    input[type="checkbox"], input[type="radio"], .form-check-input { width: 1.2em !important; height: 1.2em !important; cursor: pointer; position: relative; z-index: 10; }
    .form-check { position: relative; z-index: 10; cursor: pointer; }
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Hide external menu logic
    var elements = document.querySelectorAll('.header-navbar, .main-menu, .nav-fixed');
    elements.forEach(function(el) { if(el) el.style.display = 'none'; });
    document.body.style.paddingTop = '0';
    document.body.style.marginTop = '0';
    document.body.style.backgroundColor = '#ffffff';
    document.body.style.color = '#000000';

    // Slug generation
    const nameInput = document.getElementById('cat_name');
    const slugInput = document.getElementById('cat_slug');
    if(nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            let slug = this.value.toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g, "")
                .replace(/[^\w ]+/g, '')
                .replace(/ +/g, '-');
            slugInput.value = slug;
        });
    }
});
</script>

<!-- Page Banner -->
<section class="page-banner mb-4">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <h1>Quản lý Danh mục</h1>
                <p>Thiết lập các nhóm bài viết cho Blog Proxy VN</p>
            </div>
        </div>
    </div>
</section>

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
                    <a class="nav-link" href="?home=blog-admin">
                        <i class="fa fa-list"></i> Danh sách bài viết
                    </a>
                    <a class="nav-link" href="?home=blog-admin&action=create">
                        <i class="fa fa-plus"></i> Tạo bài viết mới
                    </a>
                    <a class="nav-link active" href="?home=blog-admin-categories">
                        <i class="fa fa-layer-group"></i> Quản lý Danh mục
                    </a>
                    <?php if (is_seo_admin()): ?>
                    <a class="nav-link" href="?home=blog-admin-users">
                        <i class="fa fa-users"></i> Quản lý User SEO
                    </a>
                    <a class="nav-link" href="?home=blog-admin&action=ads">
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

        <!-- Main Content (9/3 Split for Category Management) -->
        <div class="col-lg-10 col-md-9">
            <div class="row">
                <!-- Category List -->
                <div class="col-lg-8">
                    <div class="admin-card">
                        <div class="card-header-admin">
                            <h5><i class="fa fa-list me-2"></i> Tất cả danh mục</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th width="50">ID</th>
                                            <th>Tên danh mục</th>
                                            <th>Slug</th>
                                            <th width="100">Trạng thái</th>
                                            <th width="120" class="text-end">Tác vụ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($categories)): ?>
                                            <tr><td colspan="5" class="text-center py-4 text-muted">Chưa có danh mục nào</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($categories as $cat): ?>
                                                <tr>
                                                    <td class="text-muted small">#<?php echo $cat['id']; ?></td>
                                                    <td class="fw-bold"><?php echo htmlspecialchars($cat['name']); ?></td>
                                                    <td class="small text-muted"><?php echo htmlspecialchars($cat['slug']); ?></td>
                                                    <td>
                                                        <span class="status-badge <?php echo $cat['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                                            <?php echo $cat['is_active'] ? 'Hoạt động' : 'Tạm ẩn'; ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-end">
                                                        <a href="?home=blog-admin-categories&edit=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add/Edit Form -->
                <div class="col-lg-4">
                    <div class="admin-card">
                        <div class="card-header-admin">
                            <h5><i class="fa <?php echo $edit_cat ? 'fa-edit' : 'fa-plus-circle'; ?> me-2"></i> <?php echo $edit_cat ? 'Chỉnh sửa' : 'Thêm mới'; ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="?home=blog-admin-categories<?php echo isset($_GET['edit']) ? '&edit='.(int)$_GET['edit'] : ''; ?>">
                                <input type="hidden" name="action" value="<?php echo $edit_cat ? 'update_category' : 'create_category'; ?>">
                                <?php if ($edit_cat): ?>
                                    <input type="hidden" name="category_id" value="<?php echo $edit_cat['id']; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tên danh mục <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" id="cat_name" required value="<?php echo htmlspecialchars($edit_cat['name'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Slug (URL)</label>
                                    <input type="text" class="form-control" name="slug" id="cat_slug" value="<?php echo htmlspecialchars($edit_cat['slug'] ?? ''); ?>">
                                    <div class="form-text small">Tự động tạo từ tên nếu để trống.</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Mô tả</label>
                                    <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($edit_cat['description'] ?? ''); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?php echo (!isset($edit_cat) || $edit_cat['is_active']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-bold" for="is_active">Hoạt động</label>
                                    </div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary-teal">
                                        <i class="fa fa-save me-2"></i> <?php echo $edit_cat ? 'Cập nhật' : 'Thêm danh mục'; ?>
                                    </button>
                                    <?php if ($edit_cat): ?>
                                        <a href="?home=blog-admin-categories" class="btn btn-outline-secondary">Hủy bỏ</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fa fa-exclamation-triangle me-2"></i> Xác nhận xóa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="mb-0">Bạn có chắc chắn muốn xóa danh mục <strong id="deleteCatName"></strong>?</p>
                <p class="text-danger small mt-2"><i class="fa fa-info-circle me-1"></i> Hành động này không thể hoàn tác.</p>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="POST" action="?home=blog-admin-categories" id="deleteForm">
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="category_id" id="deleteCatId">
                    <button type="submit" class="btn btn-danger px-4">Xóa ngay</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function confirmDelete(id, name) {
    document.getElementById('deleteCatId').value = id;
    document.getElementById('deleteCatName').innerText = name;
    var myModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    myModal.show();
}
</script>
