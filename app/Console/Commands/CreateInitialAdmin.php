<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateInitialAdmin extends Command
{
    protected $signature = 'admin:bootstrap';

    protected $description = 'Tạo tài khoản quản trị đầu tiên trên hệ thống mới';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Cần nhập thông tin trực tiếp trong terminal.');

            return self::FAILURE;
        }

        $email = trim((string) $this->ask('Email'));
        $password = $this->secret('Mật khẩu', false);
        $confirmation = $this->secret('Nhập lại mật khẩu', false);
        if (Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
        ])->fails() || $password !== $confirmation || strlen($password) > 72) {
            $this->error('Kiểm tra email và hai lần nhập mật khẩu (ít nhất 12 ký tự, tối đa 72 byte).');

            return self::FAILURE;
        }

        $created = DB::transaction(function () use ($email, $password) {
            $role = Role::whereName('admin')->whereGuardName('web')->lockForUpdate()->first();
            if (! $role || User::withTrashed()->role($role)->exists() || User::withTrashed()->whereEmail($email)->exists()) {
                return false;
            }
            $user = User::create(['full_name' => 'Quản trị viên', 'email' => $email, 'password' => Hash::make($password), 'status' => 'active']);
            $user->assignRole($role);

            return true;
        });
        if (! $created) {
            $this->error('Kiểm tra vai trò admin, quản trị viên hiện có và email đã đăng ký.');

            return self::FAILURE;
        }
        $this->info('Đã tạo quản trị viên.');

        return self::SUCCESS;
    }
}
