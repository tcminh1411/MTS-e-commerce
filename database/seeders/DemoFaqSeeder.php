<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class DemoFaqSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['order', 'Làm sao để kiểm tra tình trạng đơn hàng?', 'Bạn đăng nhập, vào mục Đơn hàng để xem trạng thái, mã vận đơn và lịch sử xử lý đơn.'],
            ['order', 'Tôi có thể hủy đơn sau khi đặt không?', 'Đơn có thể hủy khi đang Chờ xử lý. Sau khi xác nhận hoặc đang giao, vui lòng liên hệ bộ phận hỗ trợ.'],
            ['shipping', 'Thời gian giao hàng dự kiến là bao lâu?', 'Nội thành TP. Hồ Chí Minh: 1-2 ngày làm việc. Miền Trung: 2-3 ngày làm việc. Miền Tây: 2-4 ngày làm việc. Các tỉnh/địa bàn xa có thể thêm 1-2 ngày.'],
            ['shipping', 'Có giao hàng hỏa tốc nội tỉnh không?', 'Có. Bạn có thể chọn giao hỏa tốc tại bước thanh toán nếu khu vực của bạn nằm trong vùng hỗ trợ.'],
            ['shipping', 'Tôi có thể đổi địa chỉ sau khi đặt hàng không?', 'Có thể thay đổi trước khi đơn chuyển sang Đang giao. Sau đó vui lòng liên hệ hotline để kiểm tra khả năng chuyển hướng.'],
            ['payment', 'Shop hỗ trợ những hình thức thanh toán nào?', 'Hỗ trợ thanh toán COD và thanh toán trực tuyến VNPay bằng thẻ ATM, thẻ quốc tế hoặc mã QR.'],
            ['payment', 'Tôi muốn xuất hóa đơn VAT?', 'Ghi thông tin công ty và mã số thuế vào ghi chú đơn hàng. Nhân viên sẽ gửi hóa đơn qua email sau khi xác nhận.'],
            ['return', 'Khi nào có thể yêu cầu đổi trả?', 'Bạn có thể gửi yêu cầu trong 7 ngày kể từ khi nhận hàng đối với lỗi kỹ thuật, giao sai hoặc hàng hóa không đúng mô tả.'],
            ['return', 'Khi nào nhận được tiền hoàn?', 'Sau khi nhận và kiểm tra hàng trả, tiền hoàn sẽ được xử lý trong 3-5 ngày làm việc.'],
            ['account', 'Làm sao để cập nhật địa chỉ nhận hàng?', 'Vào Hồ sơ → Địa chỉ để thêm, sửa hoặc đặt địa chỉ mặc định.'],
        ];

        foreach ($data as $index => [$category, $question, $answer]) {
            Faq::updateOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'category' => $category, 'sort_order' => $index + 1, 'is_active' => true]
            );
        }
    }
}
