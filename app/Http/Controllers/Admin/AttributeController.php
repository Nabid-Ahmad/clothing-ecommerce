<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttributeDisplayType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttributeRequest;
use App\Http\Requests\Admin\AttributeValueRequest;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function index(): View
    {
        $attributes = Attribute::query()
            ->with('values')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.attributes.index', [
            'attributes' => $attributes,
            'displayTypes' => AttributeDisplayType::cases(),
        ]);
    }

    public function store(AttributeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $attribute = Attribute::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name'])),
            'display_type' => $data['display_type'],
            'is_variation' => $request->boolean('is_variation', true),
            'is_filterable' => $request->boolean('is_filterable', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        $this->activityLogger->log(
            logName: 'attribute',
            event: 'created',
            description: "Created attribute group {$attribute->name}.",
            causer: $request->user('admin'),
            subject: $attribute,
            request: $request,
        );

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute created successfully.');
    }

    public function update(AttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $data = $request->validated();

        $attribute->update([
            'name' => $data['name'],
            'slug' => Str::slug((string) (($data['slug'] ?? '') !== '' ? $data['slug'] : $data['name'])),
            'display_type' => $data['display_type'],
            'is_variation' => $request->boolean('is_variation'),
            'is_filterable' => $request->boolean('is_filterable'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute updated successfully.');
    }

    public function destroy(Request $request, Attribute $attribute): RedirectResponse
    {
        $name = $attribute->name;
        $attribute->delete();

        $this->activityLogger->log(
            logName: 'attribute',
            event: 'deleted',
            description: "Deleted attribute group {$name}.",
            causer: $request->user('admin'),
            subject: $attribute,
            request: $request,
        );

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute deleted successfully.');
    }

    public function storeValue(AttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        $data = $request->validated();
        $slug = Str::slug((string) $data['value']);

        $attribute->values()->updateOrCreate(
            ['slug' => $slug],
            [
                'value' => $data['value'],
                'color_hex' => $data['color_hex'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ],
        );

        return redirect()->route('admin.attributes.index')->with('status', "Added value '{$data['value']}' to {$attribute->name}.");
    }

    public function destroyValue(Attribute $attribute, AttributeValue $value): RedirectResponse
    {
        abort_unless($value->attribute_id === $attribute->id, 404);
        $value->delete();

        return redirect()->route('admin.attributes.index')->with('status', 'Attribute value deleted.');
    }
}
