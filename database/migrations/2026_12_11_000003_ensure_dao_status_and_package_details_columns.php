<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure member_details has DAO columns for all environments and backfill
     * dao_status = 1 + package_details ('Normal' / 'DAO') from active records.
     */
    public function up(): void
    {
        if (Schema::hasTable('member_details')) {
            Schema::table('member_details', function (Blueprint $table) {
                if (!Schema::hasColumn('member_details', 'dao_status')) {
                    $table->integer('dao_status')->default(0);
                }
                if (!Schema::hasColumn('member_details', 'dao_package')) {
                    $table->decimal('dao_package', 12, 2)->default(0.00);
                }
                if (!Schema::hasColumn('member_details', 'dao_self_biz')) {
                    $table->decimal('dao_self_biz', 12, 2)->default(0.00);
                }
                if (!Schema::hasColumn('member_details', 'dao_team_biz')) {
                    $table->decimal('dao_team_biz', 12, 2)->default(0.00);
                }
            });

            DB::table('member_details')
                ->where('dao_package', '>', 0)
                ->where('dao_status', '!=', 1)
                ->update(['dao_status' => 1]);
        }

        if (!Schema::hasTable('package_details')) {
            return;
        }

        // Normalize legacy activation type labels into 'Normal'
        DB::table('package_details')
            ->whereIn('package_type', ['Activaction', 'Staking'])
            ->update(['package_type' => 'Normal']);

        // Backfill active DAO records into package_details ('DAO') and ensure dao_status = 1
        if (Schema::hasTable('dao_details')) {
            $activeDaos = DB::table('dao_details')->where('status', 'Active')->get();
            foreach ($activeDaos as $dao) {
                DB::table('member_details')
                    ->where('memberid', $dao->memberid)
                    ->where('dao_status', '!=', 1)
                    ->update(['dao_status' => 1]);

                $exists = DB::table('package_details')
                    ->where('memberid', $dao->memberid)
                    ->where('package_type', 'DAO')
                    ->where('status', 'Active')
                    ->exists();

                if (!$exists) {
                    $timestamp = $dao->invest_date ?? $dao->created_at ?? now();
                    DB::table('package_details')->insert([
                        'txn_date' => $timestamp,
                        'order_id' => 'DAO' . str_pad((string) $dao->id, 6, '0', STR_PAD_LEFT),
                        'memberid' => $dao->memberid,
                        'activated_by' => $dao->activated_by ?? 'User',
                        'package' => 'DAO',
                        'package_type' => 'DAO',
                        'package_value' => (int) round((float) ($dao->invest_amount ?: $dao->package ?: 1250)),
                        'payment_mode' => 'Fund Wallet',
                        'status' => 'Active',
                        'activated_at' => $timestamp,
                        'created_at' => $dao->created_at ?? now(),
                        'updated_at' => $dao->updated_at ?? now(),
                    ]);
                }
            }
        }

        // Backfill active Normal member packages that don't yet have a Normal row in package_details
        if (Schema::hasTable('member_details')) {
            $activeMembers = DB::table('member_details')
                ->where('status', 'Active')
                ->where('package', '>', 0)
                ->get();

            foreach ($activeMembers as $member) {
                $hasNormalPkg = DB::table('package_details')
                    ->where('memberid', $member->memberid)
                    ->where('package_type', '!=', 'DAO')
                    ->exists();

                if (!$hasNormalPkg) {
                    $timestamp = $member->activated_at ?? $member->created_at ?? now();
                    DB::table('package_details')->insert([
                        'txn_date' => $timestamp,
                        'order_id' => 'NRM' . str_pad((string) $member->id, 6, '0', STR_PAD_LEFT),
                        'memberid' => $member->memberid,
                        'activated_by' => $member->activated_by ?? 'User',
                        'package' => (string) $member->package,
                        'package_type' => 'Normal',
                        'package_value' => (int) $member->package,
                        'payment_mode' => 'Fund Wallet',
                        'status' => 'Active',
                        'activated_at' => $timestamp,
                        'created_at' => $timestamp,
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse only columns added by this migration if needed.
     */
    public function down(): void
    {
        // Intentionally left non-destructive for pre-existing live columns and backfilled records.
    }
};
