<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>

  {{-- Google Search Console Verification --}}
  <meta name="google-site-verification" content="42_XUFLKGXoph33K7-fbfNzwRUFnFvInTzPQCuIJLYM" />

  {{-- SEO Meta Tags (title, description, canonical, OG, Twitter, JSON-LD) --}}
  @include('partials.seo_meta')

  @if(!isset($seo))
    <title>Diva House Beauty — Cosmetics, Skincare, Salon Booking &amp; Beauty Academy | East Africa</title>
    <meta name="description" content="Shop authentic cosmetics, skincare, makeup, haircare &amp; fragrances at Diva House Beauty. Book salon services on Ihuriro or train at Diva House Beauty Academy.">
    <meta property="og:title" content="Diva House Beauty — Cosmetics Store, Salon Booking &amp; Beauty Academy" />
    <meta property="og:description" content="East Africa's #1 online cosmetics &amp; beauty store with fast Kigali delivery." />
    <meta property="og:image" content="{{ asset('assets/images/og-image.jpg') }}" />
    <meta property="og:url" content="{{ url('/') }}" />
    <meta property="og:type" content="website" />
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url('/') }}">
  @endif

  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#0F172A">

  {{-- Favicon --}}
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/icons/favicon-32x32.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('assets/images/icons/favicon-16x16.png') }}">
  <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

  {{-- Tailwind + Alpine --}}
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

  {{-- Icons --}}
  <link rel="stylesheet" href="{{ asset('assets/vendor/line-awesome/line-awesome/line-awesome/css/line-awesome.min.css') }}"/>

  {{-- Google Fonts: Playfair Display (Headings) + Inter (Body) --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

  <style>
    :root {
      --gold: #C5A059;
      --black: #0F172A;
      --gray-light: #F9FAFB;
    }

    body { font-family: 'Inter', system-ui, sans-serif; color: #334155; }
    h1, h2, h3, h4, .font-serif { font-family: 'Playfair Display', Georgia, serif; }

    .shadow-ring { box-shadow: 0 0 0 1px rgba(0, 0, 0, .05), 0 2px 8px rgba(0, 0, 0, .04); }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    [x-cloak] { display: none !important; }

    .badge { display: inline-flex; align-items: center; font-weight: 600; line-height: 1; padding: .35rem .65rem; font-size: .65rem; letter-spacing: 0.05em; text-transform: uppercase; }
    .badge-new { background: var(--black); color: #fff; }
    .badge-sale { background: #9F1239; color: #fff; }
  </style>

  <link rel="stylesheet" href="{{ asset('css/currency-styles.css') }}">
</head>

<body class="bg-[#fafafa] text-slate-700 antialiased">

  {{-- SMART SCROLL HEADER --}}
  @include('partials.header_home2')

  {{-- MAIN CONTENT --}}
  <main class="relative">

    {{-- 1. HERO BANNER SLIDER --}}
    @if(isset($heroBanners) && $heroBanners->count() > 0)
      <section aria-label="Featured Promotions"
               class="relative bg-[var(--black)] overflow-hidden h-[420px] sm:h-[520px] lg:h-[600px]"
               x-data="{
                 current: 0,
                 total: {{ $heroBanners->count() }},
                 autoplay: null,
                 init() {
                   if (this.total > 1) {
                     this.autoplay = setInterval(() => this.next(), 6000);
                   }
                 },
                 next() { this.current = (this.current + 1) % this.total; },
                 prev() { this.current = (this.current - 1 + this.total) % this.total; },
                 goto(i) { this.current = i; clearInterval(this.autoplay); }
               }">
        @foreach($heroBanners as $index => $banner)
          <div x-show="current === {{ $index }}"
               x-transition:enter="transition ease-out duration-700"
               x-transition:enter-start="opacity-0"
               x-transition:enter-end="opacity-100"
               class="absolute inset-0 z-0"
               style="{{ $index === 0 ? '' : 'display: none;' }}">
            <img src="{{ $banner->image_url }}"
                 alt="{{ $banner->title ?: $banner->name }}"
                 @if($index === 0) fetchpriority="high" @else loading="lazy" @endif
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/25 to-black/15"></div>

            @if($banner->title || $banner->subtitle || $banner->link_text)
              <div class="absolute inset-0 flex items-center justify-center text-center px-6">
                <div class="max-w-3xl">
                  @if($banner->subtitle)
                    <p class="text-[var(--gold)] text-xs sm:text-sm uppercase tracking-[0.22em] mb-3 font-semibold">{{ $banner->subtitle }}</p>
                  @endif
                  @if($banner->title)
                    <h2 class="text-3xl sm:text-5xl lg:text-6xl text-white mb-6 font-serif leading-tight">{{ $banner->title }}</h2>
                  @endif
                  @if($banner->link_text)
                    <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
                       class="inline-flex items-center gap-2 border border-[var(--gold)] bg-[var(--black)]/70 hover:bg-[var(--gold)] text-white hover:text-[var(--black)] px-7 py-3 text-xs font-semibold uppercase tracking-widest transition-colors duration-300">
                      <span>{{ $banner->link_text }}</span>
                      <i class="la la-arrow-right"></i>
                    </a>
                  @endif
                </div>
              </div>
            @endif
          </div>
        @endforeach

        @if($heroBanners->count() > 1)
          <button type="button" @click="prev()" aria-label="Previous slide"
                  class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/35 hover:bg-black/65 text-white flex items-center justify-center transition-colors">
            <i class="la la-angle-left text-2xl"></i>
          </button>
          <button type="button" @click="next()" aria-label="Next slide"
                  class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/35 hover:bg-black/65 text-white flex items-center justify-center transition-colors">
            <i class="la la-angle-right text-2xl"></i>
          </button>

          <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex gap-2.5 z-20">
            @foreach($heroBanners as $index => $banner)
              <button type="button" @click="goto({{ $index }})" aria-label="Go to slide {{ $index + 1 }}"
                      class="h-2 rounded-full transition-all duration-300"
                      :class="current === {{ $index }} ? 'w-7 bg-[var(--gold)]' : 'w-2 bg-white/55 hover:bg-white'"></button>
            @endforeach
          </div>
        @endif
      </section>
    @endif

    {{-- 2. SHEIN-STYLE SHOP BY CATEGORY & COLLECTIONS (What We Sell in Diva Colors) --}}
    @if(isset($showcaseTiles) && $showcaseTiles->isNotEmpty())
      @php
        $useTwoRows = $showcaseTiles->count() > 8;
      @endphp
      <section aria-labelledby="shop-categories-heading"
               class="py-10 sm:py-12 bg-white border-b border-slate-100"
               x-data="{
                 el: null,
                 atStart: true,
                 atEnd: false,
                 init() {
                   this.el = this.$refs.catTrack;
                   this.$nextTick(() => this.sync());
                 },
                 sync() {
                   if (!this.el) return;
                   this.atStart = this.el.scrollLeft <= 6;
                   this.atEnd = Math.ceil(this.el.scrollLeft + this.el.clientWidth) >= this.el.scrollWidth - 6;
                 },
                 slide(dir) {
                   if (!this.el) return;
                   const step = Math.max(280, this.el.clientWidth * 0.78);
                   this.el.scrollBy({ left: dir * step, behavior: 'smooth' });
                 }
               }"
               @resize.window="sync()">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[var(--gold)] mb-1">Diva House Beauty Collections</p>
              <h1 id="shop-categories-heading" class="text-2xl sm:text-3xl font-serif font-bold text-[var(--black)] tracking-tight">
                Shop Cosmetics, Skincare &amp; Beauty Essentials
              </h1>
            </div>
            <div class="flex items-center gap-3">
              <a href="{{ route('category') }}" class="text-xs sm:text-sm font-semibold text-[var(--gold)] hover:underline whitespace-nowrap">
                View All Products <i class="la la-arrow-right"></i>
              </a>
            </div>
          </div>

          <div class="relative">
            {{-- Left Carousel Arrow --}}
            <button type="button"
                    @click="slide(-1)"
                    x-show="!atStart"
                    x-cloak
                    aria-label="Previous categories"
                    class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-white border border-slate-200 shadow-md text-[var(--black)] hover:border-[var(--gold)] hover:text-[var(--gold)] transition-colors absolute -left-3 top-1/2 -translate-y-1/2 z-20">
              <i class="la la-angle-left text-lg"></i>
            </button>

            {{-- SHEIN-style Squircle Tile Grid / Scroll Track --}}
            <div x-ref="catTrack"
                 @scroll.passive="sync()"
                 class="overflow-x-auto no-scrollbar scroll-smooth">
              <div class="grid grid-flow-col {{ $useTwoRows ? 'grid-rows-2' : 'grid-rows-1' }} auto-cols-[calc((100%-24px)/3.2)] sm:auto-cols-[calc((100%-48px)/5.2)] lg:auto-cols-[calc((100%-112px)/8)] gap-x-3 gap-y-5 sm:gap-x-4 sm:gap-y-6 py-1">
                @foreach($showcaseTiles as $tile)
                  <a href="{{ $tile['url'] }}"
                     class="group flex flex-col items-center text-center focus:outline-none">
                    <div class="w-full aspect-square rounded-[24px] bg-[#F7F5F0] border border-stone-200/80 group-hover:border-[var(--gold)] group-hover:shadow-md overflow-hidden p-2 transition-all duration-300 flex items-center justify-center">
                      <img src="{{ $tile['image'] }}"
                           alt="{{ $tile['title'] }} at Diva House Beauty"
                           loading="lazy"
                           class="w-full h-full object-cover rounded-[18px] transition-transform duration-500 group-hover:scale-105">
                    </div>
                    <span class="mt-2 text-xs sm:text-[13px] font-medium text-[var(--black)] group-hover:text-[var(--gold)] transition-colors line-clamp-2 leading-snug px-1">
                      {{ $tile['title'] }}
                    </span>
                    <span class="mt-0.5 text-[10px] text-slate-400">
                      {{ $tile['meta'] }}
                    </span>
                  </a>
                @endforeach
              </div>
            </div>

            {{-- Right Carousel Arrow --}}
            <button type="button"
                    @click="slide(1)"
                    x-show="!atEnd"
                    x-cloak
                    aria-label="Next categories"
                    class="hidden md:flex items-center justify-center w-9 h-9 rounded-full bg-white border border-slate-200 shadow-md text-[var(--black)] hover:border-[var(--gold)] hover:text-[var(--gold)] transition-colors absolute -right-3 top-1/2 -translate-y-1/2 z-20">
              <i class="la la-angle-right text-lg"></i>
            </button>
          </div>
        </div>
      </section>
    @else
      <section class="py-10 bg-white border-b border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4 text-center">
          <h1 class="text-2xl sm:text-4xl font-serif font-bold text-[var(--black)]">
            Shop Authentic Cosmetics, Skincare &amp; Beauty in East Africa
          </h1>
        </div>
      </section>
    @endif

    {{-- 3. DIVA HOUSE ECOSYSTEM PROMOTION (Ihuriro Booking & Beauty Academy) --}}
    <section aria-labelledby="ecosystem-heading" class="py-10 sm:py-12 bg-[#fafafa] border-b border-slate-100">
      <div class="mx-auto max-w-7xl px-3 sm:px-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6">
          <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[var(--gold)]">Complete Beauty Destination</p>
            <h2 id="ecosystem-heading" class="text-xl sm:text-2xl font-serif font-bold text-[var(--black)] mt-0.5">
              Book Salon Services &amp; Train With Us
            </h2>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          {{-- Ihuriro Salon Booking Card --}}
          <a href="https://ihuriro.divahousebeauty.com/"
             target="_blank"
             rel="noopener"
             class="group relative overflow-hidden rounded-2xl bg-[var(--black)] text-white p-6 sm:p-8 flex flex-col justify-between border border-slate-800 hover:border-[var(--gold)] transition-all duration-300 shadow-sm">
            <div>
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-[var(--gold)]/40 text-[var(--gold)] text-[11px] font-semibold uppercase tracking-wider mb-4">
                <i class="la la-calendar-check text-sm"></i>
                <span>ihuriro.divahousebeauty.com</span>
              </div>
              <h3 class="text-2xl sm:text-3xl font-serif font-bold text-white mb-2.5 group-hover:text-[var(--gold)] transition-colors">
                Ihuriro Salon &amp; Studio Booking
              </h3>
              <p class="text-sm text-white/75 leading-relaxed max-w-lg">
                Book makeup artistry, lash extensions, nails, skincare facials, and hair styling appointments in Kigali in just a few clicks.
              </p>
            </div>
            <div class="mt-6 pt-4 border-t border-white/10 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[var(--gold)]">
              <span>Book Your Appointment</span>
              <span class="inline-flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                Visit Ihuriro <i class="la la-arrow-right text-base"></i>
              </span>
            </div>
          </a>

          {{-- Diva House Academy Card --}}
          <a href="https://academy.divahousebeauty.com/"
             target="_blank"
             rel="noopener"
             class="group relative overflow-hidden rounded-2xl bg-[#F7F5F0] text-[var(--black)] p-6 sm:p-8 flex flex-col justify-between border border-[var(--gold)]/40 hover:border-[var(--black)] transition-all duration-300 shadow-sm">
            <div>
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-[var(--gold)]/50 text-[#8B6B2E] text-[11px] font-semibold uppercase tracking-wider mb-4">
                <i class="la la-graduation-cap text-sm"></i>
                <span>academy.divahousebeauty.com</span>
              </div>
              <h3 class="text-2xl sm:text-3xl font-serif font-bold text-[var(--black)] mb-2.5 group-hover:text-[#8B6B2E] transition-colors">
                Diva House Beauty Academy
              </h3>
              <p class="text-sm text-slate-600 leading-relaxed max-w-lg">
                Launch your career with hands-on certified courses in makeup, lash artistry, brow design, hair care, and beauty business mastery.
              </p>
            </div>
            <div class="mt-6 pt-4 border-t border-[var(--gold)]/25 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-[var(--black)] group-hover:text-[#8B6B2E]">
              <span>Explore Courses &amp; Admissions</span>
              <span class="inline-flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                Visit Academy <i class="la la-arrow-right text-base"></i>
              </span>
            </div>
          </a>
        </div>
      </div>
    </section>

    {{-- 4. HERO SIDE BANNERS --}}
    @if(isset($heroSideBanners) && $heroSideBanners->count() > 0)
      <section aria-label="Featured Highlights" class="py-10 bg-white border-b border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($heroSideBanners as $banner)
              <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
                 class="group block overflow-hidden">
                <div class="aspect-[4/3] overflow-hidden rounded-xl bg-slate-100">
                  <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                       class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                </div>
                <div class="mt-3 text-center">
                  @if($banner->subtitle)
                    <p class="text-[10px] uppercase tracking-widest text-slate-500 mb-1">{{ $banner->subtitle }}</p>
                  @endif
                  @if($banner->title)
                    <h3 class="text-lg font-serif text-[var(--black)] group-hover:text-[var(--gold)] transition-colors">{{ $banner->title }}</h3>
                  @endif
                </div>
              </a>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    {{-- 5. CATEGORY TOP BANNERS --}}
    @if(isset($categoryTopBanners) && $categoryTopBanners->count() > 0)
      <section aria-label="Spotlight Banners" class="py-8 bg-white">
        <div class="mx-auto max-w-7xl px-3 sm:px-4 space-y-6">
          @foreach($categoryTopBanners as $banner)
            <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
               class="group grid grid-cols-1 md:grid-cols-2 rounded-2xl overflow-hidden bg-[#F7F5F0] border border-stone-200/70 items-center">
              <div class="p-8 md:p-12 order-2 md:order-1 text-center md:text-left">
                @if($banner->subtitle)
                  <p class="text-xs font-semibold uppercase tracking-wider text-[var(--gold)] mb-2">{{ $banner->subtitle }}</p>
                @endif
                @if($banner->title)
                  <h2 class="text-2xl md:text-4xl font-serif text-[var(--black)] mb-4">{{ $banner->title }}</h2>
                @endif
                @if($banner->link_text)
                  <span class="inline-block px-6 py-2.5 border border-[var(--black)] text-[var(--black)] text-xs font-semibold uppercase tracking-wider group-hover:bg-[var(--black)] group-hover:text-white transition-all">
                    {{ $banner->link_text }}
                  </span>
                @endif
              </div>
              <div class="relative h-60 md:h-[360px] overflow-hidden order-1 md:order-2">
                <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                     class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
              </div>
            </a>
          @endforeach
        </div>
      </section>
    @endif

    {{-- 6. NEW ARRIVALS --}}
    @if(isset($newArrivals) && $newArrivals->count() > 0)
      <section aria-labelledby="new-arrivals-heading" class="py-12 bg-white border-t border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex items-end justify-between gap-3 mb-6">
            <div>
              <h2 id="new-arrivals-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">New Arrivals</h2>
              <p class="text-xs sm:text-sm text-slate-500 mt-1">Freshly curated beauty &amp; cosmetic drops</p>
            </div>
            <a href="{{ route('category', ['sort' => 'latest']) }}" class="text-[var(--gold)] hover:underline text-xs sm:text-sm font-semibold">
              View All <i class="la la-arrow-right"></i>
            </a>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($newArrivals as $product)
              @include('partials.product_card', ['product' => $product])
            @endforeach
          </div>
        </div>
      </section>
    @endif

    {{-- 7. ON SALE --}}
    @if(isset($onSale) && $onSale->count() > 0)
      <section aria-labelledby="on-sale-heading" class="py-12 bg-[#fafafa] border-t border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex items-end justify-between gap-3 mb-6">
            <div>
              <h2 id="on-sale-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">Limited-Time Deals</h2>
              <p class="text-xs sm:text-sm text-slate-500 mt-1">Special promotional savings on top favorites</p>
            </div>
            <a href="{{ route('deals') }}" class="text-[var(--gold)] hover:underline text-xs sm:text-sm font-semibold">
              View Deals <i class="la la-arrow-right"></i>
            </a>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($onSale as $product)
              @include('partials.product_card', ['product' => $product])
            @endforeach
          </div>
        </div>
      </section>
    @endif

    {{-- 8. MOST LOVED (BEST SELLERS) --}}
    @if(isset($bestSellers) && $bestSellers->count() > 0)
      <section aria-labelledby="best-sellers-heading" class="py-12 bg-white border-t border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex items-end justify-between gap-3 mb-6">
            <div>
              <h2 id="best-sellers-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">Customer Favorites</h2>
              <p class="text-xs sm:text-sm text-slate-500 mt-1">Most reviewed and loved across East Africa</p>
            </div>
            <a href="{{ route('category') }}" class="text-[var(--gold)] hover:underline text-xs sm:text-sm font-semibold">
              Shop Catalog <i class="la la-arrow-right"></i>
            </a>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
            @foreach($bestSellers as $product)
              @include('partials.product_card', ['product' => $product])
            @endforeach
          </div>
        </div>
      </section>
    @endif

    {{-- 9. MID PAGE BANNERS --}}
    @if(isset($midPageBanners) && $midPageBanners->count() > 0)
      <section aria-label="Mid-page Feature Banners" class="py-10 bg-[#fafafa]">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($midPageBanners as $banner)
              <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
                 class="group relative block aspect-[4/3] rounded-2xl overflow-hidden bg-white border border-slate-200">
                <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                     class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                <div class="absolute inset-0 flex items-center justify-center p-6 bg-black/15">
                  <div class="bg-white/95 backdrop-blur-sm px-7 py-5 text-center max-w-xs rounded-xl shadow-sm">
                    @if($banner->subtitle)
                      <p class="text-[11px] uppercase tracking-widest text-slate-500 mb-1">{{ $banner->subtitle }}</p>
                    @endif
                    @if($banner->title)
                      <h3 class="text-xl font-serif text-[var(--black)] mb-2">{{ $banner->title }}</h3>
                    @endif
                    @if($banner->link_text)
                      <span class="text-xs font-bold uppercase tracking-wider underline decoration-[var(--gold)] decoration-2 underline-offset-4">
                        {{ $banner->link_text }}
                      </span>
                    @endif
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    {{-- 10. CURATED BRAND HIGHLIGHTS --}}
    @if(isset($brandLatestAll) && $brandLatestAll->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => 'Trending Brands',
        'subtitle' => 'Newest releases across signature houses',
        'collection' => $brandLatestAll,
      ])
    @endif

    @if(isset($cat5) && $cat5 && isset($brandLatest5) && $brandLatest5->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => $cat5->name . ' Highlights',
        'subtitle' => 'Fresh uploads in ' . $cat5->name,
        'collection' => $brandLatest5,
      ])
    @endif

    @if(isset($cat15) && $cat15 && isset($brandLatest15) && $brandLatest15->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => $cat15->name . ' Highlights',
        'subtitle' => 'Fresh uploads in ' . $cat15->name,
        'collection' => $brandLatest15,
      ])
    @endif

    {{-- 11. THE DIVA PROMISE --}}
    @include('partials.whyus')

    {{-- 12. ABOVE FOOTER BANNER --}}
    @if(isset($footerAboveBanners) && $footerAboveBanners->count() > 0)
      <section aria-label="Bottom Campaign Banner" class="py-12 bg-white">
        <div class="mx-auto max-w-7xl px-3 sm:px-4 space-y-6">
          @foreach($footerAboveBanners as $banner)
            <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
               class="group relative block w-full overflow-hidden rounded-2xl bg-slate-100 h-[360px] md:h-[440px]">
              <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                   class="w-full h-full object-cover">
              <div class="absolute inset-0 bg-black/25 flex items-center justify-center p-4">
                <div class="bg-white/95 p-7 md:p-10 text-center max-w-xl rounded-xl shadow-xl">
                  @if($banner->title)
                    <h2 class="text-2xl md:text-4xl font-serif text-[var(--black)] mb-3">{{ $banner->title }}</h2>
                  @endif
                  @if($banner->subtitle)
                    <p class="text-slate-600 mb-5 text-sm sm:text-base">{{ $banner->subtitle }}</p>
                  @endif
                  @if($banner->link_text)
                    <span class="inline-block px-7 py-2.5 bg-[var(--black)] text-white group-hover:bg-[var(--gold)] transition-colors uppercase text-xs tracking-widest font-semibold">
                      {{ $banner->link_text }}
                    </span>
                  @endif
                </div>
              </div>
            </a>
          @endforeach
        </div>
      </section>
    @endif

  </main>

  {{-- FOOTER --}}
  @include('partials.footer')

  {{-- Currency Converter Script --}}
  <script src="{{ asset('js/currency-converter.js') }}"></script>
</body>
</html>
