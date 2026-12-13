<?php
// Database connection for blog
require_once __DIR__ . '/config/database.php';

// Get slug from URL
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

// Get blog post
$stmt = $pdo->prepare("
    SELECT bp.*, bc.name as category_name, bc.slug as category_slug,
           a.full_name as author_name
    FROM blog_posts bp
    LEFT JOIN blog_categories bc ON bp.category_id = bc.id
    LEFT JOIN seo_accounts a ON bp.author_id = a.id
    WHERE bp.slug = ? AND bp.status = 'published' AND (bp.published_at IS NULL OR bp.published_at <= NOW())
");

$stmt->execute([$slug]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$post) {
    // Post not found
    http_response_code(404);
    echo '<div class="container mt-5"><div class="alert alert-danger">Bài viết không tồn tại hoặc đã bị xóa.</div></div>';
    exit;
}

// SEO Meta for Blog Detail
$seo_title = htmlspecialchars($post['seo_title'] ?: $post['title']);
$seo_description = htmlspecialchars($post['seo_description'] ?: mb_substr(strip_tags($post['excerpt'] ?: $post['content']), 0, 160, 'UTF-8'));
$seo_keywords = htmlspecialchars($post['seo_keywords'] ?: "proxy, mmo, blog");
$og_image = $post['featured_image'] ? (strpos($post['featured_image'], 'http') === 0 ? $post['featured_image'] : $_SESSION['web'] . '/' . $post['featured_image']) : $_SESSION['web'] . '/css/proxyvn.png';
$canonical_url = $_SESSION['web'] . '/blogs/' . $post['slug'];

?>
<!--SEO-START-->
<!-- SEO Meta Tags for Blog Detail -->
<title><?php echo $seo_title; ?></title>
<meta name="description" content="<?php echo $seo_description; ?>">
<meta name="keywords" content="<?php echo $seo_keywords; ?>">
<link rel="canonical" href="<?php echo $canonical_url; ?>">
<?php if (isset($post['is_nofollow']) && $post['is_nofollow']): ?>
<meta name="robots" content="nofollow">
<?php endif; ?>

<!-- Open Graph / Facebook -->
<meta property="og:type" content="article">
<meta property="og:url" content="<?php echo $canonical_url; ?>">
<meta property="og:title" content="<?php echo $seo_title; ?>">
<meta property="og:description" content="<?php echo $seo_description; ?>">
<meta property="og:image" content="<?php echo $og_image; ?>">

<!-- Twitter -->
<meta property="twitter:card" content="summary_large_image">
<meta property="twitter:url" content="<?php echo $canonical_url; ?>">
<meta property="twitter:title" content="<?php echo $seo_title; ?>">
<meta property="twitter:description" content="<?php echo $seo_description; ?>">
<meta property="twitter:image" content="<?php echo $og_image; ?>">
<!--SEO-END-->

<link rel="stylesheet" href="css/theme-override.css">

<script>
    // Update document title dynamically in case the browser already parsed index.php's title
    document.title = "<?php echo $seo_title; ?>";
</script>
<?php

// Update view count
$pdo->prepare("UPDATE blog_posts SET view_count = view_count + 1 WHERE id = ?")->execute([$post['id']]);

// Get related posts
$related_posts = $pdo->prepare("
    SELECT id, title, slug, featured_image, published_at
    FROM blog_posts
    WHERE category_id = ? AND id != ? AND status = 'published' AND (published_at IS NULL OR published_at <= NOW())
    ORDER BY published_at DESC
    LIMIT 4
");
$related_posts->execute([$post['category_id'], $post['id']]);
$related = $related_posts->fetchAll(PDO::FETCH_ASSOC);

// Get sidebar ad
$sidebar_ad = $pdo->query("SELECT * FROM blog_popups WHERE is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if (!function_exists('pv_img_dims')) {
    function pv_img_dims($src, $fallbackW = 0, $fallbackH = 0) {
        if ($src && strpos($src, 'http') !== 0) {
            $path = dirname(__DIR__) . '/' . ltrim($src, '/');
            if (is_file($path)) {
                $size = @getimagesize($path);
                if ($size && !empty($size[0]) && !empty($size[1])) {
                    return ' width="' . (int)$size[0] . '" height="' . (int)$size[1] . '"';
                }
            }
        }
        if ($fallbackW > 0 && $fallbackH > 0) {
            return ' width="' . (int)$fallbackW . '" height="' . (int)$fallbackH . '"';
        }
        return '';
    }
}
?>

<!-- Blog Detail Content Only - No HTML Structure -->
<main>
<div class="app-content content blog-detail-page" style="min-height: unset">
    <div class="content-wrapper">
        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-9 col-md-7" style="flex: 0 0 77.5%; max-width: 77.5%;">
                <!-- Breadcrumb -->
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb" style="color: #732518; margin-top: -10px !important; font-weight:1000 !important; font-size:20px;line-height:25px">
                        <li class="breadcrumb-item"><a href="?home=trangchu" style="color: #732518; font-weight:1000 !important; font-size:20px;line-height:25px">Trung tâm trợ giúp</a></li>
                        <li class="breadcrumb-item"><a href="?home=blog" style="color: #732518; font-weight:1000 !important; font-size:20px;line-height:25px">Blog chia sẻ</a></li>
                        <li class="breadcrumb-item active" style="color: #732518; font-weight:1000 !important; font-size:20px;line-height:25px"><?php echo htmlspecialchars($post['title']); ?></li>
                    </ol>
                </nav>

                <!-- Article -->
                <article class="blog-post">
                    <!-- Header -->
                    <header class="mb-4">
                        <h1 class="h2 mb-3" style="color: #732518; font-weight: 1000;text-transform: uppercase; font-size: 30px;line-height:35px; font-family: Montserrat Black !important; letter-spacing: -1.85px;     -webkit-text-stroke: 0.5px currentColor;"><?php echo htmlspecialchars($post['title']); ?></h1>
                        <div class="d-flex align-items-center mb-3" style="font-size: 15px;color: #666;line-height: 25px;font-weight: 400">
                            <span><i class="fa fa-user"></i> <?php echo htmlspecialchars($post['author_name']); ?></span>
                            <span class="mx-3"></span>
                            <?php $ngay_dang = strtotime($post['published_at'] ?: $post['created_at']); ?>
                            <span> <i class="fa fa-calendar"> </i><time datetime="<?php echo date('Y-m-d', $ngay_dang); ?>"><?php echo date('d/m/Y', $ngay_dang); ?></time></span>
                            <span class="mx-3"></span>
                            <span><i class="fa fa-clock-o"></i> <span id="reading-time">Đang tính...</span> phút đọc</span>
                        </div>
                    </header>

                    <!-- Content -->
                    <div class="blog-content" style="line-height: 1.8; color: #333;width:95%;">
                        <?php echo $post['content']; ?>
                    </div>

                    <!-- Tags -->
                    <?php
                    $tags = $pdo->prepare("
                        SELECT t.name, t.slug
                        FROM blog_tags t
                        INNER JOIN blog_post_tags pt ON t.id = pt.tag_id
                        WHERE pt.post_id = ?
                    ");
                    $tags->execute([$post['id']]);
                    $post_tags = $tags->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <?php if (!empty($post_tags)): ?>
                        <div class="mt-4 pt-3 border-top">
                            <div class="h6 mb-2"><i class="fa fa-tags"></i> Tags:</div>
                            <div>
                                <?php foreach ($post_tags as $tag): ?>
                                    <a href="?home=blog&tag=<?php echo htmlspecialchars($tag['slug']); ?>" class="badge badge-secondary mr-2 mb-1" style="text-decoration: none;"><?php echo htmlspecialchars($tag['name']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </article>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-3 col-md-7" style="padding-right: 10px; flex: 0 0 22.5%; max-width: 22.5%;">
                <!-- Advertisement Banner -->
                <?php if ($sidebar_ad): ?>
                <div class="card mb-4 sidebar-ad-card" style="border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); height: 400px; position: relative; overflow: hidden; border-radius: 12px;">
                    <a href="<?php echo htmlspecialchars($sidebar_ad['link_url']); ?>" target="_blank" style="display: block; width: 100%; height: 100%;">
                        <img src="<?php echo htmlspecialchars($sidebar_ad['image_url']); ?>" alt="Quảng cáo"<?php echo pv_img_dims($sidebar_ad['image_url']); ?> style="width: 100%; height: 100%; object-fit: cover;">
                        <div class="ad-overlay">
                            <span class="btn btn-primary btn-sm" style="background: #00918d; border: none; padding: 10px 25px; font-weight: 700; border-radius: 30px; box-shadow: 0 5px 15px rgba(0,145,141,0.4); text-transform: uppercase; letter-spacing: 1px;">Xem ngay</span>
                        </div>
                    </a>
                </div>
                <?php else: ?>
                <div class="card mb-4 sidebar-ad-card" style="border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); height: 400px; position: relative; overflow: hidden; border-radius: 12px;">
                    <a href="https://proxy.vn" target="_blank" style="display: block; width: 100%; height: 100%;">
                        <img src="css/proxyvietnamvip.png" alt="Quảng cáo Proxy VN" width="1779" height="410" style="width: 100%; height: 100%; object-fit: cover;">
                        <div class="ad-overlay">
                            <span class="btn btn-primary btn-sm" style="background: #00918d; border: none; padding: 10px 25px; font-weight: 700; border-radius: 30px; text-transform: uppercase;">Xem ngay</span>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

                <style>
                .sidebar-ad-card .ad-overlay {
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    width: 100%;
                    padding: 30px 15px;
                    background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.4) 50%, transparent 100%);
                    display: flex;
                    justify-content: center;
                    align-items: flex-end;
                    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
                }
                /* .sidebar-ad-card:hover .ad-overlay {
                    padding-bottom: 40px;
                    background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0.5) 60%, transparent 100%);
                } */
                /* .sidebar-ad-card img {
                    transition: transform 0.8s cubic-bezier(0.165, 0.84, 0.44, 1);
                }
                .sidebar-ad-card:hover img {
                    transform: scale(1.1);
                }
                .sidebar-ad-card .btn:hover {
                    transform: translateY(-3px);
                    box-shadow: 0 8px 20px rgba(0,145,141,0.6) !important;
                } */
                </style>
                 <style>
                /* Hover effect for recent posts */
                .recent-post-item:hover .recent-post-image img {
                    transform: scale(1.05);
                }

                .recent-post-item:hover .recent-post-title {
                    color: #00918d;
                }

                /* Responsive adjustments */
                @media (max-width: 768px) {
                    .card {
                        width: 100% !important;
                        margin-left: 0 !important;
                    }
                }
                
                /* Mobile Responsive Design for Blog Detail */
                @media (max-width: 767.98px) {
                    /* Stack columns vertically on mobile */
                    .content-wrapper .row {
                        flex-direction: column;
                    }

                    /* Make main content full width */
                    .col-lg-9.col-md-7 {
                        flex: 0 0 100% !important;
                        max-width: 100% !important;
                        padding-right: 0 !important;
                        margin-bottom: 20px;
                    }

                    /* Sidebar styling for mobile */
                    .col-lg-3.col-md-7 {
                        flex: 0 0 100% !important;
                        max-width: 100% !important;
                        padding-left: 0 !important;
                        padding-right: 0 !important;
                    }

                    /* Sidebar ad card mobile styling */
                    .sidebar-ad-card {
                        height: 250px !important;
                        margin-bottom: 20px !important;
                    }

                    .sidebar-ad-card .ad-overlay {
                        padding: 15px !important;
                    }

                    .sidebar-ad-card .btn {
                        padding: 8px 20px !important;
                        font-size: 14px !important;
                    }

                    /* Recent posts section mobile styling */
                    .card {
                        box-shadow: none !important;
                        border: none !important;
                        margin-bottom: 15px !important;
                    }

                    .card-body {
                        padding: 10px !important;
                    }

                    .recent-post-item {
                        margin-bottom: 20px !important;
                        border-bottom: 1px solid #eee !important;
                        padding-bottom: 15px !important;
                    }

                    .recent-post-item:last-child {
                        border-bottom: none !important;
                        padding-bottom: 0 !important;
                        margin-bottom: 0 !important;
                    }

                    .recent-post-image {
                        padding-bottom: 56.25% !important; /* 16:9 ratio for better mobile display */
                    }

                    /* Breadcrumb mobile styling */
                    .breadcrumb {
                        font-size: 14px !important;
                        line-height: 20px !important;
                        margin-top: 15px !important;
                    }

                    .breadcrumb-item + .breadcrumb-item::before {
                        font-size: 14px !important;
                    }

                    /* Article header mobile styling */
                    article h1 {
                        font-size: 24px !important;
                        line-height: 30px !important;
                    }

                    .d-flex.align-items-center.mb-3 {
                        flex-wrap: wrap !important;
                        gap: 10px !important;
                    }

                    .d-flex.align-items-center.mb-3 span {
                        margin: 0 !important;
                        display: inline-flex !important;
                    }
                    .d-flex.align-items-center.mb-3 i {
                        margin-right: 5px !important;
                        vertical-align: middle !important;
                        font-size: 20px !important;
                    }


                    /* Blog content mobile styling */
                    .blog-content {
                        width: 100% !important;
                        font-size: 15px !important;
                        line-height: 1.6 !important;
                    }

                    .blog-content img {
                        width: 100% !important;
                        height: auto !important;
                        margin: 15px 0 !important;
                    }

                    /* Tags section mobile styling */
                    .mt-4.pt-3.border-top {
                        margin-top: 20px !important;
                        padding-top: 15px !important;
                    }

                    .badge {
                        font-size: 12px !important;
                        padding: 5px 8px !important;
                        margin-right: 5px !important;
                        margin-bottom: 5px !important;
                    }
                }

                /* Extra small devices (portrait phones, less than 576px) */
                @media (max-width: 575.98px) {
                    /* Even more compact styling for very small screens */
                    article h1 {
                        font-size: 20px !important;
                        line-height: 26px !important;
                    }

                    .sidebar-ad-card {
                        height: 200px !important;
                    }

                    .recent-post-image {
                        padding-bottom: 75% !important; /* 4:3 ratio for very small screens */
                    }

                    .recent-post-info .recent-post-title {
                        font-size: 14px !important;
                        line-height: 20px !important;
                    }

                    .recent-post-info div {
                        font-size: 12px !important;
                    }
                }

                /* Add smooth transitions for better UX */
                .sidebar-ad-card,
                .recent-post-item,
                .card {
                    transition: all 0.3s ease !important;
                }

                /* Hover effects for mobile (touch devices) */
                @media (hover: hover) {
                    .recent-post-item:hover {
                        transform: translateY(-2px) !important;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
                    }
                }
                </style>
                <!-- Recent Posts with Image -->
                <div style="margin-bottom: 15px;">
                    <div class="h6 mb-0" style="font-size: 18px; color: #732518; font-weight: 700; text-transform: uppercase;text-align:center;">
                        TIN TỨC LIÊN QUAN
                    </div>
                </div>

                <!-- Recent Posts with Image -->
                <div class="card" style="box-shadow: 0 2px 10px rgba(0,0,0,0.1); border: none;">
                    <div class="card-body" style="padding: 15px;">
                        <?php
                        $recent_posts = $pdo->query("
                            SELECT bp.id, bp.title, bp.slug, bp.featured_image, bp.published_at,a.full_name as author_name
                            FROM blog_posts bp
                            LEFT JOIN seo_accounts a ON bp.author_id = a.id
                            WHERE bp.status = 'published' AND bp.id != {$post['id']} AND (bp.published_at IS NULL OR bp.published_at <= NOW())
                            ORDER BY bp.published_at DESC
                            LIMIT 3
                        ")->fetchAll(PDO::FETCH_ASSOC);
                        ?>

                        <?php foreach ($recent_posts as $recent_post): ?>
                        <div class="recent-post-item" style="margin-bottom: 25px;">
                            <a href="blogs/<?php echo htmlspecialchars($recent_post['slug']); ?>" style="text-decoration: none; display: block;">
                                <!-- Image Container with 3:2 Aspect Ratio -->
                                <div class="recent-post-image" style="position: relative; width: 100%; padding-bottom: 66.67%; /* 3:2 ratio */ background: #f5f5f5; overflow: hidden; border-radius: 8px; margin-bottom: 12px;">
                                    <?php if (!empty($recent_post['featured_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($recent_post['featured_image']); ?>" 
                                            alt="<?php echo htmlspecialchars($recent_post['title']); ?>"<?php echo pv_img_dims($recent_post['featured_image'], 600, 400); ?>
                                            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;">
                                    <?php else: ?>
                                        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #732518 0%, #8b3a2a 100%); color: #fff; font-size: 14px;">
                                            3 : 2 px
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Post Info -->
                                <div class="recent-post-info">
                                    <p class="h6 recent-post-title" style="font-size: 16px; font-weight: 700; color: #732518; margin-bottom: 8px; line-height: 25px; text-transform: uppercase;">
                                        <?php 
                                        $title = $recent_post['title'];
                                        echo htmlspecialchars(mb_strlen($title) > 60 ? mb_substr($title, 0, 60) . '...' : $title); 
                                        ?>
                                    </p>
                                    <div style="font-size: 13px; color: #999;">
                                        <span style="margin-right: 10px;">
                                            
                                            <?php echo htmlspecialchars($recent_post['author_name']); ?>
                                        </span>
                                        <span>
                                            
                                            <?php echo date('d-m-Y', strtotime($recent_post['published_at'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.blog-content img {
    max-width: 100%;
    height: auto;
    margin: 20px 0;
    border-radius: 5px;
}

.blog-content h1, .blog-content h2, .blog-content h3,
.blog-content h4, .blog-content h5, .blog-content h6 {
    color: #00918d;
    margin-top: 30px;
    margin-bottom: 15px;
    font-weight: 600;
}

.blog-content p {
    margin-bottom: 15px;
}

.blog-content ul, .blog-content ol {
    margin-bottom: 15px;
    padding-left: 30px;
}

.blog-content blockquote {
    border-left: 4px solid #00918d;
    padding-left: 20px;
    margin: 20px 0;
    font-style: italic;
    color: #666;
}

.breadcrumb {
    background: transparent;
    padding: 0;
}

.breadcrumb-item + .breadcrumb-item::before {
    content: "/";
    color: #6c757d;
}

.btn-outline-primary:hover {
    background-color: #00918d;
    border-color: #00918d;
}

@media (max-width: 768px) {
    .col-md-6 {
        margin-bottom: 20px;
    }
}

/* Demo Tabs Styles - Enhanced for "wow" factor */
.demo-tabs-container {
    margin: 30px 0;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05); /* Soft premium shadow */
    border: 1px solid rgba(0,0,0,0.05);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.demo-tabs-container:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.demo-tabs-header {
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 10px 15px 0;
    display: flex;
    align-items: center;
}

.demo-nav-tabs {
    border-bottom: none;
    margin-bottom: 0;
    display: flex;
    list-style: none;
    padding: 0;
}

.demo-nav-item {
    margin-right: 5px;
}

.demo-nav-link {
    border: none;
    border-radius: 8px 8px 0 0;
    color: #6c757d;
    background: transparent;
    padding: 10px 20px;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s ease;
    cursor: pointer;
    display: flex;
    align-items: center;
}

.demo-nav-link:hover {
    color: #00918d; /* Brand color */
    background: rgba(0, 145, 141, 0.05);
}

.demo-nav-link.active {
    color: #00918d;
    background: #fff;
    border-bottom: 2px solid #00918d; /* Active indicator */
    box-shadow: 0 -2px 5px rgba(0,0,0,0.02);
}

.demo-nav-link i {
    margin-right: 8px;
}

.demo-tab-content {
    background: #fff;
    padding: 25px;
    min-height: 150px;
    border-radius: 0 0 12px 12px;
}

.demo-tab-pane {
    display: none;
    animation: fadeIn 0.4s ease;
}

.demo-tab-pane.active {
    display: block;
}

.code-container {
    position: relative;
    background: #1e1e1e; /* Dark theme for code */
    border-radius: 8px;
    overflow: hidden;
}

.code-container pre {
    margin: 0;
    padding: 15px;
    color: #d4d4d4;
    font-family: 'Fira Code', 'Consolas', monospace;
    font-size: 13px;
    line-height: 1.5;
    overflow-x: auto;
    border: none;
    border-radius: 8px;
    background: transparent;
}

/* Scrollbar for code block */
.code-container pre::-webkit-scrollbar {
    height: 8px;
    background-color: #1e1e1e;
}

.code-container pre::-webkit-scrollbar-thumb {
    background-color: #444;
    border-radius: 4px;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Copy Button */
.copy-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255,255,255,0.1);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 4px;
    padding: 5px 10px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
    opacity: 0;
}

.code-container:hover .copy-btn {
    opacity: 1;
}

.copy-btn:hover {
    background: rgba(255,255,255,0.2);
    transform: scale(1.05);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Find all elements with class 'demo-tabs'
    const demoBlocks = document.querySelectorAll('.demo-tabs');

    demoBlocks.forEach((block, index) => {
        const uniqueId = 'demo-block-' + index;
        const contentHtml = block.innerHTML;

        // Escape HTML for code view
        const escapedHtml = contentHtml
            .replace(/&/g, "&")
            .replace(/</g, "<")
            .replace(/>/g, ">");


        // Construct the Tab UI
        const tabStructure = `
            <div class="demo-tabs-container">
                <div class="demo-tabs-header">
                    <ul class="demo-nav-tabs" role="tablist">
                        <li class="demo-nav-item">
                            <button class="demo-nav-link active" id="${uniqueId}-preview-tab" data-target="${uniqueId}-preview" role="tab" aria-controls="${uniqueId}-preview" aria-selected="true">
                                <i class="fa fa-desktop"></i> Trực quan
                            </button>
                        </li>
                        <li class="demo-nav-item">
                            <button class="demo-nav-link" id="${uniqueId}-code-tab" data-target="${uniqueId}-code" role="tab" aria-controls="${uniqueId}-code" aria-selected="false">
                                <i class="fa fa-code"></i> Code HTML
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="demo-tab-content">
                    <div class="demo-tab-pane active" id="${uniqueId}-preview" role="tabpanel" aria-labelledby="${uniqueId}-preview-tab">
                        <div class="preview-area">
                            ${contentHtml}
                        </div>
                    </div>
                    <div class="demo-tab-pane" id="${uniqueId}-code" role="tabpanel" aria-labelledby="${uniqueId}-code-tab">
                        <div class="code-container">
                            <button class="copy-btn" onclick="copyCode(this)">Copy</button>
                            <pre><code>${escapedHtml}</code></pre>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Replace original element with the new structure
        const wrapper = document.createElement('div');
        wrapper.innerHTML = tabStructure;
        block.parentNode.replaceChild(wrapper.firstElementChild, block);
    });

    // Add event listeners for tab switching
    document.querySelectorAll('.demo-nav-link').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const container = this.closest('.demo-tabs-container');

            // Deactivate all tabs in this container
            container.querySelectorAll('.demo-nav-link').forEach(btn => btn.classList.remove('active'));
            container.querySelectorAll('.demo-tab-pane').forEach(pane => pane.classList.remove('active'));

            // Activate clicked tab
            this.classList.add('active');
            container.querySelector('#' + targetId).classList.add('active');
        });
    });
        // Calculate reading time based on blog content
    function calculateReadingTime() {
        const blogContent = document.querySelector('.blog-content');
        if (blogContent) {
            // Get text content and strip HTML tags
            const textContent = blogContent.textContent || blogContent.innerText;

            // Remove extra whitespace and count words
            const words = textContent.trim().split(/\s+/).length;

            // Average reading speed: 200 words per minute
            const readingTime = Math.ceil(words / 200);

            // Minimum 1 minute
            const displayTime = Math.max(1, readingTime);

            // Update the reading time element
            const readingTimeElement = document.getElementById('reading-time');
            if (readingTimeElement) {
                readingTimeElement.textContent = displayTime;
            }
        }
    }

    // Calculate reading time when page loads
    calculateReadingTime();
});

// Helper to copy code
function copyCode(btn) {
    const codeBlock = btn.nextElementSibling.querySelector('code');
    const textArea = document.createElement('textarea');
    textArea.value = codeBlock.textContent;
    document.body.appendChild(textArea);
    textArea.select();
    document.execCommand('copy');
    document.body.removeChild(textArea);
    
    const originalText = btn.innerText;
    btn.innerText = 'Copied!';
    setTimeout(() => {
        btn.innerText = originalText;
    }, 2000);
}
</script>
</main>
