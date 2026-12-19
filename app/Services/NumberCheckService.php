<?php

namespace App\Services;

use App\Models\LotteryNumber;
use App\Models\LottoData;
use App\Models\LottoPrize;
use App\Models\LottoRunningNumber;
use Illuminate\Support\Facades\Cache;

class NumberCheckService
{
    /**
     * ตรวจสอบเลขในใจ (2 ตัว หรือ 3 ตัว) เทียบกับเลขสำนักงวดนี้ + สถิติหวยย้อนหลังทั้งหมดในระบบ
     */
    public function check(string $rawNumber, ?string $drawDate = null): array
    {
        $number = preg_replace('/\D/', '', trim($rawNumber));
        $length = strlen($number);

        if ($length !== 2 && $length !== 3) {
            return [
                'valid' => false,
                'error' => 'กรุณากรอกตัวเลข 2 หลัก หรือ 3 หลัก (เช่น 85 หรือ 785)',
            ];
        }

        // 1. หางวดล่าสุดที่มีเลขสำนักในระบบ (ถ้าไม่ได้ระบุ draw_date)
        $effectiveDrawDate = $drawDate;
        if (!$effectiveDrawDate) {
            $effectiveDrawDate = LotteryNumber::query()
                ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
                ->where('sources.status', 'active')
                ->whereNull('sources.deleted_at')
                ->max('lottery_numbers.draw_date');
        }

        $sourceAnalysis = $this->analyzeSources($number, $length, $effectiveDrawDate);
        $historyAnalysis = $this->analyzeHistory($number, $length);
        $insights = $this->buildInsights($number, $length, $sourceAnalysis, $historyAnalysis);

        return [
            'valid' => true,
            'number' => $number,
            'digits' => $length,
            'draw_date' => $effectiveDrawDate,
            'date_label' => $sourceAnalysis['date_label'],
            'sources' => $sourceAnalysis,
            'history' => $historyAnalysis,
            'insights' => $insights,
        ];
    }

