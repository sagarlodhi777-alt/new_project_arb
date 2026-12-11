<?php

namespace App\Http\Controllers;

use App\Models\RewardIncome;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\SetRate;
use App\Models\StakingDetail;
use App\Models\StakingIncome;
use App\Models\WithdrawalRequest;

class TempController extends Controller
{
    public function dailyIncomeDis()
    {
        $stakings = StakingDetail::where('status', 'Active')->get();
        foreach ($stakings as $value) {
            $memberid = $value->memberid;
            $invest_amount = $value->invest_amount;
            $memUpdate = MemberDetail::where('memberid', $memberid)->first();
            if (!$memUpdate || $memUpdate->status != 'Active') {
                continue;
            }
            $rate = $value->rate;
            $dailyrate = $rate / 30;
            $amount = $invest_amount * $dailyrate / 100;
            $capping = stakingCapping($memberid, $value->id);
            $achieved = Income3xachieved($memberid);
            $balance = $capping - $achieved;

            if ($balance <= 0) {

                $value->status = 'Deactive';
                $value->save();

                continue;
            }
            if ($amount > $balance) {
                $amount = $balance;
            }
            $installment = $value->installments + 1;
            if ($amount > 0) {

                $qry = new StakingIncome();
                $qry->date = date('Y-m-d');
                $qry->memberid = $memberid;
                $qry->total_investment = $invest_amount;
                $qry->rate = $dailyrate;
                $qry->amount = $amount;
                $qry->installment = $installment;
                $qry->status = 'Paid';
                $qry->save();

                $value->installments += 1;
                $value->type = 'Staking Income';
                $value->save();

                $wallet = $memUpdate->wallet;
                $memUpdate->wallet += $amount;
                $memUpdate->save();

                walletTransfer(
                    $memberid,
                    $amount,
                    'debit',
                    $wallet,
                    'ROI Income',
                    'ROI Income amount has been transfered into Main Wallet.'
                );
                if ($amount >= $balance) {

                    $value->status = 'Deactive';
                    $value->save();
                }
            }
        }
    }
    
    public function levelIncomeDis()
    {
        $incomes = StakingIncome::where([['status', 'Paid'], ['level_status', 0]])->whereDate('created_at', date('Y-m-d'))->get();
        foreach ($incomes as $value) {
            $memberid = $value['memberid'];
            $name = getName($memberid);
            $share = $value['amount'];
            $sponsorid = getSponsorid($memberid);
            $limit = 21;
            for ($i = 1; $i < $limit; $i++) {
                $level = $i;
                $rate = levelRate($level);
                $stak_amount = $share * $rate / 100;

                if ($sponsorid != 'Root') {
                    $var = MemberDetail::where('memberid', $sponsorid)->first();
                    $status = $var->status;
                    $downline = $var->downline;
                    
                    $capping = capping($sponsorid);
                    $achieved = Income3xachieved($sponsorid);
                    $balance = $capping - $achieved;
                    if ($balance <= $stak_amount) {
                        $amount = $balance;
                    } else {
                        $amount = $stak_amount;
                    }

                    if ($amount > 0 && $status == 'Active') {

                        $insert = new LevelIncome();
                        $insert->memberid = $sponsorid;
                        $insert->level = $level;
                        $insert->rate = $rate;
                        $insert->level_id = $memberid;
                        $insert->amount = $amount;
                        $insert->downline = $downline;
                        $insert->staking_income = $share;
                        $insert->name = $name;
                        $insert->type = 'Staking';

                        if ($level == 1 && $downline >= 1 || $level == 2 && $downline >= 2 || $level == 3 && $downline >= 3 || $level == 4 && $downline >= 4 || $level == 5 && $downline >= 5 || $level == 6 && $downline >= 6 || $level == 7 && $downline >= 7 || $level == 8 && $downline >= 8 || $level == 9 && $downline >= 9 || $level == 10 && $downline >= 10 || $level == 11 && $downline >= 11 || $level == 12 && $downline >= 12 || $level == 13 && $downline >= 13 || $level == 14 && $downline >= 14 || $level == 15 && $downline >= 15 || $level == 16 && $downline >= 16 || $level == 17 && $downline >= 17 || $level == 17 && $downline >= 18 || $level == 19 && $downline >= 19 || $level == 20 && $downline >= 20) {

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
            $update = StakingIncome::where('id', $value->id)->update(['level_status' => 1]);
        }
    }
    
    
}
