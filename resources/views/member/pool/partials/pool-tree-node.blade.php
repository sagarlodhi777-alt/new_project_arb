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
        $displayId = $node->display_id ?? ($node->position_code ?: $node->memberid);
        $parentDisplayId = $node->parent_display_id ?? ($node->parent_position_code ?: $node->parent_memberid);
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
        $isRebirth = !empty($node->is_rebirth);
        $entryTypeText = $isRebirth
            ? ('Rebirth #' . (int) ($node->rebirth_index ?? 1) . ' ($' . number_format((float) ($node->entry_amount ?? 20), 0) . ')' . (!empty($node->source_position_code) ? ' · From ' . $node->source_position_code : ''))
            : 'Main ID ($' . number_format((float) ($node->entry_amount ?? 20), 0) . ')';
        if ($poolCode === 'V4' && !empty($node->retopup_triggered)) {
            $retopupText = '$' . number_format((float) ($node->retopup_amount ?? 40), 0) . ' Auto Re-topup -> 2 Rebirth IDs';
        } elseif ($poolCode === 'V4') {
            $retopupText = 'Auto $40 Re-topup on V4 Complete';
        } else {
            $retopupText = 'Promotes up to V4 ($40 Re-topup)';
        }
        $nodeDomKey = preg_replace('/[^A-Za-z0-9_-]/', '_', $displayId);
    @endphp

    <li class="level-tree-node-item {{ $isRoot ? 'is-root-node' : '' }} {{ $hasChildren ? 'has-children' : 'is-leaf' }}" data-node-id="{{ $displayId }}">
        <div class="level-node-wrapper">
            <div class="level-node-card {{ $isRoot ? 'root-card' : '' }} {{ $statusClass }}"
                data-node-id="{{ $displayId }}"
                data-member-id="{{ $displayId }}"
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
                data-type="{{ $entryTypeText }}"
                data-retopup="{{ $retopupText }}"
                data-parent="{{ $parentDisplayId ? ($parentDisplayId . ' (Slot #' . $node->slot_no . ')') : 'Top of Queue' }}"
                data-sponsor="{{ $node->sponsorid ?: '-' }}"
                data-package="$ {{ number_format((float) ($node->package ?? 0), 2) }}"
                data-view-url="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}">

                <div class="level-node-header d-flex justify-content-between align-items-center gap-1">
                    <span class="level-tag {{ $badgeClass }}">{{ $badgeLabel }}</span>
                    @if ($isRebirth)
                        <span class="level-tag left-leg-tag" title="Rebirth ID ($20)">R{{ (int) ($node->rebirth_index ?? 1) }}</span>
                    @endif
                    <span class="level-tag">Q#{{ $node->queue_no }}</span>
                </div>

                <div class="level-node-body">
                    <a href="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}" class="level-node-avatar-link" title="View {{ $poolCode }} slots for {{ $displayId }}">
                        <div class="level-node-avatar">
                            <img src="{{ $profileImg }}" alt="{{ $displayId }}" onerror="this.src='{{ asset('uploads/avatar.jpg') }}'">
                            <span class="status-indicator {{ $statusClass }}"></span>
                        </div>
                    </a>

                    <div class="level-node-info">
                        <a href="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $node->id) }}" class="level-node-id" title="View {{ $poolCode }} Slots">
                            {{ $displayId }}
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
                @if ($poolCode === 'V4' && !empty($node->retopup_triggered))
                    <div class="binary-card-package">
                        <span>Re-topup</span>
                        <strong class="text-success">$40 Recycled</strong>
                    </div>
                @endif

                @if ($hasChildren)
                    <div class="level-node-footer">
                        <button type="button" class="level-toggle-btn" title="Toggle batch slots" data-target="{{ $nodeDomKey }}">
                            <i class="fe fe-layers"></i>
                            <span>{{ (int) $node->required_slots }} IDs Batch</span>
                            <i class="fe fe-chevron-down toggle-icon"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        @if ($hasChildren)
            <ul class="level-tree-children" id="branch-{{ $nodeDomKey }}">
                @foreach ($node->children as $child)
                    @include('member.pool.partials.pool-tree-node', ['node' => $child, 'poolCode' => $poolCode])
                @endforeach
            </ul>
        @endif
    </li>
@endif