    /**
     * เทียบเลขในใจกับเลขสำนักดังทั้งหมดในงวดที่เลือก
     */
    private function analyzeSources(string $number, int $length, ?string $drawDate): array
    {
        $dateLabel = $drawDate ?: '';
        if ($drawDate) {
            $lottoData = LottoData::whereDate('draw_date', $drawDate)->first();
            if ($lottoData && $lottoData->date_text) {
                $dateLabel = $this->cleanDateText($lottoData->date_text);
            }
        }

        if (!$drawDate) {
            return [
                'date_label' => '',
                'total_sources' => 0,
                'direct_matches' => [],
                'reverse_matches' => [],
                'related_matches' => [],
                'running_matches_count' => 0,
                'reverse_number' => $length === 2 ? strrev($number) : null,
                'crowd_status' => 'quiet',
                'crowd_label' => 'ยังไม่มีข้อมูลสำนักในงวดนี้',
            ];
        }

        $records = LotteryNumber::query()
            ->with(['source:id,name,status,is_promoted,promoted_until'])
            ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
            ->where('lottery_numbers.draw_date', $drawDate)
            ->where('sources.status', 'active')
            ->whereNull('sources.deleted_at')
            ->select('lottery_numbers.*')
            ->get();

        $totalSources = $records->pluck('source_id')->unique()->count();

        $directMap = [];
        $reverseMap = [];
        $relatedMap = []; // สำหรับ 2 ตัว: อยู่ในเลข 3 ตัวของสำนัก / สำหรับ 3 ตัว: เลขท้าย 2 ตัวตรงกับสำนัก
        $runningMatchSourceIds = [];

        $reverseTwo = ($length === 2 && $number[0] !== $number[1]) ? strrev($number) : null;
        $sortedThree = $length === 3 ? $this->sortChars($number) : null;
        $lastTwoOfThree = $length === 3 ? substr($number, -2) : null;
        $targetDigits = array_unique(str_split($number));

        foreach ($records as $record) {
            $source = $record->source;
            if (!$source) {
                continue;
            }
            $sid = (int) $source->id;
            $sourceInfo = [
                'id' => $sid,
                'name' => trim((string) $source->name),
            ];

            // Parse 2-digit numbers
            $twoNums = $this->extractFixedNumbers((string) ($record->two_digit ?? ''), 2);
            // Parse 3-digit numbers
            $threeNums = $this->extractFixedNumbers((string) ($record->three_digit ?? ''), 3);
            // Parse running digits
            $runDigits = $this->extractRunningDigits($record->running_numbers);

            if ($length === 2) {
                if (in_array($number, $twoNums, true)) {
                    $directMap[$sid] = $sourceInfo;
                }
                if ($reverseTwo !== null && in_array($reverseTwo, $twoNums, true)) {
                    $reverseMap[$sid] = array_merge($sourceInfo, ['matched' => $reverseTwo]);
                }
                foreach ($threeNums as $t3) {
                    if (substr($t3, -2) === $number || ($reverseTwo !== null && substr($t3, -2) === $reverseTwo)) {
                        $relatedMap[$sid] = array_merge($sourceInfo, ['matched' => $t3]);
                        break;
                    }
                }
            } else {
                // 3-digit check
                if (in_array($number, $threeNums, true)) {
                    $directMap[$sid] = $sourceInfo;
                } else {
                    foreach ($threeNums as $t3) {
                        if ($this->sortChars($t3) === $sortedThree) {
                            $reverseMap[$sid] = array_merge($sourceInfo, ['matched' => $t3]);
                            break;
                        }
                    }
                }
                if ($lastTwoOfThree !== null && in_array($lastTwoOfThree, $twoNums, true)) {
                    $relatedMap[$sid] = array_merge($sourceInfo, ['matched' => $lastTwoOfThree]);
                }
            }

            if (!empty(array_intersect($targetDigits, $runDigits))) {
                $runningMatchSourceIds[$sid] = true;
            }
        }

        $directCount = count($directMap);
        $reverseCount = count($reverseMap);

        if ($directCount >= 3) {
            $crowdStatus = 'hot';
            $crowdLabel = "🔥 เลขกระแสแรง ชน {$directCount} สำนัก (สลากอาจหาซื้อยาก)";
        } elseif ($directCount >= 1) {
            $crowdStatus = 'warm';
            $crowdLabel = "✨ มี {$directCount} สำนักให้ตรงกับเลขในใจคุณ";
        } elseif ($reverseCount >= 1) {
            $crowdStatus = 'reverse';
            $crowdLabel = $length === 2
                ? "🔄 ชนตัวกลับ ({$reverseTwo}) กับ {$reverseCount} สำนัก"
                : "🔄 ชน 3 ตัวโต๊ด กับ {$reverseCount} สำนัก";
        } else {
            $crowdStatus = 'quiet';
            $crowdLabel = '🌿 เลขทางเลือก (ยังไม่ชนสำนักใหญ่ คนตามน้อย)';
        }

        return [
            'date_label' => $dateLabel,
            'total_sources' => $totalSources,
            'direct_matches' => array_values($directMap),
            'reverse_matches' => array_values($reverseMap),
            'related_matches' => array_values($relatedMap),
            'running_matches_count' => count($runningMatchSourceIds),
            'reverse_number' => $reverseTwo,
            'crowd_status' => $crowdStatus,
            'crowd_label' => $crowdLabel,
        ];
    }

