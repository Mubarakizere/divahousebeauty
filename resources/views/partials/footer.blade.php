<footer class="relative bg-[#0b0f1a] text-white">
  <div class="pointer-events-none absolute inset-x-0 -top-px h-px bg-gradient-to-r from-transparent via-[var(--gold)]/60 to-transparent"></div>

  {{-- ================= Newsletter band ================= --}}
  <section class="bg-[rgba(255,255,255,0.03)] border-b border-white/10">
    <div class="mx-auto max-w-7xl px-3 sm:px-4 py-10"
         x-data="newsletter()" x-init="init()">

      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div>
          <h3 class="text-2xl font-bold">Join our newsletter</h3>
          <p class="mt-1 text-white/70 text-sm">
            Get new arrivals, salon offers, academy intakes &amp; exclusive coupons — no spam.
          </p>
        </div>

        <form @submit.prevent="submit" class="w-full lg:w-[520px]">
          <div class="flex rounded-xl overflow-hidden ring-1 ring-white/15 bg-white/5 backdrop-blur">
            <label for="newsletter-email-input" class="sr-only">Email address</label>
            <input id="newsletter-email-input"
                   type="email"
                   x-model.trim="email"
                   required
                   placeholder="Enter your email address"
                   class="w-full bg-transparent px-4 py-3 text-sm outline-none placeholder:text-white/50">
            <input type="text" x-ref="honeypot" class="hidden" tabindex="-1" autocomplete="off">
            <button type="submit"
                    :disabled="busy"
                    class="shrink-0 px-5 py-3 text-sm font-semibold bg-[var(--gold)] text-black hover:opacity-90 disabled:opacity-60">
              <span x-show="!busy">Subscribe</span>
              <span x-show="busy">…</span>
            </button>
          </div>

          <div class="mt-2 text-xs"
               :class="status==='success' ? 'text-green-400' : (status==='error' ? 'text-red-400' : 'text-white/60')"
               x-text="message"></div>
        </form>
      </div>
    </div>
  </section>

  {{-- ================= Footer main ================= --}}
  <section class="mx-auto max-w-7xl px-3 sm:px-4 py-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
    {{-- Brand / About --}}
    <div>
      <a href="{{ route('home') }}" class="inline-block" aria-label="Diva House Beauty">
        <img src="{{ asset('assets/images/demos/demo-14/logo.png') }}" alt="Diva House Beauty" class="h-8 w-auto" loading="lazy">
      </a>
      <p class="mt-3 text-sm text-white/70 leading-relaxed">
        Authentic cosmetics store, luxury studio bookings, and professional beauty education in one ecosystem.
      </p>

      <ul class="mt-5 space-y-2 text-sm">
        <li class="flex items-start gap-2">
          <svg class="w-4 h-4 mt-0.5 text-[var(--gold)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-5.4-7-11a7 7 0 1114 0c0 5.6-7 11-7 11z"/><circle cx="12" cy="10" r="3"/></svg>
          <span class="text-white/80">Kigali, Rwanda</span>
        </li>
        <li class="flex items-start gap-2">
          <svg class="w-4 h-4 mt-0.5 text-[var(--gold)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92V21a2 2 0 01-2.18 2A19.86 19.86 0 013 5.18 2 2 0 015 3h4.09a1 1 0 011 .75l1.12 4.49a1 1 0 01-.27.95L9.91 10.91a16 16 0 006.18 6.18l1.72-1.72a1 1 0 01.95-.27l4.49 1.12a1 1 0 01.75 1z"/></svg>
          <a href="tel:+250780159059" class="hover:text-[var(--gold)]">+250 780 159 059</a>
        </li>
        <li class="flex items-start gap-2">
          <svg class="w-4 h-4 mt-0.5 text-[var(--gold)] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h16v16H4z"/><path d="M22 6l-10 7L2 6"/></svg>
          <a href="mailto:info@divahousebeauty.com" class="hover:text-[var(--gold)]">info@divahousebeauty.com</a>
        </li>
      </ul>

      <div class="mt-6">
        <p class="text-xs text-white/50">Secure payments (MTN MoMo, Airtel, Cards)</p>
        <img src="{{ asset('assets/images/payments.png') }}" alt="Accepted payment methods" class="mt-2 h-6 opacity-80" loading="lazy">
      </div>
    </div>

    {{-- Shop & Storefront --}}
    <div>
      <h4 class="text-sm font-semibold text-white tracking-wide">Shop &amp; Store</h4>
      <ul class="mt-4 space-y-2 text-sm text-white/75">
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('category') }}">All Products</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('deals') }}">Hot Deals &amp; Promos</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('about') }}">About Us</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('contact') }}">Contact &amp; Support</a></li>
      </ul>
    </div>

    {{-- Diva House Ecosystem --}}
    <div>
      <h4 class="text-sm font-semibold text-white tracking-wide">Services &amp; Academy</h4>
      <ul class="mt-4 space-y-2.5 text-sm text-white/75">
        <li>
          <a class="inline-flex items-center gap-1.5 text-[var(--gold)] hover:underline"
             href="https://ihuriro.divahousebeauty.com/" target="_blank" rel="noopener">
            <span>Ihuriro — Book Appointment</span>
            <i class="la la-external-link-alt text-xs"></i>
          </a>
        </li>
        <li>
          <a class="inline-flex items-center gap-1.5 text-[var(--gold)] hover:underline"
             href="https://academy.divahousebeauty.com/" target="_blank" rel="noopener">
            <span>Diva House Beauty Academy</span>
            <i class="la la-external-link-alt text-xs"></i>
          </a>
        </li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('booking.create') }}">Salon Services Directory</a></li>
      </ul>
    </div>

    {{-- My Account --}}
    <div>
      <h4 class="text-sm font-semibold text-white tracking-wide">My Account</h4>
      <ul class="mt-4 space-y-2 text-sm text-white/75">
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('cart') }}">Shopping Cart</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('wishlist.index') }}">Saved Wishlist</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('orders.index') }}">My Orders</a></li>
        <li><a class="hover:text-[var(--gold)] transition-colors" href="{{ route('contact') }}">Customer Help</a></li>
      </ul>
    </div>
  </section>

  {{-- ================= Bottom bar ================= --}}
  <div class="border-t border-white/10">
    <div class="mx-auto max-w-7xl px-3 sm:px-4 py-6 text-xs sm:text-sm text-white/60 flex flex-col md:flex-row items-center justify-between gap-3">
      <p>&copy; {{ date('Y') }} Diva House Beauty. Designed by <span class="text-white">Izere Moubarak</span>.</p>
      <p>All prices in <span class="text-white">RWF</span>. Fast Kigali &amp; East Africa delivery.</p>
    </div>
  </div>

  {{-- Floating back-to-top --}}
  <div x-data="{ show: false }" x-init="window.addEventListener('scroll', () => show = window.scrollY > 240, { passive: true })">
    <button type="button"
            x-cloak
            x-show="show"
            x-transition
            aria-label="Scroll back to top"
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-5 right-5 z-50 rounded-full bg-[var(--gold)] text-black p-3 shadow-lg hover:opacity-90">
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    </button>
  </div>
</footer>

{{-- Newsletter Alpine helper --}}
<script>
  function newsletter() {
    return {
      email: '', busy: false, status: 'idle', message: '',
      init() {},
      async submit() {
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email)) {
          this.status = 'error'; this.message = 'Please enter a valid email.'; return;
        }
        this.busy = true; this.status = 'working'; this.message = '';
        try {
          const res = await fetch('{{ route('newsletter.subscribe') }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ email: this.email, website: (this.$refs.honeypot?.value || '') })
          });
          if (!res.ok) { throw await res.json(); }
          this.status = 'success'; this.message = 'Thanks! You are subscribed.'; this.email = '';
        } catch (e) {
          this.status = 'error';
          this.message = (e?.message || 'Something went wrong. Please try again.');
        } finally { this.busy = false; }
      }
    };
  }
</script>
