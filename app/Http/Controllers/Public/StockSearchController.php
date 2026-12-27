<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Models\NumberWantedRequest;
use App\Models\Platform;
use App\Services\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class StockSearchController extends Controller
{
    /**
     * ค้นหาเบอร์มงคล หรือ ป้ายทะเบียนมงคล จากสต็อกของร้านสปอนเซอร์ทุกร้านที่เปิดขายอยู่
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'in:phone,license_plate'],
            'query' => ['required', 'string', 'max:40'],
        ], [
            'query.required' => 'กรุณากรอกเลขที่ต้องการค้นหา เช่น 5888 หรือ 089456',
        ]);

        $itemType = $validated['item_type'];
        $rawQuery = trim($validated['query']);
        $cleanDigits = preg_replace('/\D/', '', $rawQuery) ?? '';
        $compactQuery = preg_replace('/[\s\-]+/u', '', mb_strtolower($rawQuery)) ?? '';

        if ($compactQuery === '') {
            return response()->json([
                'message' => 'กรุณากรอกตัวเลขหรือหมวดอักษรที่ต้องการค้นหา',
            ], 422);
        }

        $pageKey = $itemType === 'phone' ? 'phone_analyzer' : 'license_plate_analyzer';
        $hasItemTypeCol = Schema::hasColumn('affiliate_products', 'item_type');

        // ดึงรายการที่เปิดขายอยู่ของร้านที่เปิดใช้งานและได้รับสิทธิ์แสดงในหน้านั้น (หรือระบุ item_type ตรงกัน)
        $candidates = AffiliateProduct::query()
            ->with(['platform:id,name,logo_url,is_active,display_pages'])
            ->where('is_active', true)
            ->whereHas('platform', function ($q) use ($pageKey) {
                $q->where('is_active', true)->forPage($pageKey);
            })
            ->when($hasItemTypeCol, function ($q) use ($itemType) {
                $q->where(function ($sub) use ($itemType) {
                    $sub->where('item_type', $itemType)
                        ->orWhere('item_type', 'general');
                });
            })
            ->orderByDesc('id')
            ->limit(400)
            ->get();

        $exactMatches = [];
        $nearbyMatches = [];

        // สำหรับค้นหาเลขใกล้เคียง (เช่น หา 5888 ไม่เจอ -> หา 888 หรือ 58)
        $subPatterns = [];
        if (strlen($cleanDigits) >= 3) {
            $subPatterns[] = substr($cleanDigits, -3);
            $subPatterns[] = substr($cleanDigits, 0, 3);
        }
        if (strlen($cleanDigits) >= 2) {
            $subPatterns[] = substr($cleanDigits, -2);
        }
        $subPatterns = array_values(array_unique(array_filter($subPatterns, fn ($s) => $s !== $cleanDigits && strlen($s) >= 2)));

        foreach ($candidates as $prod) {
            $hayTitle = preg_replace('/[\s\-]+/u', '', mb_strtolower((string) $prod->title)) ?? '';
            $hayCode = preg_replace('/[\s\-]+/u', '', mb_strtolower((string) ($prod->item_code ?? ''))) ?? '';
            $hayDigits = preg_replace('/\D/', '', ($prod->item_code ?: '') . ' ' . $prod->title) ?? '';

            $isExact = str_contains($hayTitle, $compactQuery)
                || ($hayCode !== '' && str_contains($hayCode, $compactQuery))
                || ($cleanDigits !== '' && str_contains($hayDigits, $cleanDigits));

            if ($isExact) {
                $exactMatches[] = $this->formatItem($prod, $itemType);
                continue;
            }

            if (!empty($subPatterns) && count($nearbyMatches) < 6) {
                foreach ($subPatterns as $pat) {
                    if (str_contains($hayDigits, $pat)) {
                        $nearbyMatches[] = $this->formatItem($prod, $itemType);
                        break;
                    }
                }
            }
        }

        return response()->json([
            'query' => $rawQuery,
            'item_type' => $itemType,
            'total_active_stock' => $candidates->count(),
            'exact_matches' => array_slice($exactMatches, 0, 12),
            'nearby_matches' => count($exactMatches) >= 4 ? [] : array_slice($nearbyMatches, 0, 6),
        ]);
    }

    /**
     * บันทึกคำขอ "ฝากตามหาเลข" (Hot Lead) เพื่อส่งเข้าพอร์ทัลร้านค้าสปอนเซอร์
     */
    public function storeWanted(Request $request): JsonResponse
    {
        if (!Schema::hasTable('number_wanted_requests')) {
            return response()->json([
                'message' => 'ระบบกำลังอัปเดตฐานข้อมูล กรุณาลองใหม่ภายหลัง',
            ], 503);
        }

        $validated = $request->validate([
            'item_type' => ['required', 'in:phone,license_plate'],
            'desired_number' => ['required', 'string', 'max:50'],
            'budget' => ['nullable', 'string', 'max:80'],
            'contact_info' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'desired_number.required' => 'กรุณาระบุเลขที่ต้องการตามหา',
            'contact_info.required' => 'กรุณากรอก LINE ID หรือเบอร์โทรศัพท์เพื่อให้ร้านติดต่อกลับ',
        ]);

        NumberWantedRequest::create([
            'item_type' => $validated['item_type'],
            'desired_number' => trim($validated['desired_number']),
            'budget' => trim((string) ($validated['budget'] ?? '')) ?: null,
            'contact_info' => trim($validated['contact_info']),
            'note' => trim((string) ($validated['note'] ?? '')) ?: null,
            'status' => 'open',
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ส่งคำขอตามหาเลขให้ร้านค้าพันธมิตรเรียบร้อยแล้ว! หากร้านมีเลขตรงหรือใกล้เคียงจะติดต่อกลับตามช่องทางที่คุณระบุครับ',
        ]);
    }

    private function formatItem(AffiliateProduct $prod, string $fallbackType): array
    {
        $resolvedType = in_array($prod->item_type, ['phone', 'license_plate'], true)
            ? $prod->item_type
            : $fallbackType;

        return [
            'id' => $prod->id,
            'item_type' => $resolvedType,
            'title' => $prod->title,
            'item_code' => $prod->item_code ?: $prod->title,
            'price' => $prod->price,
            'description' => $prod->description ?? '',
            'image_url' => MediaStorageService::url($prod->image_url) ?? '',
            'platform_name' => $prod->platform?->name ?? 'ร้านค้าพันธมิตร',
            'shop_url' => $prod->platform ? route('shops.show', $prod->platform->id) : null,
            'go_url' => route('affiliate.go', $prod->id),
        ];
    }
}