    /**
     * ตรวจสอบสถิติหวยย้อนหลังทั้งหมดในระบบ (มี Cache ดัชนีเพื่อความเร็ว)
     */
    private function analyzeHistory(string $number, int $length): array
    {
        $index = $this->getHistoryIndex();
        $totalDraws = $index['total_draws'];
        $draws = $index['draws']; // ordered newest -> oldest (index 0 = latest draw)

        if ($totalDraws === 0) {
            return [
                'total_draws' => 0,
                'total_hits' => 0,
                'breakdown' => [],
                'recent_hits' => [],
                'last_hit_date' => null,
                'draws_since_last_hit' => null,
                'frequency_level' => 'unknown',
                'frequency_label' => 'ยังไม่มีสถิติย้อนหลังในระบบ',
                'reverse_hits' => 0,
            ];
        }

        if ($length === 2) {
            $top2Hits = 0;    // 2 ตัวบน (ท้ายรางวัลที่ 1)
            $bottom2Hits = 0; // 2 ตัวล่าง
            $reverseHits = 0;
            $reverseTwo = ($number[0] !== $number[1]) ? strrev($number) : null;
            $recentHits = [];
            $firstHitIndex = null;
            $lastHitDate = null;

            foreach ($draws as $idx => $d) {
                $matchedTypes = [];
                if ($d['top2'] === $number) {
                    $top2Hits++;
                    $matchedTypes[] = '2 ตัวบน';
                }
                if (in_array($number, $d['bottom2'], true)) {
                    $bottom2Hits++;
                    $matchedTypes[] = '2 ตัวล่าง';
                }

                if ($reverseTwo !== null) {
                    if ($d['top2'] === $reverseTwo) {
                        $reverseHits++;
                    }
                    if (in_array($reverseTwo, $d['bottom2'], true)) {
                        $reverseHits++;
                    }
                }

                if (!empty($matchedTypes)) {
                    if ($firstHitIndex === null) {
                        $firstHitIndex = $idx;
                        $lastHitDate = $d['date_label'];
                    }
                    if (count($recentHits) < 5) {
                        $recentHits[] = [
                            'date_label' => $d['date_label'],
                            'types' => $matchedTypes,
                            'draws_ago' => $idx,
                        ];
                    }
                }
            }

            $totalHits = $top2Hits + $bottom2Hits;
            $expectedAvg = ($totalDraws * 2) / 100; // บน 1 + ล่าง 1 ต่อ 100 เลข
            [$freqLevel, $freqLabel] = $this->classifyFrequency($totalHits, $expectedAvg);

            return [
                'total_draws' => $totalDraws,
                'total_hits' => $totalHits,
                'expected_avg' => round($expectedAvg, 1),
                'breakdown' => [
                    ['label' => '2 ตัวบน (ท้ายรางวัลที่ 1)', 'count' => $top2Hits],
                    ['label' => '2 ตัวล่าง', 'count' => $bottom2Hits],
                ],
                'recent_hits' => $recentHits,
                'last_hit_date' => $lastHitDate,
                'draws_since_last_hit' => $firstHitIndex,
                'frequency_level' => $freqLevel,
                'frequency_label' => $freqLabel,
                'reverse_number' => $reverseTwo,
                'reverse_hits' => $reverseHits,
            ];
        }

        // 3-digit historical check
        $top3Hits = 0;
        $front3Hits = 0;
        $back3Hits = 0;
        $tod3Hits = 0;
        $sortedTarget = $this->sortChars($number);
        $recentHits = [];
        $firstHitIndex = null;
        $lastHitDate = null;

        foreach ($draws as $idx => $d) {
            $matchedTypes = [];
            if ($d['top3'] === $number) {
                $top3Hits++;
                $matchedTypes[] = '3 ตัวบนตรง';
            } elseif ($d['top3'] !== '' && $this->sortChars($d['top3']) === $sortedTarget) {
                $tod3Hits++;
            }

            if (in_array($number, $d['front3'], true)) {
                $front3Hits++;
                $matchedTypes[] = 'เลขหน้า 3 ตัว';
            }
            if (in_array($number, $d['back3'], true)) {
                $back3Hits++;
                $matchedTypes[] = 'เลขท้าย 3 ตัว';
            }

            if (!empty($matchedTypes)) {
                if ($firstHitIndex === null) {
                    $firstHitIndex = $idx;
                    $lastHitDate = $d['date_label'];
                }
                if (count($recentHits) < 5) {
                    $recentHits[] = [
                        'date_label' => $d['date_label'],
                        'types' => $matchedTypes,
                        'draws_ago' => $idx,
                    ];
                }
            }
        }

        $totalHits = $top3Hits + $front3Hits + $back3Hits;
        $expectedAvg = ($totalDraws * 5) / 1000; // บน 1 + หน้า 2 + ท้าย 2 ต่อ 1000 เลข
        [$freqLevel, $freqLabel] = $this->classifyFrequency($totalHits, $expectedAvg);

        return [
            'total_draws' => $totalDraws,
            'total_hits' => $totalHits,
            'expected_avg' => round($expectedAvg, 1),
            'breakdown' => [
                ['label' => '3 ตัวบนตรง', 'count' => $top3Hits],
                ['label' => 'เลขหน้า 3 ตัว', 'count' => $front3Hits],
                ['label' => 'เลขท้าย 3 ตัว', 'count' => $back3Hits],
                ['label' => '3 ตัวบนโต๊ด (สลับหลัก)', 'count' => $tod3Hits],
            ],
            'recent_hits' => $recentHits,
            'last_hit_date' => $lastHitDate,
            'draws_since_last_hit' => $firstHitIndex,
            'frequency_level' => $freqLevel,
            'frequency_label' => $freqLabel,
            'reverse_number' => null,
            'reverse_hits' => $tod3Hits,
        ];
    }

