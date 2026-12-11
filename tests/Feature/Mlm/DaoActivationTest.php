<?php

namespace Tests\Feature\Mlm;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DaoController;
use App\Http\Controllers\StakingController;
use App\Models\PackageDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DaoActivationTest extends MlmTestCase
{
    public function test_dao_activation_sets_dao_status_1_and_saves_dao_type_in_package_details(): void
    {
        $sponsor = $this->makeMember([
            'memberid' => 'SPON100',
            'sponsorid' => 'Root',
            'status' => 'Active',
        ]);

        $member = $this->makeMember([
            'memberid' => 'MEM100',
            'sponsorid' => $sponsor->memberid,
            'placementid' => $sponsor->memberid,
            'position' => 'Left',
            'status' => 'Active',
            'package' => 100,
            'p2p_wallet' => 2000,
            'txn_password' => Hash::make('123456'),
        ]);

        session(['MEMBER_ID' => $member->memberid]);
        $controller = new DaoController();

        $controller->createDao(Request::create('/member/createDao', 'POST', [
            'memberid' => $member->memberid,
            'amount' => 1250,
            'txn_password' => '123456',
        ]));

        $member->refresh();
        $sponsor->refresh();

        $this->assertSame(1, (int) $member->dao_status);
        $this->assertEquals(1250.0, (float) $member->dao_package);
        $this->assertEquals(1250.0, (float) $member->dao_self_biz);
        $this->assertEquals(1250.0, (float) $member->dao_team_biz);
        $this->assertEquals(750.0, (float) $member->p2p_wallet);
        $this->assertEquals(1250.0, (float) $sponsor->dao_team_biz);

        $pkg = PackageDetail::where('memberid', $member->memberid)->where('package_type', 'DAO')->first();
        $this->assertNotNull($pkg);
        $this->assertSame('DAO', $pkg->package);
        $this->assertSame('DAO', $pkg->package_type);
        $this->assertSame(1250, (int) $pkg->package_value);
        $this->assertSame('Active', $pkg->status);

        $this->assertSame(1, totalDaoActiveCount());
        $this->assertEquals(1250.0, totalDaoAmount());

        // Duplicate activation rejected strictly because dao_status == 1.
        $controller->createDao(Request::create('/member/createDao', 'POST', [
            'memberid' => $member->memberid,
            'amount' => 1250,
            'txn_password' => '123456',
        ]));
        $this->assertSame('Your DAO package is already activated.', session('failedMsg'));
        $this->assertSame(1, PackageDetail::where('memberid', $member->memberid)->where('package_type', 'DAO')->count());
    }

    public function test_inactive_member_cannot_activate_dao(): void
    {
        $member = $this->makeMember([
            'memberid' => 'TEMP100',
            'status' => 'Temp',
            'p2p_wallet' => 2000,
            'txn_password' => Hash::make('123456'),
        ]);

        session(['MEMBER_ID' => $member->memberid]);
        (new DaoController())->createDao(Request::create('/member/createDao', 'POST', [
            'memberid' => $member->memberid,
            'amount' => 1250,
            'txn_password' => '123456',
        ]));

        $member->refresh();
        $this->assertSame(0, (int) $member->dao_status);
        $this->assertSame('Your account is not active. Please activate your account first.', session('failedMsg'));
        $this->assertSame(0, PackageDetail::where('memberid', $member->memberid)->count());
    }

    public function test_normal_activation_saves_normal_type_and_views_separate_normal_and_dao_types(): void
    {
        $sponsor = $this->makeMember([
            'memberid' => 'ROOT100',
            'sponsorid' => 'Root',
            'status' => 'Active',
        ]);

        $member = $this->makeMember([
            'memberid' => 'MEM200',
            'sponsorid' => $sponsor->memberid,
            'placementid' => $sponsor->memberid,
            'position' => 'Right',
            'status' => 'Temp',
            'p2p_wallet' => 2000,
            'txn_password' => Hash::make('123456'),
        ]);

        session(['MEMBER_ID' => $member->memberid]);

        // Normal activation
        (new StakingController())->createStaking(Request::create('/member/createStaking', 'POST', [
            'memberid' => $member->memberid,
            'amount' => 20,
            'txn_password' => '123456',
        ]));

        $member->refresh();
        $this->assertSame('Active', $member->status);
        $this->assertSame(0, (int) $member->dao_status);

        $normalPkg = PackageDetail::where('memberid', $member->memberid)->where('package_type', 'Normal')->first();
        $this->assertNotNull($normalPkg);
        $this->assertSame(20, (int) $normalPkg->package_value);

        // DAO activation afterwards
        (new DaoController())->createDao(Request::create('/member/createDao', 'POST', [
            'memberid' => $member->memberid,
            'amount' => 1250,
            'txn_password' => '123456',
        ]));

        $normalView = (new StakingController())->stakingDetails()->render();
        $this->assertStringContainsString('Normal', $normalView);
        $this->assertStringNotContainsString('$ 1,250.00', $normalView);

        $daoView = (new DaoController())->daoDetails()->render();
        $this->assertStringContainsString('$ 1,250.00', $daoView);
        $this->assertStringContainsString('DAO', $daoView);

        $adminPkgHtml = (new AdminController())->packageDetails(Request::create('/admin/package-details', 'GET'))->render();
        $this->assertStringContainsString('Normal', $adminPkgHtml);
        $this->assertStringContainsString('DAO', $adminPkgHtml);
    }
}
