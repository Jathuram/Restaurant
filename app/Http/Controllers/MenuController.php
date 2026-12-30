<?php

namespace App\Http\Controllers;

use App\Models\BranchMenuItem;
use App\Models\ComboItem;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuModifier;
use App\Models\MenuVariation;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $activeBranchId = BranchContextService::activeBranchId($user);
        $branches = BranchContextService::accessibleBranches($user);
        $categories = MenuCategory::withCount('items')->orderBy('sort_order')->orderBy('name')->get();
        $modifiers = MenuModifier::orderBy('group_name')->orderBy('name')->get();

        $items = MenuItem::with(['category', 'variations', 'modifiers', 'branchSettings', 'primaryRecipe', 'comboComponents.component'])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('search'), fn ($q) => $q->where(function ($s) use ($request) {
                $s->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', 'like', "%{$request->search}%");
            }))
            ->when($request->filled('station'), fn ($q) => $q->where('kitchen_station', $request->station))
            ->orderBy('category_id')
            ->orderBy('sort_order')
            ->paginate(24)
            ->withQueryString();

        $allItems = MenuItem::where('is_active', true)->orderBy('name')->get(['id', 'name', 'base_price', 'sku']);
        $stations = ['Main Kitchen', 'Wok Station', 'Kottu Grill', 'Grill Station', 'Pizza Oven', 'Bar Station', 'Dessert Bar'];

        return view('menu.index', compact('categories', 'items', 'allItems', 'modifiers', 'stations', 'activeBranchId', 'branches'));
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:menu_categories,id'],
            'description' => ['nullable', 'string'],
            'kitchen_station' => ['required', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $slug = Str::slug($data['name']);
        if (MenuCategory::where('slug', $slug)->exists()) {
            $slug .= '-' . rand(10, 99);
        }

        $cat = MenuCategory::create([
            ...$data,
            'slug' => $slug,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        AuditLogService::log('created', 'menu', "Created menu category {$cat->name}", $cat);
        return back()->with('success', "Category {$cat->name} created.");
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:menu_categories,id'],
            'sku' => ['nullable', 'string', 'max:40', 'unique:menu_items,sku'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'offer_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kitchen_station' => ['required', 'string', 'max:50'],
            'prep_time_minutes' => ['nullable', 'integer', 'min:1'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['exists:menu_modifiers,id'],
        ]);

        $slug = Str::slug($data['name']);
        if (MenuItem::where('slug', $slug)->exists()) {
            $slug .= '-' . rand(100, 999);
        }

        $category = MenuCategory::findOrFail($data['category_id']);
        $imagePath = $category->image ?: '/images/menu/rice.svg';
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('menu', 'public');
            $imagePath = '/storage/' . $path;
        }

        $item = MenuItem::create([
            'category_id' => $data['category_id'],
            'sku' => !empty($data['sku']) ? $data['sku'] : ('MNU-' . strtoupper(Str::random(5))),
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'image' => $imagePath,
            'base_price' => $data['base_price'],
            'cost_price' => $data['cost_price'] ?? 0,
            'offer_price' => $data['offer_price'] ?? null,
            'tax_rate' => $data['tax_rate'] ?? null,
            'kitchen_station' => $data['kitchen_station'],
            'prep_time_minutes' => $data['prep_time_minutes'] ?? 15,
            'is_veg' => $request->boolean('is_veg'),
            'is_spicy' => $request->boolean('is_spicy'),
            'is_combo' => $request->boolean('is_combo'),
            'is_featured' => $request->boolean('is_featured'),
            'is_available' => true,
            'is_online_visible' => $request->boolean('is_online_visible', true),
            'is_active' => true,
        ]);

        if (!empty($data['modifier_ids'])) {
            $item->modifiers()->sync($data['modifier_ids']);
        }

        AuditLogService::log('created', 'menu', "Created menu item {$item->name}", $item);
        return back()->with('success', "Menu item '{$item->name}' created.");
    }

    public function updateItem(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:menu_categories,id'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('menu_items', 'sku')->ignore($menuItem->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'offer_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kitchen_station' => ['required', 'string', 'max:50'],
            'prep_time_minutes' => ['nullable', 'integer', 'min:1'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['exists:menu_modifiers,id'],
            'branch_custom_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $updates = [
            'category_id' => $data['category_id'],
            'sku' => !empty($data['sku']) ? $data['sku'] : $menuItem->sku,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'base_price' => $data['base_price'],
            'cost_price' => $data['cost_price'] ?? $menuItem->cost_price,
            'offer_price' => $request->filled('offer_price') ? $data['offer_price'] : null,
            'tax_rate' => $request->filled('tax_rate') ? $data['tax_rate'] : null,
            'kitchen_station' => $data['kitchen_station'],
            'prep_time_minutes' => $data['prep_time_minutes'] ?? 15,
            'is_veg' => $request->boolean('is_veg'),
            'is_spicy' => $request->boolean('is_spicy'),
            'is_combo' => $request->boolean('is_combo'),
            'is_featured' => $request->boolean('is_featured'),
            'is_available' => $request->boolean('is_available'),
            'is_online_visible' => $request->boolean('is_online_visible'),
        ];

        if ($request->hasFile('image')) {
            $updates['image'] = '/storage/' . $request->file('image')->store('menu', 'public');
        }

        $menuItem->update($updates);

        if ($request->has('modifier_ids_present')) {
            $menuItem->modifiers()->sync($data['modifier_ids'] ?? []);
        }

        if ($request->has('branch_pricing_present')) {
            $branchId = BranchContextService::activeBranchId($request->user());
            if ($branchId) {
                BranchMenuItem::updateOrCreate(
                    ['branch_id' => $branchId, 'menu_item_id' => $menuItem->id],
                    [
                        'custom_price' => $request->filled('branch_custom_price') ? $request->branch_custom_price : null,
                        'is_available' => $request->boolean('branch_available'),
                    ]
                );
            }
        }

        AuditLogService::log('updated', 'menu', "Updated menu item {$menuItem->name}", $menuItem);
        return back()->with('success', "Menu item '{$menuItem->name}' updated.");
    }

    public function saveBranchPricing(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'branches' => ['required', 'array'],
            'branches.*.custom_price' => ['nullable', 'numeric', 'min:0'],
            'branches.*.is_available' => ['nullable', 'boolean'],
        ]);

        foreach ($data['branches'] as $branchId => $row) {
            $branchId = (int) $branchId;
            BranchContextService::assertCanAccess($branchId, $request->user());
            $customPrice = isset($row['custom_price']) && $row['custom_price'] !== '' ? (float) $row['custom_price'] : null;
            $isAvailable = !empty($row['is_available']);

            BranchMenuItem::updateOrCreate(
                ['branch_id' => $branchId, 'menu_item_id' => $menuItem->id],
                ['custom_price' => $customPrice, 'is_available' => $isAvailable]
            );
        }

        AuditLogService::log('branch_pricing_updated', 'menu', "Updated branch pricing/availability for {$menuItem->name}", $menuItem);
        return back()->with('success', "Branch pricing & availability updated for '{$menuItem->name}'.");
    }

    public function storeComboComponent(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'component_menu_item_id' => ['required', 'exists:menu_items,id', Rule::notIn([$menuItem->id])],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $existing = ComboItem::where('combo_menu_item_id', $menuItem->id)
            ->where('component_menu_item_id', $data['component_menu_item_id'])
            ->first();

        if ($existing) {
            $existing->update(['quantity' => $data['quantity']]);
        } else {
            ComboItem::create([
                'combo_menu_item_id' => $menuItem->id,
                'component_menu_item_id' => $data['component_menu_item_id'],
                'quantity' => $data['quantity'],
            ]);
        }

        if (!$menuItem->is_combo) {
            $menuItem->update(['is_combo' => true]);
        }

        AuditLogService::log('combo_updated', 'menu', "Added/updated combo component on {$menuItem->name}", $menuItem);
        return back()->with('success', "Combo component saved on '{$menuItem->name}'.");
    }

    public function updateComboComponent(Request $request, MenuItem $menuItem, ComboItem $comboItem)
    {
        abort_unless($comboItem->combo_menu_item_id === $menuItem->id, 404);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        $comboItem->update(['quantity' => $data['quantity']]);
        AuditLogService::log('combo_updated', 'menu', "Updated combo component qty on {$menuItem->name}", $menuItem);
        return back()->with('success', 'Combo component quantity updated.');
    }

    public function destroyComboComponent(MenuItem $menuItem, ComboItem $comboItem)
    {
        abort_unless($comboItem->combo_menu_item_id === $menuItem->id, 404);
        $comboItem->delete();
        if ($menuItem->comboComponents()->count() === 0) {
            $menuItem->update(['is_combo' => false]);
        }
        AuditLogService::log('combo_updated', 'menu', "Removed combo component from {$menuItem->name}", $menuItem);
        return back()->with('success', 'Combo component removed.');
    }

    public function destroyItem(MenuItem $menuItem)
    {
        $menuItem->delete();
        AuditLogService::log('deleted', 'menu', "Deleted menu item {$menuItem->name}", $menuItem);
        return back()->with('success', "Menu item removed.");
    }

    public function storeModifier(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'group_name' => ['required', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);
        MenuModifier::create([...$data, 'is_active' => true]);
        return back()->with('success', 'Modifier added.');
    }

    public function storeVariation(Request $request, MenuItem $menuItem)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'selling_price' => ['required', 'numeric', 'min:0'],
        ]);
        MenuVariation::create([
            'menu_item_id' => $menuItem->id,
            'name' => $data['name'],
            'price_adjustment' => (float) $data['selling_price'] - (float) $menuItem->base_price,
            'selling_price' => $data['selling_price'],
            'is_active' => true,
        ]);
        return back()->with('success', 'Variation added.');
    }
}
