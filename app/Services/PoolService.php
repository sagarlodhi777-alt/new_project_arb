<?php

namespace App\Services;

use App\Models\MemberDetail;
use App\Models\PoolMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Global Single-Leg Autopool with FIFO batch placement (V1 -> V2 -> V3 -> V4).
 *
 * Capacities and rewards:
 * - V1: 5 entries under an ID => $10, promotes to V2
 * - V2: 4 entries under an ID => $20, promotes to V3
 * - V3: 3 entries under an ID => $30, promotes to V4
 * - V4: 2 entries under an ID => $50
 */
class PoolService
{
    public const POOLS = [
        'V1' => ['required' => 5, 'reward' => 10.00, 'next' => 'V2', 'title' => 'V1 Pool'],
        'V2' => ['required' => 4, 'reward' => 20.00, 'next' => 'V3', 'title' => 'V2 Pool'],
        'V3' => ['required' => 3, 'reward' => 30.00, 'next' => 'V4', 'title' => 'V3 Pool'],
        'V4' => ['required' => 2, 'reward' => 50.00, 'next' => null, 'title' => 'V4 Pool'],
    ];

    /**
     * Place a newly activated member into the V1 global single-leg autopool queue.
     * Idempotent: calling multiple times for the same member will not duplicate entries.
     */
    public function enterV1Pool(?string $memberid): void
    {
        if (empty($memberid) || !Schema::hasTable('pool_members')) {
            return;
        }

        DB::transaction(function () use ($memberid) {
            if (!PoolMember::where('pool_code', 'V1')->lockForUpdate()->exists()) {
                $company = MemberDetail::where('sponsorid', 'Root')->orderBy('id')->first();
                if ($company && $company->memberid !== $memberid) {
                    $this->enqueueBatch([$company->memberid => 'V1']);
                }
            }

            $this->enqueueBatch([$memberid => 'V1']);
        });
    }

    /**
     * Process FIFO pool placements iteratively so V1 -> V2 -> V3 -> V4 promotions
     * execute safely inside the active transaction.
     *
     * @param array<string, string> $initialMap memberid => poolCode
     */
    private function enqueueBatch(array $initialMap): void
    {
        $queue = [];
        foreach ($initialMap as $mid => $code) {
            $queue[] = ['memberid' => $mid, 'pool' => $code];
        }

        while (!empty($queue)) {
            $item = array_shift($queue);
            $mid = $item['memberid'];
            $code = $item['pool'];

            if (!isset(self::POOLS[$code])) {
                continue;
            }

            $alreadyExists = PoolMember::where('pool_code', $code)
                ->where('memberid', $mid)
                ->lockForUpdate()
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $config = self::POOLS[$code];
            $nextQueueNo = ((int) PoolMember::where('pool_code', $code)->lockForUpdate()->max('queue_no')) + 1;

            $parent = PoolMember::where('pool_code', $code)
                ->where('status', 'Waiting')
                ->whereColumn('filled_slots', '<', 'required_slots')
                ->orderBy('queue_no')
                ->lockForUpdate()
                ->first();

            PoolMember::create([
                'pool_code' => $code,
                'queue_no' => $nextQueueNo,
                'memberid' => $mid,
                'parent_pool_id' => $parent?->id,
                'parent_memberid' => $parent?->memberid,
                'slot_no' => $parent ? ((int) $parent->filled_slots + 1) : null,
                'required_slots' => $config['required'],
                'filled_slots' => 0,
                'reward_amount' => $config['reward'],
                'status' => 'Waiting',
            ]);

            if ($parent) {
                $parent->filled_slots = (int) $parent->filled_slots + 1;

                if ($parent->filled_slots >= $parent->required_slots) {
                    $parent->status = 'Qualified';
                    $parent->qualified_at = now();
                    $parent->save();

                    $this->recordSingleLegIncomeIfTableExists($parent, $code, $config['reward']);

                    if ($config['next'] !== null) {
                        $queue[] = ['memberid' => $parent->memberid, 'pool' => $config['next']];
                    }
                } else {
                    $parent->save();
                }
            }
        }
    }

    private function recordSingleLegIncomeIfTableExists(PoolMember $qualifiedRow, string $poolCode, float $reward): void
    {
        if (!Schema::hasTable('global_single_leg_incomes')) {
            return;
        }

        $row = [
            'memberid' => $qualifiedRow->memberid,
            'amount' => $reward,
            'status' => 'Paid',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('global_single_leg_incomes', 'level')) {
            $row['level'] = $poolCode;
        } elseif (Schema::hasColumn('global_single_leg_incomes', 'rank')) {
            $row['rank'] = $poolCode;
        }

        DB::table('global_single_leg_incomes')->insert($row);
    }
}
