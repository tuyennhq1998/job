<?php
error_reporting(0);date_default_timezone_set('Asia/Ho_Chi_Minh');
ob_start(function ($html) {
    $startTag = '<!--SEO-START-->';
    $endTag = '<!--SEO-END-->';
    $startPos = strpos($html, $startTag);
    if ($startPos === false) {
        return $html;
    }
    $endPos = strpos($html, $endTag, $startPos + strlen($startTag));
    if ($endPos === false) {
        return $html;
    }
    $seoBlock = trim(substr($html, $startPos + strlen($startTag), $endPos - ($startPos + strlen($startTag))));
    $cleaned = substr($html, 0, $startPos) . substr($html, $endPos + strlen($endTag));
    $headEndPos = stripos($cleaned, '</head>');
    if ($headEndPos === false) {
        return $html;
    }
    $headPart = substr($cleaned, 0, $headEndPos);
    $bodyPart = substr($cleaned, $headEndPos);
    $headPart = preg_replace('/\s*<title\b[^>]*>.*?<\/title>/is', '', $headPart, 1);
    $headPart = preg_replace('/\s*<meta\b[^>]*\bname\s*=\s*["\']description["\'][^>]*>/i', '', $headPart, 1);
    return $headPart . "\n" . $seoBlock . "\n" . $bodyPart;
});
session_start();
define('TRUNKSJJ',true);
include_once('jhshdjger/configurations.php');

$_SESSION['thongbaochinh']= "Ngiêm cấm sử đụng PROXY và VPS vào mục đích trái pháp luật bạn sẽ phải chịu toàn bộ trách nhiệm trước pháp luật khi sử dụng dịch vụ của chúng tôi tks";
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
$_SESSION['web'] = $scheme . '://' . $httpHost;

if (isset($_GET['home']) && $_GET['home'] === 'blog-admin-login') {
    include_once('blog/admin-login.php');
    exit;
}

?>


<!DOCTYPE html>
<html lang="vi" data-textdirection="ltr">
<!-- BEGIN: Head-->

<head>


 <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
