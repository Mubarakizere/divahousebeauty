<style>[x-cloak]{display:none!important}</style>
@php
  use Illuminate\Support\Str;

  $categories = (isset($categories) && $categories instanceof \Illuminate\Support\Collection)
      ? $categories->loadMissing('brands.children')
      : \App\Models\Category::with('brands.children')->orderBy('name')->get();

  $userId    = auth()->id();
  $cartItems = isset($cartItems)
      ? ($cartItems instanceof \Illuminate\Support\Collection ? $cartItems : collect($cartItems))
      : collect();

  if ($cartItems->isEmpty() && $userId) {
      $cartItems = \App\Models\Cart::where('users_id', $userId)->with('product')->get();
  }

  $count = isset($count) ? (int) $count : ($userId ? \App\Models\Cart::where('users_id', $userId)->count() : 0);
@endphp

@include('partials.loader')

{{-- ===================== SMART STICKY HEADER (Hides on scroll down, reveals on scroll up) ===================== --}}
<header id="site-header"
        x-data="smartHeader()"
        @scroll.window.passive="onScroll()"
        :class="[
            headerHidden && !mobileSheet ? '-translate-y-full' : 'translate-y-0',
            scrolled ? 'shadow-md' : ''
        ]"
        class="sticky top-0 z-40 w-full bg-white transition-transform duration-300 ease-out will-change-transform">

  {{-- TOP UTILITY STRIP --}}
  <div class="bg-[#0b0f1a] text-white/85 border-b border-white/10 text-[11px] sm:text-xs">
    <div class="mx-auto max-w-7xl px-3 sm:px-4 py-1.5 flex items-center justify-between gap-3">
      <div class="flex items-center gap-4 min-w-0">
        <a href="tel:+250780159059" class="inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors shrink-0">
          <i class="la la-phone text-[var(--gold)]"></i>
          <span>+250 780 159 059</span>
        </a>
        <span class="hidden md:inline-block text-white/25">|</span>
        <a href="https://ihuriro.divahousebeauty.com/" target="_blank" rel="noopener"
           class="hidden md:inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors">
          <i class="la la-calendar-check text-[var(--gold)]"></i>
          <span>Ihuriro Salon Booking</span>
        </a>
        <a href="https://academy.divahousebeauty.com/" target="_blank" rel="noopener"
           class="hidden lg:inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors">
          <i class="la la-graduation-cap text-[var(--gold)]"></i>
          <span>Beauty Academy</span>
        </a>
      </div>

      <div class="flex items-center gap-4 shrink-0">
        <a href="{{ route('about') }}" class="hidden sm:inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors">
          <i class="la la-info-circle"></i> About
        </a>
        <a href="{{ route('contact') }}" class="hidden sm:inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors">
          <i class="la la-envelope"></i> Contact
        </a>

        @guest
          <a href="{{ route('login') }}"
             class="inline-flex items-center gap-1.5 border border-[var(--gold)]/80 text-[var(--gold)] px-2.5 py-0.5 rounded font-semibold hover:bg-[var(--gold)] hover:text-[#0b0f1a] transition-colors">
            <i class="la la-user text-xs"></i>
            <span>Sign In</span>
          </a>
        @else
          <div x-data="{ dd: false }" class="relative">
            <button type="button" @click="dd = !dd" class="inline-flex items-center gap-1 hover:text-[var(--gold)] transition-colors">
              <i class="la la-user text-[var(--gold)]"></i>
              <span>{{ Str::of(Auth::user()->name)->words(2, '') }}</span>
              <i class="la la-angle-down text-[10px]"></i>
            </button>
            <div x-cloak x-show="dd" x-transition @click.outside="dd = false"
                 class="absolute right-0 mt-2 w-44 rounded-md bg-white text-slate-700 border border-slate-100 shadow-ring z-50 py-1">
              <a class="block px-3 py-2 text-xs hover:bg-slate-50" href="{{ route('dashboard') }}">
                <i class="la la-chart-pie mr-1.5 text-[var(--gold)]"></i> Dashboard
              </a>
              <a class="block px-3 py-2 text-xs hover:bg-slate-50" href="{{ route('orders.index') }}">
                <i class="la la-box mr-1.5 text-[var(--gold)]"></i> My Orders
              </a>
              <a class="block px-3 py-2 text-xs hover:bg-slate-50" href="{{ route('profile.edit') }}">
                <i class="la la-user-cog mr-1.5 text-[var(--gold)]"></i> My Profile
              </a>
              <div class="my-1 h-px bg-slate-100"></div>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full text-left px-3 py-2 text-xs text-rose-600 hover:bg-rose-50">
                  <i class="la la-sign-out mr-1.5"></i> Logout
                </button>
              </form>
            </div>
          </div>
        @endguest
      </div>
    </div>
  </div>

  {{-- MAIN HEADER: LOGO + SEARCH + CURRENCY/WISHLIST/CART --}}
  <div class="bg-white border-b border-slate-100">
    <div class="mx-auto max-w-7xl px-3 sm:px-4 py-2.5 sm:py-3">
      <div class="grid grid-cols-12 gap-2.5 sm:gap-4 items-center">
        {{-- Logo --}}
        <div class="col-span-6 md:col-span-3 lg:col-span-2 flex items-center">
          <a href="{{ route('home') }}" aria-label="Diva House Beauty Home" class="inline-flex items-center">
            <img src="{{ asset('assets/images/demos/demo-14/logo.png') }}"
                 alt="Diva House Beauty - Cosmetics & Skincare Store"
                 class="h-7 sm:h-8 w-auto">
          </a>
        </div>

        {{-- Currency, Wishlist & Cart --}}
        <div class="col-span-6 md:col-span-3 lg:col-span-3 md:order-last flex items-center justify-end gap-2">
          {{-- Currency Selector --}}
          <div x-data="{ currOpen: false }" @click.away="currOpen = false" class="relative">
            <button type="button"
                    @click="currOpen = !currOpen"
                    aria-label="Select Currency"
                    class="flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-md hover:border-[var(--gold)] transition-colors">
              <span class="text-sm leading-none">🇺🇸</span>
              <span class="font-semibold">USD</span>
              <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180': currOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
              </svg>
            </button>

            <div x-cloak x-show="currOpen"
                 x-transition
                 class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-slate-200 py-1 z-50">
              <div class="px-3 py-1.5 text-[10px] font-semibold text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-100">
                Currency
              </div>
              <a href="#" @click.prevent="window.currencyConverter?.changeCurrency('USD'); currOpen = false"
                 class="currency-item flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 text-xs" data-currency="USD">
                <span>🇺🇸</span><span class="font-semibold text-slate-900">USD</span><span class="text-slate-400 ml-auto">US Dollar</span>
              </a>
              <a href="#" @click.prevent="window.currencyConverter?.changeCurrency('RWF'); currOpen = false"
                 class="currency-item flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 text-xs" data-currency="RWF">
                <span>🇷🇼</span><span class="font-semibold text-slate-900">RWF</span><span class="text-slate-400 ml-auto">Rwandan Franc</span>
              </a>
              <a href="#" @click.prevent="window.currencyConverter?.changeCurrency('EUR'); currOpen = false"
                 class="currency-item flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 text-xs" data-currency="EUR">
                <span>🇪🇺</span><span class="font-semibold text-slate-900">EUR</span><span class="text-slate-400 ml-auto">Euro</span>
              </a>
              <a href="#" @click.prevent="window.currencyConverter?.changeCurrency('GBP'); currOpen = false"
                 class="currency-item flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 text-xs" data-currency="GBP">
                <span>🇬🇧</span><span class="font-semibold text-slate-900">GBP</span><span class="text-slate-400 ml-auto">British Pound</span>
              </a>
              <a href="#" @click.prevent="window.currencyConverter?.changeCurrency('KES'); currOpen = false"
                 class="currency-item flex items-center gap-2.5 px-3 py-2 hover:bg-slate-50 text-xs" data-currency="KES">
                <span>🇰🇪</span><span class="font-semibold text-slate-900">KES</span><span class="text-slate-400 ml-auto">Kenyan Shilling</span>
              </a>
            </div>
          </div>

          {{-- Wishlist --}}
          @auth
            @php
              $wishlistCount = \App\Models\Wishlist::where('user_id', auth()->id())->count();
            @endphp
            <a href="{{ route('wishlist.index') }}"
               x-data="{ count: {{ $wishlistCount }} }"
               @wishlist-updated.window="count = $event.detail.count"
               aria-label="Wishlist"
               class="relative inline-flex items-center justify-center rounded-md border border-slate-200 bg-white p-2 hover:border-[var(--gold)] transition-colors">
              <i class="la la-heart text-lg text-slate-700"></i>
              <span x-show="count > 0"
                    x-text="count"
                    class="absolute -top-1.5 -right-1.5 inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white"></span>
            </a>
          @endauth

          {{-- Cart --}}
          <a href="{{ route('cart') }}"
             aria-label="Shopping Cart"
             class="relative inline-flex items-center justify-center rounded-md border border-slate-200 bg-white p-2 hover:border-[var(--gold)] transition-colors">
            <i class="la la-shopping-cart text-lg text-slate-700"></i>
            <span class="absolute -top-1.5 -right-1.5 inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-[var(--gold)] px-1 text-[10px] font-bold text-white tabular-nums">{{ $count }}</span>
          </a>
        </div>

        {{-- Search Form --}}
        <div class="col-span-12 md:col-span-6 lg:col-span-7">
          <form action="{{ route('category') }}" method="GET" role="search"
                class="flex w-full items-stretch rounded-md border border-slate-300 bg-white focus-within:border-[var(--gold)] focus-within:ring-2 focus-within:ring-[var(--gold)]/20">
            <label class="sr-only" for="cat">Category</label>
            <select id="cat" name="category"
                    class="hidden lg:block w-48 border-0 border-r border-slate-200 bg-transparent px-3 text-xs text-slate-600 outline-none">
              <option value="">All Categories</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->slug }}" @selected(request('category') == $cat->slug)>{{ $cat->name }}</option>
              @endforeach
            </select>

            <label class="sr-only" for="q">Search products</label>
            <input id="q" name="q" type="search" required placeholder="Search skincare, makeup, fragrances, hair..."
                   value="{{ request('q') }}"
                   class="w-full min-w-0 border-0 px-3 py-2 text-xs sm:text-sm text-slate-700 placeholder-slate-400 outline-none">

            <button type="submit" aria-label="Search"
                    class="inline-flex items-center gap-1.5 rounded-r-md bg-[var(--gold)] px-4 text-xs sm:text-sm font-semibold text-white hover:opacity-95 transition-opacity">
              <i class="la la-search text-base"></i>
              <span class="hidden lg:inline">Search</span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  {{-- CATEGORY & ECOSYSTEM NAV BAR --}}
  <nav aria-label="Primary Navigation" class="bg-[var(--black)] text-white">
    <div class="mx-auto max-w-7xl px-3 sm:px-4">
      <ul class="flex items-center gap-1 sm:gap-2 overflow-x-auto no-scrollbar lg:overflow-visible py-1.5">
        <li class="shrink-0">
          <a href="{{ route('home') }}"
             class="inline-flex items-center px-2.5 py-1.5 rounded text-xs sm:text-[13px] font-medium whitespace-nowrap {{ request()->routeIs('home') ? 'text-[var(--gold)]' : 'text-white hover:text-[var(--gold)]' }} transition-colors">
            Home
          </a>
        </li>
        <li class="shrink-0">
          <a href="{{ route('category') }}"
             class="inline-flex items-center px-2.5 py-1.5 rounded text-xs sm:text-[13px] font-medium whitespace-nowrap hover:text-[var(--gold)] transition-colors">
            Shop All
          </a>
        </li>

        @foreach($categories as $cat)
          <li class="relative shrink-0"
              x-data="{ open: false }"
              @mouseenter="if (window.innerWidth >= 1024) open = true"
              @mouseleave="if (window.innerWidth >= 1024) open = false"
              @click.outside="open = false">
            <div class="flex items-center">
              <a href="{{ route('category.show', $cat->slug) }}"
                 class="inline-flex items-center px-2.5 py-1.5 rounded text-xs sm:text-[13px] font-medium whitespace-nowrap hover:text-[var(--gold)] transition-colors">
                {{ $cat->name }}
              </a>
              @if($cat->brands->isNotEmpty())
                <button type="button"
                        class="p-1 text-white/70 hover:text-[var(--gold)]"
                        :aria-expanded="open"
                        aria-label="Browse {{ $cat->name }} brands"
                        @click.stop="
                          if (window.innerWidth < 1024) {
                            sheetCat = {{ $cat->id }};
                            mobileSheet = true;
                          } else {
                            open = !open;
                          }
                        ">
                  <i class="la text-xs" :class="open ? 'la-angle-up' : 'la-angle-down'"></i>
                </button>
              @endif
            </div>

            @if($cat->brands->isNotEmpty())
              <div x-cloak x-show="open" x-transition
                   class="hidden lg:block absolute left-0 mt-1.5 w-80 max-h-[65vh] overflow-y-auto bg-white text-slate-700 rounded-md border border-slate-100 shadow-ring z-50 p-3">
                @php
                  $topBrands = $cat->brands->whereNull('parent_id');
                  $orphanBrands = $cat->brands->whereNotNull('parent_id')->filter(fn ($b) => !$topBrands->contains('id', $b->parent_id));
                @endphp

                <div class="space-y-1">
                  @foreach($topBrands as $brand)
                    <div class="group rounded-md px-2 py-1.5 hover:bg-slate-50 transition-colors">
                      <div class="flex items-center justify-between">
                        <a href="{{ route('brand.show', $brand->slug) }}" class="text-sm font-medium text-slate-800 hover:text-[var(--gold)]">
                          {{ $brand->name }}
                        </a>
                        @if($brand->children && $brand->children->count())
                          <span class="text-[10px] text-slate-400">{{ $brand->children->count() }}</span>
                        @endif
                      </div>
                      @if($brand->children && $brand->children->count())
                        <div class="mt-1 pl-3 space-y-0.5 hidden group-hover:block">
                          @foreach($brand->children as $sub)
                            <a href="{{ route('brand.show', $sub->slug) }}" class="flex items-center text-xs text-slate-600 hover:text-[var(--gold)]">
                              <span class="inline-block w-1.5 h-1.5 rounded-full bg-[var(--gold)]/60 mr-1.5"></span>
                              {{ $sub->name }}
                            </a>
                          @endforeach
                        </div>
                      @endif
                    </div>
                  @endforeach

                  @foreach($orphanBrands as $brand)
                    <a href="{{ route('brand.show', $brand->slug) }}" class="block rounded-md px-2 py-1.5 text-sm hover:bg-slate-50">
                      {{ $brand->name }}
                    </a>
                  @endforeach
                </div>

                <div class="mt-2.5 pt-2 border-t border-slate-100">
                  <a href="{{ route('category.show', $cat->slug) }}"
                     class="inline-flex items-center text-xs font-semibold text-[var(--gold)] hover:underline">
                    View all {{ $cat->name }} <i class="la la-arrow-right ml-1"></i>
                  </a>
                </div>
              </div>
            @endif
          </li>
        @endforeach

        {{-- Sister Sites in Nav --}}
        <li class="shrink-0 ml-auto hidden xl:flex items-center gap-1.5 pl-2 border-l border-white/15">
          <a href="https://ihuriro.divahousebeauty.com/" target="_blank" rel="noopener"
             class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium text-[var(--gold)] hover:bg-white/10 whitespace-nowrap transition-colors">
            <i class="la la-calendar-check"></i> Ihuriro Booking
          </a>
          <a href="https://academy.divahousebeauty.com/" target="_blank" rel="noopener"
             class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium text-white/90 hover:text-[var(--gold)] hover:bg-white/10 whitespace-nowrap transition-colors">
            <i class="la la-graduation-cap text-[var(--gold)]"></i> Academy
          </a>
        </li>
      </ul>
    </div>

    {{-- Mobile Brands Sheet --}}
    <div x-cloak x-show="mobileSheet" x-transition.opacity @click="mobileSheet = false"
         class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>

    <div x-cloak x-show="mobileSheet" x-transition
         class="fixed inset-x-0 bottom-0 z-50 lg:hidden rounded-t-2xl bg-white text-slate-800 shadow-ring max-h-[70vh] overflow-y-auto">
      @foreach($categories as $cat)
        <section x-show="sheetCat === {{ $cat->id }}">
          <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200">
            <h4 class="text-sm font-semibold text-[var(--black)]">Brands in {{ $cat->name }}</h4>
            <button type="button" class="p-1.5 text-slate-500 hover:text-slate-800" @click="mobileSheet = false">
              <i class="la la-close text-xl"></i>
              <span class="sr-only">Close</span>
            </button>
          </div>
          <div class="p-4 space-y-2.5">
            @forelse($cat->brands->whereNull('parent_id') as $brand)
              <div class="border border-slate-100 rounded-lg px-3 py-2">
                <a href="{{ route('brand.show', $brand->slug) }}" class="block text-sm font-semibold text-slate-900">
                  {{ $brand->name }}
                </a>
                @if($brand->children && $brand->children->count())
                  <div class="mt-1 grid grid-cols-2 gap-1">
                    @foreach($brand->children as $sub)
                      <a href="{{ route('brand.show', $sub->slug) }}" class="text-xs text-slate-600 hover:text-[var(--gold)]">
                        • {{ $sub->name }}
                      </a>
                    @endforeach
                  </div>
                @endif
              </div>
            @empty
              <p class="text-xs text-slate-500">Explore all products in this category.</p>
            @endforelse
            <a href="{{ route('category.show', $cat->slug) }}"
               class="inline-flex items-center text-xs font-semibold text-[var(--gold)] hover:underline pt-1">
              View all {{ $cat->name }} <i class="la la-arrow-right ml-1"></i>
            </a>
          </div>
        </section>
      @endforeach
    </div>
  </nav>
