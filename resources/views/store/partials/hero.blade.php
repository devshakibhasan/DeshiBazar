@php
    $slides = ($sliders ?? collect())->map(fn ($s) => [
        'badge_icon'     => $s->badge_icon,
        'badge_text'     => $s->badge_text,
        'title_lead'     => $s->title_lead,
        'title_accent'   => $s->title_accent,
        'subtitle'       => $s->subtitle,
        'primary_text'   => $s->primary_button_text,
        'primary_url'    => $s->primary_url,
        'secondary_text' => $s->secondary_button_text,
        'secondary_url'  => $s->secondary_url,
        'stats'          => collect($s->stats ?? [])
                                ->filter(fn ($st) => filled($st['value'] ?? null) || filled($st['label'] ?? null))
                                ->take(3)->values()->all(),
    ])->values();

    /* Static fallback if the admin has no active slides */
    if ($slides->isEmpty()) {
        $slides = collect([[
            'badge_icon'     => '🇧🇩',
            'badge_text'     => __('store.hero_badge'),
            'title_lead'     => __('store.hero_title_lead'),
            'title_accent'   => __('store.hero_title_accent'),
            'subtitle'       => __('store.hero_subtitle'),
            'primary_text'   => __('store.explore_collection'),
            'primary_url'    => route('shop'),
            'secondary_text' => '📦 ' . __('store.track_my_order'),
            'secondary_url'  => route('order.track'),
            'stats'          => [
                ['value' => '৳60',  'label' => 'Dhaka Express Delivery'],
                ['value' => '64',   'label' => 'Districts Nationwide'],
                ['value' => '100%', 'label' => 'COD & bKash Verified'],
            ],
        ]]);
    }

    $multi = $slides->count() > 1;
@endphp

{{-- ═══════════════════ HERO ═══════════════════ --}}
<section class="relative overflow-hidden bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-900 text-white">
    <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-amber-400/20 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-24 h-96 w-96 rounded-full bg-emerald-400/20 blur-3xl"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-22 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center relative">

        {{-- ─────────── LEFT: animated slider ─────────── --}}
        <div class="lg:col-span-7" data-hero-slider>

            {{-- All slides stacked in the same grid cell → no layout jump --}}
            <div class="grid" data-hero-track>
                @foreach($slides as $i => $slide)
                    <div class="[grid-area:1/1] transition-all duration-700 ease-out
                                {{ $i === 0 ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6 pointer-events-none' }}"
                         data-hero-slide
                         data-index="{{ $i }}"
                         aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">

                        @if(filled($slide['badge_text']))
                            <span class="hero-enter inline-flex items-center gap-2 rounded-full border border-amber-400/40 bg-amber-400/15 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-amber-300">
                                <span>{{ $slide['badge_icon'] }}</span> {{ $slide['badge_text'] }}
                            </span>
                        @endif

                        <h1 class="hero-enter stagger-1 mt-6 text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-[1.08]">
                            {{ $slide['title_lead'] }}
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-yellow-200 to-emerald-300">{{ $slide['title_accent'] }}</span>
                        </h1>

                        @if(filled($slide['subtitle']))
                            <p class="hero-enter stagger-2 mt-6 max-w-xl text-base sm:text-lg text-emerald-100/85 leading-relaxed">
                                {{ $slide['subtitle'] }}
                            </p>
                        @endif

                        @if($slide['primary_text'] || $slide['secondary_text'])
                            <div class="hero-enter stagger-3 mt-6 flex flex-wrap items-center gap-4 pt-2">
                                @if($slide['primary_text'])
                                    <a href="{{ $slide['primary_url'] }}"
                                       class="inline-flex items-center gap-2 rounded-2xl bg-amber-400 px-7 py-3.5 text-sm font-extrabold text-emerald-950 shadow-xl shadow-amber-400/20 hover:bg-amber-300 transition active:scale-95">
                                        {{ $slide['primary_text'] }} →
                                    </a>
                                @endif
                                @if($slide['secondary_text'])
                                    <a href="{{ $slide['secondary_url'] }}"
                                       class="inline-flex items-center gap-2 rounded-2xl border border-emerald-500/50 bg-white/10 backdrop-blur px-6 py-3.5 text-sm font-bold text-white hover:bg-white/20 transition">
                                        {{ $slide['secondary_text'] }}
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if(! empty($slide['stats']))
                            <div class="hero-enter stagger-3 mt-8 grid grid-cols-3 gap-4 max-w-lg border-t border-emerald-800/80 pt-4">
                                @foreach($slide['stats'] as $stat)
                                    <div>
                                        <p class="text-xl sm:text-2xl font-black text-amber-300">{{ $stat['value'] ?? '' }}</p>
                                        <p class="text-xs text-emerald-200/80">{{ $stat['label'] ?? '' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Controls --}}
            @if($multi)
                <div class="mt-10 flex items-center gap-4">
                    <div class="flex items-center gap-2">
                        <button type="button" data-hero-prev aria-label="Previous slide"
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-emerald-700/70 bg-white/5 text-white transition hover:border-amber-300 hover:bg-white/15 active:scale-95">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </button>
                        <button type="button" data-hero-next aria-label="Next slide"
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-emerald-700/70 bg-white/5 text-white transition hover:border-amber-300 hover:bg-white/15 active:scale-95">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </div>

                    <div class="flex items-center gap-2" role="tablist" aria-label="Hero slides">
                        @foreach($slides as $i => $slide)
                            <button type="button"
                                    data-hero-dot
                                    data-index="{{ $i }}"
                                    role="tab"
                                    aria-label="Go to slide {{ $i + 1 }}"
                                    aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                    class="h-2.5 rounded-full transition-all duration-300 {{ $i === 0 ? 'w-8 bg-amber-300' : 'w-2.5 bg-white/40 hover:bg-white/70' }}"></button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- ─────────── RIGHT: animated floating showcase cards (unchanged) ─────────── --}}
        <div class="lg:col-span-5 grid grid-cols-2 gap-4 items-center">
            @foreach($featuredProducts->take(2) as $idx => $heroProduct)
                <a href="{{ route('product.show', $heroProduct->slug) }}"
                   class="{{ $idx === 0 ? 'animate-float-slow' : 'animate-float-delayed mt-8' }} group rounded-3xl border border-white/15 bg-white/10 backdrop-blur-lg p-3.5 shadow-2xl transition hover:border-amber-300/60">
                    <div class="aspect-square overflow-hidden rounded-2xl bg-emerald-900">
                        <img src="{{ $heroProduct->imageUrl() }}" alt="{{ $heroProduct->name }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    </div>
                    <p class="mt-3 truncate text-sm font-bold text-white">{{ $heroProduct->name }}</p>
                    <div class="mt-1 flex items-center justify-between">
                        <span class="text-sm font-extrabold text-amber-300">@bdt($heroProduct->price)</span>
                        <span class="rounded-full bg-emerald-800 px-2 py-0.5 text-[10px] font-bold text-emerald-100">View</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════════ SLIDER SCRIPT ═══════════════════ --}}
