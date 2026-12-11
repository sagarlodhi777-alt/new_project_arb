<?php

use App\Models\BinaryIncome;
use App\Models\DaoDetail;
use App\Models\LevelIncome;
use App\Models\MemberDetail;
use App\Models\PackageDetail;
use App\Models\StakingDetail;

function getDirectCount($memberid)
{
    $directCount = MemberDetail::where('sponsorid', $memberid)->count();
    return $directCount;
}

function getLevelData($memberid)
{
    $directs = MemberDetail::where('sponsorid', $memberid)->get();
    return $directs;
}

function binary_count_update($memberid, $placementid, $position)
{
    while ($placementid != 'Root') {
        if ($position == 'Left') {
            $query = MemberDetail::where('memberid', $placementid)->first();
            $query->left_count = $query->left_count + 1;
            $query->save();
            $position = $query->position;
            $placementid = $query->placementid;
        } elseif ($position == 'Right') {
            $query = MemberDetail::where('memberid', $placementid)->first();
            $query->right_count = $query->right_count + 1;
            $query->save();
            $position = $query->position;
            $placementid = $query->placementid;
        }
    }
}

function binary_biz_update($memberid, $placementid, $position, $value)
{
    while ($placementid != 'Root') {
        if ($position == 'Left') {
            $query = MemberDetail::where('memberid', $placementid)->first();
            $query->left_amount += $value;
            $query->left_balance += $value;
            // $query->monthly_left +=  $value;
            $query->save();
            $position = $query->position;
            $placementid = $query->placementid;
        } elseif ($position == 'Right') {
            $query = MemberDetail::where('memberid', $placementid)->first();
            $query->right_amount += $value;
            $query->right_balance += $value;
            // $query->monthly_right +=  $value;
            $query->save();
            $position = $query->position;
            $placementid = $query->placementid;
        }
    }
}

function checkForwarded($memberid, $side)
{
    $var = BinaryIncome::where('memberid', $memberid)->latest()->first();

    if ($var) {
        if ($side == 'Left') {
            $forward = $var->forward_left;
        } elseif ($side == 'Right') {
            $forward = $var->forward_right;
        }
        return $forward;
    } else {
        return 0;
    }
}

function capping($memberid)
{
    $var = MemberDetail::where('memberid', $memberid)->first();
    $biz = $var['self_biz'];

    if ($var['dao_status'] == 1) {
        $cap = $biz * 4;

    } else {
        $cap = 1250 * 3;
    }

    return $cap;
}

function Income3xachieved($memberid)
{
    $var = MemberDetail::where([['memberid', $memberid], ['status', '!=', 'Temp']])->first();
    if ($var) {
        $date = $var['activated_at'];
        $binary = BinaryIncome::where([['status', 'Paid'], ['memberid', $memberid], ['created_at', '>=', $date]])->sum('amount');

        $totalAmount = $binary;
    } else {
        $totalAmount = 0;
    }

    return $totalAmount;
}