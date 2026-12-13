# Tổng Hợp Checklist Tối Ưu SEO — ProxyVN (Việc 1 → Việc 18)

Tài liệu này tổng hợp toàn bộ 18 đầu việc SEO, chia rõ 3 nhóm:
1. **Đã sửa xong trong code & kiểm tra trên Docker**
2. **Thiếu source / thiếu file dữ liệu ở máy local** *(cần áp dụng thêm khi đụng server production)*
3. **Cấu hình trực tiếp trên Cloudflare** *(hướng dẫn từng bước thao tác + cách kiểm tra)*

---

## Bảng Tóm Tắt Nhanh

| Việc | Nội dung | Trạng thái | Ghi chú |
|---|---|---|---|
| **Việc 1** | Đưa `<title>`, `description`, `canonical`, `og:`, `twitter:` của bài blog lên `<head>` | ✅ Đã sửa xong | `blog/blog-detail.php`, `index.php` |
| **Việc 2** | Title, mô tả, `canonical`, `noindex` cho trang chủ & `?home=...` | ✅ Đã sửa xong | `index.php` (`pv_seo_head()`) |
| **Việc 3** | Trả HTTP `404` thật khi bài viết không tồn tại | ✅ Đã sửa xong | `blog/blog-detail.php` |
| **Việc 4** | `301` cho 13 link bài cũ + `/blogs` → `/?home=blog` | ✅ Đã sửa xong | `.htaccess` |
| **Việc 5** | Thêm `<h1>` cho trang chủ | ⚠️ Sửa local / kiểm tra prod | Đã thêm ở `blog/home.html`; đối chiếu file trang chủ thật trên prod |
| **Việc 6** | 6 trang chính sách: bỏ vỏ HTML con (`<!DOCTYPE>`, `<head>`, `<title>`) | ⛔ Thiếu file source | Local không có 6 file `muahang`, `sodu`, `thanhtoan`, `hoantien`, `baomat`, `dieukhoan` |
| **Việc 7** | Ngày đăng bài định dạng VN (`dd/mm/yyyy`) + thẻ `<time>` | ✅ Đã sửa xong | `blog/blog-detail.php` |
| **Việc 8** | Bọc trang bài viết trong thẻ `<main>...</main>` | ✅ Đã sửa xong | `blog/blog-detail.php` |
| **Việc 9** | Cắt mô tả SEO bằng `mb_substr(..., 0, 160, 'UTF-8')` | ✅ Đã sửa xong | `blog/blog-detail.php` |
| **Việc 10** | Đổi `<h5>`, `<h6>` ngoài nội dung bài thành thẻ thường | ⚠️ Sửa xong `<h6>` / thiếu `<h5>` prod | Đã sửa toàn bộ `<h6>` ở `blog/blog-detail.php`; `<h5>` Đăng nhập/Đăng ký nằm ở bản `index.php` trên prod |
| **Việc 11** | Khai `width`, `height` cho ảnh (giảm CLS) | ⚠️ Sửa code / thiếu thư mục ảnh local | Logo `1779x410` đã fix cứng; ảnh quảng cáo & 3 bài mới tự đọc bằng `getimagesize()` khi có file trong `blog/uploads/` |
| **Việc 12** | Menu trang chủ đổi `<div onclick="goMenu(...)">` thành `<a href>` | ⛔ Thiếu source prod | `index.php` local đã dùng `<a href>`, không có `goMenu(...)` — cần sửa bản `index.php`/menu trên prod |
| **Việc 13** | Sitemap: `<lastmod>` lấy ngày lớn hơn giữa `published_at` & `updated_at` | ⚠️ Đã tạo `sitemap.php` mới | Local không có file sinh sitemap cũ → đã viết sẵn `sitemap.php` + rewrite `sitemap.xml` |
| **Việc 14** | Sitemap: thêm 6 trang sản phẩm & 6 trang chính sách | ⚠️ Đã tích hợp trong `sitemap.php` | Dùng trực tiếp `sitemap.php` hoặc ghép vào script sinh sitemap của prod |
| **Việc 15** | Tạo `robots.txt` có dòng `Sitemap` + Purge cache Cloudflare | ⚠️ Code xong / còn bước Cloudflare | Đã tạo `robots.txt` ở gốc web; cần Purge cache trên Cloudflare |
| **Việc 16** | Chuyển `http://` sang `https://` | ☁️ Cloudflare | Bật Always Use HTTPS (lưu ý API POST) |
| **Việc 17** | Tắt Email Address Obfuscation | ☁️ Cloudflare | Tắt ở Scrape Shield |
| **Việc 18** | Gắn `X-Robots-Tag: noindex` cho `/apiv2/` và `/proxyxoay/` | ☁️ Cloudflare | Tạo Response Header Transform Rule |

