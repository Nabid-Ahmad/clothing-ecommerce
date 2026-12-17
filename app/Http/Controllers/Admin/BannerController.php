<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BannerPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use App\Services\ActivityLogger;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $placement = BannerPlacement::tryFrom((string) $request->query('placement', ''));

        $banners = Banner::query()
            ->when($placement !== null, fn ($q) => $q->where('placement', $placement))
            ->orderBy('placement')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.banners.index', [
            'banners' => $banners,
            'placement' => $placement,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.banners.form', [
            'banner' => new Banner([
                'placement' => BannerPlacement::tryFrom((string) $request->query('placement', '')) ?? BannerPlacement::HeroSlider,
                'is_active' => true,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = Banner::query()->create([
            ...$this->attributesFrom($request->validated()),
            ...$this->storeImage($request->file('image')),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->activityLogger->log(
            logName: 'banner',
            event: 'created',
            description: "Created {$banner->placement->label()} banner #{$banner->id}.",
            causer: $request->user('admin'),
            subject: $banner,
            request: $request,
        );

        return redirect()->route('admin.banners.index')->with('status', 'Banner created successfully.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
        ]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $attributes = [
            ...$this->attributesFrom($request->validated()),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('image')) {
            $this->imageUploadService->delete($banner->image_path, $banner->image_variants ?? []);
            $attributes = [...$attributes, ...$this->storeImage($request->file('image'))];
        }

        $banner->update($attributes);

        $this->activityLogger->log(
            logName: 'banner',
            event: 'updated',
            description: "Updated {$banner->placement->label()} banner #{$banner->id}.",
            causer: $request->user('admin'),
            subject: $banner,
            request: $request,
        );

        return redirect()->route('admin.banners.index')->with('status', 'Banner updated successfully.');
    }

    public function destroy(Request $request, Banner $banner): RedirectResponse
    {
        $this->imageUploadService->delete($banner->image_path, $banner->image_variants ?? []);

        $label = "{$banner->placement->label()} banner #{$banner->id}";
        $banner->delete();

        $this->activityLogger->log(
            logName: 'banner',
            event: 'deleted',
            description: "Deleted {$label}.",
            causer: $request->user('admin'),
            subject: $banner,
            request: $request,
        );

        return redirect()->route('admin.banners.index')->with('status', 'Banner deleted successfully.');
    }

    /**
     * Store the banner once, plus a full-size and a phone-size copy at the same proportions.
     *
     * @return array{image_path: string, image_variants: array<string, string>, image_width: int, image_height: int}
     */
    private function storeImage(UploadedFile $file): array
    {
        $stored = $this->imageUploadService->store($file, 'banners', ['banner', 'banner_mobile']);

        return [
            'image_path' => $stored['path'],
            'image_variants' => $stored['variants'],
            'image_width' => $stored['width'],
            'image_height' => $stored['height'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributesFrom(array $data): array
    {
        return [
            'placement' => $data['placement'],
            'title' => $data['title'] ?? null,
            'highlight' => $data['highlight'] ?? null,
            'button_label' => $data['button_label'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
