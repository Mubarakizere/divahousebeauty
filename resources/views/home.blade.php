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
            <div class="absolute inset-0 bg-black/30"></div>

            @if($banner->title || $banner->subtitle || $banner->link_text)
              <div class="absolute inset-0 flex items-center justify-center text-center px-6">
                <div class="max-w-3xl">
                  @if($banner->subtitle)
                    <p class="text-white/90 text-xs sm:text-sm uppercase tracking-[0.2em] mb-3 font-medium">{{ $banner->subtitle }}</p>
                  @endif
                  @if($banner->title)
                    <h2 class="text-3xl sm:text-5xl lg:text-6xl text-white mb-6 font-serif leading-tight">{{ $banner->title }}</h2>
                  @endif
                  @if($banner->link_text)
                    <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
                       class="inline-block border border-white text-white hover:bg-white hover:text-[var(--black)] px-7 py-3 text-xs font-semibold uppercase tracking-widest transition-colors duration-300">
                      {{ $banner->link_text }}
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

    {{-- 2. SINGLE-LINE CATEGORY & COLLECTION CAROUSEL (Left/Right Scroll) --}}
    @if(isset($showcaseTiles) && $showcaseTiles->isNotEmpty())
      <section aria-labelledby="shop-categories-heading"
               class="py-8 sm:py-10 bg-white border-b border-slate-100"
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
                   const step = Math.max(260, this.el.clientWidth * 0.72);
                   this.el.scrollBy({ left: dir * step, behavior: 'smooth' });
                 }
               }"
               @resize.window="sync()">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex items-center justify-between gap-4 mb-5">
            <h1 id="shop-categories-heading" class="text-xl sm:text-2xl font-serif font-bold text-[var(--black)]">
              Shop by Category
            </h1>
            <a href="{{ route('category') }}" class="text-xs sm:text-sm font-medium text-[var(--gold)] hover:underline whitespace-nowrap">
              View All <i class="la la-arrow-right"></i>
            </a>
          </div>

          <div class="relative">
            {{-- Left Arrow --}}
            <button type="button"
                    @click="slide(-1)"
                    :disabled="atStart"
                    aria-label="Scroll categories left"
                    class="flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white border border-slate-200 shadow-md text-[var(--black)] hover:border-[var(--gold)] hover:text-[var(--gold)] disabled:opacity-35 disabled:cursor-not-allowed transition-all absolute left-0 sm:-left-3 top-[40%] -translate-y-1/2 z-20">
              <i class="la la-angle-left text-base sm:text-lg"></i>
            </button>

            {{-- Single Horizontal Row --}}
            <div x-ref="catTrack"
                 @scroll.passive="sync()"
                 class="overflow-x-auto no-scrollbar scroll-smooth snap-x">
              <div class="flex flex-nowrap items-start gap-3 sm:gap-5 px-2 sm:px-1 py-1 min-w-max">
                @foreach($showcaseTiles as $tile)
                  <a href="{{ $tile['url'] }}"
                     class="group snap-start w-24 sm:w-28 md:w-32 shrink-0 flex flex-col items-center text-center">
                    <div class="w-full aspect-square rounded-2xl bg-[#F7F5F0] border border-stone-200/80 group-hover:border-[var(--gold)] overflow-hidden p-1.5 transition-colors duration-200">
                      <img src="{{ $tile['image'] }}"
                           alt="{{ $tile['title'] }}"
                           loading="lazy"
                           class="w-full h-full object-cover rounded-xl transition-transform duration-500 group-hover:scale-105">
                    </div>
                    <span class="mt-2 text-xs sm:text-[13px] font-medium text-[var(--black)] group-hover:text-[var(--gold)] transition-colors line-clamp-2 leading-snug">
                      {{ $tile['title'] }}
                    </span>
                  </a>
                @endforeach
              </div>
            </div>

            {{-- Right Arrow --}}
            <button type="button"
                    @click="slide(1)"
                    :disabled="atEnd"
                    aria-label="Scroll categories right"
                    class="flex items-center justify-center w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white border border-slate-200 shadow-md text-[var(--black)] hover:border-[var(--gold)] hover:text-[var(--gold)] disabled:opacity-35 disabled:cursor-not-allowed transition-all absolute right-0 sm:-right-3 top-[40%] -translate-y-1/2 z-20">
              <i class="la la-angle-right text-base sm:text-lg"></i>
            </button>
          </div>
        </div>
      </section>
    @else
      <section class="py-8 bg-white border-b border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <h1 class="text-2xl sm:text-3xl font-serif font-bold text-[var(--black)]">Diva House Beauty</h1>
        </div>
      </section>
    @endif

    {{-- 3. EDITORIAL SPLIT PROMOTION FOR IHURIRO & ACADEMY --}}
    <section aria-label="Diva House Salon Booking and Academy" class="py-8 sm:py-10 bg-[#fafafa] border-b border-slate-200/70">
      <div class="mx-auto max-w-7xl px-3 sm:px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 border border-slate-200 bg-white divide-y md:divide-y-0 md:divide-x divide-slate-200">
          {{-- Ihuriro Salon Booking --}}
          <div class="p-6 sm:p-9 flex flex-col justify-between bg-[#F9F7F3]">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[var(--gold)] mb-2">Salon Appointments</p>
              <h2 class="text-2xl sm:text-3xl font-serif text-[var(--black)] mb-2">Ihuriro Studio Booking</h2>
              <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                Book makeup, lashes, nails, hair styling, and facial treatments in Kigali directly on <span class="font-medium text-[var(--black)]">ihuriro.divahousebeauty.com</span>.
              </p>
            </div>
            <div class="mt-6">
              <a href="https://ihuriro.divahousebeauty.com/"
                 target="_blank"
                 rel="noopener"
                 class="inline-flex items-center gap-2 px-6 py-2.5 bg-[var(--black)] text-white hover:bg-[var(--gold)] text-xs font-semibold uppercase tracking-widest transition-colors">
                <span>Book on Ihuriro</span>
                <i class="la la-arrow-right"></i>
              </a>
            </div>
          </div>

          {{-- Diva House Academy --}}
          <div class="p-6 sm:p-9 flex flex-col justify-between bg-white">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[var(--gold)] mb-2">Beauty Education</p>
              <h2 class="text-2xl sm:text-3xl font-serif text-[var(--black)] mb-2">Diva House Beauty Academy</h2>
              <p class="text-sm text-slate-600 leading-relaxed max-w-md">
                Master makeup artistry, lash extensions, and beauty skills with hands-on classes at <span class="font-medium text-[var(--black)]">academy.divahousebeauty.com</span>.
              </p>
            </div>
            <div class="mt-6">
              <a href="https://academy.divahousebeauty.com/"
                 target="_blank"
                 rel="noopener"
                 class="inline-flex items-center gap-2 px-6 py-2.5 border border-[var(--black)] text-[var(--black)] hover:bg-[var(--black)] hover:text-white text-xs font-semibold uppercase tracking-widest transition-colors">
                <span>Visit Academy</span>
                <i class="la la-arrow-right"></i>
              </a>
            </div>
          </div>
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
                <div class="aspect-[4/3] overflow-hidden bg-slate-100">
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
               class="group grid grid-cols-1 md:grid-cols-2 bg-[#F9FAFB] border border-slate-200 items-center">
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
            <h2 id="new-arrivals-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">New Arrivals</h2>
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
            <h2 id="on-sale-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">On Sale</h2>
            <a href="{{ route('deals') }}" class="text-[var(--gold)] hover:underline text-xs sm:text-sm font-semibold">
              View All <i class="la la-arrow-right"></i>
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

    {{-- 8. BEST SELLERS --}}
    @if(isset($bestSellers) && $bestSellers->count() > 0)
      <section aria-labelledby="best-sellers-heading" class="py-12 bg-white border-t border-slate-100">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
          <div class="flex items-end justify-between gap-3 mb-6">
            <h2 id="best-sellers-heading" class="text-2xl sm:text-3xl font-bold text-[var(--black)]">Best Sellers</h2>
            <a href="{{ route('category') }}" class="text-[var(--gold)] hover:underline text-xs sm:text-sm font-semibold">
              View All <i class="la la-arrow-right"></i>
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
                 class="group relative block aspect-[4/3] overflow-hidden bg-white border border-slate-200">
                <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                     class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-105">
                <div class="absolute inset-0 flex items-center justify-center p-6 bg-black/15">
                  <div class="bg-white/95 px-7 py-5 text-center max-w-xs shadow-sm">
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

    {{-- 10. BRAND HIGHLIGHTS --}}
    @if(isset($brandLatestAll) && $brandLatestAll->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => 'Trending Brands',
        'subtitle' => 'Newest releases across signature houses',
        'collection' => $brandLatestAll,
      ])
    @endif

    @if(isset($cat5) && $cat5 && isset($brandLatest5) && $brandLatest5->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => $cat5->name . ' Latest',
        'subtitle' => 'Fresh uploads',
        'collection' => $brandLatest5,
      ])
    @endif

    @if(isset($cat15) && $cat15 && isset($brandLatest15) && $brandLatest15->isNotEmpty())
      @include('partials.brand_slider', [
        'title' => $cat15->name . ' Latest',
        'subtitle' => 'Fresh uploads',
        'collection' => $brandLatest15,
      ])
    @endif

    {{-- 11. ABOVE FOOTER BANNER --}}
    @if(isset($footerAboveBanners) && $footerAboveBanners->count() > 0)
      <section aria-label="Bottom Campaign Banner" class="py-12 bg-white">
        <div class="mx-auto max-w-7xl px-3 sm:px-4 space-y-6">
          @foreach($footerAboveBanners as $banner)
            <a href="{{ $banner->link ?? route('category') }}" target="{{ $banner->target ?? '_self' }}"
               class="group relative block w-full overflow-hidden bg-slate-100 h-[360px] md:h-[440px]">
              <img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: $banner->name }}" loading="lazy"
                   class="w-full h-full object-cover">
              <div class="absolute inset-0 bg-black/25 flex items-center justify-center p-4">
                <div class="bg-white/95 p-7 md:p-10 text-center max-w-xl shadow-xl">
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
