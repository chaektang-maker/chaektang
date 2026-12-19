<?php

namespace App\Services;

use App\Models\HouseNumberRule;
use App\Models\LotteryNumber;
use Illuminate\Support\Facades\Schema;

class HouseNumberAnalysisService
{
    private ?array $dbOverridesCache = null;

    public function __construct(
        private readonly PhoneNumberAnalysisService $phoneService
    ) {}

    public static function houseTypeOptions(): array
    {
        return [
            'detached' => 'บ้านเดี่ยว / บ้านสวน',
            'townhome' => 'ทาวน์โฮม / ทาวน์เฮาส์',
            'condo' => 'คอนโดมิเนียม / ห้องชุด',
            'commercial' => 'อาคารพาณิชย์ / โฮมออฟฟิศ / ร้านค้า',
        ];
    }

    public static function birthDayOptions(): array
    {
        return [
            'sunday' => [
                'label' => 'วันอาทิตย์',
                'good_colors' => ['ขาว', 'ครีม', 'เขียวอ่อน', 'ทอง', 'ไม้สักธรรมชาติ'],
                'bad_colors' => ['น้ำเงินเข้ม', 'ฟ้าเข้ม'],
                'good_directions' => 'ทิศเหนือ / ทิศตะวันออกเฉียงเหนือ',
            ],
            'monday' => [
                'label' => 'วันจันทร์',
                'good_colors' => ['ขาว', 'เหลืองครีม', 'เขียว', 'ฟ้าอ่อน', 'เงิน'],
                'bad_colors' => ['แดงสด'],
                'good_directions' => 'ทิศตะวันออก / ทิศตะวันออกเฉียงใต้',
            ],
            'tuesday' => [
                'label' => 'วันอังคาร',
                'good_colors' => ['ชมพูอ่อน', 'เทา', 'น้ำตาล', 'ทอง', 'อิฐ'],
                'bad_colors' => ['ขาวล้วน', 'เหลืองจัด'],
                'good_directions' => 'ทิศตะวันออกเฉียงใต้ / ทิศใต้',
            ],
            'wednesday_day' => [
                'label' => 'วันพุธ (กลางวัน)',
                'good_colors' => ['เขียว', 'ขาว', 'ครีม', 'ฟ้า', 'ทอง'],
                'bad_colors' => ['ชมพูสด', 'ส้มแสด'],
                'good_directions' => 'ทิศใต้ / ทิศตะวันตกเฉียงใต้',
            ],
            'wednesday_night' => [
                'label' => 'วันพุธ (กลางคืน)',
                'good_colors' => ['เทา', 'ดำ-ทอง', 'ขาว', 'น้ำตาลเข้ม', 'แดงเลือดหมู'],
                'bad_colors' => ['ส้ม', 'เหลืองสด'],
                'good_directions' => 'ทิศตะวันตกเฉียงเหนือ / ทิศเหนือ',
            ],
            'thursday' => [
                'label' => 'วันพฤหัสบดี',
                'good_colors' => ['ส้มอ่อน', 'ทอง', 'ครีม', 'เขียว', 'ฟ้าอ่อน'],
                'bad_colors' => ['ดำล้วน', 'ม่วงเข้ม'],
                'good_directions' => 'ทิศตะวันตก / ทิศตะวันตกเฉียงใต้',
            ],
            'friday' => [
                'label' => 'วันศุกร์',
                'good_colors' => ['ฟ้า', 'น้ำเงิน', 'ขาว', 'ชมพูอ่อน', 'ทอง'],
                'bad_colors' => ['เทาเข้ม', 'ดำ'],
                'good_directions' => 'ทิศเหนือ / ทิศตะวันออก',
            ],
            'saturday' => [
                'label' => 'วันเสาร์',
                'good_colors' => ['ดำ-ทอง', 'น้ำเงิน', 'ฟ้า', 'เทาเงิน', 'ขาว'],
                'bad_colors' => ['เขียวสด'],
                'good_directions' => 'ทิศตะวันตกเฉียงใต้ / ทิศตะวันตก',
            ],
        ];
    }

