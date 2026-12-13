<?php
error_reporting(0);
ini_set('display_errors', 0);
// Database connection for blog
require_once __DIR__ . '/config/database.php';
// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$posts_per_page = 16;
$offset = ($page - 1) * $posts_per_page;

// Get total posts count
$total_posts = $pdo->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())")->fetchColumn();
$total_pages = ceil($total_posts / $posts_per_page);

// Get blog posts
$stmt = $pdo->prepare("
    SELECT bp.*, bc.name as category_name, bc.slug as category_slug,
           a.full_name as author_name
    FROM blog_posts bp
    LEFT JOIN blog_categories bc ON bp.category_id = bc.id
    LEFT JOIN seo_accounts a ON bp.author_id = a.id
    WHERE bp.status = 'published' AND (bp.published_at IS NULL OR bp.published_at <= NOW())
    ORDER BY bp.published_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindParam(':limit', $posts_per_page, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Get recent posts for sidebar
$recent_posts = $pdo->query("
    SELECT id, title, slug, published_at
    FROM blog_posts
    WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())
    ORDER BY published_at DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Blog Content Only - No HTML Structure -->
<div class="app-content content" style="min-height: unset">
    <link rel="stylesheet" href="https://proxy.vn/css/theme-override.css">
    <div class="content-wrapper" style="padding-left: 0; padding-right: 0; color: #ffffff;">
        <div style="margin-left: 2.5%; margin-top: -20px; margin-bottom: 20px; font-weight: 1000; font-size: 20px; color: #ffffff;">
            Trang trung tâm trợ giúp >> Tin tức
        </div>
        
        <div class="row">
            <!-- Main Content - Blog Posts Grid -->
            <div class="col-lg-12 col-md-12">
                <div class="row" style="width:96%; margin-left:2.5%;">
                    <?php foreach ($posts as $post): ?>
                    <div class="col-md-3 col-sm-6 mb-3" style="padding: 0 5px;">
                        <a href="blogs/<?php echo htmlspecialchars($post['slug']); ?>" class="blog-card-link" style="text-decoration: none; display: block;">
                            <div class="blog-card-img" style="position: relative; padding-bottom: 66.67%; overflow: hidden; border-radius: 8px; margin-bottom: 8px;">
                                <?php if ($post['featured_image']): ?>
                                    <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 24px;">
                                        <i class="fa fa-file-text"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h6 class="blog-card-title" style="color: #ffffff; font-size: 16px; font-weight: 700; line-height: 25px; margin: 0; text-align: center; text-transform: uppercase;">
                                <?php echo htmlspecialchars(substr($post['title'], 0, 80)); ?><?php echo strlen($post['title']) > 80 ? '...' : ''; ?>
                            </h6>
                        </a>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($posts)): ?>
                    <div class="col-12 text-center py-5">
                        <p style="color: #999;">Không có bài viết nào.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                <div class="row">
                    <div class="col-12">
                        <nav aria-label="Blog pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?home=blog&page=<?php echo $page - 1; ?>" style="color: #00918d;">&laquo; Trước</a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?home=blog&page=<?php echo $i; ?>" style="color: <?php echo $i == $page ? '#fff' : '#00918d'; ?>; background-color: <?php echo $i == $page ? '#00918d' : 'transparent'; ?>;"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?home=blog&page=<?php echo $page + 1; ?>" style="color: #00918d;">Tiếp &raquo;</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
                <?php else: ?>
                <div class="row">
                    <div class="col-12 text-center">
                        <p style="color: #999; margin-top: 20px;">
                            <?php if ($total_posts == 0): ?>
                                Chưa có bài viết nào.
                            <?php else: ?>
                                Có <?php echo $total_posts; ?> bài viết.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            
        </div>
    </div>
</div>

<style>
.breadcrumb-item + .breadcrumb-item::before {
    content: "›";
    color: #999;
    font-size: 18px;
    padding: 0 8px;
}

.breadcrumb-item a:hover {
    color: #007770 !important;
    text-decoration: underline !important;
}

.blog-card-link {
    display: block;
    position: relative;
    transition: all 0.3s ease;
}

.blog-card-img {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.blog-card-link:hover .blog-card-img {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.blog-card-img img {
    transition: transform 0.3s ease;
}

.blog-card-link:hover .blog-card-img img {
    transform: scale(1.05);
}

.blog-card-title {
    transition: color 0.3s ease;
}

/*.blog-card-link:hover .blog-card-title {*/
/*    color: #00918d !important;*/
/*}*/

.pagination .page-link {
    border-radius: 5px !important;
    margin: 0 2px;
    border: 1px solid #dee2e6;
}

.pagination .page-item.active .page-link {
    background-color: #00918d !important;
    border-color: #00918d !important;
}

@media (max-width: 768px) {
    .col-md-3 {
        margin-bottom: 15px;
    }
    
    /* Breadcrumb mobile styling for blog template */
    div[style*="margin-left: 2.5%"] {
        margin-top: 5px !important;
    }
}
}
</style>