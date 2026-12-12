{{-- Phiếu nhập kho - copy khung từ pdf/invoice.blade.php --}}
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <title>Phiếu nhập kho {{ $receipt->code }}</title>
    <style>
    @page {
        margin: 15mm 12mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 11pt;
        color: #222;
        line-height: 1.5;
    }

    h1,
    h2,
    h3 {
        margin: 0;
    }

    .header {
        border-bottom: 2px solid #c2410c;
        padding-bottom: 8px;
        margin-bottom: 16px;
    }

    .header table {
        width: 100%;
        border-collapse: collapse;
    }

    .header td {
        vertical-align: top;
        padding: 0;
    }

    .shop-name {
        font-size: 20pt;
        font-weight: bold;
        color: #c2410c;
    }

    .shop-info {
        font-size: 9pt;
        color: #555;
        margin-top: 4px;
    }

    .invoice-title {
        text-align: right;
    }

    .invoice-title h2 {
        font-size: 18pt;
        color: #c2410c;
    }

    .invoice-title .meta {
        font-size: 10pt;
        color: #555;
        margin-top: 4px;
    }

    .info-box {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
    }

    .info-box td {
        width: 50%;
        vertical-align: top;
        padding: 8px 10px;
        background: #fff7ed;
        border: 1px solid #e5e7eb;
        font-size: 10pt;
    }

    .info-box .label {
        font-weight: bold;
        color: #c2410c;
        display: block;
        margin-bottom: 4px;
        font-size: 10pt;
    }

    .items {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
    }

    .items thead th {
        background: #171717;
        color: #fff;
        padding: 8px 6px;
        text-align: left;
        font-size: 10pt;
        border: 1px solid #171717;
    }

    .items tbody td {
        padding: 8px 6px;
        border: 1px solid #e5e7eb;
        font-size: 10pt;
        vertical-align: top;
    }

    .items tbody tr:nth-child(even) {
        background: #fafafa;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .nowrap {
        white-space: nowrap;
    }

    .totals {
        width: 55%;
        margin-left: 45%;
        border-collapse: collapse;
        font-size: 10pt;
    }

    .totals td {
        padding: 5px 8px;
    }

    .totals .label {
        color: #555;
    }

    .totals .grand-total td {
        border-top: 2px solid #c2410c;
        font-size: 13pt;
        font-weight: bold;
        color: #c2410c;
        padding-top: 8px;
    }

    .footer {
        margin-top: 24px;
        padding-top: 10px;
        border-top: 1px solid #e5e7eb;
        font-size: 9pt;
        color: #666;
        text-align: center;
    }

    .note-box {
        margin-top: 12px;
        padding: 8px 10px;
        background: #fef9c3;
        border-left: 3px solid #facc15;
        font-size: 10pt;
    }

    .sign {
        width: 100%;
        margin-top: 30px;
        border-collapse: collapse;
    }

    .sign td {
        width: 33.33%;
        text-align: center;
        vertical-align: top;
        font-size: 10pt;
        padding: 0 10px;
    }

    .sign .role {
        font-weight: bold;
    }

    .sign .hint {
        font-size: 9pt;
        color: #666;
    }

    .sign .line {
        margin-top: 55px;
        border-top: 1px dotted #999;
    }
    </style>
</head>

