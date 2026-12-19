<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Models\Platform;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function show(Request $request, Platform $platform)
    {
        $isAdmin = $request->user('web') && $request->user('web')->isAdmin();
        if (!$platform->is_active && !$isAdmin) {
            abort(404);
        }

        $search = trim($request->string('q')->toString());

        $query = AffiliateProduct::query()
            ->where('platform_id', $platform->id)
            ->where('is_active', true);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString()
            ->through(fn (AffiliateProduct $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'description' => $p->description,
                'image_url' => MediaStorageService::url($p->image_url),
                'affiliate_url' => route('affiliate.go', $p->id),
            ]);

        $otherPlatforms = Platform::query()
            ->where('is_active', true)
            ->where('id', '!=', $platform->id)
            ->whereHas('affiliateProducts', fn ($q) => $q->where('is_active', true))
            ->withCount(['affiliateProducts' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->limit(8)
            ->get()
            ->map(fn (Platform $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'logo_url' => MediaStorageService::url($p->logo_url),
                'products_count' => $p->affiliate_products_count,
            ])
            ->values()
            ->all();

        return Inertia::render('Public/ShopShow', [
            'platform' => [
                'id' => $platform->id,
                'name' => $platform->name,
                'slug' => $platform->slug,
                'logo_url' => MediaStorageService::url($platform->logo_url),
            ],
            'products' => $products,
            'filters' => [
                'q' => $search,
            ],
            'otherPlatforms' => $otherPlatforms,
        ]);
    }

    /**
     * นับยอดคลิกการ์ดสินค้า/สปอนเซอร์ แล้วส่งต่อไปยังลิงก์ปลายทาง (Shopee/Lazada/LINE OA/เว็บร้าน)
     */
    public function redirectProduct(Request $request, AffiliateProduct $product)
    {
        $targetUrl = trim((string) $product->affiliate_url);
        if (!preg_match('/^https?:\/\//i', $targetUrl)) {
            abort(404);
        }

        // กรอง Bot/Crawler ออกเพื่อให้ยอดคลิกสะท้อนผู้ใช้งานจริง
        $ua = strtolower((string) $request->userAgent());
        $isBot = $ua !== '' && preg_match('/bot|crawl|spider|slurp|facebookexternalhit|line-poker/i', $ua);

        if (!$isBot && \Illuminate\Support\Facades\Schema::hasColumn('affiliate_products', 'click_count')) {
            $product->increment('click_count');
        }

        return redirect()->away($targetUrl);
    }
}
