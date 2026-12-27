<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Models\NumberWantedRequest;
use App\Models\Platform;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ShopOwnerPortalController extends Controller
{
    /**
     * ดึงร้านค้า (Platform) ที่ผู้ใช้นี้เป็นเจ้าของ
     * (ถ้าเป็นแอดมินสามารถเลือกดูร้านไหนก็ได้ผ่าน ?platform_id=...)
     */
    private function resolveActivePlatform(Request $request): ?Platform
    {
        $user = $request->user('web');
        if (!$user) {
            abort(403);
        }

        if ($user->isAdmin()) {
            $requestedId = $request->integer('platform_id') ?: $user->platform_id;
            if ($requestedId) {
                $found = Platform::find($requestedId);
                if ($found) {
                    return $found;
                }
            }
            return Platform::orderBy('sort_order')->orderBy('name')->first();
        }

        if (!$user->platform_id) {
            abort(403, 'บัญชีของคุณยังไม่ได้ผูกกับร้านค้าสปอนเซอร์ กรุณาติดต่อแอดมิน');
        }

        return Platform::findOrFail($user->platform_id);
    }

    public function index(Request $request)
    {
        $user = $request->user('web');
        $platform = $this->resolveActivePlatform($request);

        $allPlatforms = $user->isAdmin()
            ? Platform::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'is_active'])
            : collect();

        if (!$platform) {
            return Inertia::render('Backoffice/ShopPortal/Index', [
                'platform' => null,
                'allPlatforms' => $allPlatforms,
                'products' => [],
                'displayPageLabels' => [],
                'totalClicks' => 0,
                'isAdmin' => $user->isAdmin(),
            ]);
        }

        $products = AffiliateProduct::where('platform_id', $platform->id)
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AffiliateProduct $p) => [
                'id' => $p->id,
                'item_type' => $p->item_type ?? 'general',
                'title' => $p->title,
                'item_code' => $p->item_code ?? '',
                'price' => $p->price,
                'description' => $p->description ?? '',
                'image_url' => MediaStorageService::url($p->image_url) ?? '',
                'affiliate_url' => $p->affiliate_url ?? '',
                'is_active' => (bool) $p->is_active,
                'click_count' => (int) ($p->click_count ?? 0),
                'sort_order' => (int) ($p->sort_order ?? 0),
                'updated_at' => $p->updated_at?->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i'),
            ]);

        $totalClicks = (int) $products->sum('click_count');

        $resolvedPages = $platform->resolvedDisplayPages();
        $pageUrlMap = [
            'home' => route('home'),
            'phone_analyzer' => route('phone-analyzer.index'),
            'license_plate_analyzer' => route('license-plate-analyzer.index'),
            'house_number_analyzer' => route('house-number-analyzer.index'),
            'dream_interpretation' => route('dream-interpretation.index'),
            'blog' => route('blog.index'),
        ];

        $displayPages = collect($resolvedPages)
            ->map(fn ($key) => [
                'key' => $key,
                'label' => Platform::DISPLAY_PAGE_OPTIONS[$key] ?? $key,
                'url' => $pageUrlMap[$key] ?? route('home'),
            ])
            ->values()
            ->all();

        // ดึงรายการ "ลูกค้าฝากตามหาเลข (Hot Leads)" ที่ตรงกับประเภทแพ็กเกจของร้านนี้
        $wantedLeads = [];
        if (Schema::hasTable('number_wanted_requests')) {
            $allowedLeadTypes = [];
            if ($user->isAdmin() || in_array('phone_analyzer', $resolvedPages, true)) {
                $allowedLeadTypes[] = 'phone';
            }
            if ($user->isAdmin() || in_array('license_plate_analyzer', $resolvedPages, true)) {
                $allowedLeadTypes[] = 'license_plate';
            }

            if (!empty($allowedLeadTypes)) {
                $wantedLeads = NumberWantedRequest::query()
                    ->where('status', 'open')
                    ->whereIn('item_type', $allowedLeadTypes)
                    ->orderByDesc('created_at')
                    ->limit(40)
                    ->get()
                    ->map(fn (NumberWantedRequest $req) => [
                        'id' => $req->id,
                        'item_type' => $req->item_type,
                        'item_type_label' => $req->item_type === 'phone' ? 'เบอร์โทรมงคล' : 'ป้ายทะเบียนมงคล',
                        'desired_number' => $req->desired_number,
                        'budget' => $req->budget,
                        'contact_info' => $req->contact_info,
                        'note' => $req->note,
                        'created_at_label' => $req->created_at?->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i น.'),
                    ])
                    ->values()
                    ->all();
            }
        }

        // ค่าเริ่มต้นประเภทสินค้าสำหรับ Bulk Import ตามหน้าแสดงผลของร้าน
        $defaultItemType = in_array('license_plate_analyzer', $resolvedPages, true) && !in_array('phone_analyzer', $resolvedPages, true)
            ? 'license_plate'
            : (in_array('phone_analyzer', $resolvedPages, true) ? 'phone' : 'general');

        return Inertia::render('Backoffice/ShopPortal/Index', [
            'platform' => [
                'id' => $platform->id,
                'name' => $platform->name,
                'logo_url' => MediaStorageService::url($platform->logo_url) ?? '',
                'is_active' => (bool) $platform->is_active,
                'shop_url' => route('shops.show', $platform->id),
            ],
            'allPlatforms' => $allPlatforms,
            'products' => $products,
            'displayPages' => $displayPages,
            'wantedLeads' => $wantedLeads,
            'defaultItemType' => $defaultItemType,
            'totalClicks' => $totalClicks,
            'isAdmin' => $user->isAdmin(),
        ]);
    }

    /**
     * แก้ไขชื่อร้าน / โลโก้ร้านค้า (สงวนสิทธิ์ is_active และ display_pages ไว้ให้แอดมินคุมตามแพ็กเกจ)
     */
    public function updateProfile(Request $request)
    {
        $platform = $this->resolveActivePlatform($request);
        if (!$platform) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'logo_file' => 'nullable|file|image|max:5120',
        ], [
            'name.required' => 'กรุณากรอกชื่อร้านค้า / แบรนด์ของคุณ',
            'logo_file.image' => 'กรุณาอัปโหลดไฟล์รูปภาพโลโก้ (JPG, PNG, WEBP)',
            'logo_file.max' => 'ขนาดโลโก้ต้องไม่เกิน 5 MB',
        ]);

        $logoUrl = $platform->logo_url;
        if ($request->hasFile('logo_file')) {
            $stored = MediaStorageService::store($request->file('logo_file'), 'platforms', 'platform');
            $logoUrl = MediaStorageService::url($stored);
        }

        $platform->update([
            'name' => trim($validated['name']),
            'logo_url' => $logoUrl,
        ]);

        return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
            ->with('success', 'อัปเดตข้อมูลร้านค้าเรียบร้อยแล้ว!');
    }

    /**
     * เพิ่มหรือแก้ไขสินค้า/รายการเบอร์/ป้ายทะเบียนของร้านตัวเอง
     */
    public function saveProduct(Request $request)
    {
        $platform = $this->resolveActivePlatform($request);
        if (!$platform) {
            abort(404);
        }

        $validated = $request->validate([
            'id' => 'nullable|integer',
            'item_type' => 'nullable|in:general,phone,license_plate',
            'title' => 'required|string|max:255',
            'price' => 'nullable|integer|min:0|max:100000000',
            'description' => 'nullable|string|max:1000',
            'affiliate_url' => 'required|url|max:2048',
            'image_url' => 'nullable|string|max:2048',
            'image_file' => 'nullable|file|image|max:5120',
            'is_active' => 'nullable|boolean',
        ], [
            'title.required' => 'กรุณากรอกชื่อสินค้า / เบอร์มงคล / ป้ายทะเบียน',
            'affiliate_url.required' => 'กรุณากรอกลิงก์ LINE OA, Facebook หรือเว็บไซต์ของร้าน',
            'affiliate_url.url' => 'รูปแบบลิงก์ไม่ถูกต้อง (ต้องขึ้นต้นด้วย https:// หรือ http://)',
            'image_file.image' => 'กรุณาเลือกไฟล์รูปภาพที่ถูกต้อง (JPG, PNG, WEBP)',
            'image_file.max' => 'ขนาดรูปภาพต้องไม่เกิน 5 MB',
        ]);

        $imageUrl = trim((string) ($validated['image_url'] ?? ''));
        if ($request->hasFile('image_file')) {
            $storedPath = MediaStorageService::store($request->file('image_file'), 'affiliate-products', 'product');
            $imageUrl = MediaStorageService::url($storedPath);
        }

        $itemType = $validated['item_type'] ?? 'general';
        $titleClean = trim($validated['title']);
        $itemCode = $this->extractItemCode($titleClean, $itemType);

        if (!empty($validated['id'])) {
            $product = AffiliateProduct::where('platform_id', $platform->id)
                ->where('id', $validated['id'])
                ->firstOrFail();

            $product->update([
                'item_type' => $itemType,
                'title' => $titleClean,
                'item_code' => $itemCode,
                'price' => $validated['price'] ?? null,
                'description' => trim((string) ($validated['description'] ?? '')) ?: null,
                'affiliate_url' => trim($validated['affiliate_url']),
                'image_url' => $imageUrl !== '' ? $imageUrl : $product->image_url,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
                ->with('success', "อัปเดตรายการ '{$product->title}' เรียบร้อยแล้ว!");
        }

        AffiliateProduct::create([
            'platform_id' => $platform->id,
            'item_type' => $itemType,
            'title' => $titleClean,
            'item_code' => $itemCode,
            'price' => $validated['price'] ?? null,
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'affiliate_url' => trim($validated['affiliate_url']),
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'sort_order' => 0,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
            ->with('success', "เพิ่มรายการ '{$titleClean}' ขึ้นหน้าเว็บเรียบร้อยแล้ว!");
    }

    /**
     * นำเข้าเบอร์มงคล / ป้ายทะเบียนทีละหลายรายการด้วยการวางข้อความ (Bulk Paste)
     * รูปแบบต่อ 1 บรรทัด: เลขหรือชื่อ | ราคา (ไม่บังคับ) | คำอธิบาย (ไม่บังคับ)
     */
    public function bulkImport(Request $request)
    {
        $platform = $this->resolveActivePlatform($request);
        if (!$platform) {
            abort(404);
        }

        $validated = $request->validate([
            'item_type' => 'required|in:phone,license_plate,general',
            'affiliate_url' => 'required|url|max:2048',
            'bulk_lines' => 'required|string|max:20000',
        ], [
            'affiliate_url.required' => 'กรุณากรอกลิงก์ LINE OA / เพจของร้าน',
            'affiliate_url.url' => 'ลิงก์ต้องขึ้นต้นด้วย https:// หรือ http://',
            'bulk_lines.required' => 'กรุณาวางรายการเบอร์หรือป้ายทะเบียนอย่างน้อย 1 บรรทัด',
        ]);

        $lines = preg_split('/\r\n|\r|\n/', $validated['bulk_lines']) ?: [];
        $imported = 0;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }
            if ($imported >= 100) {
                break;
            }

            // แยกด้วย | หรือ , หรือ Tab
            $parts = preg_split('/\s*[|\t]\s*/', $line) ?: [$line];
            $title = trim((string) ($parts[0] ?? ''));
            if ($title === '') {
                continue;
            }

            $price = null;
            $desc = null;
            if (isset($parts[1]) && trim($parts[1]) !== '') {
                $priceDigits = preg_replace('/\D/', '', $parts[1]);
                if ($priceDigits !== '' && strlen($priceDigits) <= 9) {
                    $price = (int) $priceDigits;
                } else {
                    $desc = trim($parts[1]);
                }
            }
            if (isset($parts[2]) && trim($parts[2]) !== '') {
                $desc = $desc ? ($desc . ' • ' . trim($parts[2])) : trim($parts[2]);
            }

            AffiliateProduct::create([
                'platform_id' => $platform->id,
                'item_type' => $validated['item_type'],
                'title' => mb_substr($title, 0, 255),
                'item_code' => $this->extractItemCode($title, $validated['item_type']),
                'price' => $price,
                'description' => $desc ? mb_substr($desc, 0, 1000) : null,
                'affiliate_url' => trim($validated['affiliate_url']),
                'image_url' => null,
                'sort_order' => 0,
                'is_active' => true,
            ]);
            $imported++;
        }

        if ($imported === 0) {
            return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
                ->with('error', 'ไม่พบรายการที่นำเข้าได้ กรุณาตรวจสอบรูปแบบข้อความ');
        }

        return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
            ->with('success', "นำเข้าสต็อกสำเร็จ {$imported} รายการ พร้อมค้นหาบนหน้าเว็บได้ทันที!");
    }

    private function extractItemCode(string $title, string $itemType): ?string
    {
        if ($itemType === 'phone') {
            $digits = preg_replace('/\D/', '', $title) ?? '';
            return $digits !== '' ? substr($digits, 0, 20) : mb_substr($title, 0, 60);
        }
        if ($itemType === 'license_plate') {
            return mb_substr(preg_replace('/\s+/u', ' ', trim($title)) ?? $title, 0, 60);
        }
        return null;
    }

    /**
     * สลับสถานะ เปิดแสดง / ซ่อน (ขายแล้ว) ในคลิกเดียว
     */
    public function toggleProduct(Request $request, int $productId)
    {
        $platform = $this->resolveActivePlatform($request);
        if (!$platform) {
            abort(404);
        }

        $product = AffiliateProduct::where('platform_id', $platform->id)
            ->where('id', $productId)
            ->firstOrFail();

        $newState = !$product->is_active;
        $product->update(['is_active' => $newState]);

        $statusText = $newState ? 'เปิดแสดงสินค้าบนหน้าเว็บแล้ว' : 'ซ่อนรายการ (ทำเครื่องหมายขายแล้ว) เรียบร้อย';

        return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
            ->with('success', "{$product->title}: {$statusText}");
    }

    /**
     * ลบสินค้าของร้านตัวเอง
     */
    public function deleteProduct(Request $request, int $productId)
    {
        $platform = $this->resolveActivePlatform($request);
        if (!$platform) {
            abort(404);
        }

        $product = AffiliateProduct::where('platform_id', $platform->id)
            ->where('id', $productId)
            ->firstOrFail();

        $title = $product->title;
        $product->delete();

        return redirect()->route('backportal.shop.index', ['platform_id' => $platform->id])
            ->with('success', "ลบรายการ '{$title}' ออกจากร้านแล้ว");
    }
}
