<section class="member-dashboard-section member-dashboard-section--performance">
    <div class="row g-4">
        @foreach ($cards as $card)
            <div class="col-12 col-md-6 col-xl-6 d-flex">
                <article class="member-electric-card" data-variant="{{ $card['variant'] }}">
                    <div class="member-electric-card__inner">
                        <div class="member-electric-card__border">
                            <div class="member-electric-card__core"></div>
                        </div>
                        <div class="member-electric-card__glow member-electric-card__glow--1"></div>
                        <div class="member-electric-card__glow member-electric-card__glow--2"></div>
                    </div>
                    <div class="member-electric-card__backdrop"></div>
                    <div class="member-electric-card__content">
                        <div class="member-electric-card__top">
                            <span class="member-electric-card__tag">{{ $card['tag'] }}</span>
                            <h3 class="member-electric-card__title">{{ $card['title'] }}</h3>
                        </div>
                        <hr class="member-electric-card__divider">
                        <div class="member-electric-card__bottom">
                            <p class="member-electric-card__value">$ {{ number_format((float) $card['amount'], 2) }}</p>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
</section>
