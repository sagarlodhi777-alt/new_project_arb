<?php

namespace Tests\Feature\Mlm;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\MemberDetailController;
use App\Http\Controllers\TempController;
use App\Models\RecoveryIncome;
use App\Models\SingleLegIncome;
use App\Models\WalletTransfer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class RecoveryIncomeTest extends MlmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('dash_messages')) {
            Schema::create('dash_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('rank')->default(1);
                $table->string('title')->nullable();
                $table->text('message')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('member_details', function (Blueprint $table) {
            if (!Schema::hasColumn('member_details', 'masterid')) {
                $table->string('masterid')->nullable();
            }
        });

        if (!Schema::hasTable('reward_incomes')) {
            Schema::create('reward_incomes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('memberid', 30);
                $table->string('rank', 100)->default('Basic');
                $table->string('reward', 255)->nullable();
                $table->decimal('amount', 10, 2)->default(0);
                $table->decimal('team_biz', 18, 2)->default(0);
                $table->string('type', 50)->default('Reward');
                $table->string('status', 50)->default('Paid');
                $table->tinyInteger('reward_status')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('single_leg_incomes')) {
            Schema::create('single_leg_incomes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('memberid', 255);
                $table->tinyInteger('level')->default(0);
                $table->integer('team')->default(0);
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('staking', 12, 2)->default(0);
                $table->string('status', 255)->default('Unpaid');
                $table->timestamps();
            });
        }
    }

    public function test_recovery_income_waits_one_month_pays_5_percent_and_avoids_same_month_duplicate(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 12:00:00'));

        $tooNew = $this->makeMember([
            'memberid' => 'RECNEW01',
            'status' => 'Active',
            'package' => 200,
            'wallet' => 0,
        ]);
        $tooNew->activated_at = Carbon::now()->subDays(20);
        $tooNew->save();

        $eligible = $this->makeMember([
            'memberid' => 'RECELG01',
            'status' => 'Active',
            'package' => 200,
            'wallet' => 10,
        ]);
        $eligible->activated_at = Carbon::now()->subMonthNoOverflow()->subDay();
        $eligible->save();

        (new TempController())->recoveryIncomeDis();

        $tooNew->refresh();
        $this->assertEquals(0.0, (float) $tooNew->wallet);
        $this->assertSame(0, RecoveryIncome::where('memberid', $tooNew->memberid)->count());

        $eligible->refresh();
        $this->assertEquals(20.0, (float) $eligible->wallet); // +5% of $200 = $10

        $row = RecoveryIncome::where('memberid', $eligible->memberid)->first();
        $this->assertNotNull($row);
        $this->assertEquals(200.0, (float) $row->package_amount);
        $this->assertEquals(5.0, (float) $row->rate);
        $this->assertSame(1, (int) $row->installment);
        $this->assertEquals(10.0, (float) $row->amount);
        $this->assertEquals(10.0, (float) $row->total_recovered);
        $this->assertSame('Paid', $row->status);

        $transfer = WalletTransfer::where('memberid', $eligible->memberid)->first();
        $this->assertNotNull($transfer);
        $this->assertEquals(10.0, (float) $transfer->debit);
        $this->assertSame('Recovery Income', $transfer->walletType);

        // Running again on the same day must not double pay
        (new TempController())->recoveryIncomeDis();
        $this->assertSame(1, RecoveryIncome::where('memberid', $eligible->memberid)->count());
        Carbon::setTestNow();
    }

    public function test_recovery_income_pauses_when_single_leg_income_grows_and_resumes_after_one_idle_month(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 12:00:00'));

        $member = $this->makeMember([
            'memberid' => 'RECPAUSE01',
            'status' => 'Active',
            'package' => 100,
            'wallet' => 0,
        ]);
        $member->activated_at = Carbon::parse('2026-10-01 12:00:00');
        $member->save();

        // Month 1 payout ($5)
        (new TempController())->recoveryIncomeDis();
        $this->assertEquals(5.0, (float) RecoveryIncome::where('memberid', $member->memberid)->sum('amount'));

        // On 2026-12-25 a Paid SingleLegIncome arrives -> next month recovery must pause
        $singleLeg = new SingleLegIncome();
        $singleLeg->memberid = $member->memberid;
        $singleLeg->level = 1;
        $singleLeg->team = 5;
        $singleLeg->amount = 10;
        $singleLeg->status = 'Paid';
        $singleLeg->created_at = Carbon::parse('2026-12-25 12:00:00');
        $singleLeg->save();

        Carbon::setTestNow(Carbon::parse('2027-01-12 12:00:00')); // 1 month since last recovery, <1 month since single leg
        (new TempController())->recoveryIncomeDis();
        $this->assertSame(1, RecoveryIncome::where('memberid', $member->memberid)->count());

        // After 1 full month with no new SingleLegIncome (>= 2027-01-25), recovery resumes
        Carbon::setTestNow(Carbon::parse('2027-01-26 12:00:00'));
        (new TempController())->recoveryIncomeDis();
        $this->assertSame(2, RecoveryIncome::where('memberid', $member->memberid)->count());
        $this->assertEquals(10.0, (float) RecoveryIncome::where('memberid', $member->memberid)->sum('amount'));

        Carbon::setTestNow();
    }

    public function test_recovery_income_caps_at_100_percent_of_package_and_ignores_3x_capping(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 12:00:00'));

        $member = $this->makeMember([
            'memberid' => 'RECCAP100',
            'status' => 'Active',
            'package' => 100,
            'wallet' => 0,
        ]);
        // self_biz stays 0 so binary 3x capping() would be 0, verifying 100% package limit governs Recovery Income
        $member->activated_at = Carbon::parse('2025-01-01 00:00:00');
        $member->save();

        // Seed 19 months totaling $97 already recovered (so remaining 100% cap is $3 < 5% = $5)
        $prior = new RecoveryIncome();
        $prior->memberid = $member->memberid;
        $prior->package_amount = 100;
        $prior->rate = 5;
        $prior->installment = 19;
        $prior->amount = 97;
        $prior->total_recovered = 97;
        $prior->status = 'Paid';
        $prior->created_at = Carbon::parse('2026-11-01 00:00:00');
        $prior->save();

        (new TempController())->recoveryIncomeDis();

        $member->refresh();
        $this->assertEquals(3.0, (float) $member->wallet);
        $this->assertEquals(100.0, (float) RecoveryIncome::where('memberid', $member->memberid)->sum('amount'));

        $finalRow = RecoveryIncome::where('memberid', $member->memberid)->orderByDesc('id')->first();
        $this->assertEquals(3.0, (float) $finalRow->amount);
        $this->assertEquals(100.0, (float) $finalRow->total_recovered);

        // Next month after reaching 100%, no further payout happens
        Carbon::setTestNow(Carbon::parse('2027-02-01 00:00:00'));
        (new TempController())->recoveryIncomeDis();
        $this->assertEquals(100.0, (float) RecoveryIncome::where('memberid', $member->memberid)->sum('amount'));

        Carbon::setTestNow();
    }

    public function test_recovery_income_views_sidebars_helpers_and_dashboards_render_data(): void
    {
        $member = $this->makeMember([
            'memberid' => 'RECVIEW01',
            'status' => 'Active',
            'package' => 200,
        ]);
        $other = $this->makeMember([
            'memberid' => 'RECVIEW02',
            'status' => 'Active',
            'package' => 400,
        ]);

        $r1 = new RecoveryIncome();
        $r1->memberid = $member->memberid;
        $r1->package_amount = 200;
        $r1->rate = 5;
        $r1->installment = 1;
        $r1->amount = 10;
        $r1->total_recovered = 10;
        $r1->status = 'Paid';
        $r1->save();

        $r2 = new RecoveryIncome();
        $r2->memberid = $other->memberid;
        $r2->package_amount = 400;
        $r2->rate = 5;
        $r2->installment = 2;
        $r2->amount = 20;
        $r2->total_recovered = 40;
        $r2->status = 'Paid';
        $r2->save();

        $this->assertEquals(10.0, totalRecoveryIncome($member->memberid));
        $this->assertEquals(10.0, totalIncome($member->memberid));
        $this->assertEquals(30.0, totalRecoveryInc());
        $this->assertEquals(30.0, totalInc());

        session(['MEMBER_ID' => $member->memberid]);
        $memberPageHtml = (new IncomeController())->recoveryIncomes()->render();
        $this->assertStringContainsString('Recovery Income', $memberPageHtml);
        $this->assertStringContainsString('Package Amount', $memberPageHtml);
        $this->assertStringContainsString('Total Recovered', $memberPageHtml);
        $this->assertStringContainsString('RECVIEW01', $memberPageHtml);
        $this->assertStringContainsString('200.00', $memberPageHtml);
        $this->assertStringContainsString('10.00', $memberPageHtml);
        $this->assertStringNotContainsString('RECVIEW02', $memberPageHtml);

        $adminPageHtml = (new AdminController())->recoveryIncomes(Request::create('/admin/incomes/recovery-incomes', 'GET'))->render();
        $this->assertStringContainsString('Recovery Income', $adminPageHtml);
        $this->assertStringContainsString('Package Amount', $adminPageHtml);
        $this->assertStringContainsString('Total Recovered', $adminPageHtml);
        $this->assertStringContainsString('RECVIEW01', $adminPageHtml);
        $this->assertStringContainsString('RECVIEW02', $adminPageHtml);

        $memberDashHtml = (new MemberDetailController())->dashboard(Request::create('/member/dashboard', 'GET'))->render();
        $this->assertStringContainsString('Recovery Income', $memberDashHtml);
        $this->assertStringContainsString('$ 10.00', $memberDashHtml);
        $this->assertStringContainsString('member/income/recovery-incomes', $memberDashHtml);

        $adminDashHtml = (new AdminController())->dashboard()->render();
        $this->assertStringContainsString('Recovery Income', $adminDashHtml);
        $this->assertStringContainsString('$30.00', $adminDashHtml);
        $this->assertStringContainsString('admin/incomes/recovery-incomes', $adminDashHtml);
    }
}