---

## Phần 1: Các Việc Đã Sửa Trong Code (Đã Test Trên Docker)

### ✅ Việc 1: Đưa thẻ SEO bài viết vào trong `<head>`
- **`blog/blog-detail.php`**: Thêm `<!--SEO-START-->` ngay trên `<!-- SEO Meta Tags for Blog Detail -->` và `<!--SEO-END-->` ngay dưới `<meta property="twitter:image" ...>`.
- **`index.php`**: Dùng callback trong `ob_start(...)` để cắt khối nằm giữa 2 dấu trên ra khỏi `<body>`, xóa `<title>` và `<meta name="description">` mặc định trong `<head>`, rồi chèn khối SEO vào ngay trước `</head>`. Các trang không có 2 dấu này được trả nguyên văn từng byte.

### ✅ Việc 2: Title, mô tả, `canonical`, `noindex` cho trang chủ và `?home=...`
- **`index.php`**: Thay 2 dòng `<meta name="description">` và `<title>` cố định bằng hàm `pv_seo_head()`:
  - `/blogs/...`: bỏ qua, nhường cho `blog-detail.php`.
  - Trang tài khoản (`donhangproxy`, `donhang4g`, `donhangcombo`, `donhangxoay`, `lichsutieu`, `lichsunap`, `hethan`, `naptien`, `feedback`, `taiungdung`, `quanlyvps`, `xoayip`) & `blog-admin*`: in `<meta name="robots" content="noindex, follow">`.
  - 14 trang có nội dung riêng (trang chủ, 6 trang sản phẩm/API, `blog`, 6 trang chính sách): title/mô tả riêng + canonical về chính nó (hỗ trợ `?home=blog&page=N`).
  - Mọi `?home=...` khác / gõ sai: dùng title trang chủ + canonical về `https://proxy.vn/`.

### ✅ Việc 3: Bài không tồn tại trả HTTP `404` thật
- **`blog/blog-detail.php`**: Thêm `http_response_code(404);` trước thông báo `"Bài viết không tồn tại hoặc đã bị xóa."`.

### ✅ Việc 4: Redirect `301` cho 13 link bài cũ + `/blogs`
- **`.htaccess`**: Đã thêm đủ 13 rule `301` trước rule rewrite `/blogs/` và rule `RewriteRule ^blogs/?$ /?home=blog [R=301,L]`. Đã kiểm tra cả 15 link trên Docker: đều trả `301` và trang đích trả `200`.

### ✅ Việc 7: Ngày đăng bài kiểu Việt Nam + thẻ `<time>`
- **`blog/blog-detail.php`**: Thay `date(' m-d-Y', ...)` bằng:
  ```php
  <?php $ngay_dang = strtotime($post['published_at'] ?: $post['created_at']); ?>
  <span> <i class="fa fa-calendar"> </i><time datetime="<?php echo date('Y-m-d', $ngay_dang); ?>"><?php echo date('d/m/Y', $ngay_dang); ?></time></span>
  ```

### ✅ Việc 8: Thêm thẻ `<main>` cho trang bài viết
- **`blog/blog-detail.php`**: Thêm `<main>` ngay trên `<div class="app-content content blog-detail-page" ...>` và `</main>` ở cuối file.

### ✅ Việc 9: Cắt mô tả SEO bằng `mb_substr`
- **`blog/blog-detail.php`**: Đổi `substr(..., 0, 160)` thành `mb_substr(strip_tags($post['excerpt'] ?: $post['content']), 0, 160, 'UTF-8')` để không bị cắt đứt ký tự tiếng Việt có dấu.

### ✅ Việc 10 (phần `blog/blog-detail.php`): Đổi 3 cụm `<h6>` thành thẻ thường
- **`blog/blog-detail.php`**:
  - `Tags:` → `<div class="h6 mb-2">...</div>`
  - `TIN TỨC LIÊN QUAN` → `<div class="h6 mb-0" ...>...</div>`
  - Tiêu đề 3 bài mới ở cột phải → `<p class="h6 recent-post-title" ...>...</p>` (đồng thời cập nhật lại CSS `.recent-post-item:hover .recent-post-title` và `.recent-post-info .recent-post-title` để giữ nguyên hiệu ứng hover & responsive mobile).
- *(Phần còn lại của Việc 10: xem mục Thiếu Source bên dưới đối với 2 thẻ `<h5>` trong `index.php` bản production).*