<body>
    {{-- HEADER - giống hệt hóa đơn --}}
    <div class="header">
        <table>
            <tr>
                <td>
                    @if (extension_loaded('gd') && file_exists(public_path('images/logo.png')))
                        <img src="{{ public_path('images/logo.png') }}" alt="MTS" style="height: 44px; margin-bottom: 4px;" />
                    @endif
                    <div class="shop-name">MTS</div>
                    <div class="shop-info">
                        Website thương mại điện tử B2C<br />
                        Hotline: 0916013456 &nbsp;|&nbsp; Email: tcminh@mts.local
                    </div>
                </td>
                <td class="invoice-title">
                    <h2>PHIẾU NHẬP KHO</h2>
                    <div class="meta">
                        Mã phiếu: <strong>{{ $receipt->code }}</strong><br />
                        Ngày nhập: {{ ($receipt->confirmed_at ?? $receipt->created_at)?->format('d/m/Y H:i') }}<br />
                        Trạng thái:
                        <strong>{{ \App\Models\ImportReceipt::STATUSES[$receipt->status] ?? $receipt->status }}</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- NHÀ CUNG CẤP / THÔNG TIN NHẬP --}}
    <table class="info-box">
        <tr>
            <td>
                <span class="label">Nhà cung cấp</span>
                <div><strong>{{ $receipt->supplier?->name ?? '-' }}</strong></div>
                <div>ĐT: {{ $receipt->supplier?->phone ?? '-' }}</div>
                <div>Email: {{ $receipt->supplier?->email ?? '-' }}</div>
                <div>Địa chỉ: {{ $receipt->supplier?->address ?? '-' }}</div>
            </td>
            <td>
                <span class="label">Thông tin nhập kho</span>
                <div>Kho nhập: <strong>{{ $receipt->warehouse?->name ?? '-' }}</strong></div>
                <div>Người lập: {{ $receipt->creator?->full_name ?? '-' }}</div>
                <div>Người xác nhận: {{ $receipt->confirmer?->full_name ?? '-' }}</div>
                @if ($receipt->invoice_number)
                <div>Hóa đơn NCC: {{ $receipt->invoice_symbol }} {{ $receipt->invoice_number }}
                    @if ($receipt->invoice_date) ({{ $receipt->invoice_date->format('d/m/Y') }}) @endif
                </div>
                @endif
            </td>
        </tr>
    </table>

    {{-- BẢNG HÀNG NHẬP --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width: 5%" class="text-center">#</th>
                <th style="width: 40%">Sản phẩm</th>
                <th style="width: 13%" class="text-right">Giá nhập</th>
                <th style="width: 9%" class="text-center">SL nhập</th>
                <th style="width: 13%" class="text-center">Thuế</th>
                <th style="width: 20%" class="text-right">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->details as $i => $d)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>
                    <strong>{{ $d->product_name }}</strong>
                    @if ($d->variant?->display_name)
                    <div style="color: #666; font-size: 9pt">{{ $d->variant->display_name }}</div>
                    @endif
                    @if ($d->sku)
                    <div style="color: #999; font-size: 8pt">SKU: {{ $d->sku }}</div>
                    @endif
                </td>
                <td class="text-right nowrap">{{ number_format($d->unit_cost, 0, ',', '.') }} ₫</td>
                <td class="text-center">{{ $d->quantity }}</td>
                <td class="text-center">{{ $d->tax_rate === null ? '-' : $d->tax_rate . '%' }}</td>
                <td class="text-right nowrap">{{ number_format($d->line_total, 0, ',', '.') }} ₫</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- TỔNG TIỀN --}}
    <table class="totals">
        <tr>
            <td class="label">Tạm tính:</td>
            <td class="text-right nowrap">{{ number_format($receipt->subtotal, 0, ',', '.') }} ₫</td>
        </tr>
        @if ($receipt->discount_amount > 0)
        <tr>
            <td class="label">Giảm giá:</td>
            <td class="text-right nowrap" style="color: #dc2626">
                -{{ number_format($receipt->discount_amount, 0, ',', '.') }} ₫</td>
        </tr>
        @endif
        <tr>
            <td class="label">Phí vận chuyển:</td>
            <td class="text-right nowrap">{{ number_format($receipt->shipping_fee, 0, ',', '.') }} ₫</td>
        </tr>
        <tr>
            <td class="label">Thuế:</td>
            <td class="text-right nowrap">{{ number_format($receipt->tax_amount, 0, ',', '.') }} ₫</td>
        </tr>
        <tr class="grand-total">
            <td class="text-right">TỔNG CỘNG:</td>
            <td class="text-right nowrap">{{ number_format($receipt->total, 0, ',', '.') }} ₫</td>
        </tr>
    </table>

    @if ($receipt->note)
    <div class="note-box"><strong>Ghi chú:</strong> {{ $receipt->note }}</div>
    @endif

    {{-- CHỮ KÝ --}}
    <table class="sign">
        <tr>
            <td>
                <div class="role">Người lập phiếu</div>
                <div class="hint">(Ký, ghi rõ họ tên)</div>
                <div class="line"></div>
            </td>
            <td>
                <div class="role">Thủ kho</div>
                <div class="hint">(Ký, ghi rõ họ tên)</div>
                <div class="line"></div>
            </td>
            <td>
                <div class="role">Nhà cung cấp</div>
                <div class="hint">(Ký, ghi rõ họ tên)</div>
                <div class="line"></div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Phiếu nhập được in lúc {{ now()->format('d/m/Y H:i') }} - MTS
    </div>
</body>

</html>