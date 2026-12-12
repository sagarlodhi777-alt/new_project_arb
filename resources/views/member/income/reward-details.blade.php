@extends('member.layouts.main')
@section('title', 'Reward Details')
@section('container')

    <!-- Responsive & Theme Color Styles for Member Panel -->
    <style>
        .reward-stat-card {
            transition: transform 0.28s ease, border-color 0.28s ease, box-shadow 0.28s ease;
        }

        .reward-stat-card:hover {
            transform: translateY(-4px);
        }

        .reward-progress-track {
            height: 7px;
            background-color: rgba(255, 255, 255, 0.12);
            border-radius: 999px;
            overflow: hidden;
        }

        .reward-page-title,
        .reward-card-title,
        .card-header .card-title,
        .reward-matrix-table th,
        .reward-rank-title,
        .reward-card-label {
            color: #ffffff !important;
        }

        .reward-page-title {
            font-weight: 700 !important;
            font-size: 1.35rem !important;
            letter-spacing: -0.01em;
        }

        .reward-page-subtitle {
            color: rgba(255, 255, 255, 0.75) !important;
            font-size: 0.85rem !important;
        }

        .reward-card-title {
            font-weight: 700 !important;
            font-size: 1.05rem !important;
        }

        .reward-card-label {
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 600 !important;
            letter-spacing: 0.05em !important;
            text-transform: uppercase !important;
            font-size: 0.75rem !important;
        }

        .reward-card-sublabel {
            color: rgba(255, 255, 255, 0.65) !important;
            font-size: 0.75rem !important;
        }

        .reward-matrix-table,
        .reward-matrix-table th,
        .reward-matrix-table td {
            color: #ffffff !important;
        }

        .reward-matrix-table thead th {
            font-family: 'Space Grotesk', sans-serif !important;
            letter-spacing: 0.03em !important;
            text-transform: uppercase !important;
            font-size: 0.7rem !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            background: rgba(255, 255, 255, 0.06) !important;
            border-bottom: 1px solid rgba(var(--primary-rgb, 0, 255, 190), 0.3) !important;
            padding: 0.75rem 0.45rem !important;
        }

        .reward-matrix-table tbody td {
            padding: 0.72rem 0.45rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06) !important;
            vertical-align: middle !important;
            color: #ffffff !important;
            font-size: 0.82rem !important;
        }

        .reward-matrix-table tr:hover td {
            background-color: rgba(var(--primary-rgb, 0, 255, 190), 0.05) !important;
        }

        .reward-rank-title {
            font-weight: 700 !important;
            font-size: 0.95rem !important;
        }

        .reward-leg-value {
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 0.85rem !important;
        }

        .reward-leg-target {
            color: rgba(255, 255, 255, 0.72) !important;
            font-weight: 400 !important;
            font-size: 0.8rem !important;
        }

        .member-theme-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.52rem 0.92rem;
            border-radius: 999px;
            background: rgba(var(--primary-rgb, 0, 255, 190), 0.08);
            border: 1px solid rgba(var(--primary-rgb, 0, 255, 190), 0.25);
            color: #fff;
            font-size: 0.85rem;
        }
    </style>

    <!-- MAIN-CONTENT -->
    <div class="main-content app-content">
        <div class="container-fluid">

            @php
                $leftTotal = (float) ($data['left_amount'] ?? 0);
                $rightTotal = (float) ($data['right_amount'] ?? 0);
                $remainingLeft = $leftTotal;
                $remainingRight = $rightTotal;

                $tiers = [
                    ['num' => 1, 'name' => 'Beginner', 'matching_req' => 1000, 'reward' => 50, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 2, 'name' => 'Star', 'matching_req' => 2500, 'reward' => 100, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 3, 'name' => 'Iron', 'matching_req' => 5000, 'reward' => 200, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 4, 'name' => 'Bronze', 'matching_req' => 10000, 'reward' => 500, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 5, 'name' => 'Copper', 'matching_req' => 25000, 'reward' => 1000, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 6, 'name' => 'Silver', 'matching_req' => 50000, 'reward' => 2000, 'benefit' => '—', 'non_cash' => '—'],
                    ['num' => 7, 'name' => 'Gold', 'matching_req' => 100000, 'reward' => 5000, 'benefit' => '10% extra on hub distribution', 'non_cash' => '—'],
                    ['num' => 8, 'name' => 'Platinum', 'matching_req' => 250000, 'reward' => 10000, 'benefit' => '+2% extra from Gold rank', 'non_cash' => '—'],
                    ['num' => 9, 'name' => 'Titanium', 'matching_req' => 500000, 'reward' => 20000, 'benefit' => '+2% extra from Platinum rank', 'non_cash' => 'Rolex Watch'],
                    ['num' => 10, 'name' => 'Diamond', 'matching_req' => 1000000, 'reward' => 50000, 'benefit' => '+2% extra from Titanium rank', 'non_cash' => '250 g Gold Brick'],
                    ['num' => 11, 'name' => 'Solitaire', 'matching_req' => 2500000, 'reward' => 100000, 'benefit' => '+2% extra from Diamond rank', 'non_cash' => 'Audi / BMW'],
                    ['num' => 12, 'name' => 'Immortal', 'matching_req' => 5000000, 'reward' => 200000, 'benefit' => '+2% extra from Solitaire rank', 'non_cash' => 'Family World Tour'],
                    ['num' => 13, 'name' => 'Emperor', 'matching_req' => 10000000, 'reward' => 300000, 'benefit' => '+2% extra from Immortal rank', 'non_cash' => 'Villa in Dubai'],
                ];

                $gateOpen = true;
                $achievedCount = 0;
                $earnedCashTotal = 0;
                $highestRankName = null;
                $computedTiers = [];

                // Sequential matching: each rank consumes its L & R target; only fresh business rolls to the next rank.
                foreach ($tiers as $tier) {
                    $req = (float) $tier['matching_req'];

                    if ($gateOpen) {
                        $leftProgress = min(max(0.0, $remainingLeft), $req);
                        $rightProgress = min(max(0.0, $remainingRight), $req);
                        $isAchieved = ($remainingLeft >= $req) && ($remainingRight >= $req);

                        if ($isAchieved) {
                            $remainingLeft -= $req;
                            $remainingRight -= $req;
                            $achievedCount++;
                            $earnedCashTotal += $tier['reward'];
                            $highestRankName = $tier['name'];
                        } else {
                            $gateOpen = false;
                        }
                    } else {
                        $leftProgress = 0.0;
                        $rightProgress = 0.0;
                        $isAchieved = false;
                    }

                    $tier['left_progress'] = $leftProgress;
                    $tier['right_progress'] = $rightProgress;
                    $tier['left_pct'] = $req > 0 ? min(100, (int) round(($leftProgress / $req) * 100)) : 0;
                    $tier['right_pct'] = $req > 0 ? min(100, (int) round(($rightProgress / $req) * 100)) : 0;
                    $tier['is_achieved'] = $isAchieved;

                    $computedTiers[] = $tier;
                }

                $displayRank = $highestRankName ?: ($data['rank'] ?? 'Basic');
                $totalPossibleCash = array_sum(array_column($tiers, 'reward'));
            @endphp

            <!-- Page Header / Breadcrumb -->
            <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
                <div>
                    <h4 class="reward-page-title mb-0 d-flex align-items-center gap-2">
                        <i class="ri-trophy-line text-primary fs-22"></i>
                        {{ __('Rank & Business Hub Rewards') }}
                    </h4>
                    <p class="reward-page-subtitle mb-0 mt-1">
                        {{ config('detailsApp.name') }} &bull; Left &amp; Right matching business targets across 13 ranks
                    </p>
                </div>
                <div class="mt-2 mt-md-0 d-flex align-items-center gap-2 flex-wrap">
                    <div class="member-theme-pill m-0 px-3 py-2">
                        <i class="ri-vip-crown-line text-primary fs-15"></i>
                        <span class="fs-12 text-uppercase fw-semibold" style="color: rgba(255, 255, 255, 0.75) !important;">Rank Status:</span>
                        <strong class="text-primary fs-13">{{ $displayRank }} ({{ $achievedCount }}/13)</strong>
                    </div>
                </div>
            </div>
            <!-- End Page Header -->

            <!-- Summary KPI Stats Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3 d-flex">
                    <div class="card custom-card reward-stat-card h-100 w-100 mb-0">
                        <div class="top-left"></div>
                        <div class="top-right"></div>
                        <div class="bottom-left"></div>
                        <div class="bottom-right"></div>
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="reward-card-label d-block">Left Leg Business</span>
                                <h4 class="fw-bold text-primary mb-0 mt-1">$ {{ number_format($leftTotal) }}</h4>
                                <small class="reward-card-sublabel mt-1 d-block">Fresh Left: $ {{ number_format($remainingLeft) }}</small>
                            </div>
                            <div class="avatar avatar-md avatar-rounded bg-primary-transparent text-primary border border-primary-subtle">
                                <i class="ri-arrow-left-circle-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3 d-flex">
                    <div class="card custom-card reward-stat-card h-100 w-100 mb-0">
                        <div class="top-left"></div>
                        <div class="top-right"></div>
                        <div class="bottom-left"></div>
                        <div class="bottom-right"></div>
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="reward-card-label d-block">Right Leg Business</span>
                                <h4 class="fw-bold text-info mb-0 mt-1">$ {{ number_format($rightTotal) }}</h4>
                                <small class="reward-card-sublabel mt-1 d-block">Fresh Right: $ {{ number_format($remainingRight) }}</small>
                            </div>
                            <div class="avatar avatar-md avatar-rounded bg-info-transparent text-info border border-info-subtle">
                                <i class="ri-arrow-right-circle-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3 d-flex">
                    <div class="card custom-card reward-stat-card h-100 w-100 mb-0">
                        <div class="top-left"></div>
                        <div class="top-right"></div>
                        <div class="bottom-left"></div>
                        <div class="bottom-right"></div>
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="reward-card-label d-block">Achieved Ranks</span>
                                <h4 class="fw-bold text-success mb-0 mt-1">{{ $achievedCount }} / 13</h4>
                                <small class="reward-card-sublabel mt-1 d-block">Current: {{ $displayRank }}</small>
                            </div>
                            <div class="avatar avatar-md avatar-rounded bg-success-transparent text-success border border-success-subtle">
                                <i class="ri-vip-crown-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3 d-flex">
                    <div class="card custom-card reward-stat-card h-100 w-100 mb-0">
                        <div class="top-left"></div>
                        <div class="top-right"></div>
                        <div class="bottom-left"></div>
                        <div class="bottom-right"></div>
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="reward-card-label d-block">Unlocked Cash Reward</span>
                                <h4 class="fw-bold text-warning mb-0 mt-1">$ {{ number_format($earnedCashTotal) }}</h4>
                                <small class="reward-card-sublabel mt-1 d-block">Total Pool: $ {{ number_format($totalPossibleCash) }}</small>
                            </div>
                            <div class="avatar avatar-md avatar-rounded bg-warning-transparent text-warning border border-warning-subtle">
                                <i class="ri-trophy-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reward Table Matrix Card -->
            <div class="row">
                <div class="col-12">
                    <div class="card custom-card">
                        <div class="top-left"></div>
                        <div class="top-right"></div>
                        <div class="bottom-left"></div>
                        <div class="bottom-right"></div>
                        <div class="card-header justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="card-title reward-card-title d-flex align-items-center gap-2 mb-1">
                                    <i class="ri-list-check-2 text-primary fs-20"></i>
                                    {{ __('Rank & Business Hub Rewards') }}
                                </div>
                                <small class="reward-page-subtitle d-block">
                                    Matching business must be achieved on both Left &amp; Right legs. After each rank is achieved, only fresh business counts toward the next rank.
                                </small>
                            </div>
                            <span class="badge bg-primary-transparent text-primary border border-primary-subtle px-3 py-2 fs-12 fw-semibold">
                                <i class="ri-shield-star-line me-1"></i> 13 Ranks
                            </span>
                        </div>
                        <div class="card-body p-0 p-sm-3">
                            <div class="table-responsive">
                                <table class="table text-nowrap align-middle table-hover mb-0 reward-matrix-table">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width: 36px;">#</th>
                                            <th>Rank</th>
                                            <th class="text-center">Matching (L &amp; R)</th>
                                            <th>Left Leg (Fresh)</th>
                                            <th>Right Leg (Fresh)</th>
                                            <th class="text-end">Reward</th>
                                            <th>Additional Benefit</th>
                                            <th>Non-Cash Reward</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($computedTiers as $tier)
                                            <tr>
                                                <td class="text-center">
                                                    <span class="avatar avatar-sm avatar-rounded bg-primary-transparent text-primary border border-primary-subtle fw-bold fs-12">
                                                        {{ $tier['num'] }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="reward-rank-title">{{ $tier['name'] }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary-transparent text-primary border border-primary-subtle px-2 py-1 fs-12 fw-semibold">
                                                        $ {{ number_format($tier['matching_req']) }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center justify-content-between mb-1 gap-2">
                                                        <span class="reward-leg-value">$ {{ number_format($tier['left_progress']) }} <span class="reward-leg-target">/ $ {{ number_format($tier['matching_req']) }}</span></span>
                                                        <span class="badge bg-primary-transparent text-primary fs-11 fw-semibold">{{ $tier['left_pct'] }}%</span>
                                                    </div>
                                                    <div class="progress reward-progress-track">
                                                        <div class="progress-bar bg-primary" role="progressbar"
                                                             style="width: {{ $tier['left_pct'] }}%; border-radius: 999px; background: linear-gradient(90deg, rgb(var(--primary-rgb, 0, 255, 190)), #0077ff) !important;"
                                                             aria-valuenow="{{ $tier['left_pct'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center justify-content-between mb-1 gap-2">
                                                        <span class="reward-leg-value">$ {{ number_format($tier['right_progress']) }} <span class="reward-leg-target">/ $ {{ number_format($tier['matching_req']) }}</span></span>
                                                        <span class="badge bg-info-transparent text-info fs-11 fw-semibold">{{ $tier['right_pct'] }}%</span>
                                                    </div>
                                                    <div class="progress reward-progress-track">
                                                        <div class="progress-bar bg-info" role="progressbar"
                                                             style="width: {{ $tier['right_pct'] }}%; border-radius: 999px; background: linear-gradient(90deg, rgb(72, 247, 238), #0077ff) !important;"
                                                             aria-valuenow="{{ $tier['right_pct'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <span class="fw-bold text-primary fs-15">$ {{ number_format($tier['reward']) }}</span>
                                                </td>
                                                <td>
                                                    @if ($tier['benefit'] !== '—')
                                                        <span class="badge bg-warning-transparent text-warning border border-warning-subtle px-2 py-1 fs-12 fw-semibold">
                                                            {{ $tier['benefit'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($tier['non_cash'] !== '—')
                                                        <span class="badge bg-success-transparent text-success border border-success-subtle px-2 py-1 fs-12 fw-semibold">
                                                            <i class="ri-gift-line me-1"></i>{{ $tier['non_cash'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($tier['is_achieved'])
                                                        <span class="badge bg-success-transparent text-success border border-success-subtle px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center gap-1 shadow-sm">
                                                            <i class="ri-checkbox-circle-fill fs-12"></i> Achieved
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary-transparent text-muted border border-secondary-subtle px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center gap-1">
                                                            <i class="ri-time-line fs-12"></i> Pending
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="p-3 mt-3 rounded border border-secondary-subtle" style="background: rgba(255, 255, 255, 0.03);">
                                <div class="fw-semibold text-white mb-1 fs-13">
                                    <i class="ri-gift-2-line text-warning me-1"></i> Non-Cash Rewards
                                </div>
                                <small class="reward-page-subtitle d-block">
                                    From Titanium upward, each rank also carries a non-cash reward: Rolex Watch (Titanium), 250 g Gold Brick (Diamond), Audi / BMW (Solitaire), Family World Tour (Immortal), and Villa in Dubai (Emperor).
                                </small>
                            </div>
                        </div>
                    </div>
                </div> <!-- end col -->
            </div> <!-- end row -->

        </div>
    </div>
    <!-- END MAIN-CONTENT -->

@endsection
