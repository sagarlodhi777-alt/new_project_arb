<?php

namespace App\Http\Controllers;

use App\Models\BinaryIncome;
use App\Models\PackageDetail;
use App\Models\RewardIncome;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\PackageDetail;
use App\Models\RecoveryIncome;
use App\Models\SetRate;
use App\Models\SingleLegIncome;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\WithdrawalRequest;
use Carbon\Carbon;

class TempController extends Controller
{
    public function binaryIncomedis()
    {
        $members = MemberDetail::where([['status', 'Active'], ['left_balance', '>=', 20], ['right_balance', '>=', 20]])->get();
        foreach ($members as $member) {

            $left = $member['left_balance'];
            $right = $member['right_balance'];

            if ($left != 0 && $right != 0) {

                $left_balance = 0;
                $right_balance = 0;

                if ($left > $right) {
                    $matching = $right;
                    $left_balance = $left - $right;
                    $right_balance = 0;
                } elseif ($right > $left) {
                    $matching = $left;
                    $right_balance = $right - $left;
                    $left_balance = 0;
                } elseif ($right == $left) {
                    $matching = $left;
                    $left_balance = 0;
                    $right_balance = 0;
                }
                $memberid = $member['memberid'];

                if ($matching > 0) {

                    $rate = 3;

                    $capping = capping($memberid);
                    $achieved = Income3xachieved($memberid);
                    $balance = $capping - $achieved;

                    $c_amount = $rate * $matching;

                    if ($c_amount > $balance) {
                        $amount = $balance;
                        $flushout = $c_amount - $balance;
                    } else {
                        $amount = $c_amount;
                        $flushout = 0;
                    }

                    $frd_left = checkForwarded($memberid, 'Left');
                    $frd_right = checkForwarded($memberid, 'Right');

                    $var = new BinaryIncome();
                    $var->memberid = $memberid;
                    $var->left_forwarded = $frd_left;
                    $var->left_new = $left - $frd_left;
                    $var->total_left = $left;
                    $var->right_forwarded = $frd_right;
                    $var->right_new = $right - $frd_right;
                    $var->total_right = $right;
                    $var->matching = $matching;
                    $var->total_amount = $c_amount;
                    $var->flushout = $flushout;
                    $var->amount = $amount;
                    $var->forward_left = $left_balance;
                    $var->forward_right = $right_balance;
                    $var->status = 'Paid';
                    $var->save();

                    $qry = MemberDetail::find($member['id']);
                    $qry->left_balance = $left_balance;
                    $qry->right_balance = $right_balance;
                    $wallet = $qry->wallet;
                    $qry->wallet += $amount;
                    $qry->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Binary Income', 'Binary Income Amount Added into wallet.');
                }
            }
        }
    }

    public function levelIncomedis()
    {
        $incomes = SingleLegIncome::where([['status', 'Paid'], ['level_status', 0]])->whereDate('created_at', date('Y-m-d'))->get();
        foreach ($incomes as $value) {
            $memberid = $value['memberid'];
            $name = getName($memberid);
            // $share = $value['amount'];
            $sponsorid = getSponsorid($memberid);
            $limit = 16;
            for ($i = 1; $i < $limit; $i++) {
                $level = $i;

                $level_amount = levelRate($level);

                if ($sponsorid != 'Root') {
                    $var = MemberDetail::where('memberid', $sponsorid)->first();
                    $status = $var->status;
                    $downline = $var->downline;

                    $capping = capping($sponsorid);
                    $achieved = Income3xachieved($sponsorid);
                    $balance = $capping - $achieved;

                    if ($balance <= $level_amount) {
                        $amount = $balance;
                    } else {
                        $amount = $level_amount;
                    }

                    if ($amount > 0 && $status == 'Active') {

                        $insert = new LevelIncome();
                        $insert->memberid = $sponsorid;
                        $insert->level = $level;
                        $insert->level_id = $memberid;
                        $insert->amount = $amount;
                        $insert->downline = $downline;
                        // $insert->staking_income = $share;
                        $insert->name = $name;

                        if ($level >= 1 && $level <= 15 && $downline >= $level) {

                            $insert->status = 'Paid';
                            $insert->save();

                            $wallet = $var->wallet;
                            $var->wallet += $amount;
                            $var->save();

                            walletTransfer($sponsorid, $amount, 'debit', $wallet, 'Level Income', '' . $i . ' Level Income Amount Added into wallet.');
                        } else {
                            $insert->status = 'Flushed';
                            $insert->save();
                        }
                    }

                    $sponsorid = $var['sponsorid'];
                }
            }
            $update = SingleLegIncome::where('id', $value->id)->update(['level_status' => 1]);
        }
    }

    public function singleLegIncome1()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 0]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;

            $activated_at = $value->activated_at;

            $totalMembers = MemberDetail::where('activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 5) {
                $amount = 10;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->level_status = 0;
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');

                }
            }
        }

    }

    public function singleLegIncome2()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 1]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;

            $activated_at = $value->pool2_activated_at;

            $totalMembers = MemberDetail::where('pool2_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 4) {
                $amount = 20;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->level_status = 0;
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                }
            }
        }

    }

    public function singleLegIncome3()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 2]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;

            $activated_at = $value->pool3_activated_at;

            $totalMembers = MemberDetail::where('pool3_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 3) {
                $amount = 30;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->level_status = 0;
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                }
            }
        }

    }

    public function singleLegIncome4()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 3]])->get();
        foreach ($members as $value) {

            $memberid = $value->memberid;
            $activated_at = $value->pool4_activated_at;

            if (!$activated_at) {
                continue;
            }

            $totalMembers = MemberDetail::where('pool4_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 2) {
                $amount = 50;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->level_status = 0;
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');

                    // Generate 2 New Slave IDs
                    generateTwoSlaveIds($value, $memberid);

                }
            }
        }
    }

    public function rewardGen()
    {
        \App\Console\Commands\RewardGen::processRewards();
    }
}


