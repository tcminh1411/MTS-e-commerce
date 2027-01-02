# Website thương mại điện tử B2C cho cửa hàng thiết bị điện tử

Ứng dụng Laravel cho phép khách hàng chọn cấu hình sản phẩm, đặt hàng và theo dõi đơn. Nhân viên dùng trang quản trị để nhập hàng, kiểm tra tồn kho theo từng biến thể và chọn kho giao hàng.

Ví dụ, khách đặt hai chiếc điện thoại cùng màu và dung lượng. Nếu mỗi kho chỉ còn một chiếc, tổng tồn vẫn là hai nhưng chưa có kho nào đủ hàng để giao cả đơn. Khi nhân viên chuẩn bị giao hàng, hệ thống hiển thị các kho không đủ tồn ở trạng thái mờ và chỉ cho phép chọn kho đáp ứng toàn bộ đơn.

## Chức năng

| Phân hệ | Chức năng chính |
|---|---|
| Sản phẩm | Tìm theo tên, lọc theo danh mục, thương hiệu và giá. Chọn biến thể để xem ảnh, giá bán và số lượng còn hàng. |
| Mua hàng | Mua ngay, cập nhật giỏ hàng bằng AJAX, áp dụng mã giảm giá, tính phí vận chuyển và thanh toán bằng COD hoặc VNPAY. |
| Sau mua | Theo dõi trạng thái đơn, đánh giá sản phẩm và gửi yêu cầu trả hàng. Khách vãng lai có thể xem đơn đã đặt trong phiên hiện tại. |
| Kho hàng | Quản lý nhà cung cấp, lập và duyệt phiếu nhập, theo dõi tồn kho của từng mã hàng tại từng kho. |
| Quản trị | Xử lý đơn và yêu cầu trả hàng, kiểm duyệt đánh giá, phân quyền nhân viên và xem báo cáo doanh thu. |

## Xử lý đơn hàng và tồn kho

Đơn hàng đi qua các trạng thái chờ xác nhận, đã xác nhận, đang giao và hoàn thành. Ba thời điểm sau quyết định số liệu tồn kho và số lượng đã bán.

- Khi duyệt phiếu nhập, hệ thống cộng số lượng từng biến thể vào kho nhận hàng.
- Khi nhân viên chuyển đơn sang đang giao, hệ thống kiểm tra và trừ tồn tại kho được chọn. Nếu hủy đơn đã xuất kho, hệ thống hoàn lại lượng hàng đã xuất.
- Khi đơn hoàn thành, hệ thống cộng số lượng đã bán cho từng sản phẩm. Hủy đơn chưa từng hoàn thành không làm giảm số lượng này.

Bảng `users` lưu tài khoản đăng nhập. Nhân viên có thêm hồ sơ trong bảng `admins`, liên kết qua `admins.user_id`. Quyền thao tác được kiểm tra bằng Spatie Laravel Permission. Việc có hồ sơ nhân viên không tự cấp quyền quản trị.

Trên mỗi đơn, `orders.user_id` xác định người mua và `orders.processed_by_admin_id` ghi nhận nhân viên đầu tiên xử lý trạng thái đơn. Bảng `order_status_history` lưu người thực hiện từng lần chuyển trạng thái.

## Công nghệ

| Thành phần | Công nghệ |
|---|---|
| Máy chủ | PHP, Laravel 13, Eloquent, Laravel Breeze, Spatie Laravel Permission |
| Cơ sở dữ liệu | MySQL 8.4 |
| Giao diện | Blade, Tailwind CSS, Alpine.js, JavaScript, Vite |
| Dịch vụ tích hợp | Google OAuth qua Laravel Socialite, VNPAY Sandbox, Groq API cho trợ lý tư vấn |
| Phát triển và kiểm thử | Docker, Laravel Sail, PHPUnit, Mockery, SQLite |

## Cài đặt trên máy cá nhân

Các lệnh dưới đây dùng Bash trên Linux hoặc WSL 2. Cần có Git, Docker với Docker Compose, PHP 8.4 và Composer 2. Chạy các bước khởi tạo trên cơ sở dữ liệu mới dành riêng cho môi trường local.

### 1. Lấy mã nguồn

```bash
git clone https://github.com/tcminh1411/MTS-e-commerce.git
cd MTS-e-commerce
cp .env.example .env
composer install
```

### 2. Cấu hình MySQL

Cập nhật các biến sau trong `.env`. Thay giá trị mẫu của `DB_PASSWORD` bằng mật khẩu dành riêng cho máy cá nhân trước khi khởi động MySQL lần đầu.

