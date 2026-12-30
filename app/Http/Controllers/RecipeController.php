<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\MeasurementUnit;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class RecipeController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index()
    {
        $recipes = Recipe::with(['menuItem.category', 'variation', 'ingredients.ingredient.baseUnit', 'ingredients.unit'])
            ->latest()
            ->paginate(20);
        $menuItems = MenuItem::with('variations')->where('is_active', true)->orderBy('name')->get();
        $ingredients = Ingredient::with('baseUnit')->where('is_active', true)->orderBy('name')->get();
        $units = MeasurementUnit::orderBy('unit_type')->orderBy('name')->get();

        return view('recipes.index', compact('recipes', 'menuItems', 'ingredients', 'units'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'menu_item_id' => ['required', 'exists:menu_items,id'],
            'menu_variation_id' => ['nullable', 'exists:menu_variations,id'],
            'name' => ['required', 'string', 'max:150'],
            'yield_quantity' => ['required', 'numeric', 'min:0.01'],
            'instructions' => ['nullable', 'string'],
        ]);

        $recipe = Recipe::create([...$data, 'is_active' => true]);
        return back()->with('success', "Recipe '{$recipe->name}' created. Now add ingredients below.");
    }

    public function addIngredient(Request $request, Recipe $recipe)
    {
        $data = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'unit_id' => ['required', 'exists:measurement_units,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'wastage_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $ing = Ingredient::findOrFail($data['ingredient_id']);
            // Validate unit conversion exists
            $this->inventoryService->convertUnit((float) $data['quantity'], (int) $data['unit_id'], $ing->base_unit_id);

            RecipeIngredient::create([
                'recipe_id' => $recipe->id,
                'ingredient_id' => $ing->id,
                'unit_id' => $data['unit_id'],
                'quantity' => $data['quantity'],
                'wastage_percent' => $data['wastage_percent'] ?? 0,
            ]);

            $this->inventoryService->recalculateRecipeCost($recipe);
            return back()->with('success', 'Ingredient added and recipe cost recalculated.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function removeIngredient(Recipe $recipe, RecipeIngredient $ingredient)
    {
        $ingredient->delete();
        $this->inventoryService->recalculateRecipeCost($recipe);
        return back()->with('success', 'Ingredient removed and recipe cost updated.');
    }

    public function recalculateAll()
    {
        Recipe::all()->each(fn ($r) => $this->inventoryService->recalculateRecipeCost($r));
        return back()->with('success', 'All recipe food costs recalculated from latest ingredient costs.');
    }
}
