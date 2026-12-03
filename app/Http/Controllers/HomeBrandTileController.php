<?php

namespace App\Http\Controllers;

use App\Models\HomeBrandTile;
use App\Models\Type;
use App\Services\BrandingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class HomeBrandTileController extends Controller
{
    public function edit(BrandingService $branding)
    {
        return view('admin.home-brands.edit', [
            'tiles' => Schema::hasTable('home_brand_tiles')
                ? HomeBrandTile::query()->orderBy('sort_order')->orderBy('id')->get()
                : collect(),
            'brands' => Type::query()->where('is_active', 1)->orderBy('name')->get(),
            'branding' => $branding,
            'ready' => Schema::hasTable('home_brand_tiles'),
        ]);
    }

    public function update(Request $request, BrandingService $branding)
    {
        if (! Schema::hasTable('home_brand_tiles')) {
            return back()->with('error', __('shop_brands.missing_table'));
        }

        if (! $request->boolean('tiles_present')) {
            return back()->with('error', __('shop_brands.invalid_form'));
        }

        $request->validate([
            'tiles' => 'nullable|array|max:24',
            'tiles.*.id' => 'nullable|integer',
            'tiles.*.type_id' => 'required|integer|exists:type,id',
            'tiles.*.sort_order' => 'nullable|integer|min:0|max:999',
            'tiles.*.is_active' => 'nullable|boolean',
            'tiles.*.image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $tiles = array_values($request->input('tiles', []));
        $existing = HomeBrandTile::query()->get()->keyBy('id');
        $errors = [];

        foreach ($tiles as $index => $tile) {
            $id = isset($tile['id']) && $tile['id'] !== '' ? (int) $tile['id'] : null;
            if ($id && ! $existing->has($id)) {
                $errors["tiles.$index.id"] = __('shop_brands.invalid_tile');
            }

            $hasImage = $request->hasFile("tiles.$index.image")
                || ($id && filled($existing->get($id)?->image_path));
            if (! $hasImage) {
                $errors["tiles.$index.image"] = __('shop_brands.image_required');
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($tiles, $existing, $request, $branding) {
            $keep = [];

            foreach ($tiles as $index => $tile) {
                $id = isset($tile['id']) && $tile['id'] !== '' ? (int) $tile['id'] : null;
                $model = $id ? $existing->get($id) : new HomeBrandTile();

                $model->sort_order = (int) ($tile['sort_order'] ?? ($index + 1));
                $model->type_id = (int) $tile['type_id'];
                $model->is_active = (bool) ($tile['is_active'] ?? false);

                if ($request->hasFile("tiles.$index.image")) {
                    $branding->deleteStoredFile($model->image_path);
                    $model->image_path = $branding->uploadFile($request->file("tiles.$index.image"), 'home_brand');
                }

                $model->save();
                $keep[] = $model->id;
            }

            $removed = HomeBrandTile::query()
                ->when($keep !== [], fn ($query) => $query->whereNotIn('id', $keep))
                ->get();

            foreach ($removed as $tile) {
                $branding->deleteStoredFile($tile->image_path);
                $tile->delete();
            }
        });

        return redirect()->route('admin.homeBrands.edit')->with('success', __('shop_brands.saved'));
    }
};
