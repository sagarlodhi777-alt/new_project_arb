    <!-- MAIN-CONTENT -->
    <div class="main-content app-content">
        <div class="container-fluid">
            <!-- Breadcrumbs / Page Title -->
            <div class="row">
                <div class="mb-3 mt-3">
                    <h5 class="fw-medium mb-0">{{ $pageTitle ?? 'Binary Geneology' }}</h5>
                    <div class="text-muted fs-13 op-8 mb-3">
                        {{ $pageSubtitle ?? 'Check your Binary Left / Right Team Geneology' }}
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
                        <!-- Search Members Bar -->
                        <div class="level-search-banner">
                            <div class="row align-items-center justify-content-between g-2">
                                <div class="col-md-5">
                                    <h6 class="level-search-title">
                                        <i class="fe fe-search"></i>
                                        Search Binary Tree
                                    </h6>
                                </div>
                                <div class="col-md-5 col-lg-4">
                                    <form action="{{ route('searchGenelogy') }}" method="post" class="m-0">
                                        @csrf
                                        <div class="input-group">
                                            <input type="text" class="form-control form-control-sm level-search-input"
                                                placeholder="Enter Member ID (e.g. QRB123456)" name="searchid"
                                                value="{{ request('searchid') }}" required>
                                            <button class="btn btn-sm level-search-btn" type="submit">
                                                <i class="fe fe-arrow-right"></i> Search
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Reroot / Downline Notice if viewing non-root -->
                        @if (empty($is_root_view) || ($d_data['memberid'] ?? null) !== ($data['memberid'] ?? null))
                            <div class="level-reroot-banner">
                                <div>
                                    <i class="fe fe-info me-1"></i> Viewing binary tree for member:
                                    <strong>{{ $d_data['memberid'] }}</strong> ({{ $d_data['name'] ?: 'Member' }})
                                </div>
                                <a href="{{ url('/member/team/geneology') }}" class="level-back-root-btn">
                                    <i class="fe fe-corner-up-left"></i> Return to My Tree
                                </a>
                            </div>
                        @endif

                        <!-- Binary Summary Bar & Toolbar -->
                        <div class="level-stats-bar">
                            <div class="level-stats-chips">
                                <div class="level-stat-pill stat-total">
                                    <span class="lvl-num">Left Count:</span>
                                    <strong>{{ (int)($d_data['left_count'] ?? 0) }}</strong>
                                </div>
                                <div class="level-stat-pill stat-total">
                                    <span class="lvl-num">Right Count:</span>
                                    <strong>{{ (int)($d_data['right_count'] ?? 0) }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Left Biz:</span>
                                    <strong>$ {{ number_format((float)($d_data['left_amount'] ?? 0), 2) }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Right Biz:</span>
                                    <strong>$ {{ number_format((float)($d_data['right_amount'] ?? 0), 2) }}</strong>
                                </div>
                                <div class="level-stat-pill">
                                    <span>Package:</span>
                                    <strong>$ {{ number_format((float)($d_data['package'] ?? 0), 2) }}</strong>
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
                                <button type="button" class="level-tool-btn" id="treeExpandAll" title="Expand All Branches">
                                    <i class="fe fe-maximize-2"></i>
                                </button>
                                <button type="button" class="level-tool-btn" id="treeCollapseAll" title="Collapse All Branches">
                                    <i class="fe fe-minimize-2"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Binary Tree Viewport -->
                        <div class="level-tree-viewport" id="levelTreeViewport">
                            <div class="level-tree-canvas" id="levelTreeCanvas">
                                @if (!empty($tree))
                                    <ul class="level-tree-root-list">
                                        @include('member.team.partials.tree-node', ['node' => $tree])
                                    </ul>
                                @else
                                    <div class="level-empty-state">
                                        <div class="level-empty-icon">
                                            <i class="fe fe-users"></i>
                                        </div>
                                        <h5>No Member Found</h5>
                                        <p>Unable to load binary genealogy for this member.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- End:: row-1 -->
        </div>
    </div>
    <!-- End::app-content -->

    <!-- Floating Member Details Popup Overlay (Portal Layer) -->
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
                    <span class="level-tag" id="popLevelTag">ROOT</span>
                    <span class="level-node-status" id="popStatus">Active</span>
                </div>
                <h5 class="popup-name" id="popName">Member Name</h5>
                <span class="popup-id" id="popId">QRB123456</span>
            </div>
        </div>
        <div class="level-popup-body">
            <div class="popup-row">
                <span class="popup-label">Sponsor ID</span>
                <span class="popup-value" id="popSponsor">-</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Placement ID</span>
                <span class="popup-value" id="popPlacement">-</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Package</span>
                <span class="popup-value" id="popPackage">$ 0.00</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Left Count</span>
                <span class="popup-value" id="popLeftCount">0</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Right Count</span>
                <span class="popup-value" id="popRightCount">0</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Left Biz</span>
                <span class="popup-value" id="popLeftAmount">$ 0.00</span>
            </div>
            <div class="popup-row">
                <span class="popup-label">Right Biz</span>
                <span class="popup-value" id="popRightAmount">$ 0.00</span>
            </div>
        </div>
        <div class="level-popup-footer">
            <a href="#" class="popup-tree-btn" id="popViewTreeBtn">
                <i class="fe fe-git-pull-request me-1"></i> View Binary Tree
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
                const popSponsor = document.getElementById('popSponsor');
                const popPlacement = document.getElementById('popPlacement');
                const popPackage = document.getElementById('popPackage');
                const popLeftCount = document.getElementById('popLeftCount');
                const popRightCount = document.getElementById('popRightCount');
                const popLeftAmount = document.getElementById('popLeftAmount');
                const popRightAmount = document.getElementById('popRightAmount');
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
                    if (canvas) {
                        canvas.style.transform = `scale(${currentScale})`;
                    }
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
                        if (viewport) {
                            viewport.scrollLeft = (viewport.scrollWidth - viewport.clientWidth) / 2;
                        }
                    });
                }

                if (btnExpandAll) {
                    btnExpandAll.addEventListener('click', () => {
                        document.querySelectorAll('.level-tree-node-item.is-collapsed').forEach(node => {
                            node.classList.remove('is-collapsed');
                        });
                        if (activeCard) updatePopupPosition(activeCard);
                    });
                }
                if (btnCollapseAll) {
                    btnCollapseAll.addEventListener('click', () => {
                        document.querySelectorAll('.level-tree-node-item.has-children').forEach(node => {
                            if (!node.classList.contains('is-root-node')) {
                                node.classList.add('is-collapsed');
                            }
                        });
                        hidePopup();
                    });
                }

                document.querySelectorAll('.level-toggle-btn').forEach(btn => {
                    btn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        const nodeItem = this.closest('.level-tree-node-item');
                        if (nodeItem) {
                            nodeItem.classList.toggle('is-collapsed');
                        }
                        if (activeCard) {
                            setTimeout(() => updatePopupPosition(activeCard), 50);
                        }
                    });
                });

                function showPopupForCard(card) {
                    if (!card || !popup) return;
                    activeCard = card;

                    const d = card.dataset;
                    if (popAvatar) popAvatar.src = d.avatar || '{{ asset('uploads/avatar.jpg') }}';
                    if (popLevelTag) {
                        popLevelTag.textContent = d.level || 'ROOT';
                        popLevelTag.className = 'level-tag ' + (d.levelClass || '');
                    }
                    if (popStatus) {
                        popStatus.textContent = d.status || 'Active';
                        popStatus.className = 'level-node-status ' + (d.statusClass || '');
                    }
                    if (popName) popName.textContent = d.name || 'Member';
                    if (popId) popId.textContent = d.memberId || '';
                    if (popSponsor) popSponsor.textContent = d.sponsor || '-';
                    if (popPlacement) popPlacement.textContent = d.placement || '-';
                    if (popPackage) popPackage.textContent = d.package || '$ 0.00';
                    if (popLeftCount) popLeftCount.textContent = d.leftcount || '0';
                    if (popRightCount) popRightCount.textContent = d.rightcount || '0';
                    if (popLeftAmount) popLeftAmount.textContent = d.leftamount || '$ 0.00';
                    if (popRightAmount) popRightAmount.textContent = d.rightamount || '$ 0.00';
                    if (popViewTreeBtn) popViewTreeBtn.href = d.viewUrl || '#';

                    updatePopupPosition(card);

                    popup.classList.add('is-visible');
                    popup.setAttribute('aria-hidden', 'false');
                    if (window.innerWidth <= 600 && backdrop) {
                        backdrop.classList.add('is-visible');
                    }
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
                    const popHeight = popup.offsetHeight || 340;
                    const gap = 14;
                    const margin = 14;

                    const spaceRight = window.innerWidth - rect.right;
                    const spaceLeft = rect.left;
                    const spaceBottom = window.innerHeight - rect.bottom;
                    const spaceTop = rect.top;

                    let targetLeft = 0;
                    let targetTop = 0;

                    if (spaceRight >= popWidth + gap + margin) {
                        targetLeft = rect.right + gap;
                        targetTop = rect.top + (rect.height - popHeight) / 2;
                    } else if (spaceLeft >= popWidth + gap + margin) {
                        targetLeft = rect.left - popWidth - gap;
                        targetTop = rect.top + (rect.height - popHeight) / 2;
                    } else if (spaceBottom >= popHeight + gap + margin) {
                        targetLeft = rect.left + (rect.width - popWidth) / 2;
                        targetTop = rect.bottom + gap;
                    } else if (spaceTop >= popHeight + gap + margin) {
                        targetLeft = rect.left + (rect.width - popWidth) / 2;
                        targetTop = rect.top - popHeight - gap;
                    } else {
                        targetLeft = spaceRight >= spaceLeft ? rect.right + gap : rect.left - popWidth - gap;
                        targetTop = rect.top + (rect.height - popHeight) / 2;
                    }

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
                        if (window.innerWidth <= 600) return;
                        if (this.dataset.temporarilyClosed === 'true') return;

                        clearTimeout(hideTimer);
                        clearTimeout(showTimer);
                        showTimer = setTimeout(() => showPopupForCard(this), 120);
                    });

                    card.addEventListener('mouseleave', function () {
                        delete this.dataset.temporarilyClosed;
                        clearTimeout(showTimer);
                        hideTimer = setTimeout(() => {
                            if (!isMouseOverPopup) hidePopup();
                        }, 200);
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

                if (backdrop) {
                    backdrop.addEventListener('click', () => hidePopup());
                }

                document.addEventListener('click', (e) => {
                    if (!e.target.closest('.level-node-card, .genealogy-floating-popup')) {
                        hidePopup();
                    }
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') hidePopup();
                });

                if (viewport) {
                    let isDown = false;
                    let startX, startY, scrollLeft, scrollTop;

                    viewport.addEventListener('scroll', () => {
                        if (activeCard && popup && popup.classList.contains('is-visible') && window.innerWidth > 600) {
                            const rect = activeCard.getBoundingClientRect();
                            const vRect = viewport.getBoundingClientRect();
                            if (rect.bottom < vRect.top || rect.top > vRect.bottom || rect.right < vRect.left || rect.left > vRect.right) {
                                hidePopup();
                            } else {
                                updatePopupPosition(activeCard);
                            }
                        }
                    });

                    viewport.addEventListener('mousedown', (e) => {
                        if (e.target.closest('button, a, input, .level-node-card, .binary-empty-card')) return;
                        isDown = true;
                        viewport.classList.add('is-dragging');
                        startX = e.pageX - viewport.offsetLeft;
                        startY = e.pageY - viewport.offsetTop;
                        scrollLeft = viewport.scrollLeft;
                        scrollTop = viewport.scrollTop;
                    });

                    window.addEventListener('mouseup', () => {
                        isDown = false;
                        if (viewport) viewport.classList.remove('is-dragging');
                    });

                    viewport.addEventListener('mousemove', (e) => {
                        if (!isDown) return;
                        e.preventDefault();
                        const x = e.pageX - viewport.offsetLeft;
                        const y = e.pageY - viewport.offsetTop;
                        viewport.scrollLeft = scrollLeft - (x - startX) * 1.2;
                        viewport.scrollTop = scrollTop - (y - startY) * 1.2;
                    });

                    setTimeout(() => {
                        viewport.scrollLeft = (viewport.scrollWidth - viewport.clientWidth) / 2;
                    }, 100);
                }

                window.addEventListener('resize', () => {
                    if (activeCard && popup && popup.classList.contains('is-visible')) {
                        updatePopupPosition(activeCard);
                    }
                });
            });
        </script>
    @endpush
