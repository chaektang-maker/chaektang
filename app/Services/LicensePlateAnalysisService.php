<?php

namespace App\Services;

use App\Models\LotteryNumber;

class LicensePlateAnalysisService
{
    public function __construct(
        private readonly PhoneNumberAnalysisService $phoneService
    ) {}

    /**
     * ตารางแปลงพยัญชนะไทยเป็นค่าตัวเลข (มาตรฐานเลขศาสตร์ป้ายทะเบียนมงคล)
     */
    private const CHAR_VALUES = [
        'ก' => 1, 'ด' => 1, 'ถ' => 1, 'ท' => 1, 'ภ' => 1,
        'ข' => 2, 'ช' => 2, 'บ' => 2, 'ป' => 2, 'ง' => 2,
        'ฆ' => 3, 'ต' => 3, 'ฒ' => 3, 'ฑ' => 3,
        'ค' => 4, 'ธ' => 4, 'ร' => 4, 'ญ' => 4, 'ษ' => 4,
        'ฉ' => 5, 'ณ' => 5, 'ฌ' => 5, 'น' => 5, 'ม' => 5, 'ห' => 5, 'ฮ' => 5, 'ฎ' => 5, 'ฬ' => 5,
        'จ' => 6, 'ล' => 6, 'ว' => 6, 'อ' => 6,
        'ซ' => 7, 'ศ' => 7, 'ส' => 7,
        'ย' => 8, 'พ' => 8, 'ฟ' => 8, 'ผ' => 8, 'ฝ' => 8,
        'ฏ' => 9, 'ฐ' => 9,
    ];

    /**
     * ข้อมูลอักษรกาลกิณีและสีรถถูกโฉลกประจำวันเกิด (8 วันตามโหราศาสตร์ไทย)
     */
    public static function birthDayOptions(): array
    {
        return [
            'sunday' => [
                'label' => 'วันอาทิตย์',
                'forbidden_chars' => ['ศ', 'ษ', 'ส', 'ห', 'ฬ', 'ฮ'],
                'good_colors' => ['แดง', 'เขียว', 'ดำ', 'ขาว', 'บรอนซ์ทอง'],
                'bad_colors' => ['น้ำเงิน', 'ฟ้า'],
                'recommended_sums' => [9, 14, 15, 19, 24, 36, 45, 51, 59],
            ],
            'monday' => [
                'label' => 'วันจันทร์',
                'forbidden_chars' => ['อ'],
                'good_colors' => ['ขาว', 'เหลือง', 'ดำ', 'ม่วง', 'เขียว', 'ฟ้า'],
                'bad_colors' => ['แดง'],
                'recommended_sums' => [14, 15, 24, 36, 41, 42, 45, 54, 56],
            ],
            'tuesday' => [
                'label' => 'วันอังคาร',
                'forbidden_chars' => ['ก', 'ข', 'ค', 'ฆ', 'ง'],
                'good_colors' => ['ชมพู', 'แดง', 'ดำ', 'เทา', 'น้ำตาล', 'ทอง'],
                'bad_colors' => ['ขาว', 'เหลือง', 'ครีม'],
                'recommended_sums' => [9, 15, 24, 36, 41, 45, 51, 56, 59],
            ],
            'wednesday_day' => [
                'label' => 'วันพุธ (กลางวัน)',
                'forbidden_chars' => ['จ', 'ฉ', 'ช', 'ซ', 'ฌ', 'ญ'],
                'good_colors' => ['เขียว', 'ขาว', 'เหลือง', 'ฟ้า', 'น้ำเงิน', 'ทอง'],
                'bad_colors' => ['ชมพู', 'แสด'],
                'recommended_sums' => [14, 15, 24, 32, 41, 42, 45, 51, 56],
            ],
            'wednesday_night' => [
                'label' => 'วันพุธ (กลางคืน)',
                'forbidden_chars' => ['บ', 'ป', 'ผ', 'ฝ', 'พ', 'ฟ', 'ภ', 'ม'],
                'good_colors' => ['เทา', 'ดำ', 'ขาว', 'น้ำตาล', 'แดง', 'ชมพู'],
                'bad_colors' => ['ส้ม', 'เหลือง', 'ทอง'],
                'recommended_sums' => [9, 14, 15, 24, 36, 45, 54, 59, 63],
            ],
            'thursday' => [
                'label' => 'วันพฤหัสบดี',
                'forbidden_chars' => ['ด', 'ต', 'ถ', 'ท', 'ธ', 'น'],
                'good_colors' => ['ส้ม', 'ทอง', 'แดง', 'ขาว', 'เขียว', 'ฟ้า'],
                'bad_colors' => ['ดำ', 'ม่วง'],
                'recommended_sums' => [9, 14, 15, 19, 24, 41, 45, 51, 55, 59],
            ],
            'friday' => [
                'label' => 'วันศุกร์',
                'forbidden_chars' => ['ย', 'ร', 'ล', 'ว'],
                'good_colors' => ['ฟ้า', 'น้ำเงิน', 'ชมพู', 'ขาว', 'แดง', 'ทอง'],
                'bad_colors' => ['เทา', 'ดำ', 'น้ำตาล'],
                'recommended_sums' => [14, 15, 24, 36, 42, 45, 54, 56, 63],
            ],
            'saturday' => [
                'label' => 'วันเสาร์',
                'forbidden_chars' => ['ฎ', 'ฏ', 'ฐ', 'ฑ', 'ฒ', 'ณ'],
                'good_colors' => ['ดำ', 'ม่วง', 'แดง', 'น้ำเงิน', 'ฟ้า', 'ทอง'],
                'bad_colors' => ['เขียว'],
                'recommended_sums' => [9, 15, 19, 24, 36, 41, 45, 51, 59],
            ],
        ];
    }

