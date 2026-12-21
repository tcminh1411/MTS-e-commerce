<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const EXISTING = [
        ['products', 'created_by'],
        ['import_receipts', 'created_by'],
        ['import_receipts', 'confirmed_by'],
    ];

    private const ADDED = [
        'orders' => 'processed_by_admin_id',
        'reviews' => 'moderated_by_admin_id',
        'order_status_history' => 'changed_by_admin_id',
        'stock_movements' => 'created_by_admin_id',
        'return_requests' => 'processed_by_admin_id',
    ];

    public function up(): void
    {
        // Kiểm tra cấu trúc trước DDL vì MySQL có thể commit từng ALTER TABLE.
        foreach ([...self::EXISTING, ['return_requests', 'processed_by_user_id']] as [$table, $column]) {
            $fk = collect(Schema::getForeignKeys($table))->first(fn ($key) => $key['columns'] === [$column]);
            if (($fk['foreign_table'] ?? null) !== 'users' || $fk['foreign_columns'] !== ['id']) {
                throw new RuntimeException("Cần kiểm tra khóa ngoại $table.$column trước khi nâng cấp.");
            }
        }

        Schema::create('admins', function (Blueprint $t) {
            $t->unsignedBigInteger('user_id')->primary();
            $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $t->string('employee_code', 50)->unique();
            $t->timestamps();
        });

        // Giữ cả hồ sơ người đã nghỉ việc nếu chứng từ còn tham chiếu.
        $staff = DB::table('model_has_roles as mr')
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->where('mr.model_type', (new \App\Models\User)->getMorphClass())
            ->where('r.guard_name', 'web')
            ->whereIn('r.name', ['admin', 'staff', 'warehouse', 'sales', 'catalog'])
            ->select('mr.model_id');

        foreach ([...self::EXISTING, ['return_requests', 'processed_by_user_id']] as [$table, $column]) {
            $staff->union(DB::table($table)->whereNotNull($column)->select($column));
        }

        DB::table('users')->whereIn('id', $staff)->select('id')->chunkById(500, function ($users) {
            $now = now();
            DB::table('admins')->insert($users->map(fn ($user) => [
                'user_id' => $user->id, 'employee_code' => 'NV-'.$user->id,
                'created_at' => $now, 'updated_at' => $now,
            ])->all());
        });

        foreach (self::EXISTING as [$table, $column]) {
            $this->redirectForeign($table, $column, true);
        }

        foreach (self::ADDED as $table => $column) {
            Schema::table($table, function (Blueprint $t) use ($column) {
                $t->foreignId($column)->nullable()->constrained('admins', 'user_id')->nullOnDelete();
            });
        }

        $this->moveProcessor('processed_by_user_id', 'processed_by_admin_id');
        // Không đoán vai trò tại thời điểm ghi lịch sử cũ từ vai trò hiện nay.
    }

    private function actorColumns(): array
    {
        return [
            ['order_status_history', 'changed_by_user_id', 'changed_by_admin_id'],
            ['stock_movements', 'created_by_user_id', 'created_by_admin_id'],
        ];
    }

    private function moveProcessor(string $previous, string $next): void
    {
        DB::table('return_requests')->whereNotNull($previous)->update([$next => DB::raw($previous)]);
        Schema::table('return_requests', fn (Blueprint $t) => $t->dropConstrainedForeignId($previous));
    }

    private function redirectForeign(string $table, string $column, bool $up): void
    {
        $target = $up ? 'admins' : 'users';
        $key = $up ? 'user_id' : 'id';
        if (DB::getDriverName() === 'mysql') {
            $fk = collect(Schema::getForeignKeys($table))->first(fn ($key) => $key['columns'] === [$column]);
            $old = str_replace('`', '``', $fk['name']);
            $new = $up ? "{$table}_{$column}_admin_fk" : "{$table}_{$column}_foreign";
            DB::statement("ALTER TABLE `$table` DROP FOREIGN KEY `$old`, ADD CONSTRAINT `$new` FOREIGN KEY (`$column`) REFERENCES `$target` (`$key`) ON DELETE SET NULL");
            return;
        }

        Schema::table($table, function (Blueprint $t) use ($column, $target, $key) {
            $t->dropForeign([$column]);
            $t->foreign($column)->references($key)->on($target)->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach ($this->actorColumns() as [$table, $user, $admin]) {
            DB::table($table)->whereNotNull($admin)->whereNull($user)->update([$user => DB::raw($admin)]);
        }
        Schema::table('return_requests', function (Blueprint $t) {
            $t->foreignId('processed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
        $this->moveProcessor('processed_by_admin_id', 'processed_by_user_id');
        foreach (self::ADDED as $table => $column) {
            if ($table !== 'return_requests') {
                Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId($column));
            }
        }
        foreach (self::EXISTING as [$table, $column]) {
            $this->redirectForeign($table, $column, false);
        }
        Schema::drop('admins');
    }
};
