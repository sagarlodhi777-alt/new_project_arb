<?php

namespace App\Http\Controllers;

use App\Models\BinaryIncome;
use App\Models\RewardIncome;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\SetRate;
use App\Models\SingleLegIncome;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\WithdrawalRequest;

class TempController extends Controller
{
    public function binaryIncomedis()
    {
        $members = MemberDetail::where([['status', 'Active'], ['left_balance', '>=', 20], ['right_balance', '>=', 20]])->get();
        foreach ($members as $member) {
            $selfBiz = $member['self_biz'];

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


    public function singleLegIncome1()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 0]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;
            $sponsorid = $value->sponsorid;

            $activated_at = $value->activated_at;

            $totalMembers = MemberDetail::where('activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 5) {
                $level = 1;
                $amount = 10;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->level = $level;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                    levelIncome($sponsorid, $memberid, $level, $amount);
                }
            }
        }

    }

    public function singleLegIncome2()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 1]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;
            $sponsorid = $value->sponsorid;
            
            $activated_at = $value->pool2_activated_at;

            $totalMembers = MemberDetail::where('pool2_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 4) {
                $level = 2;
                $amount = 20;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->level = $level;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                    levelIncome($sponsorid, $memberid, $level, $amount);
                }
            }
        }

    }

    public function singleLegIncome3()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 2]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;
            $sponsorid = $value->sponsorid;

            $activated_at = $value->pool3_activated_at;

            $totalMembers = MemberDetail::where('pool3_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 3) {
                $level = 3;
                $amount = 30;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->level = $level;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                    levelIncome($sponsorid, $memberid, $level, $amount);
                }
            }
        }

    }

    public function singleLegIncome4()
    {
        $members = MemberDetail::where([['status', 'Active'], ['rank_status', 3]])->get();
        foreach ($members as $value) {
            $memberid = $value->memberid;
            $sponsorid = $value->sponsorid;

            $activated_at = $value->pool4_activated_at;

            $totalMembers = MemberDetail::where('pool4_activated_at', '>=', $activated_at)->count();

            if ($totalMembers >= 2) {
                $level = 4;
                $amount = 50;

                if ($amount > 0) {

                    $insert = new SingleLegIncome;
                    $insert->memberid = $memberid;
                    $insert->level = $level;
                    $insert->team = $totalMembers;
                    $insert->amount = $amount;
                    $insert->status = 'Paid';
                    $insert->save();

                    $value->rank_status += 1;
                    $wallet = $value->wallet;
                    $value->wallet += $amount;
                    $value->save();

                    walletTransfer($memberid, $amount, 'debit', $wallet, 'Single Leg Income', 'Single Leg Income Amount Added into wallet.');
                    levelIncome($sponsorid, $memberid, $level, $amount);
                }
            }
        }

    }

}


