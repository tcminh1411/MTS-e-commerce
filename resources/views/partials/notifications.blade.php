{{-- Chuyển flash message và lỗi validate của server thành thông báo trên màn hình (xử lý bởi resources/js/form-feedback.js). --}}
@php
    $notifications = [];
    $successStyle = session('notify_style', 'toast');
    $statusMessages = [
        'password-updated' => 'Đã lưu mật khẩu mới.',
        'profile-updated' => 'Đã lưu thông tin tài khoản.',
        'verification-link-sent' => 'Liên kết xác minh mới đã được gửi đến email của bạn.',
    ];

    foreach (['success' => $successStyle, 'warning' => 'toast', 'info' => 'pill'] as $key => $style) {
        if (is_string(session($key))) {
            $notifications[] = ['type' => $key, 'style' => $style, 'message' => session($key)];
        }
    }

    if (is_string(session('status'))) {
        $notifications[] = [
            'type' => 'success',
            'style' => 'pill',
            'message' => $statusMessages[session('status')] ?? session('status'),
        ];
    }

    if (is_string(session('error'))) {
        $notifications[] = ['type' => 'error', 'style' => 'toast', 'message' => session('error')];
    }

    $validationMessages = isset($errors)
        ? collect($errors->getBags())->flatMap(fn ($bag) => $bag->all())->unique()->take(4)
        : collect();

    foreach ($validationMessages as $message) {
        $notifications[] = ['type' => 'error', 'style' => 'toast', 'message' => $message];
    }
@endphp

@if ($notifications !== [])
    <div id="nt-flash" hidden>
        @foreach ($notifications as $notification)
            <p data-type="{{ $notification['type'] }}" data-style="{{ $notification['style'] }}">{{ $notification['message'] }}</p>
        @endforeach
    </div>
@endif
