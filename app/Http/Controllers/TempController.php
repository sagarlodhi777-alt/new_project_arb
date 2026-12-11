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


    public function singleLegIncome()
    {
        $levels = [
            1 => ['staking' => 0, 'commision' => 2, 'team' => 25, 'rank_status' => 0],
            2 => ['staking' => 0, 'commision' => 5, 'team' => 100, 'rank_status' => 1],
            3 => ['staking' => 0, 'commision' => 9, 'team' => 300, 'rank_status' => 2],
            4 => ['staking' => 20, 'commision' => 18, 'team' => 750, 'rank_status' => 3],
            5 => ['staking' => 50, 'commision' => 40, 'team' => 1750, 'rank_status' => 4],
            6 => ['staking' => 120, 'commision' => 100, 'team' => 4750, 'rank_status' => 5],
            7 => ['staking' => 270, 'commision' => 250, 'team' => 11250, 'rank_status' => 6],
            8 => ['staking' => 570, 'commision' => 500, 'team' => 26250, 'rank_status' => 7],
            9 => ['staking' => 1170, 'commision' => 1000, 'team' => 66250, 'rank_status' => 8],
            10 => ['staking' => 2370, 'commision' => 2000, 'team' => 166250, 'rank_status' => 9],
            11 => ['staking' => 4870, 'commision' => 5000, 'team' => 366250, 'rank_status' => 10],
            12 => ['staking' => 9870, 'commision' => 10000, 'team' => 766250, 'rank_status' => 11],
            13 => ['staking' => 17870, 'commision' => 15000, 'team' => 1366250, 'rank_status' => 12],
            14 => ['staking' => 27870, 'commision' => 20000, 'team' => 2166250, 'rank_status' => 13],
            15 => ['staking' => 52870, 'commision' => 50000, 'team' => 3166250, 'rank_status' => 14],
        ];

        foreach ($levels as $level => $data) {

            $members = MemberDetail::where([['status', 'Active'], ['rank_status', $data['rank_status']], ['self_biz', '>=', $data['staking']]])->get();
            foreach ($members as $value) {
                $memberid = $value->memberid;
                $self_biz = $value->self_biz;
                $activated_at = $value->activated_at;

                $totalMembers = MemberDetail::where('activated_at', '>=', $activated_at)->count();

                if ($totalMembers >= $data['team']) {
                    $level = $level;
                    $amount = $data['commision'];

                    if ($amount > 0) {

                        $insert = new SingleLegIncome;
                        $insert->memberid = $memberid;
                        $insert->level = $level;
                        $insert->team = $totalMembers;
                        $insert->amount = $amount;
                        $insert->staking = $self_biz;
                        $insert->status = 'Paid';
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
    }

}


