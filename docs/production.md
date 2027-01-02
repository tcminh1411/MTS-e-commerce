# Kiểm tra trước khi đưa MTS vào vận hành

## Cấu hình

Đặt APP_ENV=production và APP_DEBUG=false. Dùng khóa APP_KEY riêng cho từng môi trường. Giữ nguyên khóa của hệ thống đã có dữ liệu mã hóa. Chỉ phục vụ thư mục public qua HTTPS. Đặt APP_URL tương ứng với tên miền chính thức.

SESSION_SECURE_COOKIE mặc định bật ở production. Giữ SESSION_HTTP_ONLY=true và SESSION_SAME_SITE=lax để trình duyệt gửi cookie khi quay về từ VNPay. Khi có reverse proxy, khai báo TRUSTED_PROXIES bằng danh sách IP hoặc CIDR của proxy, cách nhau bằng dấu phẩy. Nếu kết nối trực tiếp thì để trống. Proxy phải ghi đè các header forwarded từ client.

Dùng kho session và cache dùng chung giữa các máy phục vụ checkout. Cấu hình hàng đợi bền vững, mailer gửi được thư và các giá trị VNPay theo hợp đồng của cửa hàng. Đối chiếu hai URL /vnpay/return và /vnpay/ipn với đăng ký của merchant.

Sau khi tạo cache cấu hình trên môi trường đích, chạy kiểm tra chỉ đọc.

```sh
php artisan production:check
php artisan schedule:list
php artisan inventory:check
```

production:check trả mã 1 khi có thiết lập cần xem xét và chỉ in tên thiết lập. Lệnh kiểm tra các giá trị cấu hình tĩnh. Kiểm tra riêng kết nối dịch vụ, quyền ghi storage và bootstrap/cache, chứng chỉ TLS, lịch sao lưu và khả năng phục hồi dữ liệu.

## Khởi tạo quản trị

Trên database mới đã migrate, chạy `php artisan db:seed --force` một lần để tạo vai trò và quyền. Cấu hình kho và vận chuyển riêng cho cửa hàng trước khi nhận đơn. Xem [hướng dẫn khởi tạo](installation.md). Sau đó chạy lệnh sau trong terminal riêng tư có hỗ trợ nhập ẩn.

```sh
php artisan admin:bootstrap
```

Lệnh yêu cầu email mới và mật khẩu nhập hai lần. Lệnh từ chối nếu đã có quản trị viên hoặc email đã tồn tại, kể cả tài khoản xóa mềm. Tài khoản cũ cần được rà soát riêng, đặc biệt các tài khoản đã tạo từ dữ liệu mẫu. Không chạy lại seeder trên dữ liệu đang vận hành để khôi phục tài khoản.

Seeder mẫu và demo:clean chỉ dùng trong local hoặc testing. Laravel chặn db:wipe, migrate:fresh, migrate:refresh, migrate:reset và migrate:rollback trong production. Chuẩn bị migration sửa tiến hoặc quy trình phục hồi từ bản sao lưu đã kiểm thử.

## Xác minh vận hành

- Kiểm tra /up, đăng nhập, cookie Secure và HttpOnly qua proxy thực tế.
- Kiểm tra trang quản trị, giỏ hàng, checkout, đơn hàng và hóa đơn trả Cache-Control có private và no-store.
- Giám sát worker, hàng đợi lỗi và lịch schedule:run mỗi phút. Xác minh vnpay:expire thực sự chạy.
- Trên staging, thử COD và VNPay Sandbox, bao gồm retry, IPN trùng, hết hạn và đối soát tồn kho. Sandbox sẽ khiến production:check cảnh báo VNPAY_URL.
- Sau phát hành, kiểm tra lại các worker đã nạp mã và cấu hình mới. Theo dõi lỗi ứng dụng và giao dịch cần đối soát.
