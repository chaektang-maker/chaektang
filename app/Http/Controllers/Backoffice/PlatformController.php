<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PlatformController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        $platforms = Platform::withCount('affiliateProducts')
            ->withSum('affiliateProducts', 'click_count')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Platform $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'logo_url' => MediaStorageService::url($p->logo_url),
                'sort_order' => $p->sort_order,
                'is_active' => $p->is_active,
                'display_pages' => $p->resolvedDisplayPages(),
                'affiliate_products_count' => $p->affiliate_products_count,
                'total_clicks' => (int) ($p->affiliate_products_sum_click_count ?? 0),
            ]);

        return Inertia::render('Backoffice/Platforms/Index', [
            'platforms' => $platforms,
            'pageOptions' => Platform::DISPLAY_PAGE_OPTIONS,
        ]);
    }

    public function create(Request $request)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        return Inertia::render('Backoffice/Platforms/Create', [
            'pageOptions' => Platform::DISPLAY_PAGE_OPTIONS,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        $validKeys = implode(',', array_keys(Platform::DISPLAY_PAGE_OPTIONS));
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'logo_url' => 'nullable|string|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'display_pages' => 'nullable|array',
            'display_pages.*' => 'string|in:' . $validKeys,
        ]);

        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['display_pages'] = array_values(array_unique($validated['display_pages'] ?? []));
        if (!empty($validated['logo_url'])) {
            $validated['logo_url'] = MediaStorageService::url($validated['logo_url']);
        }

        Platform::create($validated);

        return redirect()->route('backoffice.platforms.index')
            ->with('success', 'สร้างแพลตฟอร์มเรียบร้อยแล้ว');
    }

    public function edit(Request $request, Platform $platform)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        return Inertia::render('Backoffice/Platforms/Edit', [
            'platform' => [
                'id' => $platform->id,
                'name' => $platform->name,
                'slug' => $platform->slug,
                'logo_url' => MediaStorageService::url($platform->logo_url),
                'sort_order' => $platform->sort_order,
                'is_active' => $platform->is_active,
                'display_pages' => $platform->resolvedDisplayPages(),
            ],
            'pageOptions' => Platform::DISPLAY_PAGE_OPTIONS,
        ]);
    }

    public function update(Request $request, Platform $platform)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        $validKeys = implode(',', array_keys(Platform::DISPLAY_PAGE_OPTIONS));
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'logo_url' => 'nullable|string|max:2048',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'display_pages' => 'nullable|array',
            'display_pages.*' => 'string|in:' . $validKeys,
        ]);

        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['display_pages'] = array_values(array_unique($validated['display_pages'] ?? []));
        if (!empty($validated['logo_url'])) {
            $validated['logo_url'] = MediaStorageService::url($validated['logo_url']);
        }

        $platform->update($validated);

        return redirect()->route('backoffice.platforms.index')
            ->with('success', 'อัปเดตแพลตฟอร์มเรียบร้อยแล้ว');
    }

    public function destroy(Request $request, Platform $platform)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Only admin can access this page.');
        }

        $platform->delete();

        return redirect()->route('backoffice.platforms.index')
            ->with('success', 'ลบแพลตฟอร์มเรียบร้อยแล้ว');
    }
}
