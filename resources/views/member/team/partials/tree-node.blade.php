@if (!empty($node->is_empty))
    @php
        $slotSide = $node->leg ?? 'Left';
        $slotTagClass = $slotSide === 'Left' ? 'left-leg-tag' : 'right-leg-tag';
    @endphp
    <li class="level-tree-node-item is-leaf is-empty-slot">
        <div class="level-node-wrapper">
            <a href="{{ $node->register_url }}" class="binary-empty-card" title="Register new member on {{ $slotSide }} side under {{ $node->parent_memberid }}">
                <span class="level-tag {{ $slotTagClass }}">{{ strtoupper($slotSide) }}</span>
                <span class="binary-empty-icon"><i class="fe fe-user-plus"></i></span>
                <span class="binary-empty-title">Empty Slot</span>
                <span class="binary-empty-sub">+ Join {{ $slotSide }}</span>
            </a>
        </div>
    </li>
@else
    @php
        $hasChildren = !empty($node->children) && count($node->children) > 0;
        $isRoot = isset($node->level) && $node->level === 0;
        $leg = $node->leg ?? ($node->position ?: 'Root');
        $statusText = ($node->status == 'Temp') ? 'Inactive' : $node->status;
        $statusClass = ($node->status == 'Active') ? 'status-active' : 'status-inactive';
        $profileImg = !empty($node->profile_image) ? asset('uploads/' . $node->profile_image) : asset('uploads/avatar.jpg');
        $levelLabel = $isRoot ? 'ROOT' : strtoupper($leg);
        $levelTagClass = $isRoot ? 'root-tag' : ($leg === 'Left' ? 'left-leg-tag' : 'right-leg-tag');
    @endphp

    <li class="level-tree-node-item {{ $isRoot ? 'is-root-node' : '' }} {{ $hasChildren ? 'has-children' : 'is-leaf' }}" data-node-id="{{ $node->memberid }}">
        <div class="level-node-wrapper">
            <div class="level-node-card {{ $isRoot ? 'root-card' : '' }} {{ $statusClass }}"
                data-node-id="{{ $node->memberid }}"
                data-member-id="{{ $node->memberid }}"
                data-name="{{ $node->name ?: 'Member' }}"
                data-level="{{ $levelLabel }}"
                data-level-class="{{ $levelTagClass }}"
                data-avatar="{{ $profileImg }}"
                data-status="{{ $statusText }}"
                data-status-class="{{ $statusClass }}"
                data-sponsor="{{ $node->sponsorid ?: '-' }}"
                data-placement="{{ $node->placementid ?: '-' }}"
                data-package="$ {{ number_format((float)($node->package ?? 0), 2) }}"
                data-leftcount="{{ (int)($node->left_count ?? 0) }}"
                data-rightcount="{{ (int)($node->right_count ?? 0) }}"
                data-leftamount="$ {{ number_format((float)($node->left_amount ?? 0), 2) }}"
                data-rightamount="$ {{ number_format((float)($node->right_amount ?? 0), 2) }}"
                data-view-url="{{ url('/member/team/view-geneology') }}/{{ $node->id }}">

                {{-- Root / Left / Right Leg Badge --}}
                <div class="level-node-header">
                    @if ($isRoot)
                        <span class="level-tag root-tag"><i class="fe fe-award"></i> ROOT</span>
                    @else
                        <span class="level-tag {{ $levelTagClass }}">{{ strtoupper($leg) }}</span>
                    @endif
                </div>

                {{-- Avatar & Core Info --}}
                <div class="level-node-body">
                    <a href="{{ url('/member/team/view-geneology') }}/{{ $node->id }}" class="level-node-avatar-link" title="Click to view binary tree of {{ $node->memberid }}">
                        <div class="level-node-avatar">
                            <img src="{{ $profileImg }}" alt="{{ $node->memberid }}" onerror="this.src='{{ asset('uploads/avatar.jpg') }}'">
                            <span class="status-indicator {{ $statusClass }}"></span>
                        </div>
                    </a>

                    <div class="level-node-info">
                        <a href="{{ url('/member/team/view-geneology') }}/{{ $node->id }}" class="level-node-id" title="View Binary Genealogy">
                            {{ $node->memberid }}
                        </a>
                        <div class="small text-muted text-truncate">{{ $node->name ?: 'Member' }}</div>
                        <span class="level-node-status {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                </div>

                {{-- Package & Left/Right Summary --}}
                <div class="binary-card-package">
                    <span>Package</span>
                    <strong>$ {{ number_format((float)($node->package ?? 0), 0) }}</strong>
                </div>

                <div class="binary-card-stats">
                    <div class="binary-leg-box">
                        <span>Left</span>
                        <strong>{{ (int)($node->left_count ?? 0) }}</strong>
                        <small>$ {{ number_format((float)($node->left_amount ?? 0), 0) }}</small>
                    </div>
                    <div class="binary-leg-box">
                        <span>Right</span>
                        <strong>{{ (int)($node->right_count ?? 0) }}</strong>
                        <small>$ {{ number_format((float)($node->right_amount ?? 0), 0) }}</small>
                    </div>
                </div>

                {{-- Branch Toggle --}}
                @if ($hasChildren)
                    <div class="level-node-footer">
                        <button type="button" class="level-toggle-btn" title="Toggle Left/Right legs" data-target="{{ $node->memberid }}">
                            <i class="fe fe-git-branch"></i>
                            <span>Legs</span>
                            <i class="fe fe-chevron-down toggle-icon"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recursive Left & Right Branches --}}
        @if ($hasChildren)
            <ul class="level-tree-children" id="branch-{{ $node->memberid }}">
                @foreach ($node->children as $child)
                    @include('member.team.partials.tree-node', ['node' => $child])
                @endforeach
            </ul>
        @endif
    </li>
@endif
