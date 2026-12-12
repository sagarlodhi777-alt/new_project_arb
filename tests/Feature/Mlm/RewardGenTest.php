<?php

namespace Tests\Feature\Mlm;

use App\Console\Commands\RewardGen;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\TempController;
use App\Models\BinaryIncome;
use App\Models\RewardIncome;
use App\Models\WalletTransfer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class RewardGenTest extends MlmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Add legacy production columns/tables only in SQLite test schema if absent.
        Schema::table('member_details', function (Blueprint $table) {
            if (!Schema::hasColumn('member_details', 'masterid')) {
                $table->string('masterid')->nullable();
            }
            if (!Schema::hasColumn('member_details', 'rank_status')) {
                $table->tinyInteger('rank_status')->default(0);
            }
        });

        if (!Schema::hasTable('reward_incomes')) {
            Schema::create('reward_incomes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('memberid', 30);
                $table->string('rank', 100);
                $table->string('reward', 255)->nullable();
                $table->decimal('amount', 10, 2)->default(0);
                $table->decimal('team_biz', 18, 2)->default(0);
                $table->string('type', 50)->default('0.0000');
                $table->string('status', 50);
                $table->tinyInteger('reward_status')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dao_incomes')) {
            Schema::create('dao_incomes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('memberid', 30);
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('status', 50)->default('Paid');
                $table->timestamps();
            });
        }
    }

    public function test_tiers_cover_all_13_ranks_with_cumulative_fresh_matching_requirements(): void
    {
        $tiers = RewardGen::tiers();

        $this->assertCount(13, $tiers);
        $this->assertSame('Beginner', $tiers[0]['name']);
        $this->assertSame(1000, $tiers[0]['cumulative_req']);
        $this->assertSame(50, $tiers[0]['reward']);

        $this->assertSame('Star', $tiers[1]['name']);
        $this->assertSame(3500, $tiers[1]['cumulative_req']);
        $this->assertSame(100, $tiers[1]['reward']);

        $this->assertSame('Emperor', $tiers[12]['name']);
        $this->assertSame(19443500, $tiers[12]['cumulative_req']);
        $this->assertSame(300000, $tiers[12]['reward']);
        $this->assertSame(688850, array_sum(array_column($tiers, 'reward')));
    }

    public function test_reward_gen_command_matches_fresh_left_and_right_amount_and_is_idempotent(): void
    {
        $member = $this->makeMember([
            'memberid' => 'MEMRWD01',
            'status' => 'Active',
            'wallet' => 0,
        ]);
        $member->masterid = $member->memberid;
        $member->self_biz = 1000; // capping = 3000 (dao_status = 0 -> self_biz * 3)
        $member->dao_status = 0;
        $member->rank_status = 0;
        $member->left_amount = 3500;
        $member->right_amount = 3400; // Beginner (1000) met; Star (3500 cumulative) short by $100 fresh on right
        $member->activated_at = now()->subDay();
        $member->save();

        $this->artisan('app:reward-gen')->assertExitCode(0);

        $member->refresh();
        $this->assertSame(1, (int) $member->rank_status);
        $this->assertSame('Beginner', $member->rank);
        $this->assertEquals(50.0, (float) $member->wallet);

        $rewardRow = RewardIncome::where('memberid', $member->memberid)->first();
        $this->assertNotNull($rewardRow);
        $this->assertSame('Beginner', $rewardRow->rank);
        $this->assertEquals(50.0, (float) $rewardRow->amount);
        $this->assertSame(1, (int) $rewardRow->reward_status);
        $this->assertEquals(3400.0, (float) $rewardRow->team_biz);
        $this->assertSame('Paid', $rewardRow->status);
        $this->assertSame('Reward', $rewardRow->type);
        $this->assertNull($rewardRow->reward);

        $transfer = WalletTransfer::where('memberid', $member->memberid)->first();
        $this->assertNotNull($transfer);
        $this->assertEquals(50.0, (float) $transfer->credit);

        // Re-running without additional matching volume must not duplicate Beginner
        $this->artisan('app:reward-gen')->assertExitCode(0);
        $this->assertSame(1, RewardIncome::where('memberid', $member->memberid)->count());

        // Reaching 3500 on both legs achieves Star ($100) using fresh $2500 above Beginner
        $member->right_amount = 3500;
        $member->save();

        $this->artisan('app:reward-gen')->assertExitCode(0);
        $member->refresh();

        $this->assertSame(2, (int) $member->rank_status);
        $this->assertSame('Star', $member->rank);
        $this->assertEquals(150.0, (float) $member->wallet);
        $this->assertSame(2, RewardIncome::where('memberid', $member->memberid)->count());
    }

    public function test_reward_gen_command_applies_capping_and_income3xachieved_without_overpaying(): void
    {
        $cappedPartial = $this->makeMember([
            'memberid' => 'MEMCAP01',
            'status' => 'Active',
            'wallet' => 0,
        ]);
        $cappedPartial->masterid = $cappedPartial->memberid;
        $cappedPartial->self_biz = 100; // capping = 300
        $cappedPartial->dao_status = 0;
        $cappedPartial->rank_status = 0;
        $cappedPartial->left_amount = 1000;
        $cappedPartial->right_amount = 1000;
        $cappedPartial->activated_at = now()->subDay();
        $cappedPartial->save();

        $binary = new BinaryIncome();
        $binary->memberid = $cappedPartial->memberid;
        $binary->amount = 270; // balance remaining = 30
        $binary->status = 'Paid';
        $binary->created_at = now();
        $binary->save();

        $fullyCapped = $this->makeMember([
            'memberid' => 'MEMCAP02',
            'status' => 'Active',
            'wallet' => 0,
        ]);
        $fullyCapped->masterid = $fullyCapped->memberid;
        $fullyCapped->self_biz = 100; // capping = 300
        $fullyCapped->dao_status = 0;
        $fullyCapped->rank_status = 0;
        $fullyCapped->left_amount = 1000;
        $fullyCapped->right_amount = 1000;
        $fullyCapped->activated_at = now()->subDay();
        $fullyCapped->save();

        $binaryFull = new BinaryIncome();
        $binaryFull->memberid = $fullyCapped->memberid;
        $binaryFull->amount = 300; // balance = 0
        $binaryFull->status = 'Paid';
        $binaryFull->created_at = now();
        $binaryFull->save();

        $this->artisan('app:reward-gen')->assertExitCode(0);

        $cappedPartial->refresh();
        $this->assertSame(1, (int) $cappedPartial->rank_status);
        $this->assertEquals(30.0, (float) $cappedPartial->wallet);
        $this->assertEquals(30.0, (float) RewardIncome::where('memberid', $cappedPartial->memberid)->value('amount'));

        $fullyCapped->refresh();
        $this->assertSame(0, (int) $fullyCapped->rank_status);
        $this->assertSame(0, RewardIncome::where('memberid', $fullyCapped->memberid)->count());
    }

    public function test_temp_controller_reward_gen_climbs_all_13_ranks_and_views_render_cleanly(): void
    {
        $whale = $this->makeMember([
            'memberid' => 'MEMTOP13',
            'status' => 'Active',
            'wallet' => 0,
        ]);
        $whale->masterid = $whale->memberid;
        $whale->self_biz = 500000; // capping = 1,500,000
        $whale->dao_status = 0;
        $whale->rank_status = 0;
        $whale->left_amount = 19443500;
        $whale->right_amount = 19443500;
        $whale->activated_at = now()->subDay();
        $whale->save();

        (new TempController())->rewardGen();

        $whale->refresh();
        $this->assertSame(13, (int) $whale->rank_status);
        $this->assertSame('Emperor', $whale->rank);
        $this->assertEquals(688850.0, (float) $whale->wallet);
        $this->assertSame(13, RewardIncome::where('memberid', $whale->memberid)->count());

        // Render Member Reward Details view without Additional Benefit or Non-Cash Reward
        session(['MEMBER_ID' => $whale->memberid]);
        $detailsHtml = (new IncomeController())->rewardDetails()->render();
        $this->assertStringContainsString('Beginner', $detailsHtml);
        $this->assertStringContainsString('Emperor', $detailsHtml);
        $this->assertStringNotContainsString('Additional Benefit', $detailsHtml);
        $this->assertStringNotContainsString('Non-Cash Reward', $detailsHtml);
        $this->assertStringNotContainsString('Rolex Watch', $detailsHtml);
        $this->assertStringNotContainsString('Villa in Dubai', $detailsHtml);

        // Render Member & Admin Reward Income views aligned with reward_incomes columns
        $memberHtml = (new IncomeController())->rewardIncomes()->render();
        $adminHtml = (new AdminController())->rewardIncomes(Request::create('/incomes/reward-incomes', 'GET'))->render();

        foreach ([$memberHtml, $adminHtml] as $html) {
            $this->assertStringContainsString('Member ID', $html);
            $this->assertStringContainsString('Reward Status', $html);
            $this->assertStringContainsString('Matching Biz', $html);
            $this->assertStringContainsString('Type', $html);
            $this->assertStringContainsString('Emperor', $html);
            $this->assertStringContainsString('MEMTOP13', $html);
            $this->assertStringNotContainsString('<!--<th>', $html);
        }
    }
}