    /**
     * วิเคราะห์บ้านเลขที่มงคลตามหลักเลขศาสตร์ไทยและฮวงจุ้ย
     */
    public function analyze(
        string $rawHouseNumber,
        string $houseType = 'detached',
        ?string $birthDay = null
    ): array {
        $normalized = preg_replace('/\s+/', '', trim($rawHouseNumber)) ?? '';

        // อนุญาตเฉพาะตัวเลขและเครื่องหมาย / เช่น 99/15, 123, 88/888
        if ($normalized === '' || !preg_match('/^[0-9]{1,6}(\/[0-9]{1,5})?$/', $normalized)) {
            return [
                'success' => false,
                'error' => 'กรุณากรอกบ้านเลขที่ให้ถูกต้อง เช่น 99/15, 123 หรือ 88/888 (ใช้เฉพาะตัวเลขและเครื่องหมาย /)',
            ];
        }

        $digitsOnly = str_replace('/', '', $normalized);
        $digitList = array_map('intval', str_split($digitsOnly));
        $fullSum = array_sum($digitList);

        // หาเลขฐานหลักเดียว (1-9) ตามตำราดูดวงบ้านเลขที่มาตรฐานไทย
        $rootDigit = $fullSum;
        while ($rootDigit > 9) {
            $rootDigit = array_sum(array_map('intval', str_split((string) $rootDigit)));
        }
        if ($rootDigit === 0) {
            $rootDigit = 9;
        }

        // แยกเลขหน้าทับและหลังทับ (ถ้ามีเครื่องหมาย /)
        $hasSlash = str_contains($normalized, '/');
        $parts = explode('/', $normalized);
        $frontPart = $parts[0];
        $backPart = $parts[1] ?? null;

        $frontSum = array_sum(array_map('intval', str_split($frontPart)));
        $backSum = $backPart !== null ? array_sum(array_map('intval', str_split($backPart))) : null;

        $rootMeta = $this->getRootDigitMeaning($rootDigit);
        $fullSumMeta = $this->getFullSumMeaning($fullSum);

        // ผ่าคู่เลขภายในบ้านเลขที่ (ใช้ฐานตำราคู่เลข 00-99 เดียวกับเบอร์มงคล)
        $pairsAnalysis = [];
        $badPairs = [];
        $goodPairs = [];
        $pairScoreSum = 0.0;
        $aspectTotals = ['wealth' => 0.0, 'harmony' => 0.0, 'career' => 0.0, 'protection' => 0.0];

        $segmentsToPair = $hasSlash ? [$frontPart, $backPart] : [$frontPart];
        $pos = 0;
        foreach ($segmentsToPair as $seg) {
            if ($seg === null || strlen($seg) < 2) {
                continue;
            }
            $count = strlen($seg) - 1;
            for ($i = 0; $i < $count; $i++) {
                $pos++;
                $pairStr = substr($seg, $i, 2);
                $meta = $this->phoneService->getPairMeaning($pairStr);
                $pairScoreSum += $meta['score'];

                $aspectTotals['wealth'] += $meta['aspects']['wealth'];
                $aspectTotals['harmony'] += $meta['aspects']['charm'];
                $aspectTotals['career'] += $meta['aspects']['career'];
                $aspectTotals['protection'] += $meta['aspects']['health'];

                if ($meta['level'] === 'bad') {
                    $badPairs[] = $pairStr;
                } elseif (in_array($meta['level'], ['excellent', 'good'], true)) {
                    $goodPairs[] = $pairStr;
                }

                $pairsAnalysis[] = [
                    'position' => $pos,
                    'pair' => $pairStr,
                    'title' => $meta['title'],
                    'meaning' => $meta['meaning'],
                    'level' => $meta['level'],
                    'level_label' => $this->getLevelLabel($meta['level']),
                    'score' => $meta['score'],
                ];
            }
        }

        // คำนวณคะแนนรวมและพลัง 4 ด้านของบ้าน
        $pairAvg = count($pairsAnalysis) > 0 ? ($pairScoreSum / count($pairsAnalysis)) : (float) $rootMeta['score'];
        $overallScore = (int) round(
            ($rootMeta['score'] * 0.40) +
            ($fullSumMeta['score'] * 0.30) +
            ($pairAvg * 0.30)
        );
        $overallScore = max(35, min(99, $overallScore));

        $pairDiv = max(1, count($pairsAnalysis));
        $aspects = [
            'wealth' => (int) max(35, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['wealth'] / $pairDiv * 0.55 + $rootMeta['aspects']['wealth'] * 0.45) : $rootMeta['aspects']['wealth']))),
            'harmony' => (int) max(35, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['harmony'] / $pairDiv * 0.55 + $rootMeta['aspects']['harmony'] * 0.45) : $rootMeta['aspects']['harmony']))),
            'career' => (int) max(35, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['career'] / $pairDiv * 0.55 + $rootMeta['aspects']['career'] * 0.45) : $rootMeta['aspects']['career']))),
            'protection' => (int) max(35, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['protection'] / $pairDiv * 0.55 + $rootMeta['aspects']['protection'] * 0.45) : $rootMeta['aspects']['protection']))),
        ];

        $gradeInfo = $this->calculateGrade($overallScore, count($badPairs));

        // ข้อมูลวันเกิดเจ้าบ้าน (ถ้าเลือก)
        $birthDayOptions = self::birthDayOptions();
        $birthDayInfo = ($birthDay && isset($birthDayOptions[$birthDay]))
            ? array_merge(['key' => $birthDay], $birthDayOptions[$birthDay])
            : null;

        // ถอดรหัสเลขนำโชคจากบ้านเลขที่ + เช็กชนสำนักงวดล่าสุด
        $luckyNumbers = $this->deriveLuckyNumbers($normalized, $frontPart, $backPart, $fullSum, $goodPairs);

        // คำแนะนำแก้เคล็ดและของเสริมฮวงจุ้ยเฉพาะบ้านเลขที่นี้
        $remedy = $this->buildRemedy($rootDigit, $rootMeta, $badPairs, $houseType);

        $houseTypes = self::houseTypeOptions();

        return [
            'success' => true,
            'house_number' => $normalized,
            'house_type' => $houseType,
            'house_type_label' => $houseTypes[$houseType] ?? 'บ้านเดี่ยว',
            'has_slash' => $hasSlash,
            'front_part' => $frontPart,
            'back_part' => $backPart,
            'front_sum' => $frontSum,
            'back_sum' => $backSum,
            'overall_score' => $overallScore,
            'grade' => $gradeInfo['grade'],
            'grade_title' => $gradeInfo['title'],
            'grade_summary' => $gradeInfo['summary'],
            'root_digit' => [
                'value' => $rootDigit,
                'element' => $rootMeta['element'],
                'title' => $rootMeta['title'],
                'meaning' => $rootMeta['meaning'],
                'best_for' => $rootMeta['best_for'],
                'caution' => $rootMeta['caution'],
                'score' => $rootMeta['score'],
            ],
            'full_sum' => [
                'value' => $fullSum,
                'level' => $fullSumMeta['level'],
                'level_label' => $this->getLevelLabel($fullSumMeta['level']),
                'title' => $fullSumMeta['title'],
                'meaning' => $fullSumMeta['meaning'],
                'score' => $fullSumMeta['score'],
            ],
            'aspects' => $aspects,
            'pairs' => $pairsAnalysis,
            'birth_day_info' => $birthDayInfo,
            'lucky_numbers' => $luckyNumbers,
            'remedy' => $remedy,
        ];
    }

    /**
     * โหลดตำราเลขฐานบ้านเลขที่ 1-9 ที่แอดมินแก้ไขไว้ใน Database (Hybrid Override)
     */
    private function getDbOverrides(): array
    {
        if ($this->dbOverridesCache !== null) {
            return $this->dbOverridesCache;
        }

        try {
            if (!Schema::hasTable('house_number_rules')) {
                $this->dbOverridesCache = [];
                return [];
            }

            $map = [];
            foreach (HouseNumberRule::all() as $row) {
                $map[(int) $row->root_digit] = [
                    'element' => $row->element,
                    'title' => $row->title,
                    'meaning' => $row->meaning,
                    'best_for' => $row->best_for ?? '',
                    'caution' => $row->caution ?? '',
                    'score' => (int) $row->score,
                    'remedy_items' => is_array($row->remedy_items) ? array_values(array_filter($row->remedy_items)) : [],
                    'is_custom' => true,
                    'updated_at' => $row->updated_at?->format('Y-m-d H:i'),
                ];
            }

            $this->dbOverridesCache = $map;
            return $map;
        } catch (\Throwable $e) {
            $this->dbOverridesCache = [];
            return [];
        }
    }

    /**
     * ดึงรายการตำราเลขฐาน 1-9 ทั้งหมดสำหรับหน้าหลังบ้าน (รวมค่าเริ่มต้น + ค่าที่ปรับแต่งเอง)
     */
    public function getAllRulesForAdmin(): array
    {
        $overrides = $this->getDbOverrides();
        $list = [];

        for ($digit = 1; $digit <= 9; $digit++) {
            $default = $this->getDefaultRootDigitMeaning($digit);
            $custom = $overrides[$digit] ?? null;
            $merged = $custom ? array_merge($default, $custom) : $default;

            $list[] = [
                'root_digit' => $digit,
                'element' => $merged['element'],
                'title' => $merged['title'],
                'meaning' => $merged['meaning'],
                'best_for' => $merged['best_for'] ?? '',
                'caution' => $merged['caution'] ?? '',
                'score' => (int) ($merged['score'] ?? 80),
                'remedy_items' => $merged['remedy_items'] ?? [],
                'is_custom' => (bool) $custom,
                'updated_at' => $custom['updated_at'] ?? null,
            ];
        }

        return $list;
    }

    /**
     * ความหมายเลขฐานบ้านเลขที่ 1 - 9 (เช็กจาก Database ก่อน ถ้าไม่มีใช้ตำราเริ่มต้นในโค้ด)
     */
    private function getRootDigitMeaning(int $root): array
    {
        $default = $this->getDefaultRootDigitMeaning($root);
        $overrides = $this->getDbOverrides();

        if (isset($overrides[$root])) {
            return array_merge($default, $overrides[$root]);
        }

        return $default;
    }

    /**
     * ค่าเริ่มต้นของตำราเลขฐานบ้านเลขที่ 1 - 9
     */
    private function getDefaultRootDigitMeaning(int $root): array
    {
        $map = [
            1 => [
                'element' => 'ธาตุไฟ (ผู้นำและเกียรติยศ)',
                'title' => 'บ้านแห่งผู้นำ บารมี และความก้าวหน้า',
                'meaning' => 'ส่งเสริมให้เจ้าบ้านมีความเป็นผู้นำ มีชื่อเสียง ได้รับการยอมรับและเลื่อนขั้นเลื่อนตำแหน่ง เหมาะกับผู้บริหาร ข้าราชการ และเจ้าของกิจการ',
                'best_for' => 'ผู้บริหาร เจ้าของธุรกิจ ข้าราชการ และผู้ที่ต้องการสร้างชื่อเสียง',
                'caution' => 'พลังงานธาตุไฟค่อนข้างแรง ระวังความใจร้อนหรือต่างคนต่างมีเหตุผลของตัวเองภายในบ้าน',
                'score' => 86,
                'aspects' => ['wealth' => 82, 'harmony' => 74, 'career' => 94, 'protection' => 85],
                'remedy_items' => ['น้ำพุหรือน้ำตกตั้งโต๊ะปรับสมดุลธาตุไฟ', 'ต้นไม้มงคลสีเขียว (กวักมรกต/ไผ่กวนอิม)', 'ป้ายบ้านเลขที่โทนทองหรือไม้สัก'],
            ],
            2 => [
                'element' => 'ธาตุน้ำ (เมตตาและครอบครัว)',
                'title' => 'บ้านแห่งความอบอุ่น เมตตามหานิยม และมิตรภาพ',
                'meaning' => 'บรรยากาศภายในบ้านร่มเย็นเป็นสุข คนในครอบครัวรักใคร่กลมเกลียว มีเพื่อนบ้านดีและมักมีผู้ใหญ่คอยช่วยเหลืออุปถัมภ์',
                'best_for' => 'ครอบครัวอบอุ่น งานบริการ งานที่ปรึกษา และธุรกิจที่ต้องอาศัยความไว้ใจ',
                'caution' => 'อาจตัดสินใจช้าหรือใจอ่อนช่วยเหลือคนอื่นจนตัวเองลำบาก ควรวางแผนการเงินให้เป็นระบบ',
                'score' => 84,
                'aspects' => ['wealth' => 80, 'harmony' => 93, 'career' => 78, 'protection' => 84],
                'remedy_items' => ['เรือสำเภาทองเสริมกระแสเงินสด', 'โคมไฟแสงวอร์มไวท์เพิ่มพลังหยางในบ้าน', 'ป้ายบ้านเลขที่สแตนเลสเงาหรืออะคริลิคทอง'],
            ],
            3 => [
                'element' => 'ธาตุลม-ไฟ (ความขยันและการลุย)',
                'title' => 'บ้านแห่งความขยัน กระตือรือร้น และนักสู้',
                'meaning' => 'กระตุ้นให้คนในบ้านขยันทำมาหากิน มีพลังในการบุกเบิกงานใหม่ๆ เหมาะกับสายช่าง วิศวกร การแข่งขัน หรือธุรกิจที่ต้องลงมือลุย',
                'best_for' => 'เจ้าของอู่/โรงงาน สายงานปฏิบัติการ กีฬา หรือธุรกิจที่ต้องการความไว',
                'caution' => 'ระวังอารมณ์ร้อน ปากเสียงเล็กๆ น้อยๆ หรือการซ่อมแซมจุกจิกภายในบ้าน ควรเสริมธาตุน้ำให้บ้านเย็นลง',
                'score' => 70,
                'aspects' => ['wealth' => 74, 'harmony' => 62, 'career' => 82, 'protection' => 68],
                'remedy_items' => ['อ่างบัวหรือน้ำพุหน้าบ้านเพื่อลดความร้อน', 'กระดิ่งลมหรือโมบายปรับกระแสพลัง', 'แผ่นทองมงคลหรือพระพุทธรูปปางสมาธิ'],
            ],
            4 => [
                'element' => 'ธาตุลม (การสื่อสารและการค้าขาย)',
                'title' => 'บ้านแห่งการค้าขาย เจรจาคล่อง และโชคลาภจากงาน',
                'meaning' => 'โดดเด่นมากเรื่องการติดต่อสื่อสาร การตลาด ค้าขายออนไลน์ และโฮมออฟฟิศ เงินหมุนเวียนคล่องตัว มีลูกค้าแวะเวียนไม่ขาดสาย',
                'best_for' => 'พ่อค้าแม่ค้า ธุรกิจออนไลน์ นายหน้า โฮมออฟฟิศ และงานสื่อสาร',
                'caution' => 'ควรจัดระเบียบพื้นที่ทำงานและเอกสารให้เรียบร้อย เพื่อไม่ให้พลังงานฟุ้งกระจาย',
                'score' => 90,
                'aspects' => ['wealth' => 90, 'harmony' => 85, 'career' => 92, 'protection' => 84],
                'remedy_items' => ['ป้ายบ้านเลขที่คมชัดอ่านง่ายเปิดทางรับลูกค้า', 'แมวกวักหรือปี่เซียะเรียกทรัพย์', 'ต้นศุภโชคหรือต้นรวยไม่เลิก'],
            ],
            5 => [
                'element' => 'ธาตุดิน (สติปัญญาและผู้ใหญ่อุปถัมภ์)',
                'title' => 'บ้านแห่งความมั่นคง มีสติปัญญา และร่มเย็นเป็นสุข',
                'meaning' => 'หนึ่งในบ้านเลขที่มงคลสูงสุดตามตำราไทย อยู่แล้วจิตใจสงบ มีผู้ใหญ่คอยเกื้อหนุน ลูกหลานเรียนดี การงานและการเงินเติบโตอย่างมั่นคง',
                'best_for' => 'ทุกอาชีพ โดยเฉพาะครอบครัว ครูอาจารย์ นักวิชาการ แพทย์ และธุรกิจระยะยาว',
                'caution' => 'ไม่มีข้อเสียร้ายแรง หมั่นดูแลหิ้งพระและความสะอาดหน้าบ้านจะยิ่งเสริมบารมี',
                'score' => 94,
                'aspects' => ['wealth' => 88, 'harmony' => 94, 'career' => 92, 'protection' => 95],
                'remedy_items' => ['หิ้งพระโมเดิร์นหรือชุดบูชาพระประจำบ้าน', 'ป้ายบ้านเลขที่ไม้สักทอง', 'ต้นไม้มงคลหน้าบ้านเสริมความร่มเย็น'],
            ],
            6 => [
                'element' => 'ธาตุทอง-น้ำ (โภคทรัพย์และเสน่ห์)',
                'title' => 'บ้านแห่งความมั่งคั่ง เสน่ห์ และความสุขสบาย',
                'meaning' => 'ดึงดูดทรัพย์สิน เงินทอง และความอุดมสมบูรณ์ อยู่แล้วกินดีอยู่ดี มีรสนิยม เหมาะมากสำหรับคนที่อยากเสริมดวงการเงินและความรักให้สมหวัง',
                'best_for' => 'ธุรกิจความงาม แฟชั่น ร้านอาหาร ค้าขาย และบ้านพักอาศัยเพื่อความมั่งคั่ง',
                'caution' => 'ระวังการใช้จ่ายตามใจหรือซื้อของแต่งบ้านเพลิน ควรมีกระปุกหรือตู้เซฟเก็บทรัพย์ในทิศมงคล',
                'score' => 93,
                'aspects' => ['wealth' => 96, 'harmony' => 92, 'career' => 86, 'protection' => 88],
                'remedy_items' => ['เรือสำเภาทองหรือก้อนทองเสริมคลังสมบัติ', 'ป้ายบ้านเลขที่สีทองเมทัลลิก', 'แจกันดอกไม้สดในห้องรับแขก'],
            ],
            7 => [
                'element' => 'ธาตุดินแข็ง (ความอดทนและการสร้างตัว)',
                'title' => 'บ้านแห่งความมานะ สร้างฐานะด้วยลำแข้ง',
                'meaning' => 'เหมาะกับคนที่หนักแน่น อดทน และตั้งใจสร้างทรัพย์สินระยะยาว เช่น งานอสังหาฯ เกษตรกรรม หรือธุรกิจที่ต้องใช้ความเชี่ยวชาญเฉพาะทาง',
                'best_for' => 'งานอสังหาริมทรัพย์ งานช่าง เกษตรกรรม และผู้ที่สร้างตัวด้วยตนเอง',
                'caution' => 'มักรู้สึกเหนื่อยหรือแบกรับภาระเยอะกว่าคนอื่น แนะนำให้เปิดบ้านให้สว่าง โล่ง โปร่ง เพื่อลดพลังกดทับ',
                'score' => 68,
                'aspects' => ['wealth' => 72, 'harmony' => 65, 'career' => 76, 'protection' => 72],
                'remedy_items' => ['ไฟส่องสว่างหน้าบ้านและป้ายบ้านเลขที่', 'กระจกนูนหรือแผ่นทองแก้เคล็ดหน้าประตู', 'ต้นไผ่กวนอิมหรือต้นวาสนา'],
            ],
            8 => [
                'element' => 'ธาตุลมแรง (โชคลาภก้อนใหญ่และบารมี)',
                'title' => 'บ้านแห่งมหาโชค เงินหมุนก้อนโต และอำนาจบารมี',
                'meaning' => 'เลขแห่งความมั่งคั่งและอินฟินิตี้ (8) เสริมดวงการทำธุรกิจใหญ่ การลงทุน และโชคลาภแบบไม่คาดฝัน มีคนยำเกรง',
                'best_for' => 'นักลงทุน เจ้าของธุรกิจขนาดใหญ่ งานกลางคืน ออนไลน์ และสายเสี่ยงโชค',
                'caution' => 'เงินเข้าก้อนใหญ่ก็ออกไวเช่นกัน ควรกันเงินออมแยกบัญชีและหมั่นทำบุญโลงศพ/บริจาคทานเสริมบารมี',
                'score' => 89,
                'aspects' => ['wealth' => 95, 'harmony' => 78, 'career' => 90, 'protection' => 82],
                'remedy_items' => ['ปี่เซียะคู่หรือเทพเจ้าไฉ่ซิงเอี๊ยเรียกทรัพย์', 'ป้ายบ้านเลขที่พื้นดำตัวอักษรทอง', 'ตู้เซฟเก็บทรัพย์ในห้องนอน'],
            ],
            9 => [
                'element' => 'ธาตุทองศักดิ์สิทธิ์ (สิ่งศักดิ์สิทธิ์คุ้มครอง)',
                'title' => 'บ้านแห่งความก้าวหน้า แคล้วคลาด และสิ่งศักดิ์สิทธิ์คุ้มครอง',
                'meaning' => 'เลขมงคลอันดับหนึ่งที่คนไทยนิยมสูงสุด อยู่แล้วแคล้วคลาดปลอดภัย มีลางสังหรณ์แม่นยำ ชีวิตและฐานะก้าวหน้าอย่างต่อเนื่อง มีโชคลาภเข้ามาเสมอ',
                'best_for' => 'ทุกอาชีพและทุกครอบครัว โดยเฉพาะผู้ที่ชอบทำบุญและต้องการความเจริญรุ่งเรืองยั่งยืน',
                'caution' => 'ควรหมั่นไหว้เจ้าที่เจ้าทางและดูแลความสะอาดหิ้งพระอย่างสม่ำเสมอ',
                'score' => 96,
                'aspects' => ['wealth' => 92, 'harmony' => 94, 'career' => 94, 'protection' => 98],
                'remedy_items' => ['ป้ายบ้านเลขที่เกรดพรีเมียมสีทอง', 'พระพุทธรูปหรือองค์ท้าวเวสสุวรรณคุ้มครองบ้าน', 'ต้นไม้มงคลเสริมบารมีหน้าบ้าน'],
            ],
        ];

        return $map[$root] ?? $map[9];
    }

    private function getFullSumMeaning(int $sum): array
    {
        $excellent = [
            1 => ['ผู้นำและบารมี', 'ส่งเสริมความเป็นผู้นำและความโดดเด่นให้เจ้าบ้าน'],
            4 => ['ค้าขายเจรจาคล่อง', 'เปิดรับลูกค้าและโอกาสทางธุรกิจได้อย่างราบรื่น'],
            5 => ['ร่มเย็นและผู้ใหญ่อุปถัมภ์', 'อยู่แล้วสุขสงบ มีผู้ใหญ่คอยช่วยเหลือเกื้อกูล'],
            6 => ['มั่งคั่งและมีความสุข', 'ดึงดูดทรัพย์สินและบรรยากาศอบอุ่นในครอบครัว'],
            9 => ['ก้าวหน้าและแคล้วคลาด', 'สิ่งศักดิ์สิทธิ์คุ้มครอง มีเกณฑ์รับโชคลาภสม่ำเสมอ'],
            14 => ['สติปัญญาและการงานมั่นคง', 'คนในบ้านมีหลักการ การงานและฐานะเติบโตมั่นคง'],
            15 => ['มหาเสน่ห์และโชคลาภ', 'ผลรวมยอดนิยม อยู่แล้วมีคนเมตตา เงินทองคล่องมือ'],
            19 => ['เกียรติยศและความสำเร็จ', 'หนุนนำความสำเร็จระดับสูงและชื่อเสียงให้ครอบครัว'],
            24 => ['สมบูรณ์พูนสุขและโภคทรัพย์', 'ผลรวมระดับเศรษฐี ค้าขายร่ำรวย อุดมด้วยมิตรและทรัพย์สิน'],
            36 => ['ความรัก การเงิน และความสำเร็จ', 'สมหวังทั้งด้านครอบครัวและฐานะการเงิน'],
            41 => ['ปัญญาเฉียบแหลมและก้าวหน้า', 'เหมาะกับบ้านนักธุรกิจและผู้ที่ต้องการเติบโตไว'],
            42 => ['เมตตามหานิยมและโชคลาภ', 'มีผู้ใหญ่เอ็นดู ค้าขายได้กำไรดีและมีคนช่วยเหลือ'],
            45 => ['เทพีแห่งโชคและความสำเร็จสูงสุด', 'ผลรวมมงคลระดับพรีเมียม อยู่แล้วร่มเย็นและมีโชคใหญ่'],
            51 => ['ความสุขสมบูรณ์และมั่งคั่ง', 'ชีวิตสมดุล มีทั้งความอบอุ่นและทรัพย์สินพอกพูน'],
            54 => ['ดาวแห่งความสำเร็จรอบด้าน', 'การงานและธุรกิจของคนในบ้านเติบโตอย่างมั่นคง'],
            55 => ['สุขุม มั่นคง แคล้วคลาดสูงสุด', 'บ้านอยู่เย็นเป็นสุข ปราศจากเรื่องเดือดร้อน'],
            56 => ['คู่ทรัพย์คู่โชคระดับเศรษฐี', 'สุดยอดผลรวมด้านการเงิน เงินทองไหลเข้าบ้านไม่ขาดสาย'],
            59 => ['สิ่งศักดิ์สิทธิ์คุ้มครองและบารมีสูง', 'แคล้วคลาดปลอดภัย มีเกณฑ์ได้โชคลาภแบบไม่คาดฝัน'],
        ];

        if (isset($excellent[$sum])) {
            return ['score' => 92, 'level' => 'excellent', 'title' => $excellent[$sum][0], 'meaning' => $excellent[$sum][1]];
        }

        $bad = [
            13 => ['ระวังการเปลี่ยนแปลงกะทันหัน', 'ควรจัดบ้านให้โปร่งสว่างและเสริมวัตถุมงคลแคล้วคลาด'],
            17 => ['ภาระหนักและความเครียด', 'อาจมีรายจ่ายเรื่องบ้านหรือภาระครอบครัวสูง ควรเสริมเคล็ดการเงิน'],
            27 => ['ระวังค่าซ่อมบำรุงและอารมณ์', 'ควรตรวจเช็กระบบน้ำไฟสม่ำเสมอและเสริมธาตุน้ำให้บ้านเย็น'],
            30 => ['ความใจร้อนและเหตุไม่คาดฝัน', 'ควรมีสติและหลีกเลี่ยงการโต้เถียงภายในบ้าน'],
            33 => ['พลังธาตุไฟสูง', 'ควรจัดมุมต้นไม้หรือน้ำพุช่วยปรับสมดุลให้บ้านร่มเย็น'],
            37 => ['เหน็ดเหนื่อยต้องฝ่าฟัน', 'สร้างตัวได้แต่ต้องลงแรงหนัก ควรหมั่นทำบุญเสริมดวงบ้าน'],
        ];

        if (isset($bad[$sum])) {
            return ['score' => 50, 'level' => 'bad', 'title' => $bad[$sum][0], 'meaning' => $bad[$sum][1]];
        }

        return [
            'score' => 76,
            'level' => 'good',
            'title' => "ผลรวมเลขศาสตร์ {$sum}",
            'meaning' => 'พลังงานโดยรวมอยู่ในเกณฑ์ดี สมดุล เหมาะกับการอยู่อาศัยและสร้างฐานะอย่างค่อยเป็นค่อยไป',
        ];
    }

    private function calculateGrade(int $score, int $badCount): array
    {
        if ($score >= 88 && $badCount === 0) {
            return [
                'grade' => 'A+',
                'title' => 'บ้านเลขที่มหาเศรษฐี (มงคลระดับสูงสุด)',
                'summary' => 'พลังงานบ้านเลขที่สมบูรณ์แบบ ส่งเสริมทั้งความมั่งคั่ง ความร่มเย็นในครอบครัว และมีสิ่งศักดิ์สิทธิ์คุ้มครอง',
            ];
        }
        if ($score >= 78) {
            return [
                'grade' => 'A',
                'title' => 'บ้านเลขที่มงคล อยู่แล้วร่มเย็นและร่ำรวย (ดีมาก)',
                'summary' => 'ภาพรวมพลังเลขศาสตร์ดีมาก เหมาะทั้งอยู่อาศัยและทำมาค้าขาย เสริมโชคลาภและความมั่นคงให้เจ้าบ้าน',
            ];
        }
        if ($score >= 68) {
            return [
                'grade' => 'B+',
                'title' => 'บ้านเลขที่ดีมีพลังหนุน (ค่อนข้างดี)',
                'summary' => 'มีพลังมงคลช่วยประคับประคองครอบครัวและการงาน หากเสริมฮวงจุ้ยบางจุดเพิ่มจะยิ่งเปิดรับทรัพย์ได้ดีขึ้น',
            ];
        }
        if ($score >= 56) {
            return [
                'grade' => 'B',
                'title' => 'บ้านเลขที่ปานกลาง (ควรเสริมฮวงจุ้ยปรับสมดุล)',
                'summary' => 'มีทั้งพลังดีและจุดที่ทำให้เหนื่อยหรือเก็บเงินไม่ค่อยอยู่ แนะนำปรับแสงสว่างและวางของเสริมฮวงจุ้ยหน้าบ้าน',
            ];
        }

        return [
            'grade' => 'C',
            'title' => 'ควรแก้เคล็ดและปรับฮวงจุ้ยเสริมสิริมงคล',
            'summary' => 'พบคู่เลขหรือผลรวมที่พลังค่อนข้างร้อน แนะนำเสริมธาตุน้ำ/ต้นไม้มงคล ปรับป้ายบ้านเลขที่ให้เด่นชัด และทำบุญบ้านเป็นประจำ',
        ];
    }

    private function buildRemedy(int $rootDigit, array $rootMeta, array $badPairs, string $houseType): array
    {
        $uniqueBad = array_values(array_unique($badPairs));
        $typeTip = match ($houseType) {
            'condo' => 'สำหรับคอนโดมิเนียม แนะนำติดแผ่นทองมงคลหรือป้ายเลขห้องให้สะอาดสะอ้าน และวางต้นไม้มงคลขนาดเล็กบริเวณระเบียงหรือโต๊ะทำงาน',
            'commercial' => 'สำหรับอาคารพาณิชย์/ร้านค้า ป้ายบ้านเลขที่และหน้าร้านต้องสว่างและมองเห็นชัดเจน เพื่อเปิดทางรับทรัพย์และลูกค้า',
            'townhome' => 'สำหรับทาวน์โฮม แนะนำดูแลหน้าบ้านให้โล่ง ไม่มีของวางขวางประตู เพื่อเปิดกระแสชี่และโชคลาภเข้าบ้าน',
            default => 'สำหรับบ้านเดี่ยว แนะนำดูแลรั้ว ป้ายบ้านเลขที่ และไฟหน้าบ้านให้สว่างเสมอ เพื่อเสริมบารมีและรับทรัพย์เข้าสู่ตัวบ้าน',
        };

        return [
            'has_caution' => !empty($uniqueBad) || in_array($rootDigit, [3, 7], true),
            'headline' => !empty($uniqueBad)
                ? 'แนวทางแก้เคล็ดคู่เลข (' . implode(', ', $uniqueBad) . ') และเสริมฮวงจุ้ยบ้าน'
                : 'แนวทางเสริมฮวงจุ้ยและเปิดรับทรัพย์ให้บ้านเลขที่นี้ปังยิ่งขึ้น',
            'detail' => $typeTip,
            'recommended_items' => $rootMeta['remedy_items'] ?? [],
        ];
    }

    private function deriveLuckyNumbers(string $normalized, string $frontPart, ?string $backPart, int $fullSum, array $goodPairs): array
    {
        $twoDigits = [];

        if ($backPart !== null && $backPart !== '') {
            $twoDigits[] = str_pad(substr($backPart, -2), 2, '0', STR_PAD_LEFT);
        }
        if (strlen($frontPart) >= 2) {
            $f2 = substr($frontPart, -2);
            if (!in_array($f2, $twoDigits, true)) {
                $twoDigits[] = $f2;
            }
        } else {
            $f2 = str_pad($frontPart, 2, '0', STR_PAD_LEFT);
            if (!in_array($f2, $twoDigits, true)) {
                $twoDigits[] = $f2;
            }
        }

        foreach ($goodPairs as $gp) {
            if (!in_array($gp, $twoDigits, true)) {
                $twoDigits[] = $gp;
            }
        }

        $sumTwo = str_pad((string) ($fullSum % 100), 2, '0', STR_PAD_LEFT);
        if (!in_array($sumTwo, $twoDigits, true)) {
            $twoDigits[] = $sumTwo;
        }

        $twoDigits = array_slice($twoDigits, 0, 4);

        $digitsOnly = str_replace('/', '', $normalized);
        $threeDigits = [];
        if (strlen($digitsOnly) >= 3) {
            $threeDigits[] = substr($digitsOnly, -3);
            if (strlen($digitsOnly) >= 4) {
                $frontThree = substr($digitsOnly, 0, 3);
                if (!in_array($frontThree, $threeDigits, true)) {
                    $threeDigits[] = $frontThree;
                }
            }
        } else {
            $threeDigits[] = str_pad($digitsOnly . ($fullSum % 10), 3, '0', STR_PAD_LEFT);
        }

        $matchingSourcesCount = 0;
        try {
            $latestDrawDate = LotteryNumber::max('draw_date');
            if ($latestDrawDate && !empty($twoDigits)) {
                $matchingSourcesCount = LotteryNumber::where('draw_date', $latestDrawDate)
                    ->whereIn('two_digit', $twoDigits)
                    ->count();
            }
        } catch (\Throwable $e) {
            $matchingSourcesCount = 0;
        }

        return [
            'two_digits' => $twoDigits,
            'three_digits' => array_slice($threeDigits, 0, 2),
            'matching_sources_count' => $matchingSourcesCount,
        ];
    }

    private function getLevelLabel(string $level): string
    {
        return match ($level) {
            'excellent' => 'มงคลสูงสุด',
            'good' => 'มงคลดีมาก',
            'neutral' => 'สมดุลปานกลาง',
            default => 'ควรระวังและเสริมเคล็ด',
        };
    }
}
