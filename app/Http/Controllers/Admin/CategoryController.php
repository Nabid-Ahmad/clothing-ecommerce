<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use App\Services\Catalog\CategoryTreeService;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryTreeService $treeService,
        private readonly ImageUploadService $imageUploadService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        if ($search === '' && $status === '') {
            $categories = $this->treeService->flatHierarchy();
            $categories->load('parent');
            $categories->loadCount('products');
            $isTreeMode = true;
        } else {
            $categories = Category::query()
                ->with('parent')
                ->withCount('products')
                ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
                ->when($status === 'featured', fn ($q) => $q->where('is_featured', true))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
            $isTreeMode = false;
        }

        return view('admin.categories.index', [
            'categories' => $categories,
            'isTreeMode' => $isTreeMode,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(['is_active' => true, 'sort_order' => 0]),
            'parentOptions' => $this->treeService->flatHierarchy(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = null;

        if ($request->hasFile('image')) {
            $stored = $this->imageUploadService->store($request->file('image'), 'categories', ['thumb']);
            $imagePath = $stored['path'];
        }

        $category = Category::query()->create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name'])),
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'image_alt' => ($data['image_alt'] ?? null) ?: $data['name'],
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $category->syncSeoMeta($data);
        $this->treeService->clearCache();

        $this->activityLogger->log(
            logName: 'category',
            event: 'created',
            description: "Created category {$category->name}.",
            causer: $request->user('admin'),
            subject: $category,
            request: $request,
        );

        return redirect()->route('admin.categories.index')->with('status', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        $category->load('seoMeta');

        return view('admin.categories.form', [
            'category' => $category,
            'parentOptions' => $this->treeService->flatHierarchy(excludeId: $category->id),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $parentId = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null;

        if ($this->treeService->wouldCreateCycle($category, $parentId)) {
            return back()->withInput()->withErrors(['parent_id' => 'Cannot assign a category as its own descendant.']);
        }

        $imagePath = $category->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath !== null) {
                $this->imageUploadService->delete($imagePath);
            }
            $stored = $this->imageUploadService->store($request->file('image'), 'categories', ['thumb']);
            $imagePath = $stored['path'];
        }

        $category->update([
            'parent_id' => $parentId,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name']), $category->id),
            'description' => $data['description'] ?? null,
            'image_path' => $imagePath,
            'image_alt' => ($data['image_alt'] ?? null) ?: $data['name'],
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        $category->syncSeoMeta($data);
        $this->treeService->clearCache();

        $this->activityLogger->log(
            logName: 'category',
            event: 'updated',
            description: "Updated category {$category->name}.",
            causer: $request->user('admin'),
            subject: $category,
            request: $request,
        );

        return redirect()->route('admin.categories.index')->with('status', 'Category updated successfully.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();
        $this->treeService->clearCache();

        $this->activityLogger->log(
            logName: 'category',
            event: 'deleted',
            description: "Deleted category {$name}.",
            causer: $request->user('admin'),
            subject: $category,
            request: $request,
        );

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted successfully.');
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            Category::withTrashed()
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
