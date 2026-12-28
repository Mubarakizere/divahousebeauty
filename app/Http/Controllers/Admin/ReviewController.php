<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Display reviews with status tabs, search, rating/verified filters, and summary stats.
     */
    public function index(Request $request)
    {
        $status = (string) $request->get('status', 'all');
        if (!in_array($status, ['all', 'pending', 'approved', 'rejected'], true)) {
            $status = 'all';
        }
        $search = trim((string) $request->input('search', ''));
        $rating = (string) $request->input('rating', '');
        $verified = (string) $request->input('verified', '');
        $sort = (string) $request->input('sort', 'latest');

        $query = Review::with([
            'user:id,name,email,avatar',
            'product:id,name,slug,images',
        ]);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('review', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function (Builder $pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (in_array($rating, ['1', '2', '3', '4', '5'], true)) {
            $query->where('rating', (int) $rating);
        }

        if ($verified === '1') {
            $query->where('verified_purchase', true);
        } elseif ($verified === '0') {
            $query->where('verified_purchase', false);
        }

        match ($sort) {
            'oldest' => $query->orderBy('created_at', 'asc'),
            'rating_desc' => $query->orderBy('rating', 'desc')->latest(),
            'rating_asc' => $query->orderBy('rating', 'asc')->latest(),
            default => $query->latest(),
        };

        $reviews = $query->paginate(15)->withQueryString();

        // Statistics & Rating Distribution
        $allReviews = Review::all(['rating', 'status', 'verified_purchase']);
        $approvedCollection = $allReviews->where('status', 'approved');
        $avgRating = $approvedCollection->count() > 0
            ? round((float) $approvedCollection->avg('rating'), 1)
            : ($allReviews->count() > 0 ? round((float) $allReviews->avg('rating'), 1) : 0.0);

        $breakdown = [];
        for ($star = 5; $star >= 1; $star--) {
            $cnt = $allReviews->where('rating', $star)->count();
            $breakdown[$star] = [
                'count' => $cnt,
                'pct' => $allReviews->count() > 0 ? round(($cnt / $allReviews->count()) * 100) : 0,
            ];
        }

        $stats = [
            'total' => $allReviews->count(),
            'pending' => $allReviews->where('status', 'pending')->count(),
            'approved' => $approvedCollection->count(),
            'rejected' => $allReviews->where('status', 'rejected')->count(),
            'verified' => $allReviews->where('verified_purchase', true)->count(),
            'avg_rating' => $avgRating,
            'breakdown' => $breakdown,
        ];

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'stats' => $stats,
            'status' => $status,
            'filters' => [
                'search' => $search,
                'rating' => $rating,
                'verified' => $verified,
                'sort' => $sort,
            ],
        ]);
    }

    /**
     * Bulk approve, reject, or delete reviews.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'review_ids' => ['required', 'array', 'min:1'],
            'review_ids.*' => ['integer', 'exists:reviews,id'],
            'action' => ['required', 'in:approve,reject,delete'],
        ]);

        $ids = $validated['review_ids'];
        $action = $validated['action'];

        if ($action === 'approve') {
            $count = Review::whereIn('id', $ids)->update(['status' => 'approved']);
            return back()->with('success', "Approved {$count} review(s).");
        }

        if ($action === 'reject') {
            $count = Review::whereIn('id', $ids)->update(['status' => 'rejected']);
            return back()->with('success', "Rejected {$count} review(s).");
        }

        $count = Review::whereIn('id', $ids)->delete();
        return back()->with('success', "Deleted {$count} review(s).");
    }

    /**
     * Approve a review.
     */
    public function approve($reviewId)
    {
        $review = Review::findOrFail($reviewId);
        $review->update(['status' => 'approved']);

        return back()->with('success', 'Review approved successfully!');
    }

    /**
     * Reject a review.
     */
    public function reject($reviewId)
    {
        $review = Review::findOrFail($reviewId);
        $review->update(['status' => 'rejected']);

        return back()->with('success', 'Review rejected successfully!');
    }

    /**
     * Delete a review permanently.
     */
    public function destroy($reviewId)
    {
        $review = Review::findOrFail($reviewId);
        $review->delete();

        return back()->with('success', 'Review deleted successfully!');
    }
}