### ✅ Việc 11 (code tự động + logo): Khai `width`, `height` cho ảnh
- **`index.php`** & **`blog/blog-detail.php`** (ảnh fallback): Logo `css/proxyvietnamvip.png` đã khai `width="1779" height="410"` (kích thước thật đo từ file) và `width: auto;` để không méo tỉ lệ.
- **`blog/blog-detail.php`**: Thêm hàm `pv_img_dims($src, $fallbackW, $fallbackH)` tự dùng `@getimagesize()` đọc kích thước thật từ đĩa cho ảnh quảng cáo sidebar (`$sidebar_ad['image_url']`) và 3 ảnh bài mới ở cột phải (`$recent_post['featured_image']`, có fallback `600x400` đúng tỉ lệ `3:2` khi file chưa có trên local).

### ✅ Việc 13 & Việc 14 (bản `sitemap.php` mới):
- Đã tạo mới **`sitemap.php`** và thêm rule `RewriteRule ^sitemap\.xml$ sitemap.php [L]` trong **`.htaccess`**:
  - Đã bao gồm trang chủ, `?home=blog`, 6 trang sản phẩm (`proxyxoay`, `muaproxy4g`, `combo`, `thuevps`, `apixoay`, `apiv2`), 6 trang chính sách (`muahang`, `sodu`, `thanhtoan`, `hoantien`, `baomat`, `dieukhoan`).
  - Với mỗi bài `published`, `<lastmod>` tự lấy `GREATEST(COALESCE(published_at, created_at), COALESCE(updated_at, created_at))` (ngày lớn hơn giữa `published_at` và `updated_at`).
  - Đã kiểm tra tại `http://localhost:8080/sitemap.xml`: trả XML hợp lệ gồm 1.384 URL.

### ✅ Việc 15 (phần file): Tạo `robots.txt`
- Đã tạo **`robots.txt`** (chữ thường, UTF-8, cùng thư mục với `index.php`):
  ```txt
  User-agent: *
  Allow: /
  Sitemap: https://proxy.vn/sitemap.xml
  ```
- **Lưu ý:** Không thêm `Disallow` nào (vì các nhóm trang cần gỡ khỏi Google đều xử lý bằng `noindex`, `canonical`, `301`, `404`, `X-Robots-Tag`). Còn bước Purge cache trên Cloudflare ở Phần 3.

---

## Phần 2: Các Việc Thiếu Source / Thiếu Dữ Liệu Ở Local (Cần Kiểm Tra & Sửa Trên Server Production)

Cục source hiện tại ở local chỉ chứa phần blog và bản `index.php` khung, **chưa có** một số file trên server thật `proxy.vn`:

### 1. Việc 5 — Kiểm tra `<h1>` ở trang chủ bản production
- Ở local mình đã thêm `<h1 class="mb-2" style="color: #732518; font-size: 24px; font-weight: 700;">Mua Proxy Việt Nam: Proxy Dân Cư, IPv4, 4G</h1>` vào đầu file `blog/home.html`.
- **Cần làm trên production:** Nếu trang chủ production dùng file giao diện khác `blog/home.html`, hãy copy thẻ `<h1>` này vào phần đầu trang chủ production (chỉnh class/style cho hợp giao diện đang chạy).

### 2. Việc 6 — 6 trang chính sách (`muahang`, `sodu`, `thanhtoan`, `hoantien`, `baomat`, `dieukhoan`)
- **Thiếu:** Không có 6 file PHP/HTML của 6 trang chính sách trong cục source local.
- **Cần làm trên production:**
  1. Mở lần lượt 6 file tương ứng với `?home=muahang`, `sodu`, `thanhtoan`, `hoantien`, `baomat`, `dieukhoan`.
  2. Xóa lớp vỏ HTML con bên ngoài: `<!DOCTYPE html>`, `<html>`, `<head>...</head>` (gồm cả `<title>` bên trong), `<body>`, `</body>`, `</html>`.
  3. **Giữ lại** khối `<style>...</style>` và phần nội dung bên trong.
  4. Đổi dòng tiêu đề chính của trang (ví dụ `"CHÍNH SÁCH BẢO MẬT"`) thành thẻ `<h1>...</h1>`.
  5. **Kiểm tra:** Mở `https://proxy.vn/?home=baomat` → `Ctrl+U` → `Ctrl+F` tìm `<title` → chỉ được ra đúng **1** kết quả.

