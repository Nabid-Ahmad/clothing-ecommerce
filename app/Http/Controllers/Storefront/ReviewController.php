<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\ReviewRequest;
use App\Models\Product;
use App\Services\Catalog\ReviewService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function store(ReviewRequest $request, string $slug): RedirectResponse
    {
        $product = Product::query()->where('slug', $slug)->where('status', ProductStatus::Published)->firstOrFail();

        try {
            $this->reviews->submit($request->user('web'), $product, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['review' => $exception->getMessage()]);
        }

        return back()->with('review_status', 'Thank you! Your review will appear after our team approves it.');
    }
}