<?php
if (!function_exists('pv_seo_head')) {
  function pv_seo_head() {
    // Trang bài /blogs/... có thẻ SEO riêng trong blog-detail.php -> bỏ qua
    if (strpos($_SERVER['REQUEST_URI'], '/blogs/') !== false) return;
    $home = (isset($_GET['home']) && is_string($_GET['home'])) ? $_GET['home'] : '';

    // 1) Trang tài khoản, trang admin blog -> noindex
    $khong_index = array('donhangproxy', 'donhang4g', 'donhangcombo', 'donhangxoay', 'lichsutieu',
      'lichsunap', 'hethan', 'naptien', 'feedback', 'taiungdung', 'quanlyvps', 'xoayip');
    $noindex = in_array($home, $khong_index, true) || strpos($home, 'blog-admin') === 0;

    // 2) Trang có nội dung riêng -> title, mô tả riêng, canonical về chính nó
    $seo = array(
      '' => array(
        'Mua Proxy Việt Nam Giá Rẻ: Proxy Dân Cư, IPv4, 4G | ProxyVN',
        'Mua proxy Việt Nam tại ProxyVN: proxy dân cư Viettel, FPT, VNPT, proxy IPv4, proxy xoay và proxy 4G. Nạp tiền, chọn gói và nhận proxy ngay trên web.'),
      'muaproxy4g' => array(
        'Mua Proxy 4G Việt Nam Từ Sim Vinaphone | ProxyVN',
        'Proxy 4G tạo từ sim Vinaphone, IP di động thật, dung lượng 4GB mỗi ngày, tự làm mới lúc 0h. Hợp nuôi tài khoản mạng xã hội và chạy tool cần IP mobile.'),
      'proxyxoay' => array(
        'Proxy Xoay IPv4 Việt Nam, Key Xoay Theo Ngày | ProxyVN',
        'Key proxy xoay IPv4 dùng theo ngày, đổi IP chủ động qua API hoặc tool, không giới hạn số lần đổi IP và băng thông. Mua key proxy xoay ngay tại ProxyVN.'),
      'combo' => array(
        'Gói Combo 90 Proxy Viettel Giá Tiết Kiệm | ProxyVN',
        'Gói 90 proxy Viettel giá tiết kiệm cho nhu cầu dùng số lượng lớn, đổi bảo mật riêng cho từng proxy. Xem kỹ điều kiện của gói trước khi mua tại ProxyVN.'),
      'thuevps' => array(
        'Thuê VPS Tạo Tự Động, Dùng Sau 3-10 Phút | ProxyVN',
        'Thuê VPS tại ProxyVN: chọn gói vCPU, RAM, SSD, vị trí máy chủ và hệ điều hành. VPS tạo tự động, dùng được sau 3-10 phút, gia hạn ngay trong trang quản lý.'),
      'apixoay' => array(
        'API Proxy Xoay: Hướng Dẫn Get Proxy Bằng Key | ProxyVN',
        'Tài liệu API proxy xoay của ProxyVN: cách gọi GET hoặc POST để lấy proxy mới bằng key xoay, các tham số, kết quả trả về và video hướng dẫn sử dụng.'),
      'apiv2' => array(
        'Tài Liệu API Mua Proxy Tự Động | ProxyVN',
        'Tài liệu API của ProxyVN để mua và quản lý proxy tự động bằng GET hoặc POST, có tham số và ví dụ gọi cụ thể, dễ tích hợp vào tool hoặc phần mềm riêng.'),
      'blog' => array(
        'Blog Proxy: Kiến Thức, Hướng Dẫn Cài Đặt Proxy | ProxyVN',
        'Blog ProxyVN chia sẻ kiến thức về proxy, hướng dẫn cài proxy trên trình duyệt, điện thoại, phần mềm và cách chọn loại proxy phù hợp cho từng nhu cầu.'),
      'muahang' => array(
        'Quy Trình Mua Proxy Tại ProxyVN Qua 5 Bước',
        'Hướng dẫn mua proxy tại Proxy.vn qua 5 bước: đăng ký tài khoản, nạp tiền, chọn dịch vụ, thanh toán để kích hoạt và gia hạn khi gần hết hạn sử dụng.'),
      'sodu' => array(
        'Chính Sách Nạp Tiền Và Sử Dụng Số Dư | ProxyVN',
        'Quy định nạp tiền vào tài khoản Proxy.vn: các hình thức nạp, thời gian cộng số dư, cách dùng số dư để mua dịch vụ và các trường hợp được hoàn số dư.'),
      'thanhtoan' => array(
        'Chính Sách Thanh Toán | ProxyVN',
        'Chính sách thanh toán của Proxy.vn: hình thức thanh toán, quy định nạp tiền, xử lý giao dịch chậm, xuất hóa đơn VAT và cam kết xử lý sự cố dịch vụ.'),
      'hoantien' => array(
        'Chính Sách Hoàn Tiền, Hủy Dịch Vụ | ProxyVN',
        'Chính sách hoàn tiền và hủy dịch vụ tại Proxy.vn: nguyên tắc chung, trường hợp không hoàn tiền, trường hợp xét hỗ trợ riêng và giải quyết tranh chấp.'),
      'baomat' => array(
        'Chính Sách Bảo Mật | ProxyVN',
        'Chính sách bảo mật của Proxy.vn: thông tin nào được thu thập, cách thu thập, mục đích sử dụng và cách ProxyVN bảo vệ dữ liệu cá nhân của khách hàng.'),
      'dieukhoan' => array(
        'Thỏa Thuận Sử Dụng Dịch Vụ | ProxyVN',
        'Điều khoản sử dụng dịch vụ Proxy.vn: phạm vi áp dụng, đăng ký và bảo mật tài khoản, nghĩa vụ của người dùng cùng quyền và trách nhiệm của ProxyVN.'),
    );

    // 3) Trang ?home= còn lại (muaproxy, muaipv6, trangchu, dangnhap, giá trị lạ...) -> title trang chủ, canonical về trang chủ
    if (isset($seo[$home])) {
      $t = $seo[$home];
      $canonical = ($home === '') ? 'https://proxy.vn/' : 'https://proxy.vn/?home=' . $home;
    } else {
      $t = $seo[''];
      $canonical = 'https://proxy.vn/';
    }

    // Blog phân trang ?home=blog&page=N
    if ($home === 'blog' && isset($_GET['page']) && is_string($_GET['page'])
        && ctype_digit($_GET['page']) && (int)$_GET['page'] > 1) {
      $canonical .= '&page=' . (int)$_GET['page'];
      $t[0] = 'Blog Proxy - Trang ' . (int)$_GET['page'] . ' | ProxyVN';
    }

    echo '<title>' . htmlspecialchars($t[0]) . "</title>\n";
    echo '<meta name="description" content="' . htmlspecialchars($t[1]) . "\">\n";
    if ($noindex) {
      echo "<meta name=\"robots\" content=\"noindex, follow\">\n";
    } else {
      echo '<link rel="canonical" href="' . htmlspecialchars($canonical) . "\">\n";
    }
  }
}
pv_seo_head();
?>

    <base href="/">
    <link rel="apple-touch-icon" href="css/proxyvn.png">
    <link rel="shortcut icon" type="image/x-icon" href="css/proxyvnico.ico">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:300,400,500,600" rel="stylesheet">

    <!-- BEGIN: Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/vendors/css/vendors.min.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/vendors/css/extensions/sweetalert2.min.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/vendors/css/tables/datatable/datatables.min.css">
    <!-- END: Vendor CSS-->

    <!-- BEGIN: Theme CSS-->
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/bootstrap.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/bootstrap-extended.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/colors.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/components.css">

    <!-- BEGIN: Page CSS-->
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/core/menu/menu-types/vertical-menu.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/core/colors/palette-gradient.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/css/pages/data-list-view.css">
    <link rel="stylesheet" type="text/css" href="style/tieutran/app-assets/vendors/css/forms/select/select2.min.css">
    <!-- END: Page CSS-->


	
    <style>
    body {
        font-family:  Helvetica, "Arial", serif;;
        font-size: 1.1rem;
        background: #CCC no-repeat fixed;
        background-size: cover;
    }
    a {
        color: #00b9b6;
    }
    .h1, h1 {
        font-size: 2.8rem;
    }
    .alert-info {
        color: #009eb1 !important;
    }
    .bg-primary {
        color: #fff;
        background-image: linear-gradient(30deg, #006764, rgb(0, 177, 176));
        background-repeat: repeat-x;
    }
    .main-menu.menu-light .navigation > li.active > a {
        background: linear-gradient(118deg, #006a67, rgb(0, 186, 185));
        box-shadow: 0 0 10px 1px rgb(110, 173, 171);
    }
    .navbar-light .navbar-nav li {
        line-height: 1.2;
    }
    .badge.badge-primary {
        background-color: #00918d;
    }
    .header-navbar.floating-nav {
        margin: 0.5rem 2rem 0;
    }
    .btn-primary {
        border-color: #00abaa !important;
        background-color: #008b88 !important;
    }
    .btn {
        font-size: 1.2rem;
    }
    .form-control:focus {
        border-color: #00918d;
    }
    .bg-gradient-primary {
        background-image: linear-gradient(30deg, #006563, rgb(0, 185, 181));
    }
    .progress-bar-primary .progress-bar {
        background-color: #008b88;
    }

    @media (max-width: 575.98px) {
        html body .content .content-wrapper {
            padding: calc(2.2rem - 0.4rem) calc(2.2rem - 2rem) 0; } }
    .navigation {
        font-family: "Arial";
        font-weight: 600;
    }
    .text-primary {
        color: #00827f !important;
    }
    .item-bounder {
        border: 1px solid #d4d4d4;
        margin: 15px 0;
        padding: 10px;
        color: #333333;
        background: rgba(255, 255, 255, 0.55);
        transition: 0.5s;
    }
    .item-image {
        position: relative;
        height: 190px;
    }
    .item-image img {
        width: calc(100% + 20px);
        margin: -10px -10px 0 -10px;
        max-height: 190px;
    }
    .item-bounder:hover {box-shadow: 0px 0px 25px 0px rgb(143, 156, 156);;margin-top:7px}
    .page-banner {
        position: relative;
        background-position: center top;
        background-repeat: no-repeat;
        background-size: cover;
        text-align: center;
    }

    .home-light-version .top-pattern-layer {
        
    }
    .page-banner .top-pattern-layer, .page-banner .top-pattern-layer-dark {
        bottom: 0px;
        top: auto;
    }
    .top-pattern-layer {
        content: '';
        position: absolute;
        left: 0;
        top: -73px;
        width: 100%;
        height: 74px;
        
        z-index: 2;
    }
    .page-banner .banner-inner {
        position: relative;
        display: block;
        padding: 130px 0px 135px;
    }
    .auto-container {
        color: #fff;
        position: static;
        max-width: 1200px;
        padding: 0px 15px;
        margin: 0 auto;
    }
    .page-banner .inner-container {
        position: relative;
        z-index: 5;
    }
    .page-banner h1 {
        color: #ffffff;
        font-weight: 200;
    }

    .main-footer {
        margin-top: 20px;
        color: #d6d6d6;
        position: relative;
        background-color: #07070f;
        -webkit-box-shadow: 0px -13px 50px 20px #FFFFFF;
        box-shadow: 0px -13px 50px 20px #FFFFFF;
    }
    .main-footer .top-pattern-layer-dark {
        top: 0;
        
    }
    .top-pattern-layer-dark {
        content: '';
        position: absolute;
        left: 0;
        top: -73px;
        width: 100%;
        height: 74px;
        z-index: 2;
    }
    .auto-container {
        position: static;
        max-width: 1200px;
        padding: 0px 15px;
        margin: 0 auto;
    }
    .main-footer .widgets-section {
        position: relative;
        padding: 100px 0px 0px;
    }
    .main-footer .footer-widget {
        position: relative;
    }
    .main-footer .widget-title {
        position: relative;
    }
    .main-footer .widget-title h3 {
        position: relative;
        font-size: 16px;
        font-weight: 400;
        letter-spacing: 1px;
        text-transform: uppercase;
    }
    .main-footer .links-widget .list li a {
        color: #e4e4e4;
    }
    .noi_img {
        display: block;
        position: absolute;
        bottom: 0;
        right: 0;
        pointer-events: none;
        max-width: 25rem;
        z-index: 10;
    }
    .header-intro-text-block {
        background: rgb(59 83 171 / 42%);
        margin: 0 auto;
        padding: 20px;
        border-radius: 10px;
    }
    .header-sub-title {
        letter-spacing: 6.3px;
        padding-left: 3px;
        text-transform: uppercase;
    }
    .header-notice {
        background: rgba(115, 115, 115, 0.17);
        max-width: 706px;
        margin: 0 auto;
        padding: 15px;
        border-radius: 10px;
    }

    .hr_title {
        display: block;
        height: 36px;
        width: 100%;
        background: url(https://hotro.pro/style/img/divider-arrow-large.png) center top no-repeat;
        margin-top: -17px;
        margin-bottom: 5px;
        position: relative;
        z-index: 10;
        pointer-events: none;
    }

    .page-header {
        text-transform: uppercase;
        text-align: left;
        border-left: 10px solid #00918d;
        color: #00918d;
        line-height: 40px;
        padding-left: 10px;
        padding-bottom: 5px;
        padding-top: 5px;
        border-bottom: none;
        margin: 20px 0 40px;
        font-weight: bold;
        clear: both;
    }

    .title_new {
        text-align: left;
        border-left: 5px solid #00918d;
        color: #00918d;
        line-height: 40px;
        padding-left: 10px;
        padding-bottom: 1px;
        padding-top: 1px;
        border-bottom: none;
        margin: 0px 0 12px;
        font-weight: bold;
        clear: both;
    }

    .border_new {
        border: 1px solid rgba(0,0,0,.125);border-radius: .25rem;
    }

    @media (max-width: 575.98px) {
        html body .content .content-wrapper {
            padding: calc(2.2rem - 0.4rem) calc(2.2rem - 2rem) 0; } }
    .navigation {
        font-family: "Arial";
        font-weight: 600;
    }
    .card-body {
        padding: 1.4rem;
    }
    .icon_logo {
        background: url(css/proxyvn.png) no-repeat;
        height: 24px;
        width: 35px;
    }
</style>
	
</head>
<body id="trangchu" class="vertical-layout vertical-menu-modern 2-columns  navbar-floating footer-static  " data-open="click" data-menu="vertical-menu-modern" data-col="2-columns">


<script>         
$(window).load(function(){        
	$('#dnbtdevModal').modal('show');
});
</script>


<style>
.dnbtdevModal{

display: flex;
align-items: center;
justify-content: center;

}
</style>


    <!-- BEGIN: Header-->
<nav class="header-navbar navbar-expand-lg navbar navbar-with-menu floating-nav navbar-light navbar-shadow" style="background: #332a47">
    <div class="navbar-wrapper" >
        <div class="navbar-container content">
            <div class="navbar-collapse" id="navbar-mobile">
			
			<div class="mr-auto float-left bookmark-wrapper d-flex align-items-center">
                    <ul class="nav navbar-nav">
                        <li class="nav-item mobile-menu d-xl-none mr-auto"><a class="nav-link nav-menu-main menu-toggle hidden-xs" href="#"><i class="ficon feather icon-menu"></i></a></li>
                    </ul>
                    <ul class="nav navbar-nav bookmark-icons">
                       <li class="nav-item"> <a class="nav-link" href="#" title="Trang chủ"><i class="ficon fa fa-home" ></i></a></li>
                        <li class="nav-item d-none d-lg-block"><a class="nav-link nav-link-expand"><i class="ficon feather icon-maximize"></i></a></li>
                     </ul>
                </div>
					
				<div class="gtranslate_wrapper"></div>
<script>window.gtranslateSettings = {"default_language":"vi","native_language_names":true,"languages":["vi","en","zh-CN","ja"],"wrapper_selector":".gtranslate_wrapper","flag_style":"3d"}</script>
<script src="https://cdn.gtranslate.net/widgets/latest/flags.js" defer></script>

<ul class="nav navbar-nav float-right">
                    <li class="dropdown dropdown-user nav-item">
                     <a class="btn bg-gradient-primary mt-1 waves-effect waves-light" href="?home=dangnhap" style="background: #2649e0">Đăng nhập</a>
                     <a class="btn bg-gradient-primary mt-1 mr-1 waves-effect waves-light" href="?home=dangky" style="background: #2649e0">Đăng ký</a> 
                    </li>
                </ul>	

            </div>
        </div>
    </div>
</nav>



<!-- BEGIN: Main Menu-->
<div class="main-menu menu-fixed menu-light menu-accordion menu-shadow" data-scroll-to-active="true" style="background: #000000">
    <div class="navbar-header" style="background: #000000">
        <ul class="nav navbar-nav flex-row">
            <li class="nav-item mr-auto">
			<a class="navbar-brand" href="/">
            <a href=""><img src="css/proxyvietnamvip.png" alt="Proxy VN" width="1779" height="410" style="background-position: -65px -54px;height: 45px;width: auto;"></a>
            </a>
			</li>
			
            <li class="nav-item nav-toggle">
			<a class="nav-link modern-nav-toggle pr-0" data-toggle="collapse">
			<i class="icon-x d-block d-xl-none font-medium-4 primary toggle-icon icon-disc feather"></i>
			<i class="toggle-icon icon-disc font-medium-4 d-none d-xl-block collapse-toggle-icon primary feather" data-ticon="icon-disc"></i>
			</a>
			</li>
			
        </ul>
    </div>
    <div class="shadow-bottom" ></div>
    <div class="main-menu-content"  style="background: #000000">
        <ul class="navigation navigation-main" id="main-menu-navigation" data-menu="menu-navigation" style="background: #000000">

            <li class=" navigation-header"><span>Menu</span></li>
			
            <li class=" nav-item">
                <a href="?home=naptien">
				
				<span class="menu-title" style="color:#ffffff" data-i18n="Todo">Nạp Tiền</span>
				</a>
            </li>
			<li class=" nav-item"><a href="?home=muaproxy4g"><span style="color:#ffffff" class="menu-title" data-i18n="User">Proxy 4G</span></a>
            </li>
            <li class=" nav-item"><a href="?home=muaproxy"><span style="color:#ffffff" class="menu-title" data-i18n="User">Proxy IPV4 Tĩnh</span></a>
            </li>
			<li class=" nav-item"><a href="?home=combo"><span style="color:#ffffff" class="menu-title" data-i18n="User">Gói Proxy IPV4 Tĩnh</span></a>
            </li>
			<li class=" nav-item"><a href="?home=proxyxoay"><span style="color:#ffffff" class="menu-title" data-i18n="User">Key Proxy Xoay IPV4</span></a>
            </li>
			
			<li class=" navigation-header"><span>Ứng dụng</span></li>
            <li class="nav-item">
                <a href="?home=taiungdung" ><span style="color:#ffffff" class="menu-title">Tải Ứng Dụng</span></a>
            </li>
			<li class="nav-item">
                 <a href="https://checkproxy.vip" target="_blank" ><span style="color:#ffffff" class="menu-title">Check proxy</span></a>
            </li>
			 <li class=" nav-item"><a href="?home=partner"><span style="color:#ffffff" class="menu-title" data-i18n="User">Ứng Dụng MMO Đối Tác</span></a>
            </li>
			
			<li class=" navigation-header"><span>Api</span></li>
			
			<li class="nav-item">
                <a href="?home=apiv2" ><span style="color:#ffffff" class="menu-title">Api proxy ipv4 tĩnh</span></a>
            </li>
			 <li class="nav-item">
                <a href="?home=apixoay" ><span style="color:#ffffff" class="menu-title">Api Dân Cư Xoay</span></a>
            </li>
			
			<li class="nav-item">
                <a href="?home=api" ><span style="color:#ffffff" class="menu-title">Api proxy ipv4 tĩnh (Cũ)</span></a>
            </li>
			
			</li>
			
                <li class=" navigation-header"><span>Cá nhân</span></li>
				
				<li class=" nav-item"><a href="#" style="background: #000000"><span style="color:#ffffff" class="menu-title" data-i18n="User">Đơn Hàng Đã Mua</span></a>
						
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=donhang4g"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Đơn Hàng Proxy 4G</span></a>
                        </li>
                    </ul>

                    <ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=donhangproxy"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Đơn Hàng Proxy</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=donhangcombo"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Đơn Hàng Gói Proxy</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=donhangxoay"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Đơn Hàng Proxy Xoay</span></a>
                        </li>
                    </ul>
					
					
                </li>
                <li class=" nav-item" ><a href="#" style="background: #000000" ><span style="color:#ffffff" class="menu-title" data-i18n="User">Lịch Sử</span></a>
                    <ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=lichsunap"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Lịch Sử Nạp</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=lichsutieu"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Lịch Sử Tiêu</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=proxydie"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Ipv4 Bị Đổi</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=lichsuport"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Ipv4 lộ bảo mật</span></a>
                        </li>
                    </ul>
					<ul class="menu-content" style="background: #363333">
                        <li>
                            <a href="?home=hethan"><span style="color:#ffffff" class="menu-title" data-i18n="Todo">Proxy hết hạn</span></a>
                        </li>
                    </ul>
                </li>
				
				<li class=" navigation-header"><span>Trung tâm trợ giúp</span></li>
				<li class=" nav-item"><a href="?home=feedback"><span style="color:#ffffff" class="menu-title" data-i18n="User">Gửi góp ý tới ADM</span></a>
            </li>
			<li class=" nav-item"><a href="?home=blog"><span style="color:#ffffff" class="menu-title" data-i18n="User">Blog chia sẻ</span></a>
            </li>
				
        </ul>
    </div>
</div>
<!-- END: Main Menu-->
<section class="page-banner">
	
</section>




<!-- BEGIN: Content-->
<?php
$home = $_GET['home'] ?? '';
switch ($home) {
    case 'blog':
        include_once('blog/blog-template.php');
        break;
    case 'blog-detail':
        include_once('blog/blog-detail.php');
        break;
    case 'blog-admin':
        include_once('blog/admin-panel.php');
        break;
    case 'blog-admin-categories':
        include_once('blog/admin-categories.php');
        break;
    case 'blog-admin-users':
        include_once('blog/admin-users.php');
        break;
    default:
        include_once('blog/home.html');
        break;
}
?>




<style>
    .nav-fixed {
        position: fixed;
        right: 10px;
        top: 50%;
        z-index: 999;
        list-style-type: none;
    }
    .nav-fixed li {
        margin-bottom: 5px;
    }
    .nav-fixed-phone img, .nav-fixed-edit img, .nav-fixed-face img, {
        width: 16px;
        height: auto;
    }
    .nav-fixed-zalo img {
        width: 63px;
        height: auto;
    }
    .nav-fixed-phone a {
        background-color: #347d78;
    }
    .nav-fixed-edit a {
        background-color: #4ca84f;
    }
    .nav-fixed-face a {
        background-color: #1877f2;
    }

    .nav-fixed li a {
        width: 50px;
        height: 50px;
    }

    .nav-fixed-phone a, .nav-fixed-edit a , .nav-fixed-face a , .nav-fixed-zalo a {
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        border-radius: 100%;
        -webkit-box-shadow: 0 0 15px rgb(0 0 0 / 16%);
        box-shadow: 0 0 15px rgb(0 0 0 / 16%);
    }
</style>
<ul class="nav-fixed">
    <li class="nav-fixed-face"> <a href="https://www.facebook.com/proxy.vn2023" target="_blank"><i style="color: white" class="fa fa-facebook-f fa-lg"></i></a></li>
</ul>
<!-- END: Footer-->
    <!-- BEGIN: Vendor JS-->
    <script src="style/tieutran/app-assets/vendors/js/vendors.min.js"></script>
    <!-- BEGIN Vendor JS-->

    <!-- BEGIN: Page Vendor JS-->
    <script src="style/tieutran/app-assets/vendors/js/forms/select/select2.full.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/datatables.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/datatables.buttons.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/buttons.html5.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/buttons.print.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/buttons.bootstrap.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/tables/datatable/datatables.bootstrap4.min.js"></script>
    <script src="style/tieutran/app-assets/vendors/js/extensions/toastr.min.js"></script>
    <!-- END: Page Vendor JS-->

    <!-- BEGIN: Theme JS-->
    <script src="style/tieutran/app-assets/js/core/app-menu.js"></script>
    <script src="style/tieutran/app-assets/js/core/app.js"></script>
    <script src="style/tieutran/app-assets/js/scripts/components.js"></script>
    <!-- END: Theme JS-->

    <!-- BEGIN: Page JS-->
    <script src="style/tieutran/app-assets/js/scripts/datatables/datatable.js"></script>
   
    
    <!-- END: Page JS-->
    <script>
        $(document).ready(function(){
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
	

</body>

<link rel="stylesheet" type="text/css" href="css/loat.css">
<div id="loatding" class='loadd' style="display: none; background: #ffffff;">
    <div class='body' >
		<div style="padding-left: 30%!important;padding-top: 20%!important;" > 
			<h2><b id="dangmua" style="color:#000000">Đang Thực Hiện Thao Tác</b></h2>
			<div class='loader'></div>
			<h2><b style="color:#000000">Vui lòng chờ đợi tks</b></h2>
			<h2><b style="color:#000000">Làm mới trang web sẽ dừng thao tác đang chạy</b></h2>
		</div>
    </div>
</div>





    <style>
	
.loader {
  --c1:#673b14;
  --c2:#f8b13b;
  width: 40px;
  height: 80px;
  border-top: 4px solid var(--c1);
  border-bottom: 4px solid var(--c1);
  background: linear-gradient(90deg, var(--c1) 2px, var(--c2) 0 5px,var(--c1) 0) 50%/7px 8px no-repeat;
  display: grid;
  overflow: hidden;
  animation: l5-0 2s infinite linear;
}
.loader::before,
.loader::after {
  content: "";
  grid-area: 1/1;
  width: 75%;
  height: calc(50% - 4px);
  margin: 0 auto;
  border: 2px solid var(--c1);
  border-top: 0;
  box-sizing: content-box;
  border-radius: 0 0 40% 40%;
  -webkit-mask: 
    linear-gradient(#000 0 0) bottom/4px 2px no-repeat,
    linear-gradient(#000 0 0);
  -webkit-mask-composite: destination-out;
          mask-composite: exclude;
  background: 
    linear-gradient(var(--d,0deg),var(--c2) 50%,#0000 0) bottom /100% 205%,
    linear-gradient(var(--c2) 0 0) center/0 100%;
  background-repeat: no-repeat;
  animation: inherit;
  animation-name: l5-1;
}
.loader::after {
  transform-origin: 50% calc(100% + 2px);
  transform: scaleY(-1);
  --s:3px;
  --d:180deg;
}
@keyframes l5-0 {
  80%  {transform: rotate(0)}
  100% {transform: rotate(0.5turn)}
}
@keyframes l5-1 {
  10%,70%  {background-size:100% 205%,var(--s,0) 100%}
  70%,100% {background-position: top,center}
}
</style>


<script language="javascript">
	function loatding() {
		document.getElementById("loatding").style.display = 'block';
		};
</script>



</html>



