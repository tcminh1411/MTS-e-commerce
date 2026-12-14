{{-- Email thông báo khi sản phẩm có hàng trở lại. --}}
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sản phẩm đã có hàng</title>
</head>

<body
    style="margin: 0; padding: 0; background-color: #fff7ed; font-family: Arial, Helvetica, sans-serif; color: #171717;">
    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#fff7ed"
        style="width: 100%; border-collapse: collapse; background-color: #fff7ed;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="600" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff"
                    style="width: 100%; max-width: 600px; border-collapse: collapse; background-color: #ffffff;">
                    <tr>
                        <td align="center" bgcolor="#ffffff"
                            style="padding: 20px 24px 16px; background-color: #ffffff; border-bottom: 4px solid #c2410c;">
                            <a href="{{ url('/') }}"
                                style="color: #171717; font-size: 22px; font-weight: bold; text-decoration: none;">
                                <img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48"
                                    style="vertical-align: middle; margin-right: 8px;" />Minh Thái Shop
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 32px 24px;">
                            <h1
                                style="margin: 0 0 20px; color: #c2410c; font-size: 24px; line-height: 1.3; text-align: center;">
                                Thông báo</h1>

                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.6;">Xin chào,</p>

                            <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.6;">
                                Sản phẩm
                                <strong>{{ $variant->product?->name ?? 'N/A' }}</strong>
                                @if (! $variant->is_default)
                                (phân loại: <strong>{{ $variant->getAttribute('name') ?? $variant->sku }}</strong>)
                                @endif
                                hiện đã <strong style="color: #c2410c;">có hàng</strong>.
                            </p>

                            @if ($photo = $variant->product?->thumbnailFor($variant))
                            <img src="{{ $photo }}" alt="{{ $variant->product->name }}" width="120"
                                style="display: block; max-width: 100%; height: auto; margin: 16px auto;">
                            @endif

                            <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0"
                                style="width: 100%; margin: 20px 0; border-collapse: collapse;">
                                <tr>
                                    <td
                                        style="padding: 8px 0; border-bottom: 1px solid #e5e7eb; font-size: 14px; color: #6b7280;">
                                        Mã SKU</td>
                                    <td align="right"
                                        style="padding: 8px 0; border-bottom: 1px solid #e5e7eb; font-size: 14px; color: #1f2937;">
                                        {{ $variant->sku }}
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        style="padding: 8px 0; border-bottom: 1px solid #e5e7eb; font-size: 14px; color: #6b7280;">
                                        Số lượng hiện có</td>
                                    <td align="right"
                                        style="padding: 8px 0; border-bottom: 1px solid #e5e7eb; font-size: 14px; color: #1f2937;">
                                        {{ $variant->stock }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-size: 14px; color: #6b7280;">Giá bán</td>
                                    <td align="right"
                                        style="padding: 8px 0; font-size: 16px; font-weight: bold; color: #1f2937;">
                                        {{ number_format((float) ($variant->sale_price ?? $variant->price), 0, ',', '.') }}
                                        ₫
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" align="center"
                                style="margin: 28px auto; border-collapse: collapse;">
                                <tr>
                                    <td align="center" bgcolor="#c2410c"
                                        style="border-radius: 6px; background-color: #c2410c;">
                                        <a href="{{ url('/products/'.$variant->product?->slug) }}"
                                            style="display: inline-block; padding: 13px 24px; border: 1px solid #c2410c; border-radius: 6px; color: #ffffff; font-size: 16px; font-weight: bold; text-decoration: none;">Xem
                                            sản phẩm</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #6b7280; text-align:center;">
                                Bạn nhận được email
                                này vì đã đăng ký nhận thông báo khi sản phẩm có hàng.</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" bgcolor="#f9fafb"
                            style="padding: 20px 24px; border-top: 1px solid #e5e7eb; background-color: #f9fafb;">
                            <p style="margin: 0 0 8px; font-size: 14px; font-weight: bold; color: #374151;">Cảm ơn bạn
                                đã quan tâm!</p>
                            <a href="{{ url('/') }}"
                                style="font-size: 13px; color: #c2410c; text-decoration: underline;">minhthai.shop</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>