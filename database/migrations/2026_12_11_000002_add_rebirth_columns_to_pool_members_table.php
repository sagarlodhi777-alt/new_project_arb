<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add pool position tracking, V4 $40 re-topup metadata, and rebirth ID fields.
     */
    public function up(): void
    {
        if (!Schema::hasTable('pool_members')) {
            return;
        }

        Schema::table('pool_members', function (Blueprint $table) {
            if (!Schema::hasColumn('pool_members', 'position_code')) {
                $table->string('position_code', 255)->nullable()->after('memberid')->index();
            }
            if (!Schema::hasColumn('pool_members', 'parent_position_code')) {
                $table->string('parent_position_code', 255)->nullable()->after('parent_memberid')->index();
            }
            if (!Schema::hasColumn('pool_members', 'is_rebirth')) {
                $table->boolean('is_rebirth')->default(false)->after('status');
            }
            if (!Schema::hasColumn('pool_members', 'rebirth_index')) {
                $table->unsignedInteger('rebirth_index')->default(0)->after('is_rebirth');
            }
            if (!Schema::hasColumn('pool_members', 'source_pool_member_id')) {
                $table->unsignedBigInteger('source_pool_member_id')->nullable()->after('rebirth_index')->index();
            }
            if (!Schema::hasColumn('pool_members', 'source_position_code')) {
                $table->string('source_position_code', 255)->nullable()->after('source_pool_member_id');
            }
            if (!Schema::hasColumn('pool_members', 'entry_amount')) {
                $table->decimal('entry_amount', 10, 2)->default(20.00)->after('source_position_code');
            }
            if (!Schema::hasColumn('pool_members', 'retopup_amount')) {
                $table->decimal('retopup_amount', 10, 2)->default(0.00)->after('reward_amount');
            }
            if (!Schema::hasColumn('pool_members', 'retopup_triggered')) {
                $table->boolean('retopup_triggered')->default(false)->after('retopup_amount');
            }
            if (!Schema::hasColumn('pool_members', 'retopup_at')) {
                $table->timestamp('retopup_at')->nullable()->after('retopup_triggered');
            }
        });

        DB::table('pool_members')
            ->whereNull('position_code')
            ->update(['position_code' => DB::raw('memberid')]);

        DB::table('pool_members')
            ->whereNull('parent_position_code')
            ->whereNotNull('parent_memberid')
            ->update(['parent_position_code' => DB::raw('parent_memberid')]);

        if ($this->hasIndex('pool_members', 'pool_members_pool_code_memberid_unique')) {
            Schema::table('pool_members', function (Blueprint $table) {
                $table->dropUnique('pool_members_pool_code_memberid_unique');
            });
        }

        if (!$this->hasIndex('pool_members', 'pool_members_pool_code_position_code_unique')) {
            Schema::table('pool_members', function (Blueprint $table) {
                $table->unique(['pool_code', 'position_code'], 'pool_members_pool_code_position_code_unique');
            });
        }
    }

    /**
     * Reverse rebirth and re-topup schema changes.
     */
    public function down(): void
    {
        if (!Schema::hasTable('pool_members')) {
            return;
        }

        if ($this->hasIndex('pool_members', 'pool_members_pool_code_position_code_unique')) {
            Schema::table('pool_members', function (Blueprint $table) {
                $table->dropUnique('pool_members_pool_code_position_code_unique');
            });
        }

        Schema::table('pool_members', function (Blueprint $table) {
            $columns = [
                'position_code',
                'parent_position_code',
                'is_rebirth',
                'rebirth_index',
                'source_pool_member_id',
                'source_position_code',
                'entry_amount',
                'retopup_amount',
                'retopup_triggered',
                'retopup_at',
            ];
            foreach ($columns as $col) {
                if (Schema::hasColumn('pool_members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]))->isNotEmpty();
        }

        if ($driver === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('{$table}')"))
                ->contains(fn ($idx) => ($idx->name ?? '') === $indexName);
        }

        return false;
    }
};
