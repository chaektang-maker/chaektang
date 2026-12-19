<?php

namespace App\Services;

use App\Models\LotteryNumber;
use App\Models\LottoData;
use Carbon\Carbon;

class PersonalLuckySummaryService
{
    public function __construct(
        private readonly PhoneNumberAnalysisService $phoneService,
        private readonly LicensePlateAnalysisService $plateService,
        private readonly HouseNumberAnalysisService $houseService,
    ) {}

    /**
     * วันเกิด 8 วันตามโหราศาสตร์ไทย พร้อมเลขมงคลประจำวันและสีเสริมดวง
     */
    public static function birthDayMeta(): array
    {
        return [
            'sunday' => ['label' => 'วันอาทิตย์', 'lucky_digits' => ['1', '6', '9'], 'lucky_color' => 'แดง / เขียว / ทอง', 'power' => 'เดชและบารมี'],
            'monday' => ['label' => 'วันจันทร์', 'lucky_digits' => ['2', '4', '5'], 'lucky_color' => 'ขาว / เหลือง / ฟ้า', 'power' => 'เมตตามหานิยม'],
            'tuesday' => ['label' => 'วันอังคาร', 'lucky_digits' => ['3', '5', '8'], 'lucky_color' => 'ชมพู / แดง / ทอง', 'power' => 'ความกล้าหาญและโชคลาภ'],
            'wednesday_day' => ['label' => 'วันพุธ (กลางวัน)', 'lucky_digits' => ['4', '5', '6'], 'lucky_color' => 'เขียว / ขาว / ทอง', 'power' => 'การเจรจาและค้าขาย'],
            'wednesday_night' => ['label' => 'วันพุธ (กลางคืน)', 'lucky_digits' => ['8', '9', '5'], 'lucky_color' => 'ดำ / เทา / แดงเลือดหมู', 'power' => 'โชคลาภไม่คาดฝัน'],
            'thursday' => ['label' => 'วันพฤหัสบดี', 'lucky_digits' => ['5', '9', '1'], 'lucky_color' => 'ส้ม / ทอง / เขียว', 'power' => 'ปัญญาและผู้ใหญ่อุปถัมภ์'],
            'friday' => ['label' => 'วันศุกร์', 'lucky_digits' => ['6', '4', '2'], 'lucky_color' => 'ฟ้า / น้ำเงิน / ชมพู', 'power' => 'เสน่ห์และโภคทรัพย์'],
            'saturday' => ['label' => 'วันเสาร์', 'lucky_digits' => ['7', '8', '9'], 'lucky_color' => 'ดำ / ม่วง / ทอง', 'power' => 'ความมั่นคงและทรัพย์ใหญ่'],
        ];
    }

