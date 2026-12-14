@php
    $unreadCount = auth()->user()->notifications()
        ->where('type', \App\Notifications\AdminActivityNotification::class)
        ->whereNull('read_at')->count();
@endphp
<script>
function mtsAdminInbox(initialCount, endpoint, readAllUrl) {
    return {
        open: false, unread: initialCount, items: [], filter: 'all', next: null,
        loading: false, saving: false, polling: false, error: '', timer: null, incoming: false,
        init() {
            this.timer = setInterval(() => this.refreshCount(), 30000);
        },
        destroy() { clearInterval(this.timer); },
        async request(url, method = 'GET') {
            const headers = { Accept: 'application/json' };
            if (method === 'POST') {
                headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
            }
            const response = await fetch(url, { method, headers, cache: 'no-store', credentials: 'same-origin' });
            if (!response.ok) throw new Error(String(response.status));
            return response.json();
        },
        async refreshCount() {
            if (document.hidden || this.loading || this.saving || this.polling) return;
            this.polling = true;
            const before = this.unread;
            try {
                const data = await this.request(endpoint + '?count_only=1');
                if (this.loading || this.saving || before !== this.unread) return;
                if (this.open && data.unread !== before) this.incoming = true;
                this.unread = data.unread;
            } catch {
                // Lần sau sẽ thử lại, giữ nguyên số đếm khi mất kết nối.
            } finally { this.polling = false; }
        },
        toggle() {
            this.open = !this.open;
            if (this.open) this.load(this.filter);
        },
        async load(filter, more = false) {
            if (this.loading || this.saving) return;
            this.loading = true;
            this.error = '';
            const params = new URLSearchParams({ filter });
            if (more && this.next) params.set('cursor', this.next);
            try {
                const data = await this.request(endpoint + '?' + params);
                this.items = more ? this.items.concat(data.items) : data.items;
                this.filter = filter;
                this.unread = data.unread;
                this.next = data.next;
                if (!more) {
                    this.incoming = false;
                    this.$refs.list.scrollTop = 0;
                }
            } catch {
                this.error = 'Không tải được thông báo. Vui lòng thử lại.';
            } finally { this.loading = false; }
        },
        async mark(item = null, follow = false) {
            if (this.saving || this.loading) return;
            this.saving = true;
            this.error = '';
            try {
                if (!item || item.unread) {
                    const data = await this.request(item ? item.readUrl : readAllUrl, 'POST');
                    this.unread = data.unread;
                    if (item) item.unread = false;
                    else {
                        this.items.forEach(row => row.unread = false);
                        this.incoming = data.unread > 0;
                    }
                    if (this.filter === 'unread') {
                        this.items = this.items.filter(row => row.unread);
                        if (!item) this.next = null;
                    }
                }
                if (follow && item?.url) window.location.assign(item.url);
            } catch {
                this.error = 'Chưa lưu được trạng thái đọc. Hãy thử lại hoặc tải lại trang.';
            } finally { this.saving = false; }
        },
        category(item) {
            const path = item.url || '';
            if (path.includes('/orders/returns')) return 'Trả hàng';
            if (path.includes('/orders')) return 'Đơn hàng';
            if (path.includes('/import_receipts')) return 'Nhập kho';
            if (path.includes('/products')) return 'Sản phẩm';
            return 'Hệ thống';
        }
    };
}
</script>
<div class="fixed right-2 top-1 z-[60] lg:left-[calc(50%+2.5rem)] lg:right-auto lg:top-2 lg:-translate-x-1/2"
    x-data="mtsAdminInbox({{ $unreadCount }}, '{{ route('admin.notifications.index', [], false) }}', '{{ route('admin.notifications.read-all', [], false) }}')"
    x-on:click.outside="open = false" x-on:visibilitychange.document="refreshCount()"
    x-on:keydown.escape.window="if (open) { open = false; $refs.bell.focus() }">
    <button type="button" x-ref="bell" x-on:click="toggle()" x-bind:aria-expanded="open"
        aria-controls="mts-notification-list" aria-label="Thông báo"
        class="relative flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-700 shadow-sm hover:bg-indigo-50 focus-visible:ring-2 focus-visible:ring-indigo-500">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 20a2.2 2.2 0 0 0 4 0"/>
        </svg>
        <span x-show="unread > 0" x-text="unread > 99 ? '99+' : unread" aria-live="polite"
            class="absolute -right-1 -top-1 min-w-5 rounded-full bg-red-600 px-1 text-[11px] font-bold leading-5 text-white">{{ $unreadCount > 99 ? '99+' : ($unreadCount ?: '') }}</span>
    </button>
    <section id="mts-notification-list" aria-label="Thông báo quản trị" x-show="open" style="display:none"
        class="absolute right-0 top-full mt-2 flex max-h-[min(36rem,calc(100dvh-4rem))] w-[min(25rem,calc(100vw-1rem))] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white text-gray-900 shadow-xl lg:left-1/2 lg:right-auto lg:-translate-x-1/2">
        <div class="shrink-0 border-b border-gray-200 px-4 pt-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold">Thông báo</h2>
                <button type="button" x-on:click="mark()" x-bind:disabled="!unread || saving || loading"
                    class="py-2 text-xs font-semibold text-indigo-700 hover:underline disabled:text-gray-400">Đọc tất cả</button>
            </div>
            <div class="mt-1 flex items-center gap-4 text-sm font-medium">
                <button type="button" x-on:click="load('all')" x-bind:aria-pressed="filter === 'all'"
                    class="border-b-2 border-transparent py-2.5 text-gray-500 aria-pressed:border-indigo-600 aria-pressed:text-indigo-700">Tất cả</button>
                <button type="button" x-on:click="load('unread')" x-bind:aria-pressed="filter === 'unread'"
                    class="border-b-2 border-transparent py-2.5 text-gray-500 aria-pressed:border-indigo-600 aria-pressed:text-indigo-700">
                    Chưa đọc <span class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700" x-text="unread"></span>
                </button>
                <button type="button" class="ml-auto p-2 text-gray-600 hover:text-indigo-700" aria-label="Làm mới" x-on:click="load(filter)">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 5v6h-6M20 11a8 8 0 1 0-1 5"/>
                    </svg>
                </button>
            </div>
        </div>
        <button type="button" x-show="incoming" x-on:click="load(filter)" class="shrink-0 bg-indigo-100 p-2 text-xs font-semibold text-indigo-800">Có cập nhật · Tải lại danh sách</button>
        <div x-ref="list" class="min-h-0 overflow-y-auto overscroll-contain" x-bind:aria-busy="loading">
            <p role="alert" x-show="error" x-text="error" class="p-4 text-sm text-red-700"></p>
            <template x-for="item in items" x-bind:key="item.id">
                <div class="flex items-center border-b border-gray-100 hover:bg-gray-50" x-bind:class="item.unread && 'bg-indigo-50'">
                    <button type="button" x-on:click="mark(item, true)" x-bind:disabled="loading || saving"
                        class="min-w-0 flex-1 px-4 py-3 text-left [overflow-wrap:anywhere]">
                        <span class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                            <span x-text="category(item)" class="font-semibold text-indigo-700"></span>
                            <span x-text="item.time" class="text-gray-500"></span>
                        </span>
                        <span class="mt-1 block text-sm" x-bind:class="item.unread ? 'font-bold' : 'font-medium'" x-text="item.title"></span>
                        <span class="mt-0.5 block text-sm text-gray-700" x-text="item.message"></span>
                        <span class="mt-1 block text-xs text-gray-500" x-show="item.actor" x-text="item.actor"></span>
                    </button>
                    <button type="button" x-show="item.unread" x-on:click="mark(item)" x-bind:disabled="saving || loading"
                        title="Đánh dấu đã đọc" x-bind:aria-label="'Đánh dấu đã đọc: ' + item.title"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-indigo-700 hover:bg-indigo-100">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 3 3 5-6"/>
                        </svg>
                    </button>
                </div>
            </template>
            <p role="status" x-show="loading" class="p-4 text-center text-sm text-gray-500">Đang tải…</p>
            <p x-show="!loading && !error && !items.length && !next" class="px-4 py-8 text-center text-sm text-gray-600"
                x-text="filter === 'unread' ? 'Bạn đã đọc hết thông báo.' : 'Chưa có thông báo nào.'"></p>
            <button type="button" x-show="next && !loading" x-on:click="load(filter, true)"
                class="w-full p-3 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Xem thêm</button>
        </div>
    </section>
</div>