    /**
     * วิเคราะห์ป้ายทะเบียนรถยนต์/จักรยานยนต์ ตามหลักเลขศาสตร์ไทย
     */
    public function analyze(
        string $rawPrefix,
        string $rawDigits,
        string $province = 'กรุงเทพมหานคร',
        ?string $birthDay = null
    ): array {
        $prefix = preg_replace('/\s+/u', '', trim($rawPrefix)) ?? '';
        $digits = preg_replace('/\D/', '', trim($rawDigits)) ?? '';
        $province = trim($province) !== '' ? trim($province) : 'กรุงเทพมหานคร';

        if ($digits === '' || strlen($digits) > 4) {
            return [
                'success' => false,
                'error' => 'กรุณากรอกหมายเลขทะเบียน 1–4 หลักให้ถูกต้อง (เช่น 9, 99, 889 หรือ 5999)',
            ];
        }

        // ตรวจสอบว่าหมวดอักษร (ถ้ากรอก) มีเฉพาะตัวเลขนำหน้า 0-9 และพยัญชนะไทย
        if ($prefix !== '' && !preg_match('/^[0-9]?[ก-ฮ]{1,3}$/u', $prefix)) {
            return [
                'success' => false,
                'error' => 'หมวดอักษรไม่ถูกต้อง กรุณากรอกเป็นตัวอักษรไทย เช่น 1กก, กข หรือ 9กฮ',
            ];
        }

        // 1. แปลงหมวดอักษรเป็นตัวเลขทีละตัวเพื่อแสดงวิธีคิดอย่างโปร่งใส
        $prefixChars = $prefix !== '' ? preg_split('//u', $prefix, -1, PREG_SPLIT_NO_EMPTY) : [];
        $prefixBreakdown = [];
        $prefixSum = 0;

        foreach ($prefixChars as $ch) {
            if (ctype_digit($ch)) {
                $val = (int) $ch;
                $prefixBreakdown[] = ['char' => $ch, 'value' => $val, 'is_digit' => true];
                $prefixSum += $val;
            } elseif (isset(self::CHAR_VALUES[$ch])) {
                $val = self::CHAR_VALUES[$ch];
                $prefixBreakdown[] = ['char' => $ch, 'value' => $val, 'is_digit' => false];
                $prefixSum += $val;
            }
        }

        // 2. คำนวณผลรวมเฉพาะตัวเลข และ ผลรวมทั้งหมด (อักษร + ตัวเลข)
        $digitChars = str_split($digits);
        $digitsSum = array_sum(array_map('intval', $digitChars));
        $totalSum = $prefixSum + $digitsSum;

        $digitsSumMeta = $this->getSumMeaning($digitsSum);
        $totalSumMeta = $this->getSumMeaning($totalSum);

        // 3. ตรวจอักษรกาลกิณีประจำวันเกิด + สีรถถูกโฉลก
        $birthDayOptions = self::birthDayOptions();
        $birthDayInfo = null;
        $forbiddenFound = [];

        if ($birthDay && isset($birthDayOptions[$birthDay])) {
            $dayData = $birthDayOptions[$birthDay];
            foreach ($prefixChars as $ch) {
                if (in_array($ch, $dayData['forbidden_chars'], true)) {
                    $forbiddenFound[] = $ch;
                }
            }
            $forbiddenFound = array_values(array_unique($forbiddenFound));

            $birthDayInfo = [
                'key' => $birthDay,
                'label' => $dayData['label'],
                'forbidden_chars' => $dayData['forbidden_chars'],
                'forbidden_found' => $forbiddenFound,
                'has_forbidden' => !empty($forbiddenFound),
                'good_colors' => $dayData['good_colors'],
                'bad_colors' => $dayData['bad_colors'],
                'recommended_sums' => $dayData['recommended_sums'],
            ];
        }

        // 4. ผ่าคู่เลขภายในหมายเลขทะเบียน (ดึงจากฐานตำราคู่เลข 00-99 เดียวกับเบอร์มงคล)
        $pairsAnalysis = [];
        $badPairs = [];
        $goodPairs = [];
        $pairScoreSum = 0.0;
        $aspectTotals = ['wealth' => 0.0, 'career' => 0.0, 'safety' => 0.0, 'charm' => 0.0];

        if (strlen($digits) >= 2) {
            $pairCount = strlen($digits) - 1;
            for ($i = 0; $i < $pairCount; $i++) {
                $pairStr = substr($digits, $i, 2);
                $meta = $this->phoneService->getPairMeaning($pairStr);

                $pairScoreSum += $meta['score'];
                $aspectTotals['wealth'] += $meta['aspects']['wealth'];
                $aspectTotals['career'] += $meta['aspects']['career'];
                $aspectTotals['safety'] += $meta['aspects']['health'];
                $aspectTotals['charm'] += $meta['aspects']['charm'];

                if ($meta['level'] === 'bad') {
                    $badPairs[] = $pairStr;
                } elseif (in_array($meta['level'], ['excellent', 'good'], true)) {
                    $goodPairs[] = $pairStr;
                }

                $pairsAnalysis[] = [
                    'position' => $i + 1,
                    'pair' => $pairStr,
                    'title' => $meta['title'],
                    'meaning' => $meta['meaning'],
                    'level' => $meta['level'],
                    'level_label' => $this->getLevelLabel($meta['level']),
                    'score' => $meta['score'],
                ];
            }
        }

        // 5. ตรวจจับรูปแบบป้ายพิเศษ (เลขตอง, เลขโฟร์, เลขเรียง, เลขคู่หาบ, เลขหลักเดียว)
        $specialPattern = $this->detectSpecialPattern($digits);

        // 6. คำนวณคะแนนรวมและพลัง 4 ด้าน
        $pairAvgScore = count($pairsAnalysis) > 0
            ? ($pairScoreSum / count($pairsAnalysis))
            : (float) $digitsSumMeta['score'];

        if ($prefix !== '') {
            // มีทั้งหมวดอักษรและตัวเลข: คู่เลข 45% + ผลรวมทั้งหมด 30% + ผลรวมตัวเลข 25%
            $overallScore = (int) round(
                ($pairAvgScore * 0.45) +
                ($totalSumMeta['score'] * 0.30) +
                ($digitsSumMeta['score'] * 0.25)
            );
        } else {
            // มีเฉพาะตัวเลข: คู่เลข 55% + ผลรวมตัวเลข 45%
            $overallScore = (int) round(($pairAvgScore * 0.55) + ($digitsSumMeta['score'] * 0.45));
        }

        // โบนัสเล็กน้อยสำหรับป้ายรูปแบบหายาก (เลขตอง/โฟร์/หลักเดียว)
        if ($specialPattern) {
            $overallScore = min(99, $overallScore + $specialPattern['bonus']);
        }

        // หักคะแนนหากพบอักษรกาลกิณีประจำวันเกิด
        if (!empty($forbiddenFound)) {
            $overallScore = max(32, $overallScore - (count($forbiddenFound) * 10));
        }

        $overallScore = max(25, min(99, $overallScore));

        $pairDivisor = max(1, count($pairsAnalysis));
        $baseAspect = $digitsSumMeta['score'];
        $aspects = [
            'wealth' => (int) max(25, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['wealth'] / $pairDivisor * 0.7 + $totalSumMeta['score'] * 0.3) : $baseAspect))),
            'career' => (int) max(25, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['career'] / $pairDivisor * 0.7 + $totalSumMeta['score'] * 0.3) : $baseAspect))),
            'safety' => (int) max(25, min(99, round(
                (count($pairsAnalysis) > 0 ? ($aspectTotals['safety'] / $pairDivisor * 0.7 + $digitsSumMeta['score'] * 0.3) : $baseAspect)
                - (!empty($forbiddenFound) ? 12 : 0)
            ))),
            'charm' => (int) max(25, min(99, round(count($pairsAnalysis) > 0 ? ($aspectTotals['charm'] / $pairDivisor * 0.7 + $totalSumMeta['score'] * 0.3) : $baseAspect))),
        ];

        $gradeInfo = $this->calculateGrade($overallScore, count($badPairs), count($forbiddenFound));
        $luckyNumbers = $this->deriveLuckyNumbers($digits, $digitsSum, $totalSum, $goodPairs);
        $remedyAdvice = $this->buildAdvice($gradeInfo['grade'], $badPairs, $forbiddenFound, $birthDayInfo);

        return [
            'success' => true,
            'plate' => [
                'prefix' => $prefix,
                'digits' => $digits,
                'province' => $province,
                'display' => trim($prefix . ' ' . $digits),
            ],
            'overall_score' => $overallScore,
            'grade' => $gradeInfo['grade'],
            'grade_title' => $gradeInfo['title'],
            'grade_summary' => $gradeInfo['summary'],
            'grade_color' => $gradeInfo['color'],
            'special_pattern' => $specialPattern,
            'prefix_breakdown' => $prefixBreakdown,
            'prefix_sum' => $prefixSum,
            'digits_sum' => [
                'value' => $digitsSum,
                'score' => $digitsSumMeta['score'],
                'level' => $digitsSumMeta['level'],
                'level_label' => $this->getLevelLabel($digitsSumMeta['level']),
                'title' => $digitsSumMeta['title'],
                'meaning' => $digitsSumMeta['meaning'],
            ],
            'total_sum' => [
                'value' => $totalSum,
                'score' => $totalSumMeta['score'],
                'level' => $totalSumMeta['level'],
                'level_label' => $this->getLevelLabel($totalSumMeta['level']),
                'title' => $totalSumMeta['title'],
                'meaning' => $totalSumMeta['meaning'],
            ],
            'birth_day_info' => $birthDayInfo,
            'aspects' => $aspects,
            'pairs' => $pairsAnalysis,
            'good_pairs_count' => count($goodPairs),
            'bad_pairs_count' => count($badPairs),
            'lucky_numbers' => $luckyNumbers,
            'advice' => $remedyAdvice,
        ];
    }

    /**
     * ตรวจจับรูปแบบเลขทะเบียนสวย/ประมูล
     */
    private function detectSpecialPattern(string $digits): ?array
    {
        $len = strlen($digits);

        if ($len === 1) {
            return [
                'badge' => 'เลขตัวเดียว • ระดับมหาเศรษฐี',
                'description' => 'ทะเบียนเลขตัวเดียวหายากมาก เสริมบารมี ความโดดเด่น และความเป็นผู้นำสูงสุด',
                'bonus' => 6,
            ];
        }

        if ($len === 4 && count(array_unique(str_split($digits))) === 1) {
            return [
                'badge' => 'เลขโฟร์ • 4 ตัวเหมือน',
                'description' => 'ทะเบียนประมูลระดับพรีเมียม สะท้อนความมั่งคั่ง เสถียรภาพ และพลังตัวเลขที่ทรงอิทธิพลชัดเจน',
                'bonus' => 6,
            ];
        }

        if ($len === 3 && count(array_unique(str_split($digits))) === 1) {
            return [
                'badge' => 'เลขตอง • 3 ตัวเหมือน',
                'description' => 'ทะเบียนเลขตองยอดนิยม จดจำง่าย เสริมพลังความสำเร็จและบารมีให้เจ้าของรถ',
                'bonus' => 5,
            ];
        }

        if ($len === 4 && $digits[0] === $digits[1] && $digits[2] === $digits[3]) {
            return [
                'badge' => 'เลขคู่เหมือน (AABB)',
                'description' => 'รูปแบบตัวเลขสมดุล สวยงาม มีความเป็นระเบียบ ส่งเสริมความมั่นคงคู่กันทั้งงานและเงิน',
                'bonus' => 3,
            ];
        }

        if ($len === 4 && $digits[0] === $digits[3] && $digits[1] === $digits[2]) {
            return [
                'badge' => 'เลขหาบมงคล (ABBA)',
                'description' => 'เลขหาบสมมาตรตามตำราไทย เชื่อว่าช่วยโอบอุ้มทรัพย์สินและคุ้มครองการเดินทางให้ราบรื่น',
                'bonus' => 3,
            ];
        }

        if ($len === 4 && $digits[0] === $digits[2] && $digits[1] === $digits[3]) {
            return [
                'badge' => 'เลขสลับ (ABAB)',
                'description' => 'จังหวะตัวเลขคล้องจอง โดดเด่น เสริมความคล่องตัวด้านการเจรจาและการค้าขาย',
                'bonus' => 3,
            ];
        }

        if ($len >= 3) {
            $arr = array_map('intval', str_split($digits));
            $isAsc = true;
            $isDesc = true;
            for ($i = 1; $i < $len; $i++) {
                if ($arr[$i] !== $arr[$i - 1] + 1) $isAsc = false;
                if ($arr[$i] !== $arr[$i - 1] - 1) $isDesc = false;
            }
            if ($isAsc || $isDesc) {
                return [
                    'badge' => $isAsc ? 'เลขเรียงขาขึ้น' : 'เลขเรียงมงคล',
                    'description' => $isAsc
                        ? 'ตัวเลขเรียงลำดับเพิ่มขึ้น สื่อถึงความเจริญก้าวหน้าและฐานะที่เติบโตต่อเนื่อง'
                        : 'ตัวเลขเรียงลำดับสวยงาม จดจำง่าย เป็นที่ต้องการในตลาดป้ายทะเบียนสวย',
                    'bonus' => 4,
                ];
            }
        }

        return null;
    }

    /**
     * ถอดรหัสเลขนำโชคจากทะเบียนรถ พร้อมเช็กว่าชนกับสำนักหวยงวดล่าสุดกี่สำนัก
     */
    private function deriveLuckyNumbers(string $digits, int $digitsSum, int $totalSum, array $goodPairs): array
    {
        $twoDigits = [];

        if (strlen($digits) >= 2) {
            $twoDigits[] = substr($digits, -2);
        } else {
            $twoDigits[] = str_pad($digits, 2, '0', STR_PAD_LEFT);
        }

        if (strlen($digits) === 4) {
            $frontTwo = substr($digits, 0, 2);
            if (!in_array($frontTwo, $twoDigits, true)) {
                $twoDigits[] = $frontTwo;
            }
        }

        foreach ($goodPairs as $gp) {
            if (!in_array($gp, $twoDigits, true)) {
                $twoDigits[] = $gp;
            }
        }

        $sumTwo = str_pad((string) ($totalSum % 100), 2, '0', STR_PAD_LEFT);
        if (!in_array($sumTwo, $twoDigits, true)) {
            $twoDigits[] = $sumTwo;
        }

        $twoDigits = array_slice($twoDigits, 0, 4);

        $threeDigits = [];
        if (strlen($digits) >= 3) {
            $threeDigits[] = substr($digits, -3);
            if (strlen($digits) === 4) {
                $frontThree = substr($digits, 0, 3);
                if (!in_array($frontThree, $threeDigits, true)) {
                    $threeDigits[] = $frontThree;
                }
            }
        } else {
            $threeDigits[] = str_pad($digits . ($totalSum % 10), 3, '0', STR_PAD_LEFT);
        }

        // เช็กว่าเลข 2 ตัวจากทะเบียนรถ ชนกับแนวทางสำนักในงวดล่าสุดกี่สำนัก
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

    private function calculateGrade(int $score, int $badCount, int $forbiddenCount): array
    {
        if ($score >= 88 && $badCount === 0 && $forbiddenCount === 0) {
            return [
                'grade' => 'A+',
                'title' => 'ป้ายทะเบียนมหาเศรษฐี (มงคลระดับสูงสุด)',
                'summary' => 'พลังตัวเลขและผลรวมส่งเสริมครบทั้งโชคลาภ บารมี ความก้าวหน้า และแคล้วคลาดปลอดภัย ปลอดอักษรกาลกิณี',
                'color' => 'emerald',
            ];
        }
        if ($score >= 78 && $forbiddenCount === 0) {
            return [
                'grade' => 'A',
                'title' => 'ป้ายทะเบียนมงคลเสริมทรัพย์และเดินทางปลอดภัย (ดีมาก)',
                'summary' => 'ภาพรวมพลังตัวเลขอยู่ในเกณฑ์ดีมาก เหมาะทั้งขับขี่ใช้งานประจำและเสริมโชคลาภด้านการค้าขาย',
                'color' => 'green',
            ];
        }
        if ($score >= 68) {
            return [
                'grade' => 'B+',
                'title' => 'ป้ายทะเบียนดีมีพลังหนุน (ค่อนข้างดี)',
                'summary' => 'มีพลังเลขมงคลช่วยประคับประคองการงานและการเดินทาง อาจมีบางจุดที่แนะนำให้เสริมเคล็ดเพิ่มเติม',
                'color' => 'blue',
            ];
        }
        if ($score >= 56) {
            return [
                'grade' => 'B',
                'title' => 'ป้ายทะเบียนปานกลาง (ดีสลับระวัง)',
                'summary' => 'มีทั้งเลขมงคลและจุดที่ควรระมัดระวังด้านอารมณ์หรือค่าใช้จ่ายเรื่องรถ แนะนำให้ขับขี่อย่างมีสติและเสริมวัตถุมงคลหน้ารถ',
                'color' => 'amber',
            ];
        }

        return [
            'grade' => 'C',
            'title' => 'ควรเสริมเคล็ดหรือพิจารณาเปลี่ยนป้ายทะเบียนใหม่',
            'summary' => 'พบคู่เลขหรืออักษรกาลกิณีที่อาจส่งผลให้จุกจิกเรื่องการซ่อมบำรุงหรือขัดโชคลาภ แนะนำแก้เคล็ดหรือเลือกป้ายทะเบียนมงคลผลรวมดีแทน',
            'color' => 'orange',
        ];
    }

    private function buildAdvice(string $grade, array $badPairs, array $forbiddenFound, ?array $birthDayInfo): array
    {
        $needsUpgrade = in_array($grade, ['B', 'C'], true) || !empty($forbiddenFound) || !empty($badPairs);
        $issues = [];

        if (!empty($forbiddenFound)) {
            $issues[] = 'พบอักษรกาลกิณีประจำ' . ($birthDayInfo['label'] ?? 'วันเกิด') . ': ' . implode(', ', $forbiddenFound);
        }
        if (!empty($badPairs)) {
            $issues[] = 'พบคู่เลขที่ควรระวังในป้าย: ' . implode(', ', array_unique($badPairs));
        }

        if (!$needsUpgrade) {
            return [
                'needs_upgrade' => false,
                'headline' => 'ป้ายทะเบียนนี้พลังงานมงคลสมบูรณ์ เหมาะเป็นรถคู่บารมี',
                'detail' => 'ไม่มีคู่เลขเสียและปลอดอักษรกาลกิณี สามารถใช้งานได้อย่างสบายใจ หมั่นดูแลรักษารถให้สะอาดและบูชาพระเครื่องหรือวัตถุมงคลหน้ารถเพื่อเสริมสิริมงคลยิ่งขึ้น',
                'issues' => [],
            ];
        }

        $recSums = $birthDayInfo ? implode(', ', array_slice($birthDayInfo['recommended_sums'], 0, 6)) : '9, 14, 15, 24, 36, 45';

        return [
            'needs_upgrade' => true,
            'headline' => 'คำแนะนำเสริมสิริมงคลและแนวทางเลือกป้ายทะเบียน',
            'detail' => "หากยังไม่สะดวกเปลี่ยนป้าย แนะนำให้แก้เคล็ดด้วยการบูชาพระเครื่องสายเมตตาแคล้วคลาดไว้หน้ารถ และขับขี่ด้วยความไม่ประมาท หรือหากกำลังมองหาป้ายใหม่ แนะนำเลือกป้ายที่มีผลรวมมงคล ({$recSums}) และปลอดอักษรกาลกิณีประจำวันเกิด",
            'issues' => $issues,
        ];
    }

    private function getLevelLabel(string $level): string
    {
        return match ($level) {
            'excellent' => 'มงคลสูงสุด',
            'good' => 'มงคลดีมาก',
            'neutral' => 'สมดุลปานกลาง',
            default => 'ควรระวัง',
        };
    }

    /**
     * ความหมายผลรวมเลขศาสตร์ป้ายทะเบียน (1 - 65+)
     */
    private function getSumMeaning(int $sum): array
    {
        $excellentSums = [
            1 => ['ผู้นำและบารมี', 'มีความเป็นผู้นำ โดดเด่น มั่นใจ เดินทางไปไหนมีคนเกรงใจและให้เกียรติ'],
            4 => ['เจรจาค้าขายคล่องตัว', 'เหมาะกับรถใช้งานธุรกิจ เจรจาปิดดีลง่าย ติดต่อประสานงานราบรื่น'],
            5 => ['มีสติปัญญาและผู้ใหญ่อุปถัมภ์', 'ขับขี่แคล้วคลาด ปลอดภัย มีผู้ใหญ่คอยช่วยเหลือสนับสนุนเสมอ'],
            6 => ['เสน่ห์และการเงินคล่องมือ', 'ดึงดูดทรัพย์สิน โชคลาภ และความสุขสบายในการเดินทาง'],
            9 => ['แคล้วคลาดปลอดภัย สิ่งศักดิ์สิทธิ์คุ้มครอง', 'เลขยอดนิยมอันดับ 1 ของป้ายทะเบียน เดินทางปลอดภัย มีโชคลาภก้อนใหญ่'],
            14 => ['สติปัญญาดี การงานมั่นคง', 'ส่งเสริมความสำเร็จด้านหน้าที่การงาน มีหลักการ ตัดสินใจแม่นยำ'],
            15 => ['มหาเสน่ห์ โชคลาภ และผู้ใหญ่อุปถัมภ์', 'ผลรวมยอดมงคลระดับท็อป มีคนเมตตาช่วยเหลือ การเงินคล่องตัว ขับขี่ปลอดภัย'],
            19 => ['ความสำเร็จและเกียรติยศ', 'หนุนนำให้ประสบความสำเร็จสูง มีบารมีและชื่อเสียง เหมาะกับผู้บริหารและเจ้าของกิจการ'],
            24 => ['สมบูรณ์พูนสุข มหานิยมและโชคลาภ', 'ผลรวมมหาเสน่ห์ชั้นเยี่ยม ค้าขายร่ำรวย มีคนรักใคร่ อุดมด้วยทรัพย์สิน'],
            36 => ['ความรัก การเงิน และความสำเร็จ', 'พลังความสมหวัง ทั้งด้านทรัพย์สินและมิตรภาพ เดินทางไปไหนมีแต่คนต้อนรับ'],
            41 => ['ความก้าวหน้าและปัญญาเฉียบแหลม', 'เหมาะกับนักธุรกิจและสายงานที่ต้องเดินทางบ่อย ปิดงานสำเร็จไว'],
            42 => ['เมตตามหานิยมและโชคลาภคล่องตัว', 'ผู้ใหญ่เอ็นดู มีเสน่ห์ในการเจรจา ค้าขายได้กำไรดี'],
            44 => ['วาจาศักดิ์สิทธิ์ ค้าขายรุ่งเรือง', 'เด่นมากเรื่องการสื่อสาร การตลาด และธุรกิจออนไลน์ ขับไปไหนมีแต่งานเข้า'],
            45 => ['เทพีแห่งโชคและความสำเร็จสูงสุด', 'ผลรวมระดับพรีเมียม แคล้วคลาดปลอดภัย ทำอะไรก็ราบรื่นมีโชคใหญ่เข้ามาเสมอ'],
            46 => ['การเงินเฟื่องฟูและชีวิตสุขสบาย', 'หนุนดวงการเงินให้ไหลมาเทมา มีเสน่ห์และมีความสุขในการเดินทาง'],
            50 => ['ปัญญาและความคุ้มครอง', 'มีวิสัยทัศน์กว้างไกล เดินทางไกลปลอดภัย มีสิ่งศักดิ์สิทธิ์คุ้มครอง'],
            51 => ['ความสุขสมบูรณ์และโชคลาภ', 'ชีวิตสมดุล มีทั้งความมั่นคงและโชคลาภเข้ามาไม่ขาดสาย'],
            54 => ['ดาวแห่งความสำเร็จรอบด้าน', 'มีผู้ใหญ่หนุนหลัง การงานและธุรกิจเติบโตอย่างมั่นคงและปลอดภัย'],
            55 => ['สุขุม มั่นคง แคล้วคลาดสูงสุด', 'พลังแห่งความสงบและความเจริญก้าวหน้า เหมาะกับรถครอบครัวและผู้ใหญ่'],
            56 => ['โภคทรัพย์และความมั่งคั่ง', 'สุดยอดผลรวมด้านการเงินและโชคลาภ ขับขี่แล้วเงินทองไหลเข้าบ้าน'],
            59 => ['สิ่งศักดิ์สิทธิ์คุ้มครองและบารมีสูง', 'แคล้วคลาดปลอดภัย มีลางสังหรณ์แม่นยำ มีเกณฑ์รับโชคลาภแบบไม่คาดฝัน'],
            63 => ['ความรัก เสน่ห์ และทรัพย์สิน', 'ดึงดูดสิ่งดีๆ เข้ามาในชีวิต ทั้งคนอุปถัมภ์และโอกาสทางการเงิน'],
            64 => ['ความคล่องตัวและมั่งคั่ง', 'หาเงินเก่ง หมุนเงินคล่อง มีเสน่ห์และรสนิยมดี'],
            65 => ['คู่ทรัพย์คู่โชคระดับเศรษฐี', 'ผลรวมสมบูรณ์แบบด้านความมั่งคั่ง เก็บเงินอยู่ มีโชคลาภและความมั่นคงสูงสุด'],
        ];

        if (isset($excellentSums[$sum])) {
            return [
                'score' => 92,
                'level' => 'excellent',
                'title' => $excellentSums[$sum][0],
                'meaning' => $excellentSums[$sum][1],
            ];
        }

        $goodSums = [
            2 => ['อ่อนโยน มีเสน่ห์', 'เหมาะกับการติดต่อประสานงานและสร้างมิตรภาพ เดินทางนุ่มนวล'],
            8 => ['ใจใหญ่ โชคลาภก้อนโต', 'เหมาะกับงานกลางคืน ธุรกิจขนาดใหญ่ หรือสายเสี่ยงโชค'],
            10 => ['มั่นใจและโดดเด่น', 'มีความเป็นตัวของตัวเองสูง กล้าคิดกล้าทำ มีชื่อเสียง'],
            16 => ['ผ่านอุปสรรคสู่ความสำเร็จ', 'อาจต้องลงแรงก่อนแต่ผลลัพธ์ปลายทางมั่นคงและคุ้มค่า'],
            22 => ['เมตตาและอ่อนหวาน', 'มีเสน่ห์น่าคบหา เหมาะกับงานบริการและค้าขาย'],
            23 => ['เสน่ห์แรง กล้าลุย', 'มีความโดดเด่น ดึงดูดสายตา เหมาะกับงานขายและครีเอทีฟ'],
            25 => ['พึ่งพาตนเองจนสำเร็จ', 'เหนื่อยในช่วงต้นแต่สร้างฐานะได้มั่นคง มีผู้ใหญ่ช่วยเหลือ'],
            26 => ['รสนิยมดี มีเสน่ห์', 'หาเงินได้หลากหลายช่องทาง มีความสุขกับการใช้ชีวิต'],
            28 => ['ใจกว้าง คิดการใหญ่', 'เหมาะกับการทำธุรกิจใหญ่ เงินหมุนเวียนก้อนโต'],
            29 => ['โดดเด่น มีความคิดสร้างสรรค์', 'มีไอเดียแปลกใหม่ เหมาะกับงานศิลปะ สื่อ และธุรกิจสมัยใหม่'],
            32 => ['มีเสน่ห์ ขยัน และมีโอกาสดี', 'ได้รับความเอ็นดูจากผู้ใหญ่และคนรอบข้าง'],
            35 => ['บารมีและความอดทน', 'มีอำนาจในการปกครองคน งานใหญ่สำเร็จได้ด้วยความมานะ'],
            39 => ['กระตือรือร้นและมีโชค', 'พลังความไวและแรงผลักดันสูง เหมาะกับคนที่ชอบความก้าวหน้ารวดเร็ว'],
            40 => ['ชอบเดินทางและคิดนอกกรอบ', 'เหมาะกับสายท่องเที่ยว การค้าระหว่างประเทศ และงานอิสระ'],
            49 => ['ไหวพริบดี เทคโนโลยีล้ำหน้า', 'เหมาะกับงานออนไลน์ ไอที และการปรับตัวที่รวดเร็ว'],
            52 => ['อบอุ่น มีคนช่วยเหลือ', 'มีน้ำใจ เป็นที่รักของครอบครัวและเพื่อนร่วมงาน'],
            60 => ['รักความสวยงามและมีโชค', 'ชีวิตมีความสุขสบาย มีรสนิยมดีและมีโชคด้านการเงิน'],
        ];

        if (isset($goodSums[$sum])) {
            return [
                'score' => 80,
                'level' => 'good',
                'title' => $goodSums[$sum][0],
                'meaning' => $goodSums[$sum][1],
            ];
        }

        $badSums = [
            13 => ['ระวังอุบัติเหตุและการเปลี่ยนแปลงกะทันหัน', 'ควรขับขี่ด้วยความไม่ประมาทเป็นพิเศษ ตรวจเช็กสภาพรถสม่ำเสมอ และเสริมวัตถุมงคลแคล้วคลาด'],
            17 => ['ภาระหนักและความเครียด', 'อาจมีรายจ่ายจุกจิกหรือต้องแบกรับภาระหนัก แนะนำให้หมั่นทำบุญเสริมดวง'],
            27 => ['ระวังเรื่องค่าซ่อมบำรุงและอารมณ์', 'อาจเกิดเหตุให้ต้องเสียเงินซ่อมแซมจุกจิก ควรขับขี่ใจเย็นและไม่ประมาท'],
            30 => ['ความใจร้อนและเหตุไม่คาดฝัน', 'ควรควบคุมอารมณ์ขณะขับรถ หลีกเลี่ยงความเร็วสูง'],
            31 => ['อารมณ์แปรปรวนและอุปสรรค', 'ระวังความใจร้อนหรือปัญหากระทบกระทั่งบนท้องถนน'],
            33 => ['พลังอารมณ์รุนแรง', 'ต้องมีสติในการขับขี่เป็นพิเศษ ระวังเฉี่ยวชนจากความเร่งรีบ'],
            37 => ['เหน็ดเหนื่อยและต้องฝ่าฟัน', 'รถอาจใช้งานหนักหรือมีค่าดูแลรักษาสูง ควรตรวจเช็กระยะสม่ำเสมอ'],
            38 => ['ลุ่มหลงและตัดสินใจไวเกินไป', 'ระวังการตัดสินใจฉับพลันและการใช้จ่ายเกินตัว'],
            43 => ['อุปสรรคจากการสื่อสารและความเร่งรีบ', 'ระวังเหตุเข้าใจผิดหรือการขับขี่ที่ไม่ทันระวัง'],
            47 => ['เหนื่อยกับการแบกรับภาระ', 'ต้องใช้ความอดทนสูง แต่หากหมั่นทำบุญจะช่วยผ่อนหนักเป็นเบา'],
            48 => ['ระวังความประมาทและเอกสารสัญญา', 'ควรรอบคอบเรื่องเอกสาร พ.ร.บ. ประกันภัย และการขับขี่ยามค่ำคืน'],
        ];

        if (isset($badSums[$sum])) {
            return [
                'score' => 46,
                'level' => 'bad',
                'title' => $badSums[$sum][0],
                'meaning' => $badSums[$sum][1],
            ];
        }

        // Fallback สำหรับผลรวมอื่นๆ
        $reduced = $sum;
        while ($reduced > 9) {
            $reduced = array_sum(array_map('intval', str_split((string) $reduced)));
        }

        $reducedScore = in_array($reduced, [1, 4, 5, 6, 9], true) ? 74 : 64;
        return [
            'score' => $reducedScore,
            'level' => $reducedScore >= 70 ? 'good' : 'neutral',
            'title' => "ผลรวม {$sum} (พลังฐานเลข {$reduced})",
            'meaning' => "ผลรวมอยู่ในเกณฑ์สมดุล พลังงานหลักเชื่อมโยงกับเลขฐาน {$reduced} ช่วยประคับประคองการใช้งานและการเดินทางให้เป็นไปอย่างราบรื่น",
        ];
    }
}
