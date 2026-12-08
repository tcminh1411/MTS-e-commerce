<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Support\Shipping\ProvinceRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AddressController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'address_line' => ['required', 'string', 'max:500'],
            'ward' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['required', 'string', Rule::in(ProvinceRegistry::all())],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'province.required' => 'Vui lòng chọn Tỉnh / Thành phố.',
            'province.in' => 'Tỉnh / Thành phố không hợp lệ.',
        ]);
        $data['user_id'] = Auth::id();
        $data['is_default'] = $request->boolean('is_default');

        $address = DB::transaction(function () use ($data) {
            if ($data['is_default']) {
                Address::where('user_id', $data['user_id'])->update(['is_default' => false]);
            }
            // Địa chỉ đầu tiên tự thành mặc định
            if (Address::where('user_id', $data['user_id'])->count() === 0) {
                $data['is_default'] = true;
            }

            return Address::create($data);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'address' => [
                    'id' => $address->id,
                    'label' => $address->label,
                    'recipient_name' => $address->recipient_name,
                    'full_address' => $address->full_address,
                    'province' => $address->resolvedProvince(),
                ],
            ], 201);
        }

        // Nếu tạo từ checkout thì quay lại checkout
        if ($request->input('from') === 'checkout') {
            return back()->with('status', 'Đã thêm địa chỉ mới.');
        }

        return back()->with('status', 'Đã thêm địa chỉ.');
    }

    public function setDefault(Address $address)
    {
        abort_if($address->user_id !== Auth::id(), 403);
        DB::transaction(function () use ($address) {
            Address::where('user_id', Auth::id())->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('status', 'Đã đặt địa chỉ mặc định.');
    }

    public function destroy(Address $address)
    {
        abort_if($address->user_id !== Auth::id(), 403);

        DB::transaction(function () use ($address): void {
            $wasDefault = (bool) $address->is_default;
            $address->delete();

            if ($wasDefault) {
                Address::where('user_id', Auth::id())
                    ->latest('id')
                    ->first()
                    ?->update(['is_default' => true]);
            }
        });

        return back()->with('status', 'Đã xóa địa chỉ.');
    }
}