```dotenv
APP_ENV=local
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=mts_db
DB_USERNAME=sail
DB_PASSWORD=thay_bang_mat_khau_local
FORWARD_DB_PORT=3307
```

Laravel kết nối đến `mysql:3306` trong mạng Docker. Nếu dùng DBeaver trên máy cá nhân, kết nối đến `127.0.0.1:3307`.

### 3. Khởi động với database mới

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Đợi MySQL sẵn sàng trước khi migrate. Chỉ tạo APP_KEY cho cài đặt mới. Sau migration, chọn **một** cách khởi tạo trên database trống.

- Bản sạch dùng `./vendor/bin/sail artisan db:seed` để tạo vai trò và quyền.
- Bản trình diễn local dùng `./vendor/bin/sail artisan db:seed --class=DemoSeeder`. Chuẩn bị uploads trước khi seed.

Tạo quản trị viên đầu tiên bằng `./vendor/bin/sail artisan admin:bootstrap` trong terminal riêng tư. Xem [khởi tạo, kiểm tra và bảo toàn catalog](docs/installation.md) trước khi dùng dữ liệu riêng.

Để xử lý các tác vụ trong hàng đợi, mở một terminal khác tại thư mục dự án và chạy lệnh sau.

```bash
./vendor/bin/sail artisan queue:work
```

### 4. Cấu hình dịch vụ tùy chọn

Có thể thử luồng đặt hàng bằng tài khoản nội bộ và thanh toán khi nhận hàng trước khi cấu hình các dịch vụ ngoài.

| Dịch vụ | Biến môi trường | Đường dẫn liên quan |
|---|---|---|
| Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | `/api/auth/google/callback` |
| VNPAY | `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_URL`, `VNPAY_RETURN_URL`, `VNPAY_IPN_URL` | `/vnpay/return`, `/vnpay/ipn` |
| Groq | `GROQ_API_KEY`, `GROQ_API_MODEL` | `/chatbot` |

VNPAY cần truy cập được địa chỉ IPN từ bên ngoài để gửi kết quả thanh toán. Giữ khóa dịch vụ trong `.env` và không đưa tệp này lên Git.

## Chạy thử một đơn hàng

1. Mở hai phiên trình duyệt riêng cho khách hàng và nhân viên.
2. Ở cửa hàng, chọn một biến thể còn hàng, thêm vào giỏ và đặt hàng bằng COD. Ghi lại mã đơn.
3. Ở trang quản trị, tìm đơn theo mã, xác nhận đơn và kiểm tra số lượng của biến thể tại kho dự kiến giao.
4. Chọn kho đủ hàng, chuyển đơn sang đang giao rồi đối chiếu lượng tồn đã giảm với số lượng khách đặt.
5. Chuyển đơn sang hoàn thành. Quay lại tài khoản khách hàng để xem lịch sử đơn và đánh giá sản phẩm.

## Kiểm thử

Chạy tất cả kiểm thử trên máy cá nhân bằng lệnh sau.

```bash
./vendor/bin/sail artisan test
```

Có thể chạy riêng từng nhóm để kiểm tra thay đổi trong quá trình phát triển.

```bash
./vendor/bin/sail artisan test tests/Feature/Shop
./vendor/bin/sail artisan test tests/Feature/Admin
./vendor/bin/sail artisan test tests/Feature/BusinessFlows
./vendor/bin/sail artisan test tests/Feature/Content
./vendor/bin/sail artisan test --filter=AdminRelationsTest
```

Ngày 21/12/2026, cả **533 trường hợp kiểm thử** đều đạt với 19.064 phép kiểm tra (assertions). Độ phủ dòng lệnh trong thư mục `app` đạt **90,5%**. Bộ kiểm thử dùng SQLite trong bộ nhớ. Các truy vấn thống kê phụ thuộc vào MySQL cần được kiểm tra thêm trên MySQL.

Để đo độ phủ khi môi trường đã bật Xdebug hoặc PCOV, chạy `./vendor/bin/sail artisan test --coverage`.

## Mã nguồn chính

- [OrderController](app/Http/Controllers/Admin/OrderController.php) xử lý chuyển trạng thái đơn và ghi nhận nhân viên thực hiện.
- [InventoryService](app/Services/InventoryService.php) kiểm tra tồn, xuất hàng và hoàn kho.
- [ImportReceiptService](app/Services/ImportReceiptService.php) xử lý phiếu nhập và cập nhật giá vốn.
- [AdminRelationsTest](tests/Feature/Admin/AdminRelationsTest.php) kiểm tra khóa ngoại, quyền của tài khoản và lịch sử xử lý đơn.
