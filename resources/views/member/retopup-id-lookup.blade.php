@extends('member.layouts.main')
@section('title', 'Re-topup ID Lookup')
@section('container')
    <svg class="member-electric-svg" aria-hidden="true" focusable="false">
        <defs>
            <filter id="member-wave-color" color-interpolation-filters="sRGB" x="-20%" y="-20%" width="140%" height="140%">
                <feTurbulence type="turbulence" baseFrequency="0.02" numOctaves="7" />
                <feColorMatrix type="hueRotate" result="pt1">
                    <animate attributeName="values" values="0;360;" dur=".6s" repeatCount="indefinite"
                        calcMode="paced" />
                </feColorMatrix>
                <feComposite />
                <feTurbulence type="turbulence" baseFrequency="0.03" numOctaves="7" seed="5" />
                <feColorMatrix type="hueRotate" result="pt2">
                    <animate attributeName="values" values="0; 333; 199; 286; 64; 168; 256; 157; 360;" dur="5s"
                        repeatCount="indefinite" calcMode="paced" />
                </feColorMatrix>
                <feBlend in="pt1" in2="pt2" mode="normal" result="combinedNoise" />
                <feDisplacementMap in="SourceGraphic" scale="30" xChannelSelector="R" yChannelSelector="B" />
            </filter>
        </defs>
    </svg>

    <div class="main-content app-content">
        <div class="container-fluid">
            <section class="member-hero-panel mt-4 mb-4">
                <div class="row g-4 align-items-center">
                    <div class="col-xl-7">
                        <span class="member-pill">
                            <i class="ti ti-refresh"></i> Re-topup & Rebirth ID Lookup
                        </span>
                        <h1 class="member-hero-title">Re-topup ID Lookup</h1>
                        <p class="member-soft-text fs-6 mb-0">
                            Check earnings, pool stage progress, and income cards for each V4 $40 Re-topup Rebirth ID generated under your account.
                        </p>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <span class="member-pill">
                                <i class="ti ti-user"></i> Main ID: {{ $data['memberid'] ?? '-' }}
                            </span>
                            <span class="member-pill">
                                <i class="ti ti-git-branch"></i> Total Rebirth IDs: {{ $rebirthPositions->count() }}
                            </span>
                            @if (!empty($selectedCode))
                                <span class="member-pill">
                                    <i class="ti ti-target"></i> Selected: {{ $selectedCode }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-xl-5">
                        <div class="member-hero-sidecard">
                            <div class="member-hero-sidecard__label mb-2">Lookup Your Re-topup ID</div>
                            <style>
                                .member-lookup-input {
                                    background: rgba(15, 20, 28, 0.92) !important;
                                    color: #f6f1e8 !important;
                                    border: 1px solid rgba(205, 176, 106, 0.3) !important;
                                    border-radius: 10px !important;
                                }
                                .member-lookup-input::placeholder {
                                    color: #9aa3b2 !important;
                                    opacity: 1 !important;
                                }
                                .member-lookup-input:focus {
                                    background: rgba(15, 20, 28, 0.98) !important;
                                    color: #ffffff !important;
                                    border-color: rgba(205, 176, 106, 0.65) !important;
                                    box-shadow: 0 0 0 0.2rem rgba(217, 179, 107, 0.16) !important;
                                }
                            </style>
                            <form method="GET" action="{{ url('/member/retopup-id-lookup') }}" class="d-flex flex-column flex-sm-row gap-2">
                                <input type="text"
                                    name="position_code"
                                    class="form-control member-lookup-input"
                                    placeholder="e.g. {{ ($data['memberid'] ?? 'QRB123456') }}-R1"
                                    value="{{ $searchedCode ?: $selectedCode }}"
                                    required>
                                <button type="submit" class="btn btn-primary text-nowrap">
                                    <i class="ti ti-search me-1"></i> Lookup
                                </button>
                                @if (!empty($searchedCode))
                                    <a href="{{ url('/member/retopup-id-lookup') }}" class="btn btn-outline-light text-nowrap">Reset</a>
                                @endif
                            </form>
                            @if ($rebirthPositions->isNotEmpty())
                                <div class="mt-3">
                                    <small class="d-block member-soft-text mb-2">Your Rebirth IDs (click to inspect):</small>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($rebirthPositions as $pos)
                                            @php
                                                $posCode = $pos->displayPositionCode();
                                                $isActive = ($selectedCode === $posCode);
                                            @endphp
                                            <a href="{{ url('/member/retopup-id-lookup?position_code=' . urlencode($posCode)) }}"
                                                class="btn btn-sm {{ $isActive ? 'btn-primary' : 'btn-outline-secondary text-light' }}">
                                                {{ $posCode }} (Q#{{ $pos->queue_no }})
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            @if (!empty($lookupError))
                <div class="alert alert-warning alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <i class="ti ti-alert-triangle me-1"></i> {{ $lookupError }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (!empty($poolSummary))
                <div class="member-section-title mb-3">
                    <h5>Selected Re-topup ID: {{ $poolSummary['position_code'] }}</h5>
                    <p class="member-soft-text mb-0">Pool progression, qualified rewards, and V1–V4 stages for this Rebirth ID.</p>
                </div>

                <section class="member-dashboard-section member-dashboard-section--stats mb-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6 d-flex">
                            <div class="card custom-card h-100 w-100 mb-0">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body d-flex align-items-center">
                                    <div class="d-flex align-items-center w-100">
                                        <div class="me-3 lh-1 flex-shrink-0">
                                            <span class="avatar avatar-lg bg-warning-transparent text-warning">
                                                <i class="ti ti-git-branch fs-4"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                                <p class="mb-0">Re-topup ID</p>
                                                <span class="badge bg-info-transparent text-info">$ {{ number_format($poolSummary['entry_amount'], 0) }} Entry</span>
                                            </div>
                                            <h5 class="fw-semibold mb-0 text-truncate">{{ $poolSummary['position_code'] }}</h5>
                                            <small class="text-muted">
                                                Rebirth #{{ $poolSummary['rebirth_index'] }}
                                                @if (!empty($poolSummary['source_position_code']))
                                                    · From V4: {{ $poolSummary['source_position_code'] }}
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 d-flex">
                            <div class="card custom-card h-100 w-100 mb-0">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body d-flex align-items-center">
                                    <div class="d-flex align-items-center w-100">
                                        <div class="me-3 lh-1 flex-shrink-0">
                                            <span class="avatar avatar-lg bg-success-transparent text-success">
                                                <i class="ti ti-layers-intersect fs-4"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                                <p class="mb-0">Current Pool Stage</p>
                                                <span class="badge {{ $poolSummary['status'] === 'Qualified' ? 'bg-success-transparent text-success' : 'bg-warning-transparent text-warning' }}">
                                                    {{ $poolSummary['status'] }}
                                                </span>
                                            </div>
                                            <h5 class="fw-semibold mb-0 text-truncate">
                                                {{ $poolSummary['pool_code'] }} Pool · {{ $poolSummary['filled_slots'] }}/{{ $poolSummary['required_slots'] }} IDs
                                            </h5>
                                            <small class="text-muted">
                                                Queue #{{ $poolSummary['queue_no'] }} · {{ $poolSummary['status'] === 'Qualified' ? 'Completed' : ($poolSummary['queue_ids_needed'] . ' IDs Needed') }}
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 d-flex">
                            <div class="card custom-card h-100 w-100 mb-0">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body d-flex align-items-center">
                                    <div class="d-flex align-items-center w-100">
                                        <div class="me-3 lh-1 flex-shrink-0">
                                            <span class="avatar avatar-lg bg-info-transparent text-info">
                                                <i class="ti ti-award fs-4"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <p class="mb-1">Qualified Pool Rewards (V1–V4)</p>
                                            <h5 class="fw-semibold mb-0 text-truncate">$ {{ number_format($poolSummary['qualified_reward_total'], 2) }}</h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 d-flex">
                            <div class="card custom-card h-100 w-100 mb-0">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body d-flex align-items-center">
                                    <div class="d-flex align-items-center w-100">
                                        <div class="me-3 lh-1 flex-shrink-0">
                                            <span class="avatar avatar-lg bg-warning-transparent text-warning">
                                                <i class="ti ti-refresh fs-4"></i>
                                            </span>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <p class="mb-1">Next V4 Re-topup Status</p>
                                            <h5 class="fw-semibold mb-0 text-truncate">
                                                {{ $poolSummary['retopup_triggered'] ? ('$' . number_format($poolSummary['retopup_amount'], 0) . ' Re-topup Done') : 'Pending V4 Completion' }}
                                            </h5>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 d-flex">
                            <a href="{{ url('/member/pool/view-genealogy/' . $poolSummary['pool_code'] . '/' . $poolSummary['id']) }}" class="card custom-card h-100 w-100 mb-0 text-decoration-none">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body">
                                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-3">
                                        <div>
                                            <p class="mb-0">Pool Progression (V1 → V4)</p>
                                        </div>
                                        <span class="member-pill">Open {{ $poolSummary['position_code'] }} in Pool Tree <i class="ti ti-arrow-up-right"></i></span>
                                    </div>
                                    <div class="row g-3">
                                        @foreach ($poolSummary['stages'] as $stage)
                                            <div class="col-12 col-sm-6 col-xl-3">
                                                <div class="member-mini-stat h-100">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <span class="label">{{ $stage['title'] }} (${{ number_format($stage['reward_amount'], 0) }})</span>
                                                        <span class="badge {{ $stage['status'] === 'Qualified' ? 'bg-success-transparent text-success' : ($stage['status'] === 'Waiting' ? 'bg-warning-transparent text-warning' : 'bg-secondary-transparent text-muted') }}">
                                                            {{ $stage['status'] }}
                                                        </span>
                                                    </div>
                                                    <div class="value">
                                                        {{ $stage['queue_no'] ? ($stage['filled_slots'] . '/' . $stage['required_slots'] . ' IDs · Q#' . $stage['queue_no']) : 'Not Entered' }}
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </section>
            @else
                <section class="member-dashboard-section member-dashboard-section--stats mb-4">
                    <div class="row g-3">
                        <div class="col-12 d-flex">
                            <div class="card custom-card w-100 mb-0">
                                <div class="top-left"></div>
                                <div class="bottom-left"></div>
                                <div class="bottom-right"></div>
                                <div class="top-right"></div>
                                <div class="card-body text-center py-4">
                                    <h5 class="fw-semibold mb-2">No Re-topup / Rebirth IDs Found</h5>
                                    <p class="member-soft-text mb-3">
                                        When your Pool position completes V4 ($50), $40 Re-topup triggers automatically and creates 2 Rebirth IDs ($20 + $20) in V1 Pool.
                                    </p>
                                    <div>
                                        <a href="{{ url('/member/pool/genealogy') }}" class="btn btn-primary btn-sm px-4">
                                            <i class="ti ti-layers-intersect me-1"></i> View Pool Genealogy
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            @endif

            <div class="member-section-title mb-3">
                <h5>Re-topup ID Income Breakdown{{ !empty($selectedCode) ? ' — ' . $selectedCode : '' }}</h5>
                <p class="member-soft-text mb-0">Income cards tracked for the selected Re-topup / Rebirth ID.</p>
            </div>

            @php
                $electricCards = [
                    ['title' => 'Total Income', 'tag' => 'Re-topup ID', 'variant' => 'red', 'amount' => $incomes['total']],
                    ['title' => 'Global Single Leg Income', 'tag' => 'Income', 'variant' => 'cyan', 'amount' => $incomes['global_single_leg']],
                    ['title' => 'Binary Income', 'tag' => 'Income', 'variant' => 'blue', 'amount' => $incomes['binary']],
                    ['title' => 'DAO Binary Income', 'tag' => 'DAO', 'variant' => 'gold', 'amount' => $incomes['dao_binary']],
                    ['title' => 'Reward Income', 'tag' => 'Income', 'variant' => 'violet', 'amount' => $incomes['reward']],
                    ['title' => 'Level Income', 'tag' => 'Income', 'variant' => 'green', 'amount' => $incomes['level']],
                ];
            @endphp

            @include('member.partials.electric-income-cards', ['cards' => $electricCards])
        </div>
    </div>
@endsection
