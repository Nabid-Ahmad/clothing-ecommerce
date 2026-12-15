<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\View\Composers\StorefrontLayoutComposer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryTreeService
{
    public const CACHE_KEY = 'catalog:category_tree';

    /**
     * Return categories ordered hierarchically with a `depth` attribute for UI rendering and dropdowns.
     *
     * @return EloquentCollection<int, Category>
     */
    public function flatHierarchy(?int $excludeId = null): EloquentCollection
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $grouped = $categories->groupBy(fn (Category $c): int => (int) ($c->parent_id ?? 0));
        $result = new EloquentCollection;

        $walk = function (int $parentId, int $depth) use (&$walk, $grouped, &$result, $excludeId): void {
            /** @var Collection<int, Category> $children */
            $children = $grouped->get($parentId, collect());

            foreach ($children as $category) {
                if ($excludeId !== null && $category->id === $excludeId) {
                    continue;
                }

                $category->setAttribute('depth', $depth);
                $result->push($category);

                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $result;
    }

    public function wouldCreateCycle(Category $category, ?int $proposedParentId): bool
    {
        if ($proposedParentId === null) {
            return false;
        }

        if ($proposedParentId === $category->id) {
            return true;
        }

        $currentId = $proposedParentId;
        $visited = [$category->id];

        while ($currentId !== null) {
            if (in_array($currentId, $visited, true)) {
                return true;
            }
            $visited[] = $currentId;
            $currentId = Category::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(StorefrontLayoutComposer::NAV_CACHE_KEY);
        Cache::forget(StorefrontLayoutComposer::NAV_CACHE_KEY);
    }
}
