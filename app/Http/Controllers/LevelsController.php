<?php

namespace App\Http\Controllers;

use App\Models\MemberDetail;
use App\Models\PoolMember;
use App\Models\UplineMember;
use App\Services\PoolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LevelsController extends Controller
{
    public function directMembers()
    {
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();
        $result['directData'] = MemberDetail::where('sponsorid', $result['data']['memberid'])->get();
        return view('member.team.direct-members')->with($result);
    }

    public function geneology()
    {
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();
        $result['d_data'] = $result['data'];

        $binaryData = $this->buildBinaryGenealogy($result['d_data']);
        $result['tree'] = $binaryData['tree'];
        $result['totalVisibleMembers'] = $binaryData['totalVisibleMembers'];
        $result['maxLevel'] = $binaryData['maxLevel'];
        $result['is_root_view'] = true;

        return view('member.team.geneology')->with($result);
    }

    public function ViewGeneology($did)
    {
        $loggedInMemberId = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $loggedInMemberId)->first();
        $target = is_numeric($did) ? MemberDetail::find($did) : MemberDetail::where('memberid', $did)->first();

        if (!$target) {
            session()->flash('searchMsg', 'Member not found');
            session()->flash('failedMsg', 'Member not found');
            return redirect()->to('member/team/geneology');
        }

        $result['d_data'] = $target;
        $memberid = $result['d_data']['memberid'];

        $binaryData = $this->buildBinaryGenealogy($result['d_data']);
        $result['tree'] = $binaryData['tree'];
        $result['totalVisibleMembers'] = $binaryData['totalVisibleMembers'];
        $result['maxLevel'] = $binaryData['maxLevel'];
        $result['is_root_view'] = ($memberid === $loggedInMemberId);

        return view('member.team.view-geneology')->with($result);
    }

    public function searchGenelogy(Request $request)
    {
        $request->validate([
            'searchid' => 'required'
        ]);
        $loggedInMemberId = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $loggedInMemberId)->first();
        $searchid = strtoupper(trim($request->post('searchid')));
        $result['d_data'] = MemberDetail::where('memberid', $searchid)->first();

        if (!$result['d_data']) {
            session()->flash('searchMsg', 'This memberid is not registered with us');
            session()->flash('failedMsg', 'This memberid is not registered with us');
            return redirect()->to('member/team/geneology');
        }

        $memberid = $result['d_data']['memberid'];

        $binaryData = $this->buildBinaryGenealogy($result['d_data']);
        $result['tree'] = $binaryData['tree'];
        $result['totalVisibleMembers'] = $binaryData['totalVisibleMembers'];
        $result['maxLevel'] = $binaryData['maxLevel'];
        $result['is_root_view'] = ($memberid === $loggedInMemberId);

        return view('member.team.geneology')->with($result);
    }

    /**
     * Build binary Left/Right placement tree starting from a root member.
     * Uses batch queries per depth level with cycle protection and empty-slot placeholders.
     */
    private function buildBinaryGenealogy(?MemberDetail $rootMember, int $maxDepth = 3): array
    {
        if (!$rootMember) {
            return [
                'tree' => null,
                'totalVisibleMembers' => 0,
                'maxLevel' => 0,
            ];
        }

        $rootId = $rootMember->memberid;
        $membersById = [$rootId => $rootMember];
        $childrenByPlacement = [];
        $frontier = [$rootMember];
        $loadedIds = [$rootId => true];

        for ($depth = 0; $depth < $maxDepth && !empty($frontier); $depth++) {
            $explicitChildIds = [];
            $parentIds = [];

            foreach ($frontier as $node) {
                $parentIds[] = $node->memberid;
                if (!empty($node->left_id) && !isset($loadedIds[$node->left_id])) {
                    $explicitChildIds[] = $node->left_id;
                }
                if (!empty($node->right_id) && !isset($loadedIds[$node->right_id])) {
                    $explicitChildIds[] = $node->right_id;
                }
            }

            $explicitChildIds = array_values(array_unique($explicitChildIds));
            $parentIds = array_values(array_unique($parentIds));

            $fetched = collect();
            if (!empty($explicitChildIds)) {
                $fetched = $fetched->merge(MemberDetail::whereIn('memberid', $explicitChildIds)->get());
            }
            if (!empty($parentIds)) {
                $fetched = $fetched->merge(MemberDetail::whereIn('placementid', $parentIds)->get());
            }

            $nextFrontier = [];
            foreach ($fetched as $child) {
                if (!isset($membersById[$child->memberid])) {
                    $membersById[$child->memberid] = $child;
                }
                if (!empty($child->placementid) && in_array($child->position, ['Left', 'Right'], true)) {
                    $childrenByPlacement[$child->placementid][$child->position] ??= $child;
                }
                if (!isset($loadedIds[$child->memberid])) {
                    $loadedIds[$child->memberid] = true;
                    $nextFrontier[] = $child;
                }
            }

            $frontier = $nextFrontier;
        }

        $visited = [$rootId => true];
        $stats = ['members' => 0, 'maxDepth' => 0];
        $rootMember->level = 0;
        $rootMember->leg = 'Root';
        $rootMember->is_empty = false;

        $this->attachBinaryChildren($rootMember, $membersById, $childrenByPlacement, $visited, 0, $maxDepth, $stats);

        return [
            'tree' => $rootMember,
            'totalVisibleMembers' => $stats['members'],
            'maxLevel' => $stats['maxDepth'],
        ];
    }

    private function attachBinaryChildren(
        MemberDetail $parent,
        array &$membersById,
        array &$childrenByPlacement,
        array &$visited,
        int $depth,
        int $maxDepth,
        array &$stats
    ): void {
        if ($depth >= $maxDepth) {
            $parent->children = [];
            $parent->children_count = 0;
            return;
        }

        $slots = [];
        foreach (['Left' => 'left_id', 'Right' => 'right_id'] as $side => $column) {
            $childId = $parent->{$column} ?? null;
            $child = null;

            if (!empty($childId) && isset($membersById[$childId])) {
                $child = $membersById[$childId];
            } elseif (isset($childrenByPlacement[$parent->memberid][$side])) {
                $child = $childrenByPlacement[$parent->memberid][$side];
            }

            if ($child && !isset($visited[$child->memberid])) {
                $visited[$child->memberid] = true;
                $child->level = $depth + 1;
                $child->leg = $side;
                $child->is_empty = false;
                $stats['members']++;
                $stats['maxDepth'] = max($stats['maxDepth'], $depth + 1);

                $this->attachBinaryChildren($child, $membersById, $childrenByPlacement, $visited, $depth + 1, $maxDepth, $stats);
                $slots[] = $child;
            } else {
                $slots[] = (object) [
                    'is_empty' => true,
                    'leg' => $side,
                    'level' => $depth + 1,
                    'parent_memberid' => $parent->memberid,
                    'register_url' => url('/member/register/' . $parent->memberid . '/' . $side),
                    'children' => [],
                ];
            }
        }

        $parent->children = $slots;
        $parent->children_count = 2;
    }

    public function lelMemTable()
    {
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();
        return view('member.team.level-members-table')->with($result);
    }

    public function lelMemDetails($level)
    {
        $uplines = 'upline_' . $level;
        $result['data'] = MemberDetail::find(session('MEMBER_ID'));
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();
        $ids = UplineMember::where($uplines, $memberid)->pluck('memberid');
        $result['users'] = MemberDetail::whereIn('memberid', $ids)->get();
        $result['levelNo'] = $level;
        return view('member.team.level-members-details')->with($result);
    }

    public function totalTeamMembers()
    {
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();

        $members = MemberDetail::where('sponsorid', $memberid)->pluck('memberid')->toArray();
        $total = count($members);
        $users = $members;
        while (count($members) != 0) {
            $members = MemberDetail::whereIn('sponsorid', $members)->pluck('memberid')->toArray();
            $users = array_merge($users, $members);
            $total += count($members);
        }
        $result['users'] = MemberDetail::whereIn('memberid', $users)->get();
        return view('member.team.total-team-members')->with($result);
    }

    public function poolGenealogy($poolCode = 'V1')
    {
        $poolCode = $this->normalizePoolCode($poolCode);
        $memberid = session('MEMBER_ID');

        return $this->renderPoolView($memberid, $poolCode, $memberid);
    }

    public function viewPoolGenealogy($poolCode, $did)
    {
        $poolCode = $this->normalizePoolCode($poolCode);
        $loggedInMemberId = session('MEMBER_ID');
        $raw = strtoupper(trim((string) $did));

        $targetPool = Schema::hasTable('pool_members')
            ? (is_numeric($did)
                ? PoolMember::where('pool_code', $poolCode)->find($did)
                : (PoolMember::where('pool_code', $poolCode)->where('position_code', $raw)->first()
                    ?: PoolMember::where('pool_code', $poolCode)->where('memberid', $raw)->orderBy('is_rebirth')->orderBy('queue_no')->first()))
            : null;

        if (!$targetPool) {
            session()->flash('failedMsg', 'Pool member not found in ' . $poolCode . ' Pool.');
            return redirect()->to('/member/pool/genealogy/' . $poolCode);
        }

        return $this->renderPoolView($targetPool->memberid, $poolCode, $loggedInMemberId, (int) $targetPool->id);
    }

    public function searchPoolGenealogy(Request $request)
    {
        $request->validate([
            'searchid' => 'required',
        ]);

        $poolCode = $this->normalizePoolCode($request->post('pool_code', 'V1'));
        $loggedInMemberId = session('MEMBER_ID');
        $searchid = strtoupper(trim($request->post('searchid')));

        $targetPool = Schema::hasTable('pool_members')
            ? (PoolMember::where('pool_code', $poolCode)->where('position_code', $searchid)->first()
                ?: PoolMember::where('pool_code', $poolCode)->where('memberid', $searchid)->orderBy('is_rebirth')->orderBy('queue_no')->first())
            : null;

        if (!$targetPool) {
            session()->flash('searchMsg', 'Member ID ' . $searchid . ' was not found in ' . $poolCode . ' Pool.');
            return redirect()->to('/member/pool/genealogy/' . $poolCode);
        }

        return $this->renderPoolView($targetPool->memberid, $poolCode, $loggedInMemberId, (int) $targetPool->id);
    }

    private function renderPoolView(?string $targetMemberId, string $poolCode, ?string $loggedInMemberId, ?int $targetPoolId = null)
    {
        $result['data'] = MemberDetail::where('memberid', $loggedInMemberId)->first();
        $result['poolCode'] = $poolCode;
        $result['pools'] = PoolService::POOLS;
        $result['poolConfig'] = PoolService::POOLS[$poolCode];

        $poolData = $this->buildPoolGenealogy($targetMemberId, $poolCode, $targetPoolId);
        $result['tree'] = $poolData['tree'];
        $result['d_data'] = $poolData['rootDetail'] ?? $result['data'];
        $result['filledCount'] = $poolData['filledCount'];
        $result['totalInPool'] = $poolData['totalInPool'];
        $result['directIdsRequired'] = $poolData['directIdsRequired'];
        $result['queueIdsRequired'] = $poolData['queueIdsRequired'];
        $result['memberPositions'] = $poolData['memberPositions'];
        $result['rebirthStats'] = $poolData['rebirthStats'];
        $result['is_root_view'] = ($targetMemberId === $loggedInMemberId);

        return view('member.pool.genealogy')->with($result);
    }

    private function normalizePoolCode($poolCode): string
    {
        $raw = strtoupper(trim((string) $poolCode));
        if (in_array($raw, ['1', '2', '3', '4'], true)) {
            $raw = 'V' . $raw;
        }
        return array_key_exists($raw, PoolService::POOLS) ? $raw : 'V1';
    }

    /**
     * Build single-leg FIFO batch pool view (Root ID + its required 5/4/3/2 batch slots).
     */
    private function buildPoolGenealogy(?string $rootMemberId, string $poolCode, ?int $targetPoolId = null): array
    {
        $config = PoolService::POOLS[$poolCode];
        $required = (int) $config['required'];
        $emptyStats = ['total_entries' => 0, 'rebirth_ids' => 0, 'retopup_count' => 0, 'retopup_amount' => 0.0];

        if (empty($rootMemberId) || !Schema::hasTable('pool_members')) {
            return [
                'tree' => null,
                'rootDetail' => null,
                'filledCount' => 0,
                'totalInPool' => 0,
                'directIdsRequired' => 0,
                'queueIdsRequired' => 0,
                'memberPositions' => collect(),
                'rebirthStats' => $emptyStats,
            ];
        }

        $totalInPool = PoolMember::where('pool_code', $poolCode)->count();
        $rootPool = $targetPoolId
            ? PoolMember::where('pool_code', $poolCode)->find($targetPoolId)
            : PoolMember::where('pool_code', $poolCode)
                ->where('memberid', $rootMemberId)
                ->orderBy('is_rebirth')
                ->orderBy('queue_no')
                ->first();

        $ownerMemberId = $rootPool?->memberid ?: $rootMemberId;
        $memberPositions = PoolMember::where('pool_code', $poolCode)
            ->where('memberid', $ownerMemberId)
            ->orderBy('rebirth_index')
            ->orderBy('queue_no')
            ->get();

        $rebirthStats = [
            'total_entries' => (int) PoolMember::where('pool_code', 'V1')->where('memberid', $ownerMemberId)->count(),
            'rebirth_ids' => (int) PoolMember::where('pool_code', 'V1')->where('memberid', $ownerMemberId)->where('is_rebirth', true)->count(),
            'retopup_count' => (int) PoolMember::where('pool_code', 'V4')->where('memberid', $ownerMemberId)->where('retopup_triggered', true)->count(),
            'retopup_amount' => (float) PoolMember::where('pool_code', 'V4')->where('memberid', $ownerMemberId)->where('retopup_triggered', true)->sum('retopup_amount'),
        ];

        if (!$rootPool) {
            return [
                'tree' => null,
                'rootDetail' => MemberDetail::where('memberid', $ownerMemberId)->first(),
                'filledCount' => 0,
                'totalInPool' => $totalInPool,
                'directIdsRequired' => 0,
                'queueIdsRequired' => 0,
                'memberPositions' => $memberPositions,
                'rebirthStats' => $rebirthStats,
            ];
        }

        $children = PoolMember::where('pool_code', $poolCode)
            ->where('parent_pool_id', $rootPool->id)
            ->orderBy('slot_no')
            ->get();

        $maxVisibleQueue = max((int) $rootPool->queue_no, (int) ($children->max('queue_no') ?? 0));
        $waitingRows = PoolMember::where('pool_code', $poolCode)
            ->where('status', 'Waiting')
            ->where('queue_no', '<=', $maxVisibleQueue)
            ->orderBy('queue_no')
            ->get(['queue_no', 'required_slots', 'filled_slots']);

        $childrenBySlot = [];
        $memberIds = [$rootPool->memberid];
        foreach ($children as $child) {
            $childrenBySlot[(int) $child->slot_no] = $child;
            $memberIds[] = $child->memberid;
        }

        $memberDetails = MemberDetail::whereIn('memberid', array_values(array_unique($memberIds)))
            ->get()
            ->keyBy('memberid');

        $attachMeta = function (PoolMember $row) use ($memberDetails, $waitingRows) {
            $detail = $memberDetails->get($row->memberid);
            $row->display_id = $row->displayPositionCode();
            $row->parent_display_id = $row->parent_position_code ?: $row->parent_memberid;
            $row->member_name = $detail->name ?? 'Member';
            $row->profile_image = $detail->profile_image ?? null;
            $row->sponsorid = $detail->sponsorid ?? '-';
            $row->package = $detail->package ?? 0;
            $row->dao_package = $detail->dao_package ?? 0;
            $row->is_empty = false;

            $directLeft = ($row->status === 'Qualified') ? 0 : max(0, (int) $row->required_slots - (int) $row->filled_slots);
            $queueLeft = 0;
            if ($directLeft > 0) {
                foreach ($waitingRows as $w) {
                    if ((int) $w->queue_no <= (int) $row->queue_no) {
                        $queueLeft += max(0, (int) $w->required_slots - (int) $w->filled_slots);
                    }
                }
            }
            $row->direct_ids_needed = $directLeft;
            $row->queue_ids_needed = $queueLeft;
        };

        $attachMeta($rootPool);
        $rootPool->level = 0;

        $slots = [];
        for ($slotNo = 1; $slotNo <= $required; $slotNo++) {
            if (isset($childrenBySlot[$slotNo])) {
                $child = $childrenBySlot[$slotNo];
                $attachMeta($child);
                $child->level = 1;
                $child->children = [];
                $slots[] = $child;
            } else {
                $slots[] = (object) [
                    'is_empty' => true,
                    'slot_no' => $slotNo,
                    'parent_memberid' => $rootPool->displayPositionCode(),
                    'children' => [],
                ];
            }
        }

        $rootPool->children = $slots;
        $rootPool->children_count = count($slots);

        return [
            'tree' => $rootPool,
            'rootDetail' => $memberDetails->get($rootPool->memberid),
            'filledCount' => $children->count(),
            'totalInPool' => $totalInPool,
            'directIdsRequired' => $rootPool->direct_ids_needed,
            'queueIdsRequired' => $rootPool->queue_ids_needed,
            'memberPositions' => $memberPositions,
            'rebirthStats' => $rebirthStats,
        ];
    }
}
