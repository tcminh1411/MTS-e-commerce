@extends('layouts.admin')
@section('title', 'Chỉnh sửa phiếu nhập')
@section('page_title', 'Chỉnh sửa phiếu ' . $receipt->code)

@section('content')
<x-admin.form-page :title="'Chỉnh sửa phiếu ' . $receipt->code" :back-url="route('admin.import_receipts.index')" wide>
    <div x-data="{
        showConfirm: @js((bool) session()->pull('open_confirm', false)),
        showCancel: false,
        showUnsaved: false,
        formEl: null,
        baseline: '',
        init() {
            this.formEl = document.getElementById('receipt-form');
            if (this.formEl) {
                // Chụp baseline sau khi Alpine render xong các dòng chi tiết (x-for)
                setTimeout(() => { this.baseline = this.serializeForm(); }, 0);
            }
        },
        serializeForm() {
            if (!this.formEl) return '';
            const fd = new FormData(this.formEl);
            const parts = [];
            for (const [k, v] of fd.entries()) {
                parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
            }
            return parts.join('&');
        },
        isDirty() {
            return this.formEl ? this.serializeForm() !== this.baseline : false;
        },
        openConfirm() {
            if (this.isDirty()) {
                this.showUnsaved = true;   // Có thay đổi chưa lưu, hỏi trước
            } else {
                this.showConfirm = true;   // Không thay đổi, xác nhận như bình thường
            }
        },
        saveAndContinue() {
            this.showUnsaved = false;
            if (!this.formEl.checkValidity()) {
                this.formEl.reportValidity();
                return;
            }
            const flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'then_confirm';
            flag.value = '1';
            this.formEl.appendChild(flag);
            this.formEl.requestSubmit();   // Lưu xong server redirect lại và mở modal xác nhận
        },
        discardAndClose() {
            this.showUnsaved = false;      // Không lưu, hủy thao tác xác nhận
        },
     }">
        <div class="flex flex-wrap justify-end gap-2 mb-3 sm:mb-4 flex-col sm:flex-row sm:justify-end">
            @if ($receipt->isDraft() && auth()->user()->can('import-receipt.approve'))
            <button type="button" @click="openConfirm()"
                class="shrink-0 rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Xác nhận nhập kho
            </button>
            @endif

            @if ($receipt->isCompleted() && auth()->user()->can('import-receipt.cancel'))
            <button type="button" @click="showCancel = true"
                class="shrink-0 rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Huỷ phiếu
            </button>
            @endif
        </div>

        @if ($receipt->isCompleted())
        <div class="mb-3 sm:mb-4 p-3 rounded-lg sm:rounded-xl bg-yellow-100 text-yellow-800 text-xs sm:text-sm">
            Phiếu này đã nhập kho, không được chỉnh sửa và không được xóa nữa. Nếu sai, chỉ được Huỷ phiếu để đảo tồn
            kho.
        </div>
        @elseif ($receipt->isCancelled())
        <div class="mb-3 sm:mb-4 p-3 rounded-lg sm:rounded-xl bg-gray-100 text-gray-700 text-xs sm:text-sm">
            Phiếu này đã bị huỷ, không được chỉnh sửa nữa.
        </div>
        @endif

        @if ($receipt->isDraft())
        <form id="receipt-form" method="POST" action="{{ route('admin.import_receipts.update', $receipt) }}">
            @csrf
            @method('PUT')
            @include('admin.import_receipts._form', ['receipt' => $receipt])
        </form>
        @else
        <div class="pointer-events-none opacity-60">
            @include('admin.import_receipts._form', ['receipt' => $receipt])
        </div>
        @endif

        {{-- Modal: Thay đổi chưa lưu --}}
        <div x-show="showUnsaved" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showUnsaved = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Phiếu có thay đổi chưa lưu</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Bạn đã chỉnh sửa phiếu <span class="font-semibold">{{ $receipt->code }}</span> nhưng chưa lưu.
                    Bạn có muốn lưu phiếu trước khi xác nhận nhập kho không?
                </p>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="discardAndClose()"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Không lưu
                    </button>
                    <button type="button" @click="saveAndContinue()"
                        class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Lưu phiếu
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal: Xác nhận nhập kho --}}
        <div x-show="showConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showConfirm = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Xác nhận nhập kho?</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Sau bước này phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ được nhập kho và <span
                        class="font-semibold text-red-600">không sửa được nữa</span>.
                </p>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="showConfirm = false"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Hủy
                    </button>
                    <form method="POST" action="{{ route('admin.import_receipts.confirm', $receipt) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Đồng ý, nhập kho
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal: Huỷ phiếu --}}
        <div x-show="showCancel" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showCancel = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Huỷ phiếu nhập?</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Huỷ phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ đảo tồn kho về như trước khi
                    nhập.
                </p>
                <form method="POST" action="{{ route('admin.import_receipts.cancel', $receipt) }}">
                    @csrf
                    <x-admin.input name="reason" placeholder="Lý do huỷ (bắt buộc)" required
                        class="mt-4 w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                    <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                        <button type="button" @click="showCancel = false"
                            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Hủy
                        </button>
                        <button type="submit" class="rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Đồng ý huỷ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin.form-page>
@endsection