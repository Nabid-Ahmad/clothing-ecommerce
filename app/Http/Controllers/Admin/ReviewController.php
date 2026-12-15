<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\ActivityLogger;
use App\Services\Catalog\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');

        $reviews = ProductReview::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->when(ReviewStatus::tryFrom($status) !== null, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'status' => $status,
            'pendingCount' => ProductReview::query()->where('status', ReviewStatus::Pending)->count(),
        ]);
    }

    public function moderate(Request $request, ProductReview $review): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $status = ReviewStatus::from($validated['status']);

        $this->reviews->moderate($review, $status);

        $this->activityLogger->log(
            logName: 'review',
            event: $status->value,
            description: "Review #{$review->id} {$status->value}.",
            causer: $request->user('admin'),
            subject: $review,
        );

        return back()->with('status', "Review {$status->value}.");
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        $this->reviews->delete($review);

        $this->activityLogger->log(
            logName: 'review',
            event: 'deleted',
            description: "Review #{$review->id} deleted.",
            causer: $request->user('admin'),
        );

        return back()->with('status', 'Review deleted.');
    }
}
