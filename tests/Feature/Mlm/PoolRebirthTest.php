<?php

namespace Tests\Feature\Mlm;

use App\Http\Controllers\LevelsController;
use App\Http\Controllers\MemberDetailController;
use App\Models\PoolMember;
use App\Services\PoolService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PoolRebirthTest extends MlmTestCase
{
    public function test_v4_completion_triggers_auto_retopup_and_spawns_two_rebirth_ids_in_v1_fifo(): void
    {
        $company = $this->makeMember([
            'memberid' => 'CMP1000',
            'sponsorid' => 'Root',
            'status' => 'Active',
        ]);

        $poolService = app(PoolService::class);

        // Enqueue enough active members in V1 until CMP1000 naturally advances V1 -> V2 -> V3 -> V4 and completes V4.
        for ($i = 1; $i <= 250; $i++) {
            $member = $this->makeMember([
                'memberid' => sprintf('MEM%04d', $i),
                'sponsorid' => $company->memberid,
                'status' => 'Active',
            ]);
            $poolService->enterV1Pool($member->memberid);

            $v4Company = PoolMember::where('pool_code', 'V4')
                ->where('position_code', $company->memberid)
                ->first();

            if ($v4Company && $v4Company->status === 'Qualified') {
                break;
            }
        }

        $v4Company = PoolMember::where('pool_code', 'V4')
            ->where('position_code', $company->memberid)
            ->first();

        $this->assertNotNull($v4Company);
        $this->assertSame('Qualified', $v4Company->status);
        $this->assertSame(2, (int) $v4Company->filled_slots);
        $this->assertTrue((bool) $v4Company->retopup_triggered);
        $this->assertSame(40.0, (float) $v4Company->retopup_amount);
        $this->assertNotNull($v4Company->retopup_at);

        $rebirths = PoolMember::where('pool_code', 'V1')
            ->where('memberid', $company->memberid)
            ->where('is_rebirth', true)
            ->orderBy('rebirth_index')
            ->get();

        $this->assertCount(2, $rebirths);
        $this->assertSame('CMP1000-R1', $rebirths[0]->position_code);
        $this->assertSame('CMP1000-R2', $rebirths[1]->position_code);
        $this->assertSame(1, (int) $rebirths[0]->rebirth_index);
        $this->assertSame(2, (int) $rebirths[1]->rebirth_index);
        $this->assertSame((int) $v4Company->id, (int) $rebirths[0]->source_pool_member_id);
        $this->assertSame('CMP1000', $rebirths[0]->source_position_code);
        $this->assertSame(20.0, (float) $rebirths[0]->entry_amount);
        $this->assertSame(20.0, (float) $rebirths[1]->entry_amount);
        $this->assertGreaterThan(1, (int) $rebirths[0]->queue_no);
        $this->assertSame((int) $rebirths[0]->queue_no + 1, (int) $rebirths[1]->queue_no);

        // Verify idempotency: calling enterV1Pool again for an already-placed member does not duplicate anything.
        $countBefore = PoolMember::count();
        $poolService->enterV1Pool($company->memberid);
        $poolService->enterV1Pool('MEM0001');
        $this->assertSame($countBefore, PoolMember::count());

        // Verify dashboard helper summary and admin helpers reflect rebirths accurately.
        $summary = memberPoolDashboardSummary($company->memberid);
        $this->assertNotNull($summary);
        $this->assertSame(2, $summary['rebirth_count']);
        $this->assertSame(1, $summary['retopup_count']);
        $this->assertSame(2, totalPoolRebirths());
        $this->assertSame(1, totalPoolRetopups());

        // Verify Pool Genealogy controller renders multi-position switcher and search by rebirth position code.
        session(['MEMBER_ID' => $company->memberid]);
        $controller = new LevelsController();
        $v1ViewHtml = $controller->poolGenealogy('V1')->render();
        $this->assertStringContainsString('CMP1000-R1', $v1ViewHtml);
        $this->assertStringContainsString('CMP1000-R2', $v1ViewHtml);

        $searchRequest = Request::create('/member/pool/search', 'POST', [
            'pool_code' => 'V1',
            'searchid' => 'CMP1000-R1',
        ]);
        $searchHtml = $controller->searchPoolGenealogy($searchRequest)->render();
        $this->assertStringContainsString('CMP1000-R1', $searchHtml);
        $this->assertStringContainsString('Rebirth #1 ($20)', $searchHtml);
    }

    public function test_rebirth_id_completing_v4_spawns_next_cycle_rebirth_ids(): void
    {
        $company = $this->makeMember([
            'memberid' => 'CMP2000',
            'sponsorid' => 'Root',
            'status' => 'Active',
        ]);

        // Pre-seed CMP2000-R1 at the front of V4 waiting queue (1/2 filled) and an existing V1 waiting node so FIFO advances.
        PoolMember::create([
            'pool_code' => 'V1',
            'queue_no' => 1,
            'memberid' => $company->memberid,
            'position_code' => $company->memberid,
            'required_slots' => 5,
            'filled_slots' => 5,
            'reward_amount' => 10.00,
            'status' => 'Qualified',
            'is_rebirth' => false,
            'rebirth_index' => 0,
            'entry_amount' => 20.00,
        ]);

        $r1InV1 = PoolMember::create([
            'pool_code' => 'V1',
            'queue_no' => 2,
            'memberid' => $company->memberid,
            'position_code' => 'CMP2000-R1',
            'required_slots' => 5,
            'filled_slots' => 4,
            'reward_amount' => 10.00,
            'status' => 'Waiting',
            'is_rebirth' => true,
            'rebirth_index' => 1,
            'entry_amount' => 20.00,
        ]);

        $this->makeMember([
            'memberid' => 'MEM9002',
            'sponsorid' => $company->memberid,
            'status' => 'Active',
        ]);
        $this->makeMember([
            'memberid' => 'MEM9003',
            'sponsorid' => $company->memberid,
            'status' => 'Active',
        ]);

        PoolMember::create([
            'pool_code' => 'V2',
            'queue_no' => 1,
            'memberid' => 'MEM9002',
            'position_code' => 'MEM9002',
            'required_slots' => 4,
            'filled_slots' => 3,
            'reward_amount' => 20.00,
            'status' => 'Waiting',
            'is_rebirth' => false,
            'rebirth_index' => 0,
            'entry_amount' => 20.00,
        ]);

        PoolMember::create([
            'pool_code' => 'V3',
            'queue_no' => 1,
            'memberid' => 'MEM9003',
            'position_code' => 'MEM9003',
            'required_slots' => 3,
            'filled_slots' => 2,
            'reward_amount' => 30.00,
            'status' => 'Waiting',
            'is_rebirth' => false,
            'rebirth_index' => 0,
            'entry_amount' => 20.00,
        ]);

        $r1InV4 = PoolMember::create([
            'pool_code' => 'V4',
            'queue_no' => 1,
            'memberid' => $company->memberid,
            'position_code' => 'CMP2000-R1',
            'required_slots' => 2,
            'filled_slots' => 1,
            'reward_amount' => 50.00,
            'status' => 'Waiting',
            'is_rebirth' => true,
            'rebirth_index' => 1,
            'entry_amount' => 20.00,
        ]);

        // Adding 1 new member fills V1(4->5) -> promotes CMP2000-R1 into V2 (actually CMP2000 V2 3->4 -> promotes into V3 2->3 -> promotes into V4 1->2 -> CMP2000-R1 qualifies V4!).
        $freshMember = $this->makeMember([
            'memberid' => 'MEM9001',
            'sponsorid' => $company->memberid,
            'status' => 'Active',
        ]);

        app(PoolService::class)->enterV1Pool($freshMember->memberid);

        $r1InV1->refresh();
        $r1InV4->refresh();

        $this->assertSame('Qualified', $r1InV1->status);
        $this->assertSame('Qualified', $r1InV4->status);
        $this->assertTrue((bool) $r1InV4->retopup_triggered);
        $this->assertSame(40.0, (float) $r1InV4->retopup_amount);

        // Next rebirth indices for CMP2000 should continue cleanly as -R2 and -R3.
        $nextRebirths = PoolMember::where('pool_code', 'V1')
            ->where('memberid', $company->memberid)
            ->where('is_rebirth', true)
            ->orderBy('rebirth_index')
            ->get();

        $this->assertCount(3, $nextRebirths);
        $this->assertSame('CMP2000-R1', $nextRebirths[0]->position_code);
        $this->assertSame('CMP2000-R2', $nextRebirths[1]->position_code);
        $this->assertSame('CMP2000-R3', $nextRebirths[2]->position_code);
        $this->assertSame('CMP2000-R1', $nextRebirths[1]->source_position_code);
        $this->assertSame((int) $r1InV4->id, (int) $nextRebirths[1]->source_pool_member_id);
    }

    public function test_retopup_id_lookup_page_displays_rebirth_income_cards_and_blocks_foreign_ids(): void
    {
        $owner = $this->makeMember([
            'memberid' => 'CMP3000',
            'sponsorid' => 'Root',
            'status' => 'Active',
        ]);
        $other = $this->makeMember([
            'memberid' => 'MEM3001',
            'sponsorid' => $owner->memberid,
            'status' => 'Active',
        ]);

        PoolMember::create([
            'pool_code' => 'V1',
            'queue_no' => 1,
            'memberid' => $owner->memberid,
            'position_code' => 'CMP3000-R1',
            'required_slots' => 5,
            'filled_slots' => 5,
            'reward_amount' => 10.00,
            'status' => 'Qualified',
            'is_rebirth' => true,
            'rebirth_index' => 1,
            'source_position_code' => 'CMP3000',
            'entry_amount' => 20.00,
        ]);

        PoolMember::create([
            'pool_code' => 'V2',
            'queue_no' => 1,
            'memberid' => $owner->memberid,
            'position_code' => 'CMP3000-R1',
            'required_slots' => 4,
            'filled_slots' => 2,
            'reward_amount' => 20.00,
            'status' => 'Waiting',
            'is_rebirth' => true,
            'rebirth_index' => 1,
            'source_position_code' => 'CMP3000',
            'entry_amount' => 20.00,
        ]);

        PoolMember::create([
            'pool_code' => 'V1',
            'queue_no' => 2,
            'memberid' => $owner->memberid,
            'position_code' => 'CMP3000-R2',
            'required_slots' => 5,
            'filled_slots' => 1,
            'reward_amount' => 10.00,
            'status' => 'Waiting',
            'is_rebirth' => true,
            'rebirth_index' => 2,
            'source_position_code' => 'CMP3000',
            'entry_amount' => 20.00,
        ]);

        PoolMember::create([
            'pool_code' => 'V1',
            'queue_no' => 3,
            'memberid' => $other->memberid,
            'position_code' => 'MEM3001-R1',
            'required_slots' => 5,
            'filled_slots' => 0,
            'reward_amount' => 10.00,
            'status' => 'Waiting',
            'is_rebirth' => true,
            'rebirth_index' => 1,
            'source_position_code' => 'MEM3001',
            'entry_amount' => 20.00,
        ]);

        // Without optional income tables, helper safely returns 0.0 and page renders all 6 electric cards.
        $zeroSummary = retopupPositionIncomesSummary('CMP3000-R1');
        $this->assertSame(0.0, $zeroSummary['total']);

        // When global_single_leg_incomes exists with position_code, lookup sums only the selected Rebirth ID's income.
        Schema::create('global_single_leg_incomes', function (Blueprint $table) {
            $table->id();
            $table->string('memberid');
            $table->string('position_code')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('Paid');
            $table->timestamps();
        });

        DB::table('global_single_leg_incomes')->insert([
            ['memberid' => 'CMP3000', 'position_code' => 'CMP3000-R1', 'amount' => 10.00, 'status' => 'Paid'],
            ['memberid' => 'CMP3000', 'position_code' => 'CMP3000-R2', 'amount' => 30.00, 'status' => 'Paid'],
        ]);

        session(['MEMBER_ID' => 'CMP3000']);
        $controller = new MemberDetailController();

        $defaultHtml = $controller->retopupIdLookup(Request::create('/member/retopup-id-lookup', 'GET'))->render();
        $this->assertStringContainsString('Re-topup ID Lookup', $defaultHtml);
        $this->assertStringContainsString('CMP3000-R1', $defaultHtml);
        $this->assertStringContainsString('CMP3000-R2', $defaultHtml);
        $this->assertStringContainsString('Global Single Leg Income', $defaultHtml);
        $this->assertStringContainsString('DAO Binary Income', $defaultHtml);
        $this->assertStringContainsString('$ 10.00', $defaultHtml);

        $r2Html = $controller->retopupIdLookup(Request::create('/member/retopup-id-lookup', 'GET', ['position_code' => 'CMP3000-R2']))->render();
        $this->assertStringContainsString('$ 30.00', $r2Html);

        // Foreign member's Rebirth ID cannot be looked up by CMP3000.
        $foreignHtml = $controller->retopupIdLookup(Request::create('/member/retopup-id-lookup', 'GET', ['position_code' => 'MEM3001-R1']))->render();
        $this->assertStringContainsString("Re-topup ID &#039;MEM3001-R1&#039; was not found under your account.", $foreignHtml);
        $this->assertStringNotContainsString('$ 10.00', $foreignHtml);
    }
}