### 3. Việc 10 (phần 2 thẻ `<h5>` ở layout `index.php` production)
- **Thiếu:** Bản `index.php` local đang dùng `<a class="btn ...">Đăng nhập</a>` và `<a class="btn ...">Đăng ký</a>`, không có thẻ `<h5>` nào.
- **Cần làm trên production:** Tìm 2 thẻ `<h5>` chứa chữ `"Đăng nhập"` và `"Đăng ký"` trong `index.php` (hoặc file header/modal trên production), đổi `<h5>...</h5>` thành `<div class="h5 ...">...</div>` (giữ nguyên các class cũ, kiểm tra lại giao diện sau khi đổi).

### 4. Việc 11 (ảnh thật trong thư mục `blog/uploads/`)
- **Thiếu:** Thư mục `blog/uploads/` ở local đang trống (0 ảnh), kể cả ảnh quảng cáo `blog/uploads/popup_212369406b7e4495bb6e5d5e7c3ce4e6.gif`.
- **Cần làm trên production:** Khi deploy `blog/blog-detail.php` lên production (nơi có đủ ảnh trong `blog/uploads/`), hàm `pv_img_dims()` sẽ **tự động đọc `width` và `height` thật** của ảnh quảng cáo và 3 ảnh bài mới. Chỉ cần mở 1 bài bất kỳ, `Ctrl+U` kiểm tra các thẻ `<img>` ở sidebar xem đã có đủ thuộc tính `width="..." height="..."` chưa.

### 5. Việc 12 — Menu trang chủ dùng `<a href>` thay `<div onclick="goMenu(...)">`
- **Thiếu:** Bản `index.php` ở local đã viết sẵn dạng `<a href="?home=...">` và không có hàm `goMenu(...)`.
- **Cần làm trên production:** Mở file menu/sidebar của production, đổi 17 mục dạng:
  ```html
  <!-- Cũ -->
  <div onclick="goMenu('proxyxoay')">Key Proxy Xoay IPV4</div>

  <!-- Mới -->
  <a href="?home=proxyxoay" onclick="goMenu('proxyxoay')">Key Proxy Xoay IPV4</a>
  ```
  *(Giữ nguyên `onclick="goMenu(...)"` trên thẻ `<a>` để vẫn lưu trạng thái `localStorage`; nếu `goMenu` tự `window.location` thì nhớ kiểm tra xem có cần thêm `style="display:block; text-decoration:none; color:inherit;"` để không vỡ giao diện menu).*

### 6. Việc 13 & 14 — Đối chiếu với cơ chế sinh `sitemap.xml` hiện tại trên production
- **Thiếu:** Local không có script sinh `sitemap.xml` đang chạy trên server thật.
- **Cần làm trên production:**
  - **Cách 1 (khuyên dùng nếu hiện chưa có cron sinh file tĩnh):** Xóa file `sitemap.xml` tĩnh cũ (nếu có), upload `sitemap.php` + rule `RewriteRule ^sitemap\.xml$ sitemap.php [L]` trong `.htaccess`.
  - **Cách 2 (nếu server đang dùng cron/script PHP riêng ghi ra `sitemap.xml`):** Cập nhật câu SQL trong script đó dùng `GREATEST(COALESCE(published_at, created_at), COALESCE(updated_at, created_at))` cho `<lastmod>` và bổ sung danh sách 14 trang tĩnh giống trong `sitemap.php`.

---

## Phần 3: Hướng Dẫn Chi Tiết Các Việc Làm Trên Cloudflare

Đăng nhập vào **Cloudflare Dashboard** → chọn domain **`proxy.vn`**, sau đó làm lần lượt 4 mục dưới đây:

---

### ☁️ Việc 15 (Bước b & c): Xóa cache `robots.txt` và kiểm tra AI Crawl Control
*(Làm ngay sau khi upload file `robots.txt` lên thư mục gốc cùng `index.php`. Nếu trên server đã có `robots.txt` cũ thì tải về backup trước khi ghi đè).*

1. Vào menu **Caching** → **Configuration** → bấm nút **Custom Purge**.
2. Dán đúng URL:
   ```text
   https://proxy.vn/robots.txt
   ```
   rồi bấm **Purge**.
3. Mở trình duyệt truy cập `https://proxy.vn/robots.txt` để kiểm tra:
   - Phải thấy đủ 3 dòng ở cuối file:
     ```txt
     User-agent: *
     Allow: /
     Sitemap: https://proxy.vn/sitemap.xml
     ```
   - Mấy dòng chú thích bắt đầu bằng `#` do Cloudflare chèn ở phía trên là bình thường, cứ giữ nguyên.
   - **Nếu chỉ thấy dòng `#` mà không thấy 3 dòng trên:** Vào mục quản lý robots.txt của Cloudflare (**AI Crawl Control** / **Security → Bots → Configure Super Bot Fight Mode / AI Labyrinth / Managed robots.txt**) kiểm tra xem Cloudflare có đang ghi đè `robots.txt` không.
