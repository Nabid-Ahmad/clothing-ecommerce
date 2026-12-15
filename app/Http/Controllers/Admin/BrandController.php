<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\ActivityLogger;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $brands = Brand::query()
            ->withCount('products')
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.brands.index', [
            'brands' => $brands,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.form', [
            'brand' => new Brand(['is_active' => true, 'sort_order' => 0]),
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $stored = $this->imageUploadService->store($request->file('logo'), 'brands', ['thumb']);
            $logoPath = $stored['path'];
        }

        $brand = Brand::query()->create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name'])),
            'logo_path' => $logoPath,
            'logo_alt' => ($data['logo_alt'] ?? null) ?: $data['name'],
            'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $brand->syncSeoMeta($data);

        $this->activityLogger->log(
            logName: 'brand',
            event: 'created',
            description: "Created brand {$brand->name}.",
            causer: $request->user('admin'),
            subject: $brand,
            request: $request,
        );

        return redirect()->route('admin.brands.index')->with('status', 'Brand created successfully.');
    }

    public function edit(Brand $brand): View
    {
        $brand->load('seoMeta');

        return view('admin.brands.form', [
            'brand' => $brand,
        ]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();
        $logoPath = $brand->logo_path;

        if ($request->hasFile('logo')) {
            if ($logoPath !== null) {
                $this->imageUploadService->delete($logoPath);
            }
            $stored = $this->imageUploadService->store($request->file('logo'), 'brands', ['thumb']);
            $logoPath = $stored['path'];
        }

        $brand->update([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name']), $brand->id),
            'logo_path' => $logoPath,
            'logo_alt' => ($data['logo_alt'] ?? null) ?: $data['name'],
            'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $brand->syncSeoMeta($data);

        $this->activityLogger->log(
            logName: 'brand',
            event: 'updated',
            description: "Updated brand {$brand->name}.",
            causer: $request->user('admin'),
            subject: $brand,
            request: $request,
        );

        return redirect()->route('admin.brands.index')->with('status', 'Brand updated successfully.');
    }

    public function destroy(Request $request, Brand $brand): RedirectResponse
    {
        $name = $brand->name;
        $brand->delete();

        $this->activityLogger->log(
            logName: 'brand',
            event: 'deleted',
            description: "Deleted brand {$name}.",
            causer: $request->user('admin'),
            subject: $brand,
            request: $request,
        );

        return redirect()->route('admin.brands.index')->with('status', 'Brand deleted successfully.');
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'brand';
        $slug = $base;
        $counter = 2;

        while (
            Brand::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
