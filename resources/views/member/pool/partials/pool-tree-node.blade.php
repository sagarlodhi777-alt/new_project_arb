@if (!empty($node->is_empty))
    <li class="level-tree-node-item is-leaf is-empty-slot">
        <div class="level-node-wrapper">
            <div class="binary-empty-card" title="Waiting for next FIFO entry in {{ $poolCode }} Slot #{{ $node->slot_no }}">
                <span class="level-tag">SLOT #{{ $node->slot_no }}</span>
                <span class="binary-empty-icon"><i class="fe fe-clock"></i></span>
                <span class="binary-empty-title">Waiting</span>
                <span class="binary-empty-sub">{{ $poolCode }} Queue Slot</span>
            </div>
        </div>
    </li>
@else
    @php
        $hasChildren = !empty($node->children) && count($node->children) > 0;
        $isRoot = isset($node->level) && $node->level === 0;
        $isQualified = ($node->status === 'Qualified');
        $statusText = $node->status ?: 'Waiting';
        $statusClass = $isQualified ? 'status-active' : 'status-inactive';
        $profileImg = !empty($node->profile_image) ? asset('uploads/' . $node->profile_image) : asset('uploads/avatar.jpg');
        $badgeLabel = $isRoot ? ($poolCode . ' · $' . number_format((float) $node->reward_amount, 0)) : ('SLOT #' . $node->slot_no);
        $badgeClass = $isRoot ? 'root-tag' : 'left-leg-tag';
        $directNeeded = (int) ($node->direct_ids_needed ?? max(0, (int) $node->required_slots - (int) $node->filled_slots));
        $queueNeeded = (int) ($node->queue_ids_needed ?? $directNeeded);
        $reqText = $isQualified
            ? 'Completed (0 needed)'
            : ($queueNeeded > $directNeeded ? ($directNeeded . ' direct · ' . $queueNeeded . ' in queue') : ($directNeeded . ' IDs needed'));
    @endphp

    <li class="level-tree-node-item {{ $isRoot ? 'is-root-node' : '' }} {{ $hasChildren ? 'has-children' : 'is-leaf' }}" data-node-id="{{ $node->memberid }}">
        <div class="level-node-wrapper">
            <div class="level-node-card {{ $isRoot ? 'root-card' : '' }} {{ $statusClass }}"
                data-node-id="{{ $node->memberid }}"
                data-member-id="{{ $node->memberid }}"
                data-name="{{ $node->member_name ?: 'Member' }}"
                data-level="{{ $badgeLabel }}"
                data-level-class="{{ $badgeClass }}"
                data-avatar="{{ $profileImg }}"
                data-status="{{ $statusText }}"
                data-status-class="{{ $statusClass }}"
                data-pool="{{ $poolCode }} Pool ($ {{ number_format((float) $node->reward_amount, 0) }})"
                data-queue="#{{ $node->queue_no }}"
                data-progress="{{ (int) $node->filled_slots }} / {{ (int) $node->required_slots }} IDs"
                data-required="{{ $reqText }}"
                data-parent="{{ $node->parent_memberid ? ($node->parent_memberid . ' (Slot #' . $node->slot_no . ')') : 'Top of Queue' }}"
                data-sponsor="{{ $node->sponsorid ?: '-' }}"
                data-package="$ {{ number_format((float) ($node->package ?? 0), 2) }}"
                data-view-url="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}">

                <div class="level-node-header d-flex justify-content-between align-items-center">
                    <span class="level-tag {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    <span class="level-tag">Q#{{ $node->queue_no }}</span>
                </div>

                <div class="level-node-body">
                    <a href="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}" class="level-node-avatar-link" title="View {{ $poolCode }} slots for {{ $node->memberid }}">
                        <div class="level-node-avatar">
                            <img src="{{ $profileImg }}" alt="{{ $node->memberid }}" onerror="this.src='{{ asset('uploads/avatar.jpg') }}'">
                            <span class="status-indicator {{ $statusClass }}"></span>
                        </div>
                    </a>

                    <div class="level-node-info">
                        <a href="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}" class="level-node-id" title="View {{ $poolCode }} Slots">
                            {{ $node->memberid }}
                        </a>
                        <div class="small text-muted text-truncate">{{ $node->member_name ?: 'Member' }}</div>
                        <span class="level-node-status {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                </div>

                <div class="binary-card-package">
                    <span>Slots Filled</span>
                    <strong>{{ (int) $node->filled_slots }} / {{ (int) $node->required_slots }}</strong>
                </div>
                <div class="binary-card-package">
                    <span>IDs Required</span>
                    <strong>{{ $isQualified ? 'Done' : ($queueNeeded . ' IDs') }}</strong>
                </div>

                @if ($hasChildren)
                    <div class="level-node-footer">
                        <button type="button" class="level-toggle-btn" title="Toggle batch slots" data-target="{{ $node->memberid }}">
                            <i class="fe fe-layers"></i>
                            <span>{{ (int) $node->required_slots }} IDs Batch</span>
                            <i class="fe fe-chevron-down toggle-icon"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        @if ($hasChildren)
            <ul class="level-tree-children" id="branch-{{ $node->memberid }}">
                @foreach ($node->children as $child)
                    @include('member.pool.partials.pool-tree-node', ['node' => $child, 'poolCode' => $poolCode])
                @endforeach
            </ul>
        @endif
    </li>
@endif
