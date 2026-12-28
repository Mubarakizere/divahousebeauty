<!-- Delete Review Modal -->
<div x-data="{
    showDeleteModal: false,
    reviewId: null,
    reviewUser: null
}"
@open-delete-review-modal.window="
    showDeleteModal = true;
    reviewId = $event.detail.reviewId;
    reviewUser = $event.detail.reviewUser;
"
@keydown.window.escape="showDeleteModal = false">
    <div x-show="showDeleteModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-[2px] p-4"
         role="dialog"
         aria-modal="true"
         @click.self="showDeleteModal = false">
        <div x-show="showDeleteModal"
             class="bg-white rounded-2xl shadow-2xl w-full max-w-sm border border-stone-200 p-6">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h3 class="text-sm font-display font-bold text-[#111315]">Delete Review</h3>
                    <p class="text-xs text-stone-500">Permanent action</p>
                </div>
            </div>

            <p class="text-xs text-stone-600 leading-relaxed">
                Are you sure you want to permanently delete the review by <strong class="text-[#111315]" x-text="reviewUser"></strong>?
            </p>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button"
                        @click="showDeleteModal = false"
                        class="px-4 py-2 rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50">
                    Cancel
                </button>
                <form :action="`{{ url('/admin/reviews') }}/${reviewId}`" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                        Delete Review
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