    /**
     * สรุปเลขมงคลส่วนตัวประจำงวดนี้ ผูกจาก เบอร์โทร + ทะเบียนรถ + บ้านเลขที่ + วันเกิด + งวดสลากปัจจุบัน
     */
    public function summarize(array $input): array
    {
        $phoneRaw = trim((string) ($input['phone'] ?? ''));
        $platePrefix = trim((string) ($input['plate_prefix'] ?? ''));
        $plateDigits = trim((string) ($input['plate_digits'] ?? ''));
        $houseRaw = trim((string) ($input['house_number'] ?? ''));
        $birthDay = trim((string) ($input['birth_day'] ?? '')) ?: null;

        // หางวดปัจจุบัน/งวดถัดไป
        $latestLotto = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->first();

        $drawDateStr = $latestLotto?->draw_date?->format('Y-m-d') ?? Carbon::now('Asia/Bangkok')->format('Y-m-d');
        $drawLabel = $latestLotto ? $this->cleanDateText($latestLotto->date_text) : $drawDateStr;
        $drawSeed = (int) date('Ymd', strtotime($drawDateStr));
        $drawDayOfWeek = (int) date('w', strtotime($drawDateStr)); // 0=Sun..6=Sat

        $pillars = [];
        $twoDigitWeights = []; // num => ['weight' => int, 'origins' => string[]]
        $threeDigitWeights = [];
        $upgradeSuggestions = [];

        // 1. วิเคราะห์เบอร์โทรศัพท์
        if ($phoneRaw !== '') {
            $phoneRes = $this->phoneService->analyze($phoneRaw);
            if (!empty($phoneRes['success'])) {
                $pillars['phone'] = [
                    'title' => 'เบอร์โทรศัพท์มือถือ',
                    'value' => $phoneRes['formatted_phone'] ?? $phoneRaw,
                    'score' => (int) ($phoneRes['overall_score'] ?? 0),
                    'grade' => $phoneRes['grade'] ?? '-',
                    'grade_title' => $phoneRes['grade_title'] ?? '',
                    'lucky_two' => $phoneRes['lucky_numbers']['two_digits'] ?? [],
                    'lucky_three' => $phoneRes['lucky_numbers']['three_digits'] ?? [],
                    'detail_url' => route('phone-analyzer.index', ['phone' => $phoneRes['phone'] ?? $phoneRaw]),
                ];

                foreach (($phoneRes['lucky_numbers']['two_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($twoDigitWeights, $n, 2, 10 - $idx, 'เบอร์โทรศัพท์');
                }
                foreach (($phoneRes['lucky_numbers']['three_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($threeDigitWeights, $n, 3, 10 - $idx, 'เบอร์โทรศัพท์');
                }

                if (in_array($phoneRes['grade'] ?? '', ['B', 'C', 'D'], true) || !empty($phoneRes['bad_pairs'])) {
                    $upgradeSuggestions[] = [
                        'category' => 'phone',
                        'title' => 'เสริมพลังเบอร์โทรศัพท์มงคล',
                        'desc' => 'เบอร์ปัจจุบันได้เกรด ' . ($phoneRes['grade'] ?? '-') . ' การเสริมคู่เลขมงคลหรือเลือกเบอร์ใหม่ที่ปลอดเลขเสียจะช่วยเปิดทางโชคลาภได้ดียิ่งขึ้น',
                        'action_label' => 'ดูผลวิเคราะห์เบอร์เต็ม →',
                        'action_url' => route('phone-analyzer.index', ['phone' => $phoneRes['phone'] ?? $phoneRaw]),
                    ];
                }
            }
        }

        // 2. วิเคราะห์ป้ายทะเบียนรถ
        if ($plateDigits !== '') {
            $plateRes = $this->plateService->analyze($platePrefix, $plateDigits, 'กรุงเทพมหานคร', $birthDay);
            if (!empty($plateRes['success'])) {
                $displayPlate = trim(($plateRes['plate']['prefix'] ?? $platePrefix) . ' ' . ($plateRes['plate']['digits'] ?? $plateDigits));
                $pillars['license_plate'] = [
                    'title' => 'ป้ายทะเบียนรถคู่ใจ',
                    'value' => $displayPlate,
                    'score' => (int) ($plateRes['overall_score'] ?? 0),
                    'grade' => $plateRes['grade'] ?? '-',
                    'grade_title' => $plateRes['grade_title'] ?? '',
                    'lucky_two' => $plateRes['lucky_numbers']['two_digits'] ?? [],
                    'lucky_three' => $plateRes['lucky_numbers']['three_digits'] ?? [],
                    'detail_url' => route('license-plate-analyzer.index'),
                ];

                foreach (($plateRes['lucky_numbers']['two_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($twoDigitWeights, $n, 2, 10 - $idx, 'ป้ายทะเบียนรถ');
                }
                foreach (($plateRes['lucky_numbers']['three_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($threeDigitWeights, $n, 3, 10 - $idx, 'ป้ายทะเบียนรถ');
                }

                if (in_array($plateRes['grade'] ?? '', ['B', 'C'], true) || !empty($plateRes['bad_pairs_count'])) {
                    $upgradeSuggestions[] = [
                        'category' => 'license_plate',
                        'title' => 'เสริมดวงการเดินทาง & ป้ายทะเบียนมงคล',
                        'desc' => 'ป้ายทะเบียนปัจจุบันได้เกรด ' . ($plateRes['grade'] ?? '-') . ' แนะนำดูแนวทางแก้เคล็ดหรือเลือกป้ายทะเบียนมงคลที่ถูกโฉลกกับวันเกิด',
                        'action_label' => 'ดูผลวิเคราะห์ทะเบียนเต็ม →',
                        'action_url' => route('license-plate-analyzer.index'),
                    ];
                }
            }
        }

        // 3. วิเคราะห์บ้านเลขที่
        if ($houseRaw !== '') {
            $houseRes = $this->houseService->analyze($houseRaw, 'detached', $birthDay);
            if (!empty($houseRes['success'])) {
                $pillars['house_number'] = [
                    'title' => 'บ้านเลขที่อยู่อาศัย',
                    'value' => $houseRes['house_number'] ?? $houseRaw,
                    'score' => (int) ($houseRes['overall_score'] ?? 0),
                    'grade' => $houseRes['grade'] ?? '-',
                    'grade_title' => $houseRes['grade_title'] ?? '',
                    'lucky_two' => $houseRes['lucky_numbers']['two_digits'] ?? [],
                    'lucky_three' => $houseRes['lucky_numbers']['three_digits'] ?? [],
                    'detail_url' => route('house-number-analyzer.index'),
                ];

                foreach (($houseRes['lucky_numbers']['two_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($twoDigitWeights, $n, 2, 10 - $idx, 'บ้านเลขที่');
                }
                foreach (($houseRes['lucky_numbers']['three_digits'] ?? []) as $idx => $n) {
                    $this->addWeight($threeDigitWeights, $n, 3, 10 - $idx, 'บ้านเลขที่');
                }

                if (!empty($houseRes['remedy']['items'])) {
                    $upgradeSuggestions[] = [
                        'category' => 'house_number',
                        'title' => 'ของเสริมฮวงจุ้ยบ้านเลขที่ ' . ($houseRes['house_number'] ?? $houseRaw),
                        'desc' => 'แนะนำเสริมพลังด้วย: ' . implode(', ', array_slice($houseRes['remedy']['items'], 0, 3)),
                        'action_label' => 'ดูผลวิเคราะห์บ้านเลขที่เต็ม →',
                        'action_url' => route('house-number-analyzer.index'),
                    ];
                }
            }
        }

        // 4. เสริมพลังจากวันเกิด + ดวงประจำงวด
        $birthMeta = ($birthDay && isset(self::birthDayMeta()[$birthDay])) ? self::birthDayMeta()[$birthDay] : null;
        if ($birthMeta) {
            $digits = $birthMeta['lucky_digits'];
            // สร้างคู่เลขมงคลประจำวันเกิดที่ผูกกับงวด (deterministic per draw)
            $d1 = $digits[$drawSeed % count($digits)];
            $d2 = $digits[($drawSeed + $drawDayOfWeek + 1) % count($digits)];
            $d3 = $digits[($drawSeed + 2) % count($digits)];
            $pairA = $d1 . $d2;
            $pairB = $d2 . $d3;
            $this->addWeight($twoDigitWeights, $pairA, 2, 6, 'วันเกิด (' . $birthMeta['label'] . ')');
            if ($pairB !== $pairA) {
                $this->addWeight($twoDigitWeights, $pairB, 2, 5, 'วันเกิด (' . $birthMeta['label'] . ')');
            }
            $this->addWeight($threeDigitWeights, $d1 . $d2 . $d3, 3, 6, 'วันเกิด (' . $birthMeta['label'] . ')');

            // เพิ่มโบนัสให้เลขจากเบอร์/ทะเบียน/บ้าน ที่มีเลขมงคลประจำวันเกิดปนอยู่
            foreach ($twoDigitWeights as $num => &$entry) {
                foreach ($digits as $ld) {
                    if (str_contains((string) $num, $ld)) {
                        $entry['weight'] += 2;
                        break;
                    }
                }
            }
            unset($entry);
        }

        // เพิ่มโบนัสพิเศษให้เลขที่ซ้ำกันข้ามหลายมิติ (เช่น โผล่ทั้งเบอร์โทร + บ้านเลขที่!)
        foreach ($twoDigitWeights as $num => &$entry) {
            $originCount = count($entry['origins']);
            if ($originCount >= 2) {
                $entry['weight'] += $originCount * 8;
            }
            // ปรับลำดับเล็กน้อยตามงวดปัจจุบันเพื่อให้เลขเด่นเปลี่ยนอย่างมีเหตุผลในแต่ละงวด (deterministic)
            $entry['draw_bonus'] = (crc32($drawDateStr . '-' . $num) % 5);
        }
        unset($entry);

        foreach ($threeDigitWeights as $num => &$entry) {
            $originCount = count($entry['origins']);
            if ($originCount >= 2) {
                $entry['weight'] += $originCount * 8;
            }
            $entry['draw_bonus'] = (crc32($drawDateStr . '-' . $num) % 5);
        }
        unset($entry);

        // จัดอันดับ Top 4 เลข 2 ตัว และ Top 2 เลข 3 ตัว
        $topTwo = $this->rankPersonalNumbers($twoDigitWeights, 4);
        $topThree = $this->rankPersonalNumbers($threeDigitWeights, 2);

        // เทียบกับเลขสำนักในงวดล่าสุด (ถ้ามีตรงกันให้โชว์เป็นข้อมูลเสริม)
        $latestSourceDraw = LotteryNumber::query()
            ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
            ->where('sources.status', 'active')
            ->whereNull('sources.deleted_at')
            ->max('lottery_numbers.draw_date');

        $sourceCounts = [];
        if ($latestSourceDraw && !empty($topTwo)) {
            $targetTwoList = array_column($topTwo, 'number');
            $sourceRecords = LotteryNumber::query()
                ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
                ->where('lottery_numbers.draw_date', $latestSourceDraw)
                ->where('sources.status', 'active')
                ->whereNull('sources.deleted_at')
                ->get(['lottery_numbers.two_digit']);

            foreach ($sourceRecords as $rec) {
                $parts = preg_split('/[\s,\/|]+/', trim((string) ($rec->two_digit ?? ''))) ?: [];
                $seen = [];
                foreach ($parts as $p) {
                    $clean = preg_replace('/\D/', '', $p);
                    if (strlen($clean) === 2 && in_array($clean, $targetTwoList, true) && !isset($seen[$clean])) {
                        $seen[$clean] = true;
                        $sourceCounts[$clean] = ($sourceCounts[$clean] ?? 0) + 1;
                    }
                }
            }
        }

        foreach ($topTwo as &$item) {
            $item['matching_sources'] = $sourceCounts[$item['number']] ?? 0;
        }
        unset($item);

        // คะแนนพลังดวงรวม
        $scores = array_values(array_map(fn ($p) => $p['score'], $pillars));
        $overallHarmony = !empty($scores) ? (int) round(array_sum($scores) / count($scores)) : 82;

        return [
            'success' => true,
            'draw_date' => $drawDateStr,
            'draw_label' => $drawLabel,
            'overall_harmony_score' => $overallHarmony,
            'birth_day' => $birthMeta,
            'pillars' => array_values($pillars),
            'top_two_digits' => $topTwo,
            'top_three_digits' => $topThree,
            'upgrade_suggestions' => $upgradeSuggestions,
        ];
    }

    private function addWeight(array &$map, string $rawNum, int $len, int $weight, string $origin): void
    {
        $clean = preg_replace('/\D/', '', $rawNum);
        if (strlen($clean) !== $len) {
            return;
        }
        if (!isset($map[$clean])) {
            $map[$clean] = [
                'number' => $clean,
                'weight' => 0,
                'origins' => [],
                'draw_bonus' => 0,
            ];
        }
        $map[$clean]['weight'] += $weight;
        if (!in_array($origin, $map[$clean]['origins'], true)) {
            $map[$clean]['origins'][] = $origin;
        }
    }

    private function rankPersonalNumbers(array $map, int $limit): array
    {
        $items = array_values($map);
        usort($items, function ($a, $b) {
            $scoreA = $a['weight'] + ($a['draw_bonus'] ?? 0);
            $scoreB = $b['weight'] + ($b['draw_bonus'] ?? 0);
            if ($scoreB !== $scoreA) {
                return $scoreB <=> $scoreA;
            }
            return strcmp($a['number'], $b['number']);
        });

        return array_map(function ($item, $idx) {
            return [
                'rank' => $idx + 1,
                'number' => $item['number'],
                'origins' => $item['origins'],
                'is_cross_pillar' => count($item['origins']) >= 2,
            ];
        }, array_slice($items, 0, $limit), array_keys(array_slice($items, 0, $limit)));
    }

    private function cleanDateText(?string $dateText): string
    {
        if (!$dateText) {
            return '';
        }
        $clean = str_replace([
            'ตรวจสลากกินแบ่งรัฐบาล',
            'ตรวจหวย',
            'ลากกินแบ่งรัฐบาลงวดประจำวันที่-',
            'กกินแบ่งรัฐบาล งวดประจำวันที่',
            'กกินแบ่งรัฐบาล',
            'งวดประจำวันที่',
            'งวดวันที่',
        ], '', $dateText);
        $clean = str_replace('-', ' ', $clean);
        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }
}
