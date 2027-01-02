# Khởi tạo cửa hàng

Dùng MySQL 8.4, PHP 8.4 và dependency theo lockfile. Kiểm tra đích kết nối và cấu hình đã cache trước khi chạy. Dùng database mới, chưa có người dùng, quyền hay dữ liệu bán hàng. Chỉ chạy một tiến trình khởi tạo. Với Sail, thêm `./vendor/bin/sail` trước `artisan` thay cho `php`.

## Bản sạch

```sh
php artisan migrate
php artisan db:seed
php artisan admin:bootstrap
php artisan inventory:check
```

DatabaseSeeder gọi ProductionSeeder để tạo vai trò và quyền. Nếu có vai trò, lệnh từ chối ghi đè. Không có tài khoản mặc định. Nhập email mới và mật khẩu riêng trong terminal tương tác. Cấu hình thương hiệu, vùng và phí vận chuyển, kho, nhà cung cấp, catalog và phiếu nhập trước khi bán. Xem [quy trình production](production.md).

## Bản demo độc lập

Chỉ dùng local hoặc testing cô lập. Dùng mailer array, không cấu hình dịch vụ gửi thật hay cổng thanh toán thật. Đặt ảnh đã duyệt dưới storage/app/public theo đường dẫn tương đối của products, banners, categories và brands. Kiểm tra liên kết public/storage và chạy `php artisan storage:link` nếu thiếu.

```sh
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan inventory:check
php artisan admin:bootstrap
```

DemoSeeder tự gọi ProductionSeeder, tạo catalog mẫu theo danh sách trong mã nguồn, sau đó nhập hàng, tạo đơn và nội dung. Không seed bản sạch trước và không chạy lẻ các seeder thử nghiệm cũ. Lần chạy tiếp theo bị từ chối. Khi gặp lỗi, kiểm tra log và database đích trước khi thử trên database mới. Không xóa dữ liệu để chạy lại.

Có 64 khách, một nhân viên mô phỏng bị vô hiệu hóa và 380 đơn trong tháng hiện tại cùng 11 tháng trước. Đơn DEMO-00001 dùng để nhận diện bản trình diễn trên giao diện. Giao dịch DEMO- chỉ là bản ghi mô phỏng, không xác nhận tiền thật. Kiểm tra 12 tháng qua trên dashboard, lọc COD chờ đối soát, xem hoàn tiền và tồn khả dụng. Chạy `php artisan test --filter=InstallationTest` riêng trên môi trường test cô lập. Không dùng database vừa tạo làm đích PHPUnit.

## Giữ catalog riêng khi chuẩn bị bản demo mới

Catalog mẫu trong Git không phải bản sao catalog đang vận hành. Không suy luận quan hệ ảnh thật từ tên tệp. Trước khi chuyển đổi cần phê duyệt và đối chiếu bản sao riêng.

1. Giữ nguyên nguồn và bản sao lưu có checksum. Tạo schema mới bằng migrate ở môi trường local cô lập cùng commit. Lập danh sách cột được phép chuyển và kiểm duyệt nội dung, HTML, thông tin liên hệ và quyền sử dụng ảnh. Không chuyển người dùng, mật khẩu, token, dữ liệu khách, đơn, số dư, giao dịch hay khóa cấu hình bí mật.
2. Chuyển danh mục cha trước con, thương hiệu, thuộc tính và giá trị. Giữ ID hoặc ánh xạ nhất quán cho sản phẩm, biến thể, product_attributes, variant_attribute_values, product_images và attribute_value_id. Loại cả sản phẩm chứa SKU MTS-TEST-VNPAY-001. Tách bản ghi đã xóa mềm và liên kết mồ côi để kiểm tra riêng. Bỏ tham chiếu created_by đến tài khoản cũ trên bản sao. Giữ tên, SKU, slug, mô tả, giá, trạng thái và liên kết ảnh. Đặt stock, reserved_stock, sold_count, rating_count và rating_avg của bản sao về 0.
3. Chuyển nhà cung cấp đã lọc thông tin riêng, kho, vùng và phí vận chuyển, banner, nhóm bài viết, bài viết, FAQ và trang. Duyệt cấu hình cửa hàng riêng. So sánh số lượng, khóa ngoại, bảng ánh xạ và checksum từng tệp uploads. Không dùng bộ ghép ảnh theo từ khóa cho catalog này.
4. Dùng mốc thời gian mô phỏng trên bản sao, lưu mốc gốc trong bản lưu riêng. Sản phẩm và biến thể dùng bán hàng phải tồn tại từ đầu tháng cách hiện tại 13 tháng, kho và nhà cung cấp có trước phiếu nhập. Cần ít nhất 40 SKU hoạt động, còn ít nhất 30 sau khi dành hai sản phẩm để minh họa hết và gần hết hàng. Cần kho hoạt động và phí tiêu chuẩn vùng MB hợp lệ. Kiểm tra giá vốn, thiếu giá vốn thì mô phỏng 70% giá bán.
5. Chạy `php artisan db:seed --class=DemoFromCatalogSeeder` thay cho DemoSeeder. Kiểm tra inventory:check không có bất thường, đối chiếu doanh thu, thanh toán, ảnh và quyền. So sánh lại manifest catalog trước và sau. Khởi tạo admin trong môi trường đích bằng admin:bootstrap sau khi kiểm tra không có admin mặc định.
6. Chỉ khi được duyệt chuyển đổi, sao lưu và thử phục hồi, nhập bản đã kiểm tra vào **database mới** trên VPS. Tách cache, session, queue và uploads. Dừng ghi, worker và scheduler trong thời gian chuyển, đổi kết nối, làm mới cache, kiểm tra dịch vụ và giao diện rồi mở lại. Giữ nguyên production guard và môi trường production. Nếu lỗi, dừng ghi, giữ riêng các thay đổi phát sinh, chuyển lại database, cấu hình, uploads và release cũ, làm mới cache và xác nhận lại trước khi mở dịch vụ. Không restore đè, không dùng migration rollback.
