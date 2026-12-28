<div x-data="{
        type: '{{ old('type', $coupon->type ?? 'percentage') }}',
        isActive: {{ old('is_active', $coupon->is_active ?? true) ? 'true' : 'false' }},
        code: @js(old('code', $coupon->code ?? '')),
        generateCode() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let out = 'DIVA';
            for (let i = 0; i < 4; i++) out += chars[Math.floor(Math.random() * chars.length)];
            this.code = out;
        }
     }"
     class="bg-white border border-stone-200/90 rounded-xl overflow-hidden">

    <form action="{{ isset($coupon) ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
          method="POST">
        @csrf
        @if(isset($coupon)) @method('PUT') @endif

        <div class="p-5 sm:p-6 space-y-6">
            {{-- Identity --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="code" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Coupon Code <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex gap-2">
                        <input type="text"
                               id="code"
                               name="code"
                               x-model="code"
                               @input="code = code.toUpperCase()"
                               required
                               maxlength="50"
                               placeholder="e.g., DIVAGLAM20"
                               class="flex-1 h-10 px-3.5 rounded-lg border border-stone-200 font-mono text-sm font-semibold uppercase tracking-wider text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                        <button type="button"
                                @click="generateCode()"
                                class="h-10 px-3 rounded-lg border border-stone-200 bg-stone-50 hover:bg-stone-100 text-xs font-medium text-stone-700 shrink-0"
                                title="Generate random code">
                            <i class="fas fa-dice text-[11px] text-[#C5A059] mr-1"></i>Generate
                        </button>
                    </div>
                    <p class="text-[11px] text-stone-400 mt-1">Automatically converted to uppercase on save.</p>
                </div>

                <div>
                    <label for="type" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Discount Strategy <span class="text-rose-500">*</span>
                    </label>
                    <select id="type"
                            name="type"
                            x-model="type"
                            required
                            class="w-full h-10 px-3 rounded-lg border border-stone-200 bg-white text-sm text-[#111315] focus:border-[#C5A059] focus:ring-2 focus:ring-[#C5A059]/20 outline-none">
                        <option value="percentage">Percentage Discount (%)</option>
                        <option value="fixed">Fixed Cash Amount (RWF)</option>
                        <option value="free_shipping">Free Shipping</option>
                    </select>
                </div>
            </div>

            {{-- Discount Magnitude + Min Order --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 p-4 rounded-xl bg-[#F7F7F5]/80 border border-stone-200/70">
                <div x-show="type !== 'free_shipping'">
                    <label for="value" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Discount Value <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number"
                               id="value"
                               name="value"
                               value="{{ old('value', isset($coupon) ? (float) $coupon->value : '') }}"
                               step="0.01"
                               min="0"
                               :max="type === 'percentage' ? 100 : null"
                               :required="type !== 'free_shipping'"
                               class="w-full h-10 pl-3.5 pr-12 rounded-lg border border-stone-200 bg-white text-sm font-semibold tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                        <span x-text="type === 'percentage' ? '%' : 'RWF'"
                              class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-stone-400"></span>
                    </div>
                </div>

                <div>
                    <label for="min_order_amount" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Min Order (RWF)
                    </label>
                    <input type="number"
                           id="min_order_amount"
                           name="min_order_amount"
                           value="{{ old('min_order_amount', isset($coupon) && $coupon->min_order_amount ? (float) $coupon->min_order_amount : '') }}"
                           step="1"
                           min="0"
                           placeholder="Optional"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 bg-white text-sm tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                </div>

                <div x-show="type === 'percentage'">
                    <label for="max_discount" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Max Discount Cap (RWF)
                    </label>
                    <input type="number"
                           id="max_discount"
                           name="max_discount"
                           value="{{ old('max_discount', isset($coupon) && $coupon->max_discount ? (float) $coupon->max_discount : '') }}"
                           step="1"
                           min="0"
                           placeholder="Unlimited"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 bg-white text-sm tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                </div>
            </div>

            {{-- Usage Limits --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="usage_limit" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Total Redemptions Budget
                    </label>
                    <input type="number"
                           id="usage_limit"
                           name="usage_limit"
                           value="{{ old('usage_limit', $coupon->usage_limit ?? '') }}"
                           min="1"
                           placeholder="Leave empty for unlimited"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                </div>

                <div>
                    <label for="usage_limit_per_user" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Limit Per Customer <span class="text-rose-500">*</span>
                    </label>
                    <input type="number"
                           id="usage_limit_per_user"
                           name="usage_limit_per_user"
                           value="{{ old('usage_limit_per_user', $coupon->usage_limit_per_user ?? 1) }}"
                           min="1"
                           required
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm tabular-nums text-[#111315] focus:border-[#C5A059] outline-none">
                </div>
            </div>

            {{-- Timeline --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label for="starts_at" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Starts At <span class="text-stone-400 font-normal">(Optional)</span>
                    </label>
                    <input type="datetime-local"
                           id="starts_at"
                           name="starts_at"
                           value="{{ old('starts_at', isset($coupon) && $coupon->starts_at ? $coupon->starts_at->format('Y-m-d\TH:i') : '') }}"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
                </div>

                <div>
                    <label for="expires_at" class="block text-xs font-semibold text-[#111315] mb-1.5">
                        Expires At <span class="text-stone-400 font-normal">(Optional)</span>
                    </label>
                    <input type="datetime-local"
                           id="expires_at"
                           name="expires_at"
                           value="{{ old('expires_at', isset($coupon) && $coupon->expires_at ? $coupon->expires_at->format('Y-m-d\TH:i') : '') }}"
                           class="w-full h-10 px-3.5 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none">
                </div>
            </div>

            {{-- Description --}}
            <div>
                <label for="description" class="block text-xs font-semibold text-[#111315] mb-1.5">
                    Internal Notes / Campaign Description
                </label>
                <textarea id="description"
                          name="description"
                          rows="3"
                          maxlength="500"
                          placeholder="Optional internal notes or promotion summary..."
                          class="w-full p-3 rounded-lg border border-stone-200 text-sm text-[#111315] focus:border-[#C5A059] outline-none resize-none">{{ old('description', $coupon->description ?? '') }}</textarea>
            </div>

            {{-- Active Switch --}}
            <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-stone-200 bg-stone-50/70">
                <div>
                    <div class="text-xs font-semibold text-[#111315]">Active Status</div>
                    <p class="text-[11px] text-stone-500">Allow customers to apply this voucher at checkout when within date range.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="isActive" class="sr-only peer">
                    <div class="w-11 h-6 bg-stone-300 rounded-full peer peer-checked:bg-[#111315] after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                </label>
            </div>
        </div>

        <div class="px-5 sm:px-6 py-4 bg-[#F7F7F5] border-t border-stone-200/80 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.coupons.index') }}"
               class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                Cancel
            </a>
            <button type="submit"
                    class="h-9 px-5 inline-flex items-center gap-1.5 rounded-lg bg-[#111315] hover:bg-zinc-800 text-white text-xs font-medium transition-colors">
                <i class="fas fa-check text-[11px] text-[#C5A059]"></i>
                <span>{{ isset($coupon) ? 'Save Changes' : 'Create Coupon' }}</span>
            </button>
        </div>
    </form>
</div>
