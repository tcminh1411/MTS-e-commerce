<?php

use App\Models\User;
use App\Notifications\AdminActivityNotification;
use Illuminate\Support\Facades\DB;

if (! function_exists('notifyAdmins')) {
    function notifyAdmins(string $title, string $message, string $url = '#', ?string $permission = null): void
    {
        $actor = auth()->user()?->full_name ?? 'Hệ thống';
        $actorId = auth()->id();
        DB::afterCommit(function () use ($title, $message, $url, $permission, $actor, $actorId) {
            $admins = User::query()
                ->where('status', 'active')
                ->with(['roles.permissions', 'permissions'])
                ->whereHas('roles', fn ($query) => $query->whereIn('name',
                    $permission ? ['admin', 'staff', 'sales', 'catalog', 'warehouse'] : ['admin', 'staff', 'sales']
                ))
                ->get();

            foreach ($admins as $admin) {
                // Không tự thông báo cho chính mình
                if ($admin->id === $actorId || ($permission && ! $admin->can($permission))) {
                    continue;
                }

                $admin->notify(new AdminActivityNotification($title, $message, $url, $actor));
            }
        });
    }
}
