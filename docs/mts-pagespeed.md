# Kiểm tra trang chủ Minh Thái Shop

## Đo trước và sau

1. Dùng Chrome ẩn danh, mở DevTools, bật mô phỏng điện thoại, tắt cache trong Network, giữ cùng tốc độ mạng và CPU. Trong Performance chọn Record and reload, chờ 12 giây, không tương tác với trang.
2. Chọn mốc LCP và xem Related node cùng URL. Có thể chạy nội dung scripts/mts-performance.js trong Console sau khi tải. Dòng LCP candidate cuối cùng cho biết phần tử của lần đo đó. Nếu là chữ, kiểm tra CSS và font. Nếu là ảnh, so URL với ảnh được preload. Chỉ ưu tiên ảnh thực sự ở đầu trang. Kiểm tra trong Network để phát hiện tải trùng.
3. Chọn long task trong Main và xem Bottom-up. Đối chiếu thời gian với script trong Console nếu trình duyệt hỗ trợ. Trong Lighthouse mở chi tiết Non-composited animations để xác nhận phần tử. Danh sách animation đang chạy không chứng minh lỗi compositing.
4. Chạy PageSpeed trên cùng URL 3 lần cho mỗi thiết bị, so trung vị LCP, FCP, TBT và CLS. Mục tiêu mobile dưới 2,5 giây. Số đo trong DevTools có thể khác PageSpeed. Kiểm tra thêm Link name, Color contrast và Meta description.
5. Thử chuyển banner, chọn rồi bỏ màu, mở Mua nhanh, thêm giỏ, cập nhật huy hiệu và xem trước ảnh trong quản trị. Kiểm tra bố cục admin ở cả hai độ rộng.

## Triển khai

- Build cả hai gói bằng npm run build. Đưa public/build và manifest lên cùng phiên bản Blade, chạy php artisan view:cache trên VPS. Không đưa ảnh thử hoặc manifest ảnh từ local lên VPS.
- Kiểm tra public/storage trỏ tới storage/app/public. Dùng Python 3.10+ và Pillow 9.1+ có WebP. Trên Ubuntu 24.04 có thể cài bằng sudo apt install python3-pil. Tại /var/www/shop chạy python3 scripts/mts-images.py bằng tài khoản có quyền ghi storage/app. Chạy lại sau khi thêm, thay hoặc xóa ảnh. Nếu thay ảnh cùng tên, chạy ngay để cập nhật manifest. Ảnh ngoài storage, ảnh động và ảnh không nén nhỏ hơn sẽ dùng nguồn gốc. Các bản WebP cũ không tự xóa, chú ý dung lượng ổ đĩa.
- Trong server HTTPS của minhthai.shop, sau các quy tắc hạn chế truy cập và trước regex tĩnh chung, thêm dòng dưới nếu không trùng cấu hình hiện có. Không đặt trong location /. Nếu dùng ^~ /storage/ hoặc ^~ /build/ thì cần tích hợp quy tắc tại đó.

    include /var/www/shop/deploy/mts-assets.conf;

- Chạy sudo nginx -t && sudo systemctl reload nginx. Kiểm tra URL WebP và JS thực tế trong Network. Mong đợi HTTP 200, đúng Content-Type và Cache-Control max-age=31536000. Kiểm tra cả URL gốc có max-age=86400. Không áp dụng cache dài hạn cho HTML, giỏ hàng hoặc API.
- Khi hoàn tác, bỏ include và kiểm tra rồi reload Nginx trước khi gỡ file cấu hình. Giữ ảnh gốc và các ảnh đã phát hành còn được sử dụng.
