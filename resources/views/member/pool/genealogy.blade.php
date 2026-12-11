@extends('member.layouts.main')
@section('title', 'Pool Genealogy')
@section('container')
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="row">
                <div class="mb-3 mt-3">
                    <h5 class="fw-medium mb-0">Pool Genealogy ({{ $poolCode }} Pool)</h5>
                    <div class="text-muted fs-13 op-8 mb-3">
                        Single-Leg FIFO Autopool — {{ $poolConfig['required'] }} IDs fill under each position to earn ${{ number_format($poolConfig['reward'], 0) }}
                    </div>
                </div>

                @if (session()->has('searchMsg'))
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                        <i class="fe fe-alert-circle me-1"></i> {{ session('searchMsg') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session()->has('failedMsg'))
                    <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                        <i class="fe fe-alert-triangle me-1"></i> {{ session('failedMsg') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="col-xl-12">
                    <div class="level-genealogy-container">
                        <!-- Pool Tabs & Search Bar -->
                        <div class="level-search-banner">
                            <div class="row align-items-center justify-content-between g-2">
                                <div class="col-md-7 d-flex flex-wrap align-items-center gap-2">
                                    <h6 class="level-search-title me-2 mb-0">
                                        <i class="fe fe-layers"></i>
                                        Pools:
                                    </h6>
                                    @foreach ($pools as $code => $cfg)
                                        <a href="{{ url('/member/pool/genealogy/' . $code) }}"
                                            class="btn btn-sm {{ $poolCode === $code ? 'btn-primary' : 'btn-outline-secondary text-light' }}">
                                            {{ $code }} · ${{ number_format($cfg['reward'], 0) }} ({{ $cfg['required'] }} IDs)
                                        </a>
                                    @endforeach
                                </div>
                                <div class="col-md-5 col-lg-4">
                                    <form action="{{ route('searchPoolGenealogy') }}" method="post" class="m-0">
                                        @csrf
                                        <input type="hidden" name="pool_code" value="{{ $poolCode }}">
                                        <div class="input-group">
                                            <input type="text" class="form-control form-control-sm level-search-input"
                                                placeholder="Search Member ID in {{ $poolCode }}" name="searchid"
                                                value="{{ request('searchid') }}" required>
                                            <button class="btn btn-sm level-search-btn" type="submit">
                                                <i class="fe fe-arrow-right"></i> Search
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        @if (empty($is_root_view) || ($d_data['memberid'] ?? null) !== ($data['memberid'] ?? null))
                            <div class="level-reroot-banner">
                                <div>
                                    <i class="fe fe-info me-1"></i> Viewing {{ $poolCode }} slots for:
                                    <strong>{{ $tree ? ($tree->display_id ?? $tree->memberid) : ($d_data['memberid'] ?? '-') }}</strong>
                                    ({{ $d_data['name'] ?? 'Member' }})
                                </div>
                                <a href="{{ url('/member/pool/genealogy/' . $poolCode) }}" class="level-back-root-btn">
                                    <i class="fe fe-corner-up-left"></i> Return to My {{ $poolCode }} View
                                </a>
                            </div>
                        @endif

                        @if (!empty($memberPositions) && $memberPositions->count() > 1)
                            <div class="level-search-banner mt-2">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="small fw-semibold text-light">
                                            <i class="fe fe-git-branch me-1"></i> IDs in {{ $poolCode }} ({{ $memberPositions->count() }}):
                                        </span>
                                        @foreach ($memberPositions as $pos)
                                            @php
                                                $posLabel = $pos->displayPositionCode();
                                                $isCurrentPos = $tree && ((int) $tree->id === (int) $pos->id);
                                            @endphp
                                            <a href="{{ url('/member/pool/view-genealogy/' . $poolCode . '/' . $pos->id) }}"
                                                class="btn btn-sm {{ $isCurrentPos ? 'btn-success' : 'btn-outline-secondary text-light' }}">
                                                {{ $posLabel }}
                                                <small class="opacity-75">
                                                    ({{ $pos->is_rebirth ? ('Rebirth · Q#' . $pos->queue_no) : ('Main · Q#' . $pos->queue_no) }})
                                                </small>
                                            </a>
                                        @endforeach
                                    </div>
                                    <div class="small text-muted">
                                        @if (($rebirthStats['retopup_count'] ?? 0) > 0)
                                            V4 Auto Re-topup: <strong>{{ $rebirthStats['retopup_count'] }} × $40</strong> ({{ $rebirthStats['rebirth_ids'] ?? 0 }} Rebirth IDs in V1)
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Summary Bar & Toolbar -->
                        <div class="level-stats-bar">
                            <div class="level-stats-chips">
                                <div class="level-stat-pill stat-total">
                                    <span class="lvl-num">{{ $poolCode }} Reward:</span>
                                    <strong>$ {{ number_format($poolConfig['reward'], 0) }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Queue #:</span>
                                    <strong>{{ $tree ? '#' . $tree->queue_no : '-' }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Placed Under:</span>
                                    <strong>{{ $tree && $tree->parent_memberid ? ($tree->parent_memberid . ' (Slot #' . $tree->slot_no . ')') : ($tree ? 'Top of Queue' : '-') }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Slots Filled:</span>
                                    <strong>{{ $filledCount ?? 0 }} / {{ $poolConfig['required'] }}</strong>
                                </div>
                                <div class="level-stat-pill stat-total">
                                    <span class="lvl-num">IDs Needed (My Batch):</span>
                                    <strong>{{ $tree ? ($tree->status === 'Qualified' ? 'Completed' : ($directIdsRequired . ' IDs')) : '-' }}</strong>
                                </div>
                                <div class="level-stat-pill stat-total">
                                    <span class="lvl-num">Queue IDs Needed to Complete:</span>
                                    <strong>{{ $tree ? ($tree->status === 'Qualified' ? 'Completed' : ($queueIdsRequired . ' IDs')) : '-' }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Total in {{ $poolCode }}:</span>
                                    <strong>{{ $totalInPool ?? 0 }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Rebirth IDs (V1):</span>
                                    <strong>{{ $rebirthStats['rebirth_ids'] ?? 0 }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>V4 Re-topups ($40):</span>
                                    <strong>{{ $rebirthStats['retopup_count'] ?? 0 }}</strong>
                                </div>
                            </div>

                            <div class="level-toolbar">
                                <button type="button" class="level-tool-btn" id="treeZoomIn" title="Zoom In">
                                    <i class="fe fe-plus"></i>
                                </button>
                                <button type="button" class="level-tool-btn" id="treeZoomOut" title="Zoom Out">
                                    <i class="fe fe-minus"></i>
                                </button>
                                <button type="button" class="level-tool-btn" id="treeResetZoom" title="Reset Zoom">
                                    <i class="fe fe-refresh-cw"></i>
                                </button>
                                <button type="button" class="level-tool-btn" id="treeExpandAll" title="Expand Batch">
                                    <i class="fe fe-maximize-2"></i>
                                </button>
                                <button type="button" class="level-tool-btn" id="treeCollapseAll" title="Collapse Batch">
                                    <i class="fe fe-minimize-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Pool Tree Viewport -->
                        <div class="level-tree-viewport" id="levelTreeViewport">
                            <div class="level-tree-canvas" id="levelTreeCanvas">
                                @if (!empty($tree))
                                    <ul class="level-tree-root-list">
                                        @include('member.pool.partials.pool-tree-node', ['node' => $tree, 'poolCode' => $poolCode])
                                    </ul>
                                @else
                                    <div class="level-empty-state">
                                        <div class="level-empty-icon">
                                            <i class="fe fe-layers"></i>
                                        </div>
                                        <h5>No Entry in {{ $poolCode }} Pool Yet</h5>
                                        <p>
                                            @if ($poolCode === 'V1')
                                                V1 Pool entry happens automatically when a member account becomes Active.
                                            @else
                                                Members enter {{ $poolCode }} automatically after qualifying the previous pool.
                                            @endif
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Pool Details Popup -->
    <div class="genealogy-popup-backdrop" id="genealogyPopupBackdrop"></div>
    <div class="genealogy-floating-popup" id="genealogyFloatingPopup" role="dialog" aria-hidden="true">
        <button type="button" class="popup-close-btn" id="genealogyPopupCloseBtn" aria-label="Close">
            <i class="fe fe-x"></i>
        </button>
        <div class="level-popup-header">
            <div class="popup-avatar">
                <img src="" id="popAvatar" alt="Avatar" onerror="this.src='{{ asset('uploads/avatar.jpg') }}'">
            </div>
            <div class="popup-user-meta">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="level-tag" id="popLevelTag">V1</span>
                    <span class="level-node-status" id="popStatus">Waiting</span>
                </div>
                <h5 class="popup-name" id="popName">Member Name</h5>
                <span class="popup-id" id="popId">QRB123456</span>
            </div>
        </div>
        <div class="level-popup-body">
            <div class="popup-row">
                <span class="popup-label">Pool</span>
                <span class="popup-value" id="popPool">V1 Pool ($ 10)</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Queue Position</span>
                <span class="popup-value" id="popQueue">#1</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Placed Under</span>
                <span class="popup-value" id="popParent">Top of Queue</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Slots Progress</span>
                <span class="popup-value" id="popProgress">0 / 5 IDs</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">IDs Required</span>
                <span class="popup-value" id="popRequired">5 IDs</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Entry Type</span>
                <span class="popup-value" id="popType">Main ID ($20)</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Retopup / Recycle</span>
                <span class="popup-value" id="popRetopup">-</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Sponsor ID</span>
                <span class="popup-value" id="popSponsor">-</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Package</span>
                <span class="popup-value" id="popPackage">$ 0.00</span>
            </div>
        </div>
        <div class="level-popup-footer">
            <a href="#" class="popup-tree-btn" id="popViewTreeBtn">
                <i class="fe fe-layers me-1"></i> View {{ $poolCode }} Slots
            </a>
        </div>
    </div>

    @push('user-scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const canvas = document.getElementById('levelTreeCanvas');
                const viewport = document.getElementById('levelTreeViewport');
                const popup = document.getElementById('genealogyFloatingPopup');
                const backdrop = document.getElementById('genealogyPopupBackdrop');
                const closeBtn = document.getElementById('genealogyPopupCloseBtn');

                const popAvatar = document.getElementById('popAvatar');
                const popLevelTag = document.getElementById('popLevelTag');
                const popStatus = document.getElementById('popStatus');
                const popName = document.getElementById('popName');
                const popId = document.getElementById('popId');
                const popPool = document.getElementById('popPool');
                const popQueue = document.getElementById('popQueue');
                const popParent = document.getElementById('popParent');
                const popProgress = document.getElementById('popProgress');
                const popRequired = document.getElementById('popRequired');
                const popType = document.getElementById('popType');
                const popRetopup = document.getElementById('popRetopup');
                const popSponsor = document.getElementById('popSponsor');
                const popPackage = document.getElementById('popPackage');
                const popViewTreeBtn = document.getElementById('popViewTreeBtn');

                let activeCard = null;
                let showTimer = null;
                let hideTimer = null;
                let isMouseOverPopup = false;
                let currentScale = 1;
                const minScale = 0.4;
                const maxScale = 1.6;
                const scaleStep = 0.15;

                function applyScale(scale) {
                    currentScale = Math.min(Math.max(scale, minScale), maxScale);
                    if (canvas) canvas.style.transform = `scale(${currentScale})`;
                    if (activeCard && popup && popup.classList.contains('is-visible')) {
                        updatePopupPosition(activeCard);
                    }
                }

                const btnZoomIn = document.getElementById('treeZoomIn');
                const btnZoomOut = document.getElementById('treeZoomOut');
                const btnReset = document.getElementById('treeResetZoom');
                const btnExpandAll = document.getElementById('treeExpandAll');
                const btnCollapseAll = document.getElementById('treeCollapseAll');

                if (btnZoomIn) btnZoomIn.addEventListener('click', () => applyScale(currentScale + scaleStep));
                if (btnZoomOut) btnZoomOut.addEventListener('click', () => applyScale(currentScale - scaleStep));
                if (btnReset) {
                    btnReset.addEventListener('click', () => {
                        applyScale(1);
                        if (viewport) viewport.scrollLeft = (viewport.scrollWidth - viewport.clientWidth) / 2;
                    });
                }

                if (btnExpandAll) {
                    btnExpandAll.addEventListener('click', () => {
                        document.querySelectorAll('.level-tree-node-item.is-collapsed').forEach(n => n.classList.remove('is-collapsed'));
                        if (activeCard) updatePopupPosition(activeCard);
                    });
                }
                if (btnCollapseAll) {
                    btnCollapseAll.addEventListener('click', () => {
                        document.querySelectorAll('.level-tree-node-item.has-children').forEach(n => {
                            if (n.classList.contains('is-root-node')) n.classList.add('is-collapsed');
                        });
                        hidePopup();
                    });
                }

                document.querySelectorAll('.level-toggle-btn').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const nodeItem = this.closest('.level-tree-node-item');
                        if (nodeItem) nodeItem.classList.toggle('is-collapsed');
                        if (activeCard) setTimeout(() => updatePopupPosition(activeCard), 50);
                    });
                });

                function showPopupForCard(card) {
                    if (!card || !popup) return;
                    activeCard = card;

                    const d = card.dataset;
                    if (popAvatar) popAvatar.src = d.avatar || '{{ asset('uploads/avatar.jpg') }}';
                    if (popLevelTag) {
                        popLevelTag.textContent = d.level || 'V1';
                        popLevelTag.className = 'level-tag ' + (d.levelClass || '');
                    }
                    if (popStatus) {
                        popStatus.textContent = d.status || 'Waiting';
                        popStatus.className = 'level-node-status ' + (d.statusClass || '');
                    }
                    if (popName) popName.textContent = d.name || 'Member';
                    if (popId) popId.textContent = d.memberId || '';
                    if (popPool) popPool.textContent = d.pool || 'V1 Pool';
                    if (popQueue) popQueue.textContent = d.queue || '#1';
                    if (popParent) popParent.textContent = d.parent || 'Top of Queue';
                    if (popProgress) popProgress.textContent = d.progress || '0 / 5 IDs';
                    if (popRequired) popRequired.textContent = d.required || '-';
                    if (popType) popType.textContent = d.type || 'Main ID ($20)';
                    if (popRetopup) popRetopup.textContent = d.retopup || '-';
                    if (popSponsor) popSponsor.textContent = d.sponsor || '-';
                    if (popPackage) popPackage.textContent = d.package || '$ 0.00';
                    if (popViewTreeBtn) popViewTreeBtn.href = d.viewUrl || '#';

                    updatePopupPosition(card);
                    popup.classList.add('is-visible');
                    popup.setAttribute('aria-hidden', 'false');
                    if (window.innerWidth <= 600 && backdrop) backdrop.classList.add('is-visible');
                }

                function updatePopupPosition(card) {
                    if (!card || !popup) return;
                    const isMobile = window.innerWidth <= 600;
                    if (isMobile) {
                        popup.classList.add('is-mobile-sheet');
                        popup.style.top = '';
                        popup.style.left = '';
                        popup.style.right = '';
                        popup.style.bottom = '';
                        return;
                    }
                    popup.classList.remove('is-mobile-sheet');
                    if (backdrop) backdrop.classList.remove('is-visible');

                    const rect = card.getBoundingClientRect();
                    const popWidth = popup.offsetWidth || 285;
                    const popHeight = popup.offsetHeight || 330;
                    const gap = 14;
                    const margin = 14;

                    let targetLeft = (window.innerWidth - rect.right >= popWidth + gap + margin)
                        ? rect.right + gap
                        : (rect.left >= popWidth + gap + margin ? rect.left - popWidth - gap : rect.left + (rect.width - popWidth) / 2);
                    let targetTop = rect.top + (rect.height - popHeight) / 2;

                    targetLeft = Math.max(margin, Math.min(window.innerWidth - popWidth - margin, targetLeft));
                    targetTop = Math.max(margin, Math.min(window.innerHeight - popHeight - margin, targetTop));

                    popup.style.top = `${Math.round(targetTop)}px`;
                    popup.style.left = `${Math.round(targetLeft)}px`;
                    popup.style.right = 'auto';
                    popup.style.bottom = 'auto';
                }

                function hidePopup() {
                    if (!popup) return;
                    popup.classList.remove('is-visible');
                    popup.setAttribute('aria-hidden', 'true');
                    if (backdrop) backdrop.classList.remove('is-visible');
                    activeCard = null;
                }

                document.querySelectorAll('.level-node-card').forEach(card => {
                    card.addEventListener('mouseenter', function () {
                        if (window.innerWidth <= 600 || this.dataset.temporarilyClosed === 'true') return;
                        clearTimeout(hideTimer);
                        clearTimeout(showTimer);
                        showTimer = setTimeout(() => showPopupForCard(this), 120);
                    });

                    card.addEventListener('mouseleave', function () {
                        delete this.dataset.temporarilyClosed;
                        clearTimeout(showTimer);
                        hideTimer = setTimeout(() => { if (!isMouseOverPopup) hidePopup(); }, 200);
                    });

                    card.addEventListener('click', function (e) {
                        if (e.target.closest('.level-toggle-btn, .level-node-avatar-link, .level-node-id')) return;
                        delete this.dataset.temporarilyClosed;
                        clearTimeout(showTimer);
                        clearTimeout(hideTimer);
                        showPopupForCard(this);
                    });
                });

                if (popup) {
                    popup.addEventListener('mouseenter', () => {
                        if (window.innerWidth <= 600) return;
                        isMouseOverPopup = true;
                        clearTimeout(hideTimer);
                    });
                    popup.addEventListener('mouseleave', () => {
                        if (window.innerWidth <= 600) return;
                        isMouseOverPopup = false;
                        hideTimer = setTimeout(() => hidePopup(), 180);
                    });
                    popup.addEventListener('click', (e) => e.stopPropagation());
                }

                if (closeBtn) {
                    closeBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (activeCard) activeCard.dataset.temporarilyClosed = 'true';
                        hidePopup();
                    });
                }
                if (backdrop) backdrop.addEventListener('click', () => hidePopup());
                document.addEventListener('click', (e) => {
                    if (!e.target.closest('.level-node-card, .genealogy-floating-popup')) hidePopup();
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') hidePopup();
                });
            });
        </script>
    @endpush
@endsection
