# MTS - Cửa hàng công nghệ

MTS là ứng dụng thương mại điện tử B2C dành cho ngành hàng công nghệ, xây dựng bằng Laravel, Blade, Tailwind CSS, Alpine.js và Vite.

Ứng dụng bao gồm storefront cho khách hàng, khu vực quản trị, quản lý kho/đơn hàng, thanh toán VNPay và trợ lý tư vấn bằng Groq AI.

## Tính năng chính

### Cửa hàng

- Tìm kiếm, lọc, sắp xếp và xem chi tiết sản phẩm.
- Sản phẩm có danh mục, thương hiệu, phân loại, tồn kho, khuyến mãi và đánh giá.
- Giỏ hàng cho khách và tài khoản; gộp giỏ khách vào tài khoản khi đăng nhập.
- Mua ngay hoặc mua qua giỏ hàng.
- Chọn địa chỉ, khu vực và phương thức vận chuyển.
- Kiểm tra mã giảm giá trước khi đặt hàng.
- Thanh toán COD hoặc VNPay.
- Theo dõi, hủy đơn, tải hóa đơn, đánh giá và yêu cầu trả hàng.
- Danh sách yêu thích và thông báo khi sản phẩm hết hàng có hàng trở lại.
- FAQ, blog, trang nội dung và chatbot tư vấn AI.

### Quản trị

- Dashboard tổng quan đơn hàng, doanh thu, tồn kho và hoạt động kinh doanh.
- Quản lý sản phẩm, phân loại, thuộc tính, hình ảnh, danh mục và thương hiệu.
- Quản lý kho, phiếu nhập, điều chỉnh tồn và lịch sử xuất/nhập kho.
- Quản lý đơn hàng, thanh toán, trạng thái giao hàng, hoàn hàng và yêu cầu trả hàng.
- Quản lý mã giảm giá theo sản phẩm, danh mục hoặc thương hiệu.
- Quản lý đánh giá, banner, FAQ, trang tĩnh, bài viết và danh mục bài viết.
- Phân quyền bằng vai trò `admin`, `staff`, `warehouse` và `customer`.

### Tích hợp

- VNPay Sandbox.
- Groq API cho chatbot và tạo mô tả sản phẩm.
- Google OAuth.
- SMTP/Mailpit cho email.
- MySQL, Redis, Meilisearch và Selenium trong môi trường Docker Sail.

## Công nghệ

- PHP 8.3+
- Laravel 13
- MySQL 8.4
- Blade
- Tailwind CSS
- Alpine.js
- Vite
- Spatie Laravel Permission
- DOMPDF
- PHPUnit 12

## Yêu cầu

### Chạy trực tiếp

- PHP 8.3 trở lên
- Composer 2
- Node.js và npm
- MySQL hoặc SQLite

### Chạy bằng Docker

- Docker Desktop hoặc Docker Engine
- Docker Compose

## Cài đặt nhanh

### Laravel Sail

Từ thư mục gốc dự án:

```bash
composer install
cp .env.example .env

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link

./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Ứng dụng mặc định tại:

- Storefront: `http://localhost`
- Mailpit: `http://localhost:8025`
- Meilisearch: `http://localhost:7700`

### Chạy PHP local

```bash
composer install
cp .env.example .env
php artisan key:generate

npm install
npm run dev

php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Mở `http://127.0.0.1:8000`.

Nếu không dùng Sail, `.env` phải trỏ đến MySQL hoặc Redis có sẵn trên máy. Ví dụ MySQL local:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tmdt_b2c
DB_USERNAME=root
DB_PASSWORD=
```

Nếu muốn dùng SQLite:

```bash
touch database/database.sqlite
```

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/đường/dẫn/tuyệt/đối/tới/dự-án/database/database.sqlite
```

## Cấu hình môi trường

Các biến quan trọng trong `.env`:

