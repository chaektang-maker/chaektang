<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Models\NumberWantedRequest;
use App\Models\Platform;
use App\Services\LicensePlateAnalysisService;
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

    private const PLATE_FOCUS_MAP = [
        'auction' => [
            'label' => 'ป้ายเลขสวย / ประมูล',
            'pairs' => ['9999', '8888', '7777', '5555', '999', '888', '777', '555', '111', '99', '88'],
            'keywords' => ['ประมูล', 'โฟร์', 'ตอง', 'เลขสวย', 'vip', 'หาบ', 'เรียง', 'คู่'],
        ],
        'safety' => [
            'label' => 'แคล้วคลาด / เดินทางปลอดภัย',
            'pairs' => ['59', '95', '45', '54', '55', '99', '15', '51'],
            'keywords' => ['แคล้วคลาด', 'ปลอดภัย', 'เดินทาง', 'คุ้มครอง', 'สงบ'],
        ],
        'wealth' => [
            'label' => 'ค้าขาย / โชคลาภ / การเงิน',
            'pairs' => ['168', '289', '789', '24', '42', '56', '65', '88', '99', '28', '82'],
            'keywords' => ['ค้าขาย', 'โชคลาภ', 'การเงิน', 'รวย', 'เศรษฐี', 'รับทรัพย์', 'มังกร'],
        ],
        'prestige' => [
            'label' => 'บารมี / ผู้บริหาร / การงาน',
            'pairs' => ['14', '41', '15', '51', '19', '91', '36', '63', '45', '54', '59', '95'],
            'keywords' => ['บารมี', 'ผู้บริหาร', 'การงาน', 'ตำแหน่ง', 'อำนาจ', 'ผู้ใหญ่'],
        ],
    ];

    /**
     * ค้นหาเบอร์มงคล หรือ ป้ายทะเบียนมงคล จากสต็อกของร้านสปอนเซอร์ทุกร้านที่เปิดขายอยู่
     * รองรับทั้งการพิมพ์ค้นหาเลขตรง การเลือก "ด้านที่อยากเสริม" และการกรองปลอดอักษรกาลกิณีตามวันเกิด
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_type' => ['required', 'in:phone,license_plate'],
            'query' => ['nullable', 'string', 'max:40'],
            'focus_area' => ['nullable', 'in:finance,love,career,luck,health,auction,safety,wealth,prestige'],
            'birth_day' => ['nullable', 'in:sunday,monday,tuesday,wednesday_day,wednesday_night,thursday,friday,saturday'],
        ]);

        $itemType = $validated['item_type'];
        $rawQuery = trim((string) ($validated['query'] ?? ''));
        $focusArea = $validated['focus_area'] ?? null;
        $birthDay = $validated['birth_day'] ?? null;
        $cleanDigits = preg_replace('/\D/', '', $rawQuery) ?? '';
        $compactQuery = preg_replace('/[\s\-]+/u', '', mb_strtolower($rawQuery)) ?? '';

        if ($compactQuery === '' && !$focusArea && !$birthDay) {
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

        // กรณีค้นหาป้ายทะเบียนตาม "ด้านที่อยากเสริม" หรือ "ปลอดอักษรกาลกิณีตามวันเกิด"
        if ($itemType === 'license_plate' && (($focusArea && isset(self::PLATE_FOCUS_MAP[$focusArea])) || $birthDay)) {
            $meta = ($focusArea && isset(self::PLATE_FOCUS_MAP[$focusArea])) ? self::PLATE_FOCUS_MAP[$focusArea] : null;
            $birthInfo = $birthDay ? (LicensePlateAnalysisService::birthDayOptions()[$birthDay] ?? null) : null;
            $forbiddenChars = $birthInfo['forbidden_chars'] ?? [];
            $scored = [];

            foreach ($candidates as $prod) {
                $plateText = trim((string) ($prod->item_code ?: $prod->title));
                $digits = preg_replace('/\D/', '', $plateText) ?? '';
                $textHay = mb_strtolower($prod->title . ' ' . ($prod->description ?? ''));

                // 1. ถ้าระบุวันเกิด: คัดออกทันทีถ้ามีอักษรกาลกิณีในหมวดป้าย (ตรวจเฉพาะส่วนก่อนจังหวัด/คำอธิบาย)
                if (!empty($forbiddenChars)) {
                    $prefixPart = preg_replace('/[0-9\s\-]+/u', '', mb_substr($plateText, 0, 8)) ?? '';
                    $hasForbidden = false;
                    foreach ($forbiddenChars as $fc) {
                        if ($fc !== '' && mb_strpos($prefixPart, $fc) !== false) {
                            $hasForbidden = true;
                            break;
                        }
                    }
                    if ($hasForbidden) {
                        continue;
                    }
                }

                // 2. ถ้าระบุ query ร่วมด้วย
                if ($compactQuery !== '') {
                    $hayTitle = preg_replace('/[\s\-]+/u', '', mb_strtolower((string) $prod->title)) ?? '';
                    if (!str_contains($hayTitle, $compactQuery) && ($cleanDigits === '' || !str_contains($digits, $cleanDigits))) {
                        continue;
                    }
                }

                $score = $birthInfo ? 1 : 0;
                $matchedTags = [];

                if ($birthInfo) {
                    $matchedTags[] = 'ปลอดกาลกิณี' . $birthInfo['label'];
                }

                if ($meta) {
                    if ($focusArea === 'auction') {
                        $patternLabel = $this->detectAuctionPattern($digits);
                        if ($patternLabel) {
                            $score += 6;
                            $matchedTags[] = $patternLabel;
                        }
                    }

                    foreach ($meta['pairs'] as $pair) {
                        if ($digits !== '' && str_contains($digits, $pair)) {
                            $score += 3;
                            if (count($matchedTags) < 4) {
                                $matchedTags[] = 'เลขเด่น ' . $pair;
                            }
                        }
                    }

                    foreach ($meta['keywords'] as $kw) {
                        if (str_contains($textHay, $kw)) {
                            $score += 2;
                        }
                    }
                }

                if ($score > 0) {
                    $item = $this->formatItem($prod, $itemType);
                    $item['matched_pairs'] = array_slice(array_values(array_unique($matchedTags)), 0, 3);
                    $item['_score'] = $score;
                    $scored[] = $item;
                }
            }

            usort($scored, fn ($a, $b) => $b['_score'] <=> $a['_score']);
            $top = array_map(function ($it) {
                unset($it['_score']);
                return $it;
            }, array_slice($scored, 0, 12));

            $labelParts = [];
            if ($meta) {
                $labelParts[] = $meta['label'];
            }
            if ($birthInfo) {
                $labelParts[] = 'ปลอดกาลกิณี' . $birthInfo['label'];
            }
            if ($rawQuery !== '') {
                $labelParts[] = $rawQuery;
            }

            return response()->json([
                'query' => implode(' • ', $labelParts),
                'focus_area' => $focusArea,
                'birth_day' => $birthDay,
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
            'focus_areas.*' => ['string', 'in:finance,love,career,luck,health,auction,safety,wealth,prestige'],
            'birth_day' => ['nullable', 'in:sunday,monday,tuesday,wednesday_day,wednesday_night,thursday,friday,saturday'],
            'budget' => ['nullable', 'string', 'max:80'],
            'contact_info' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'contact_info.required' => 'กรุณากรอก LINE ID หรือเบอร์โทรศัพท์เพื่อให้ร้านติดต่อกลับ',
        ]);

        $desired = trim((string) ($validated['desired_number'] ?? ''));
        $allFocusMap = array_merge(self::PHONE_FOCUS_MAP, self::PLATE_FOCUS_MAP);
        $focusLabels = collect($validated['focus_areas'] ?? [])
            ->map(fn ($k) => $allFocusMap[$k]['label'] ?? null)
            ->filter()
            ->values()
            ->all();

        $birthDay = $validated['birth_day'] ?? null;
        $birthLabel = $birthDay ? (LicensePlateAnalysisService::birthDayOptions()[$birthDay]['label'] ?? null) : null;

        if ($desired === '' && empty($focusLabels) && !$birthLabel) {
            return response()->json([
                'message' => 'กรุณาระบุเลขที่ต้องการ หรือเลือกด้านที่อยากเสริมดวงอย่างน้อย 1 อย่าง',
            ], 422);
        }

        $prefixWord = $validated['item_type'] === 'phone' ? 'จัดเบอร์เน้น: ' : 'จัดป้ายเน้น: ';
        $extraParts = [];
        if (!empty($focusLabels)) {
            $extraParts[] = implode(', ', $focusLabels);
        }
        if ($birthLabel) {
            $extraParts[] = 'ปลอดกาลกิณี' . $birthLabel;
        }
        $extraText = implode(' | ', $extraParts);

        if ($desired === '') {
            $desired = $prefixWord . $extraText;
        } elseif ($extraText !== '') {
            $desired = $desired . ' (' . $extraText . ')';
        }

        NumberWantedRequest::create([
            'item_type' => $validated['item_type'],
            'desired_number' => mb_substr($desired, 0, 50),
            'budget' => trim((string) ($validated['budget'] ?? '')) ?: null,
            'contact_info' => trim($validated['contact_info']),
            'note' => trim((string) ($validated['note'] ?? '')) ?: ($extraText !== '' ? $extraText : null),
            'status' => 'open',
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ส่งคำขอตามหาเลขให้ร้านค้าพันธมิตรเรียบร้อยแล้ว! หากร้านมีเลขตรงหรือใกล้เคียงจะติดต่อกลับตามช่องทางที่คุณระบุครับ',
        ]);
    }

    private function detectAuctionPattern(string $digits): ?string
    {
        if ($digits === '') {
            return null;
        }
        if (preg_match('/(\d)\1{3}/', $digits)) {
            return 'เลขโฟร์';
        }
        if (preg_match('/(\d)\1{2}/', $digits)) {
            return 'เลขตอง';
        }
        if (strlen($digits) === 4 && $digits[0] === $digits[3] && $digits[1] === $digits[2]) {
            return 'เลขหาบ';
        }
        if (strlen($digits) === 4 && $digits[0] === $digits[1] && $digits[2] === $digits[3]) {
            return 'เลขคู่สวย';
        }
        if (in_array($digits, ['1234', '2345', '3456', '4567', '5678', '6789', '9876', '8765'], true)) {
            return 'เลขเรียง';
        }
        if (strlen($digits) <= 2) {
            return 'เลข ' . strlen($digits) . ' หลักสวย';
        }
        return null;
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