4. Xong thì vào **Google Search Console** yêu cầu Google đọc lại `robots.txt` và submit lại `https://proxy.vn/sitemap.xml`.

---

### ☁️ Việc 16: Chuyển `http://` sang `https://` (Always Use HTTPS)

> ⚠️ **Lưu ý quan trọng trước khi bật:** Kiểm tra access log vài ngày xem có tool/khách nào vẫn gọi **`http://`** kèm method **`POST`** tới `/apiv2/` hoặc `/proxyxoay/` không — vì redirect `301` có thể khiến client đổi `POST` thành `GET` làm lỗi tool khách.

- **Trường hợp 1 (Không còn tool gọi `http://` vào API):**
  1. Vào **SSL/TLS** → **Edge Certificates**.
  2. Tìm mục **Always Use HTTPS** → gạt sang **ON**.
- **Trường hợp 2 (Vẫn còn tool gọi `http://` vào `/apiv2/` hoặc `/proxyxoay/`):**
  1. **Không** bật Always Use HTTPS toàn site, mà vào **Rules** → **Overview** → **Create rule** → **Redirect Rule**.
  2. Đặt tên: `HTTP to HTTPS except API`.
  3. Chọn **Custom filter expression** → **Edit expression**, dán:
     ```text
     (http.request.scheme eq "http" and not starts_with(http.request.uri.path, "/apiv2/") and not starts_with(http.request.uri.path, "/proxyxoay/"))
     ```
  4. Phần **Then**: chọn **Dynamic**, expression:
     ```text
     concat("https://", http.host, http.request.uri.path, iif(len(http.request.uri.query) > 0, concat("?", http.request.uri.query), ""))
     ```
     Status code: **`301`**, rồi bấm **Deploy**.
- **Kiểm tra:**
  ```bash
  curl -sI http://proxy.vn/ | head -n 5
  ```
  Phải thấy `301` và `location: https://proxy.vn/`.

---

### ☁️ Việc 17: Tắt Email Address Obfuscation
*(Để Cloudflare không tự biến chuỗi có dấu `@` trong bài viết thành link `/cdn-cgi/l/email-protection`).*

1. Vào **Scrape Shield** (ở thanh menu trái).
2. Tìm mục **Email Address Obfuscation** → gạt sang **OFF**.
3. Nếu bài viết đang được cache, vào **Caching → Configuration → Purge Everything** (hoặc purge riêng URL bài viết mẫu) để thấy thay đổi ngay.

---

### ☁️ Việc 18: Gắn header `X-Robots-Tag: noindex` cho 2 đường dẫn API

1. Vào **Rules** → **Overview** → bấm **Create rule** → chọn **Response Header Transform Rule**.
2. Ô **Rule name**: nhập `noindex API`.
3. Ở phần **When incoming requests match**, chọn **Custom filter expression**, bấm **Edit expression** rồi dán đúng dòng dưới:
   ```text
   (starts_with(http.request.uri.path, "/apiv2/") or starts_with(http.request.uri.path, "/proxyxoay/"))
   ```
4. Ở phần **Modify response header**:
   - Chọn **Set static**
   - **Header name**: `X-Robots-Tag`
   - **Value**: `noindex`
5. Bấm **Deploy**.

> **Lưu ý:** Không chặn `/apiv2/` hay `/proxyxoay/` trong `robots.txt` (chặn thì Google không đọc được header `X-Robots-Tag: noindex` để gỡ khỏi kết quả tìm kiếm). Trang tài liệu `?home=apiv2` và `?home=proxyxoay` có path là `/` nên sẽ **không** bị dính rule này.

- **Kiểm tra sau khi Deploy:**
  ```bash
  # Phải CÓ dòng x-robots-tag: noindex
  curl -sI https://proxy.vn/apiv2/muaproxy.php | grep -i x-robots-tag

  # Phải CÓ dòng x-robots-tag: noindex
  curl -sI https://proxy.vn/proxyxoay/apimuathang.php | grep -i x-robots-tag

  # KHÔNG ĐƯỢC CÓ dòng x-robots-tag
  curl -sI "https://proxy.vn/?home=apiv2" | grep -i x-robots-tag
  ```