<script>
(function () {
    const root = document.querySelector('[data-hero-slider]');
    if (!root) return;

    const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
    if (slides.length < 2) return;

    const dots = Array.from(root.querySelectorAll('[data-hero-dot]'));
    const prev = root.querySelector('[data-hero-prev]');
    const next = root.querySelector('[data-hero-next]');
    const DELAY = 2500;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let index = 0, timer = null, paused = false;

    function replay(el) {
        if (reduceMotion) return;
        el.querySelectorAll('.hero-enter').forEach(function (node) {
            node.style.animation = 'none';
            void node.offsetWidth;          // force reflow
            node.style.animation = '';
        });
    }

    function paint() {
        slides.forEach(function (el, i) {
            const active = i === index;
            el.classList.toggle('opacity-100', active);
            el.classList.toggle('translate-y-0', active);
            el.classList.toggle('opacity-0', !active);
            el.classList.toggle('translate-y-6', !active);
            el.classList.toggle('pointer-events-none', !active);
            el.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        dots.forEach(function (dot, i) {
            const active = i === index;
            dot.classList.toggle('w-8', active);
            dot.classList.toggle('bg-amber-300', active);
            dot.classList.toggle('w-2.5', !active);
            dot.classList.toggle('bg-white/40', !active);
            dot.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        replay(slides[index]);
    }

    function goTo(i) {
        index = (i + slides.length) % slides.length;
        paint();
        schedule();
    }

    function schedule() {
        clearTimeout(timer);
        if (paused || reduceMotion) return;
        timer = setTimeout(function () { goTo(index + 1); }, DELAY);
    }

    if (prev) prev.addEventListener('click', function () { goTo(index - 1); });
    if (next) next.addEventListener('click', function () { goTo(index + 1); });
    dots.forEach(function (dot) {
        dot.addEventListener('click', function () { goTo(Number(dot.dataset.index)); });
    });

    root.addEventListener('mouseenter', function () { paused = true; clearTimeout(timer); });
    root.addEventListener('mouseleave', function () { paused = false; schedule(); });
    root.addEventListener('focusin',    function () { paused = true; clearTimeout(timer); });
    root.addEventListener('focusout',   function () { paused = false; schedule(); });

    root.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft')  goTo(index - 1);
        if (e.key === 'ArrowRight') goTo(index + 1);
    });

    document.addEventListener('visibilitychange', function () {
        document.hidden ? clearTimeout(timer) : schedule();
    });

    paint();
    schedule();
})();
</script>
