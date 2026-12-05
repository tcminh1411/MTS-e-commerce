<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddressService
{
    public function saveFromCheckout(User $user, array $data, array $addressData): void
    {
        if (blank($data['shipping_address'])) {
            return;
        }

        DB::transaction(function () use ($user, $data, $addressData): void {
            $exists = $user->addresses()
                ->where('address_line', $data['shipping_address'])
                ->exists();

            if ($exists) {
                return;
            }

            $isFirst = $user->addresses()->count() === 0;
            $user->addresses()->create([
                'label' => $addressData['new_label'] ?? null,
                'recipient_name' => $data['recipient_name'],
                'recipient_phone' => $data['recipient_phone'],
                'address_line' => ($addressData['new_address_line'] ?? null) ?: $data['shipping_address'],
                'ward' => $addressData['new_ward'] ?? null,
                'district' => $addressData['new_district'] ?? null,
                'province' => $addressData['new_province'] ?? null,
                'is_default' => $isFirst,
            ]);
        });
    }
}
