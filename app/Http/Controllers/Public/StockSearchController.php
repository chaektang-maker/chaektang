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
    private const PHONE_FOCUS_MAP = [
        'finance' => [
            'label' => 'การเงิน / ค้าขาย',
            'pairs' => ['24', '42', '46', '64', '56', '65', '66', '26', '62', '78', '87', '28', '82'],
            'keywords' => ['การเงิน', 'ค้าขาย', 'เรียกทรัพย์', 'เศรษฐี', 'รับทรัพย์', 'รวย'],
        ],
        'love' => [
            'label' => 'ความรัก / เสน่ห์เมตตา',
            'pairs' => ['23', '32', '24', '42', '36', '63', '69', '96', '22', '26', '62'],
            'keywords' => ['ความรัก', 'เสน่ห์', 'เมตตา', 'คู่ครอง', 'มหาเสน่ห์'],
        ],
        'career' => [
            'label' => 'การงาน / ผู้บริหาร / บารมี',
            'pairs' => ['14', '41', '15', '51', '35', '53', '45', '54', '19', '91', '59', '95'],
            'keywords' => ['การงาน', 'ผู้บริหาร', 'บารมี', 'เลื่อนตำแหน่ง', 'เจรจา', 'ผู้ใหญ่'],
        ],
        'luck' => [
            'label' => 'โชคลาภ / มังกร-หงส์',
            'pairs' => ['789', '289', '78', '87', '89', '98', '59', '95', '99', '168'],
            'keywords' => ['โชคลาภ', 'มังกร', 'หงส์', 'เสี่ยงโชค', 'ลาภลอย'],
        ],
        'health' => [
            'label' => 'สุขภาพ / มั่นคง / สติปัญญา',
            'pairs' => ['15', '51', '55', '59', '95', '45', '54'],
            'keywords' => ['สุขภาพ', 'มั่นคง', 'สติปัญญา', 'แคล้วคลาด', 'ปลอดภัย'],
        ],
    ];

    /**
     * ค้นหาเบอร์มงคล หรือ ป้ายทะเบียนมงคล จากสต็อกของร้านสปอนเซอร์ทุกร้านที่เปิดขายอยู่
     * รองรับทั้งการพิมพ์ค้นหาเลขตรง และการเลือก "ด้านที่อยากเสริม" (การเงิน/ความรัก/การงาน/โชคลาภ/สุขภาพ)
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'in:phone,license_plate'],
            'query' => ['nullable', 'string', 'max:40'],
            'focus_area' => ['nullable', 'in:finance,love,career,luck,health'],
        ]);

        $itemType = $validated['item_type'];
        $rawQuery = trim((string) ($validated['query'] ?? ''));
        $focusArea = $validated['focus_area'] ?? null;
        $cleanDigits = preg_replace('/\D/', '', $rawQuery) ?? '';
        $compactQuery = preg_replace('/[\s\-]+/u', '', mb_strtolower($rawQuery)) ?? '';

        if ($compactQuery === '' && !$focusArea) {
            return response()->json([
                'message' => 'กรุณากรอกเลขที่ต้องการค้นหา หรือเลือกด้านที่อยากเสริมดวง',
            ], 422);
        }

        $pageKey = $itemType === 'phone' ? 'phone_analyzer' : 'license_plate_analyzer';
        $hasItemTypeCol = Schema::hasColumn('affiliate_products', 'item_type');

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

        // กรณีค้นหาตาม "ด้านที่อยากเสริม" (เฉพาะเบอร์มงคล)
        if ($focusArea && isset(self::PHONE_FOCUS_MAP[$focusArea])) {
            $meta = self::PHONE_FOCUS_MAP[$focusArea];
            $scored = [];

            foreach ($candidates as $prod) {
                $digits = preg_replace('/\D/', '', ($prod->item_code ?: '') . ' ' . $prod->title) ?? '';
                // วิเคราะห์ 7 หลักท้ายของเบอร์ 10 หลัก (หรือทั้งหมดถ้าสั้นกว่า)
                $coreDigits = strlen($digits) >= 10 ? substr($digits, -7) : $digits;
                $textHay = mb_strtolower($prod->title . ' ' . ($prod->description ?? ''));

                // ถ้าระบุ query ร่วมด้วย ให้กรองด้วย query ก่อน
                if ($compactQuery !== '') {
                    $hayTitle = preg_replace('/[\s\-]+/u', '', mb_strtolower((string) $prod->title)) ?? '';
                    if (!str_contains($hayTitle, $compactQuery) && ($cleanDigits === '' || !str_contains($digits, $cleanDigits))) {
                        continue;
                    }
                }

                $matchedPairs = [];
                foreach ($meta['pairs'] as $pair) {
                    if ($coreDigits !== '' && str_contains($coreDigits, $pair)) {
                        $matchedPairs[] = $pair;
                    }
                }

                $keywordBonus = 0;
                foreach ($meta['keywords'] as $kw) {
                    if (str_contains($textHay, $kw)) {
                        $keywordBonus += 2;
                    }
                }

                $score = count($matchedPairs) * 3 + $keywordBonus;
                if ($score > 0) {
                    $item = $this->formatItem($prod, $itemType);
                    $item['matched_pairs'] = array_slice(array_values(array_unique($matchedPairs)), 0, 4);
                    $item['_score'] = $score;
                    $scored[] = $item;
                }
            }

            usort($scored, fn ($a, $b) => $b['_score'] <=> $a['_score']);
            $top = array_map(function ($it) {
                unset($it['_score']);
                return $it;
            }, array_slice($scored, 0, 12));

            return response()->json([
                'query' => $rawQuery !== '' ? ($meta['label'] . ' (' . $rawQuery . ')') : $meta['label'],
                'focus_area' => $focusArea,
                'focus_label' => $meta['label'],
                'item_type' => $itemType,
                'total_active_stock' => $candidates->count(),
                'exact_matches' => $top,
                'nearby_matches' => [],
            ]);
        }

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
            'desired_number' => ['nullable', 'string', 'max:80'],
            'focus_areas' => ['nullable', 'array', 'max:5'],
            'focus_areas.*' => ['string', 'in:finance,love,career,luck,health'],
            'budget' => ['nullable', 'string', 'max:80'],
            'contact_info' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'contact_info.required' => 'กรุณากรอก LINE ID หรือเบอร์โทรศัพท์เพื่อให้ร้านติดต่อกลับ',
        ]);

        $desired = trim((string) ($validated['desired_number'] ?? ''));
        $focusLabels = collect($validated['focus_areas'] ?? [])
            ->map(fn ($k) => self::PHONE_FOCUS_MAP[$k]['label'] ?? null)
            ->filter()
            ->values()
            ->all();

        if ($desired === '' && empty($focusLabels)) {
            return response()->json([
                'message' => 'กรุณาระบุเลขที่ต้องการ หรือเลือกด้านที่อยากเสริมดวงอย่างน้อย 1 ด้าน',
            ], 422);
        }

        if ($desired === '' && !empty($focusLabels)) {
            $desired = 'ขอให้ร้านช่วยจัดเบอร์เน้น: ' . implode(', ', $focusLabels);
        } elseif (!empty($focusLabels)) {
            $desired = $desired . ' (เน้น: ' . implode(', ', $focusLabels) . ')';
        }

        NumberWantedRequest::create([
            'item_type' => $validated['item_type'],
            'desired_number' => mb_substr($desired, 0, 50),
            'budget' => trim((string) ($validated['budget'] ?? '')) ?: null,
            'contact_info' => trim($validated['contact_info']),
            'note' => trim((string) ($validated['note'] ?? '')) ?: (!empty($focusLabels) ? 'ด้านที่เน้น: ' . implode(', ', $focusLabels) : null),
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
