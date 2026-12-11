<?php

namespace App\Http\Controllers;

use App\Models\MemberDetail;
use App\Models\PoolMember;
use App\Models\UplineMember;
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

    public function poolGenealogy($poolNo = 1)
    {
        $poolNo = max(1, (int) $poolNo);
        $memberid = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $memberid)->first();
        $result['poolNo'] = $poolNo;
        $result['pools'] = $this->availablePools($poolNo);

        $poolData = $this->buildPoolGenealogy($memberid, $poolNo);
        $result['tree'] = $poolData['tree'];
        $result['d_data'] = $poolData['rootDetail'] ?? $result['data'];
        $result['totalVisibleMembers'] = $poolData['totalVisibleMembers'];
        $result['maxLevel'] = $poolData['maxLevel'];
        $result['is_root_view'] = true;

        return view('member.pool.genealogy')->with($result);
    }

    public function viewPoolGenealogy($poolNo, $did)
    {
        $poolNo = max(1, (int) $poolNo);
        $loggedInMemberId = session('MEMBER_ID');
        $result['data'] = MemberDetail::where('memberid', $loggedInMemberId)->first();
        $result['poolNo'] = $poolNo;
        $result['pools'] = $this->availablePools($poolNo);

        $targetPool = Schema::hasTable('pool_members')
            ? (is_numeric($did)
                ? PoolMember::where('pool_no', $poolNo)->find($did)
                : PoolMember::where('pool_no', $poolNo)->where('memberid', strtoupper(trim($did)))->first())
            : null;

        if (!$targetPool) {
            session()->flash('failedMsg', 'Pool member not found in Pool #' . $poolNo);
            return redirect()->to('/member/pool/genealogy/' . $poolNo);
        }

        $poolData = $this->buildPoolGenealogy($targetPool->memberid, $poolNo);
        $result['tree'] = $poolData['tree'];
        $result['d_data'] = $poolData['rootDetail'] ?? $result['data'];
        $result['totalVisibleMembers'] = $poolData['totalVisibleMembers'];
        $result['maxLevel'] = $poolData['maxLevel'];
        $result['is_root_view'] = ($targetPool->memberid === $loggedInMemberId);

        return view('member.pool.genealogy')->with($result);
    }

    public function searchPoolGenealogy(Request $request)
    {
        $request->validate([
            'searchid' => 'required',
        ]);

        $poolNo = max(1, (int) $request->post('pool_no', 1));
        $loggedInMemberId = session('MEMBER_ID');
        $searchid = strtoupper(trim($request->post('searchid')));

        $result['data'] = MemberDetail::where('memberid', $loggedInMemberId)->first();
        $result['poolNo'] = $poolNo;
        $result['pools'] = $this->availablePools($poolNo);

        $targetPool = Schema::hasTable('pool_members')
            ? PoolMember::where('pool_no', $poolNo)->where('memberid', $searchid)->first()
            : null;

        if (!$targetPool) {
            session()->flash('searchMsg', 'Member ID ' . $searchid . ' was not found in Pool #' . $poolNo);
            return redirect()->to('/member/pool/genealogy/' . $poolNo);
        }

        $poolData = $this->buildPoolGenealogy($targetPool->memberid, $poolNo);
        $result['tree'] = $poolData['tree'];
        $result['d_data'] = $poolData['rootDetail'] ?? $result['data'];
        $result['totalVisibleMembers'] = $poolData['totalVisibleMembers'];
        $result['maxLevel'] = $poolData['maxLevel'];
        $result['is_root_view'] = ($targetPool->memberid === $loggedInMemberId);

        return view('member.pool.genealogy')->with($result);
    }

    private function availablePools(int $currentPool): array
    {
        $pools = range(1, 5);
        if (Schema::hasTable('pool_members')) {
            $dbPools = PoolMember::select('pool_no')->distinct()->pluck('pool_no')->map(fn ($v) => (int) $v)->all();
            $pools = array_values(array_unique(array_merge($pools, $dbPools, [$currentPool])));
            sort($pools);
        }
        return $pools;
    }

    /**
     * Build pool tree for a given pool number starting from $rootMemberId.
     */
    private function buildPoolGenealogy(?string $rootMemberId, int $poolNo, int $maxDepth = 3): array
    {
        if (empty($rootMemberId) || !Schema::hasTable('pool_members')) {
            return [
                'tree' => null,
                'rootDetail' => null,
                'totalVisibleMembers' => 0,
                'maxLevel' => 0,
            ];
        }

        $rootPool = PoolMember::where('pool_no', $poolNo)->where('memberid', $rootMemberId)->first();
        if (!$rootPool) {
            return [
                'tree' => null,
                'rootDetail' => null,
                'totalVisibleMembers' => 0,
                'maxLevel' => 0,
            ];
        }

        $poolById = [$rootPool->memberid => $rootPool];
        $childrenByParent = [];
        $frontier = [$rootPool];
        $loadedIds = [$rootPool->memberid => true];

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
                $fetched = $fetched->merge(
                    PoolMember::where('pool_no', $poolNo)->whereIn('memberid', $explicitChildIds)->get()
                );
            }
            if (!empty($parentIds)) {
                $fetched = $fetched->merge(
                    PoolMember::where('pool_no', $poolNo)->whereIn('parent_memberid', $parentIds)->get()
                );
            }

            $nextFrontier = [];
            foreach ($fetched as $child) {
                $poolById[$child->memberid] ??= $child;
                if (!empty($child->parent_memberid) && in_array($child->position, ['Left', 'Right'], true)) {
                    $childrenByParent[$child->parent_memberid][$child->position] ??= $child;
                }
                if (!isset($loadedIds[$child->memberid])) {
                    $loadedIds[$child->memberid] = true;
                    $nextFrontier[] = $child;
                }
            }

            $frontier = $nextFrontier;
        }

        $memberDetails = MemberDetail::whereIn('memberid', array_keys($poolById))->get()->keyBy('memberid');
        foreach ($poolById as $mid => $poolRow) {
            $detail = $memberDetails->get($mid);
            $poolRow->member_name = $detail->name ?? 'Member';
            $poolRow->profile_image = $detail->profile_image ?? null;
            $poolRow->package = $detail->package ?? 0;
            $poolRow->dao_package = $detail->dao_package ?? 0;
        }

        $visited = [$rootPool->memberid => true];
        $stats = ['members' => 1, 'maxDepth' => 0];
        $rootPool->level = 0;
        $rootPool->leg = 'Pool Root';
        $rootPool->is_empty = false;

        $this->attachPoolChildren($rootPool, $poolById, $childrenByParent, $visited, 0, $maxDepth, $stats);

        return [
            'tree' => $rootPool,
            'rootDetail' => $memberDetails->get($rootPool->memberid),
            'totalVisibleMembers' => $stats['members'],
            'maxLevel' => $stats['maxDepth'],
        ];
    }

    private function attachPoolChildren(
        PoolMember $parent,
        array &$poolById,
        array &$childrenByParent,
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

            if (!empty($childId) && isset($poolById[$childId])) {
                $child = $poolById[$childId];
            } elseif (isset($childrenByParent[$parent->memberid][$side])) {
                $child = $childrenByParent[$parent->memberid][$side];
            }

            if ($child && !isset($visited[$child->memberid])) {
                $visited[$child->memberid] = true;
                $child->level = $depth + 1;
                $child->leg = $side;
                $child->is_empty = false;
                $stats['members']++;
                $stats['maxDepth'] = max($stats['maxDepth'], $depth + 1);

                $this->attachPoolChildren($child, $poolById, $childrenByParent, $visited, $depth + 1, $maxDepth, $stats);
                $slots[] = $child;
            } else {
                $slots[] = (object) [
                    'is_empty' => true,
                    'leg' => $side,
                    'level' => $depth + 1,
                    'parent_memberid' => $parent->memberid,
                    'children' => [],
                ];
            }
        }

        $parent->children = $slots;
        $parent->children_count = 2;
    }
}