| Biến | Mô tả |
| --- | --- |
| `APP_NAME`, `APP_URL` | Tên và URL gốc của ứng dụng |
| `TRUSTED_PROXIES` | IP hoặc danh sách proxy được tin cậy; để trống khi không chạy qua reverse proxy |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kết nối cơ sở dữ liệu |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` | Driver cache, queue và session |
| `GROQ_API_KEY`, `GROQ_API_ENDPOINT`, `GROQ_API_MODEL` | Cấu hình chatbot và tạo mô tả bằng AI |
| `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_URL`, `VNPAY_RETURN_URL`, `VNPAY_IPN_URL` | Cấu hình thanh toán VNPay |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Đăng nhập Google |
| `MAIL_*` | Cấu hình SMTP/Mailpit |
| `FILESYSTEM_DISK` | Disk mặc định; ảnh công khai lưu trong disk `public` |

Không commit `.env` hoặc khóa API thật.

## Tài khoản demo

Sau `migrate --seed` trong môi trường `local`, dữ liệu demo có thể bao gồm:

| Tài khoản | Vai trò |
| --- | --- |
| `admin@example.com` | `admin` |
| `staff@example.com` | `staff` |
| `warehouse@example.com` | `warehouse` |
| `customer1@demo.local` đến `customer30@demo.local` | `customer` |

Mật khẩu mặc định của tài khoản demo là `password`.

Chỉ dùng tài khoản demo trong môi trường development. Không sử dụng mật khẩu này trên production.

## Dữ liệu và lệnh Artisan

Nạp lại dữ liệu:

```bash
php artisan migrate --seed
```

Hoặc bằng Sail:

```bash
./vendor/bin/sail artisan migrate --seed
```

Dọn dữ liệu demo:

```bash
php artisan demo:clean
```

Lệnh `demo:clean` xóa catalog, đơn hàng, tồn kho, giỏ hàng, wishlist và dữ liệu liên quan. Lệnh giữ lại users, mã giảm giá và cấu hình vận chuyển.

Chỉ chạy trong development:

```bash
php artisan demo:clean --force
php artisan db:seed
```

Tạo biến thể mặc định cho sản phẩm đơn giản nếu dữ liệu cũ chưa có:

```bash
php artisan products:ensure-simple-variants
```

## Quy trình tồn kho và đơn hàng

- Hệ thống không trừ tồn khi đơn hàng vừa được tạo.
- Tồn kho được trừ khi admin chuyển đơn sang trạng thái `shipping`.
- Chuyển sang `shipping` yêu cầu kho đủ tồn và được ghi vào `stock_movements`.
- Hủy đơn hoặc hoàn trả thực hiện hoàn tồn theo giao dịch kho.
- `product_variants.stock` là tổng tồn của kho, đồng bộ từ `inventories.quantity`.
- Thông tin sản phẩm trong đơn hàng được lưu snapshot để giữ lịch sử.

Trạng thái đơn:

- `pending`
- `confirmed`
- `shipping`
- `completed`
- `cancelled`

Trạng thái thanh toán:

- `unpaid`
- `paid`
- `refunded`

## Kiểm thử

Cấu hình PHPUnit dùng SQLite in-memory.

Chạy toàn bộ test:

```bash
php artisan test
```

Hoặc:

```bash
./vendor/bin/sail test
```

Chạy một file test:

```bash
php artisan test tests/Feature/Shop/CheckoutControllerTest.php
```

Định dạng PHP:

```bash
vendor/bin/pint --dirty --format agent
```

Build tài nguyên frontend:

```bash
npm run build
```

Chạy Vite dev server:

```bash
npm run dev
```

## Cấu trúc thư mục

```text
app/
├── Console/Commands/     Lệnh Artisan
├── Http/Controllers/     Controller cửa hàng và quản trị
├── Http/Middleware/      Middleware bảo mật và tài khoản
├── Http/Requests/        Form Request validation
├── Models/               Eloquent models
└── Services/             Nghiệp vụ giỏ hàng, đơn hàng, kho, coupon và AI

database/
├── factories/
├── migrations/
└── seeders/

resources/
├── css/
├── js/
└── views/
    ├── admin/
    ├── shop/
    ├── components/
    └── layouts/

routes/
├── web.php
└── auth.php

tests/
└── Feature/
```

## Ghi chú triển khai

- Chạy migration và seed trước khi sử dụng dữ liệu production/demo.
- Chạy `npm run build` nếu Vite chưa có manifest hoặc frontend không cập nhật.
- Chạy `php artisan storage:link` để truy cập ảnh public.
- Cấu hình `APP_URL`, URL VNPay và proxy thật trước khi triển khai.
- Không để `APP_DEBUG=true` trên production.
- Trước production, kiểm tra lại khóa bí mật, tài khoản demo, mail, cache/session và quyền thư mục `storage`/`bootstrap/cache`.
