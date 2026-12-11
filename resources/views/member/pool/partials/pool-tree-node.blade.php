@if (!empty($node->is_empty))
    @php
        $slotSide = $node->leg ?? 'Left';
        $slotTagClass = $slotSide === 'Left' ? 'left-leg-tag' : 'right-leg-tag';
    @endphp
    <li class="level-tree-node-item is-leaf is-empty-slot">
        <div class="level-node-wrapper">
            <div class="binary-empty-card" title="Open {{ $slotSide }} slot under {{ $node->parent_memberid }}">
                <span class="level-tag {{ $slotTagClass }}">{{ strtoupper($slotSide) }}</span>
                <span class="binary-empty-icon"><i class="fe fe-clock"></i></span>
                <span class="binary-empty-title">Open Slot</span>
                <span class="binary-empty-sub">Auto Pool {{ $slotSide }}</span>
            </div>
        </div>
    </li>
@else
    @php
        $hasChildren = !empty($node->children) && count($node->children) > 0;
        $isRoot = isset($node->level) && $node->level === 0;
        $leg = $node->leg ?? ($node->position ?: 'Pool Root');
        $statusText = ($node->status == 'Temp') ? 'Inactive' : ($node->status ?: 'Active');
        $statusClass = ($node->status == 'Active') ? 'status-active' : 'status-inactive';
        $profileImg = !empty($node->profile_image) ? asset('uploads/' . $node->profile_image) : asset('uploads/avatar.jpg');
        $levelLabel = $isRoot ? 'POOL #' . ($poolNo ?? 1) : strtoupper($leg);
        $levelTagClass = $isRoot ? 'root-tag' : ($leg === 'Left' ? 'left-leg-tag' : 'right-leg-tag');
    @endphp

    <li class="level-tree-node-item {{ $isRoot ? 'is-root-node' : '' }} {{ $hasChildren ? 'has-children' : 'is-leaf' }}" data-node-id="{{ $node->memberid }}">
        <div class="level-node-wrapper">
            <div class="level-node-card {{ $isRoot ? 'root-card' : '' }} {{ $statusClass }}"
                data-node-id="{{ $node->memberid }}"
                data-member-id="{{ $node->memberid }}"
                data-name="{{ $node->member_name ?: 'Member' }}"
                data-level="{{ $levelLabel }}"
                data-level-class="{{ $levelTagClass }}"
                data-avatar="{{ $profileImg }}"
                data-status="{{ $statusText }}"
                data-status-class="{{ $statusClass }}"
                data-pool="Pool #{{ $poolNo ?? 1 }}"
                data-sponsor="{{ $node->sponsorid ?: '-' }}"
                data-parent="{{ $node->parent_memberid ?: 'Root' }}"
                data-position="{{ $node->position ?: 'Root' }}"
                data-package="$ {{ number_format((float)($node->package ?? 0), 2) }}"
                data-daopackage="$ {{ number_format((float)($node->dao_package ?? 0), 2) }}"
                data-view-url="{{ url('/member/pool/view-genealogy/' . ($poolNo ?? 1) . '/' . $node->id) }}">

                <div class="level-node-header">
                    @if ($isRoot)
                        <span class="level-tag root-tag"><i class="fe fe-layers"></i> POOL #{{ $poolNo ?? 1 }}</span>
                    @else
                        <span class="level-tag {{ $levelTagClass }}">{{ strtoupper($leg) }}</span>
                    @endif
                </div>

                <div class="level-node-body">
                    <a href="{{ url('/member/pool/view-genealogy/' . ($poolNo ?? 1) . '/' . $node->id) }}" class="level-node-avatar-link" title="View Pool #{{ $poolNo ?? 1 }} tree of {{ $node->memberid }}">
                        <div class="level-node-avatar">
                            <img src="{{ $profileImg }}" alt="{{ $node->memberid }}" onerror="this.src='{{ asset('uploads/avatar.jpg') }}'">
                            <span class="status-indicator {{ $statusClass }}"></span>
                        </div>
                    </a>

                    <div class="level-node-info">
                        <a href="{{ url('/member/pool/view-genealogy/' . ($poolNo ?? 1) . '/' . $node->id) }}" class="level-node-id" title="View Pool Tree">
                            {{ $node->memberid }}
                        </a>
                        <div class="small text-muted text-truncate">{{ $node->member_name ?: 'Member' }}</div>
                        <span class="level-node-status {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                </div>

                @if ($hasChildren)
                    <div class="level-node-footer">
                        <button type="button" class="level-toggle-btn" title="Toggle pool legs" data-target="{{ $node->memberid }}">
                            <i class="fe fe-git-branch"></i>
                            <span>Pool Legs</span>
                            <i class="fe fe-chevron-down toggle-icon"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        @if ($hasChildren)
            <ul class="level-tree-children" id="branch-{{ $node->memberid }}">
                @foreach ($node->children as $child)
                    @include('member.pool.partials.pool-tree-node', ['node' => $child, 'poolNo' => $poolNo ?? 1])
                @endforeach
            </ul>
        @endif
    </li>
@endif