    /**
     * สร้างดัชนีผลรางวัลย้อนหลังแบบเบาและแคชไว้ 30 นาที
     */
    private function getHistoryIndex(): array
    {
        return Cache::remember('jittang_number_check_history_index_v1', 1800, function () {
            $lottoRows = LottoData::query()
                ->whereNotNull('draw_date')
                ->orderByDesc('draw_date')
                ->get(['lotto_id', 'draw_date', 'date_text']);

            if ($lottoRows->isEmpty()) {
                return ['total_draws' => 0, 'draws' => []];
            }

            $firstPrizes = LottoPrize::query()
                ->where('prize_id', 'prizeFirst')
                ->get(['lotto_id', 'numbers'])
                ->keyBy('lotto_id');

            $runningRows = LottoRunningNumber::query()
                ->whereIn('running_id', ['runningNumberBackTwo', 'runningNumberBackThree', 'runningNumberFrontThree'])
                ->get(['lotto_id', 'running_id', 'numbers']);

            $runningMap = [];
            foreach ($runningRows as $row) {
                $nums = is_array($row->numbers) ? $row->numbers : [];
                $runningMap[$row->lotto_id][$row->running_id] = array_map(
                    fn ($v) => trim((string) $v),
                    array_filter($nums, fn ($v) => $v !== null && trim((string) $v) !== '')
                );
            }

            $draws = [];
            foreach ($lottoRows as $lotto) {
                $lid = $lotto->lotto_id;
                $firstArr = $firstPrizes->get($lid)?->numbers;
                $firstNum = (is_array($firstArr) && !empty($firstArr))
                    ? trim((string) $firstArr[0])
                    : '';

                $bottom2 = $runningMap[$lid]['runningNumberBackTwo'] ?? [];
                $front3 = $runningMap[$lid]['runningNumberFrontThree'] ?? [];
                $back3 = $runningMap[$lid]['runningNumberBackThree'] ?? [];

                // ข้ามงวดที่ยังไม่มีผลรางวัล (งวดอนาคต)
                if ($firstNum === '' && empty($bottom2)) {
                    continue;
                }

                $top2 = strlen($firstNum) >= 2 ? substr($firstNum, -2) : '';
                $top3 = strlen($firstNum) >= 3 ? substr($firstNum, -3) : '';

                $draws[] = [
                    'lotto_id' => $lid,
                    'date_label' => $this->cleanDateText($lotto->date_text) ?: (string) $lotto->draw_date?->format('Y-m-d'),
                    'top2' => $top2,
                    'top3' => $top3,
                    'bottom2' => array_map(fn ($v) => str_pad($v, 2, '0', STR_PAD_LEFT), $bottom2),
                    'front3' => array_map(fn ($v) => str_pad($v, 3, '0', STR_PAD_LEFT), $front3),
                    'back3' => array_map(fn ($v) => str_pad($v, 3, '0', STR_PAD_LEFT), $back3),
                ];
            }

            return [
                'total_draws' => count($draws),
                'draws' => $draws,
            ];
        });
    }