</header>

<script>
function smartHeader() {
    return {
        headerHidden: false,
        scrolled: false,
        mobileSheet: false,
        sheetCat: null,
        lastY: typeof window !== 'undefined' ? (window.scrollY || 0) : 0,
        onScroll() {
            const y = window.scrollY || window.pageYOffset || 0;
            this.scrolled = y > 24;

            if (this.mobileSheet) {
                this.headerHidden = false;
                this.lastY = y;
                return;
            }

            if (y <= 90) {
                this.headerHidden = false;
            } else if (y > this.lastY + 8) {
                // Scrolling down: hide menu cleanly
                this.headerHidden = true;
            } else if (y < this.lastY - 6) {
                // Scrolling up: bring menu right back
                this.headerHidden = false;
            }

            this.lastY = y;
        }
    };
}

function registerWishlistComponent() {
    if (window.Alpine && !window.wishlistBtnRegistered) {
        window.wishlistBtnRegistered = true;
        Alpine.data('wishlistBtn', (productId, initialInWishlist, loginUrl, isGuest) => ({
            inWishlist: initialInWishlist,
            loading: false,
            toggleWishlist() {
                if (this.loading) return;
                if (isGuest) {
                    window.location.href = loginUrl;
                    return;
                }
                this.loading = true;
                const originalState = this.inWishlist;
                this.inWishlist = !this.inWishlist;

                const url = originalState
                    ? `/wishlist/remove/${productId}`
                    : `/wishlist/add/${productId}`;
                const method = originalState ? 'DELETE' : 'POST';

                fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    this.loading = false;
                    if (data.success) {
                        if (data.wishlistCount !== undefined) {
                            window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: { count: data.wishlistCount } }));
                            const countEl = document.querySelector('[data-wishlist-count]');
                            if (countEl) {
                                countEl.textContent = data.wishlistCount;
                                countEl.style.display = data.wishlistCount > 0 ? '' : 'none';
                            }
                        }
                    } else {
                        this.inWishlist = originalState;
                    }
                })
                .catch(error => {
                    console.error('Wishlist error:', error);
                    this.loading = false;
                    this.inWishlist = originalState;
                });
            }
        }));
    }
}
document.addEventListener('alpine:init', registerWishlistComponent);
if (window.Alpine) { registerWishlistComponent(); }
</script>