    /**
     * สร้างคำแนะนำประกอบการตัดสินใจแบบตรงไปตรงมา
     */
    private function buildInsights(string $number, int $length, array $sources, array $history): array
    {
        $tips = [];
        $directCount = count($sources['direct_matches']);
        $reverseCount = count($sources['reverse_matches']);

        if ($directCount >= 3) {
            $tips[] = "เลข {$number} กำลังเป็นกระแสแรง (ชน {$directCount} สำนัก) หากสนใจควรเช็กสลากกินแบ่งรัฐบาลแต่เนิ่นๆ เพราะมีโอกาสหาซื้อยาก";
        } elseif ($directCount >= 1) {
            $tips[] = "มี {$directCount} สำนักให้ตรงกับเลข {$number} ถือว่ามีแนวร่วมแต่ยังไม่ชนจนล้นกระแส";
        } elseif ($reverseCount >= 1 && $length === 2 && !empty($sources['reverse_number'])) {
            $tips[] = "สำนักงวดนี้ให้ตัวกลับ {$sources['reverse_number']} ตรงกัน {$reverseCount} สำนัก แนะนำพิจารณากลับตัวไว้ด้วย";
        } else {
            $tips[] = "เลข {$number} เป็นเลขทางเลือกในงวดนี้ ยังไม่ชนสำนักใหญ่ เหมาะกับคนที่ชอบเลขคนตามน้อยและหาสลากได้ง่ายกว่า";
        }

        if ($history['total_draws'] > 0) {
            if ($history['total_hits'] === 0) {
                $tips[] = "จากสถิติ {$history['total_draws']} งวดในระบบ เลข {$number} ยังไม่เคยออกตรงๆ มาก่อน";
            } elseif ($history['draws_since_last_hit'] !== null) {
                if ($history['draws_since_last_hit'] === 0) {
                    $tips[] = "เลข {$number} เพิ่งออกในงวดล่าสุดที่ผ่านมาเลย (ถ้าซื้อซ้ำถือเป็นการลุ้นเลขเบิ้ลงวด)";
                } elseif ($history['draws_since_last_hit'] <= 5) {
                    $tips[] = "เลข {$number} เพิ่งออกล่าสุดเมื่อ {$history['draws_since_last_hit']} งวดก่อน ({$history['last_hit_date']})";
                } else {
                    $tips[] = "เลข {$number} ออกล่าสุดเมื่อ {$history['last_hit_date']} (เว้นช่วงมาแล้ว {$history['draws_since_last_hit']} งวด)";
                }
            }

            if ($length === 2 && !empty($history['reverse_number']) && $history['reverse_hits'] > $history['total_hits']) {
                $tips[] = "สถิติย้อนหลังตัวกลับ {$history['reverse_number']} ออกบ่อยกว่า ({$history['reverse_hits']} ครั้ง vs {$history['total_hits']} ครั้ง) ควรติดตัวกลับไว้กันพลาด";
            }
        }

        return $tips;
    }

    private function classifyFrequency(int $hits, float $expectedAvg): array
    {
        if ($hits === 0) {
            return ['none', 'ยังไม่เคยออกในสถิติ'];
        }
        if ($expectedAvg <= 0) {
            return ['normal', 'ออกตามเกณฑ์ปกติ'];
        }
        $ratio = $hits / $expectedAvg;
        if ($ratio >= 1.25) {
            return ['high', 'ออกบ่อยกว่าค่าเฉลี่ย'];
        }
        if ($ratio <= 0.75) {
            return ['low', 'ออกน้อยกว่าค่าเฉลี่ย'];
        }
        return ['normal', 'ออกใกล้เคียงค่าเฉลี่ย'];
    }

    private function extractFixedNumbers(string $raw, int $len): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $parts = preg_split('/[\s,\/|]+/', $raw) ?: [];
        $result = [];
        foreach ($parts as $p) {
            $digits = preg_replace('/\D/', '', $p);
            if (strlen($digits) === $len) {
                $result[$digits] = true;
            }
        }
        return array_keys($result);
    }

    private function extractRunningDigits($raw): array
    {
        $items = [];
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $items = preg_split('/[\s,\/|]+/', trim($raw)) ?: [];
        }
        $digits = [];
        foreach ($items as $item) {
            $clean = preg_replace('/\D/', '', (string) $item);
            if ($clean !== '') {
                foreach (str_split($clean) as $d) {
                    $digits[$d] = true;
                }
            }
        }
        return array_keys($digits);
    }

    private function sortChars(string $s): string
    {
        $chars = str_split($s);
        sort($chars);
        return implode('', $chars);
    }

    private function cleanDateText(?string $dateText): string
    {
        if (!$dateText) {
            return '';
        }
        $clean = str_replace(['ตรวจสลากกินแบ่งรัฐบาล', 'ตรวจหวย', 'งวดประจำวันที่', 'งวดวันที่'], '', $dateText);
        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }
}
