<?php

namespace App\Services;

use App\Models\LotteryNumber;
use App\Models\LottoData;
use App\Models\LottoPrize;
use App\Models\LottoRunningNumber;

class LottoAnalysisService
{
    /**
     * วิเคราะห์ตัวเลขสลาก 6 หลักแบบเจาะลึก 4 มิติ:
     * 1. ความน่าจะเป็นทางคณิตศาสตร์ & Gaussian Bell Curve (Mean = 27.0)
     * 2. สถิติรางวัลครบทุกหมวด (รวม 3 ตัวบนท้ายรางวัลที่ 1, เลขท้าย 2 ตัว, เลขหน้า/ท้าย 3 ตัว)
     * 3. วัฏจักรระยะห่างการออกซ้ำ (Recency & Cold/Hot Cycle — เช็กว่าเพิ่งออกไปเมื่อไหร่ เว้นมากี่งวด)
     * 4. เทียบชนเลขเด็ดสำนักดังงวดปัจจุบัน (Cross-Check with Active Sources)
     */
    public function analyzeNumber(string $number, bool $canViewVip = false): array
    {
        if (!preg_match('/^[0-9]{6}$/', $number)) {
            return [
                'success' => false,
                'error' => 'ตัวเลขต้องเป็นตัวเลข 6 หลักเท่านั้น',
            ];
        }

        $digits = array_map('intval', str_split($number));
        $sum = array_sum($digits);

        $lastTwo = substr($number, -2);
        $lastThree = substr($number, -3);
        $frontThree = substr($number, 0, 3);

        // =========================================================================
        // มิติที่ 1: สมดุลคณิตศาสตร์ & กราฟระฆังคว่ำ (Gaussian Distribution Mean = 27)
        // =========================================================================
        $oddCount = 0;
        $evenCount = 0;
        $lowCount = 0;
        $highCount = 0;

        foreach ($digits as $digit) {
            if ($digit % 2 === 0) {
                $evenCount++;
            } else {
                $oddCount++;
            }

            if ($digit >= 5) {
                $highCount++;
            } else {
                $lowCount++;
            }
        }

        // คะแนนสมดุลคู่/คี่ (เต็ม 12)
        $oddEvenScore = match (true) {
            $oddCount === 3 && $evenCount === 3 => 12,
            ($oddCount === 4 && $evenCount === 2) || ($oddCount === 2 && $evenCount === 4) => 9,
            ($oddCount === 5 && $evenCount === 1) || ($oddCount === 1 && $evenCount === 5) => 4,
            default => 2,
        };

        // คะแนนสมดุลสูง/ต่ำ (เต็ม 12)
        $highLowScore = match (true) {
            $highCount === 3 && $lowCount === 3 => 12,
            ($highCount === 4 && $lowCount === 2) || ($highCount === 2 && $lowCount === 4) => 9,
            ($highCount === 5 && $lowCount === 1) || ($highCount === 1 && $lowCount === 5) => 4,
            default => 2,
        };

        // คะแนนผลรวม 6 หลักตาม Gaussian Bell Curve (ค่าเฉลี่ยธรรมชาติของเลข 6 หลัก 000000-999999 คือ 27.0, เต็ม 18 คะแนน)
        $distanceFromMean = abs($sum - 27);
        $sumScore = (int) round(max(2, 18 - ($distanceFromMean * 0.85)));

        // คะแนนการกระจายตัวของหลัก (Pattern & Entropy เต็ม 18 คะแนน)
        $patternScore = 18;
        $hasConsecutiveWhole = false;
        $hasConsecutiveSub = false;
        $hasTriple = false;
        $hasQuadruple = false;

        $isAscending = true;
        $isDescending = true;
        for ($i = 0; $i < 5; $i++) {
            if ($digits[$i + 1] !== $digits[$i] + 1) {
                $isAscending = false;
            }
            if ($digits[$i + 1] !== $digits[$i] - 1) {
                $isDescending = false;
            }
        }
        if ($isAscending || $isDescending) {
            $hasConsecutiveWhole = true;
            $patternScore -= 14;
        } else {
            for ($i = 0; $i < 4; $i++) {
                if (
                    ($digits[$i + 1] === $digits[$i] + 1 && $digits[$i + 2] === $digits[$i + 1] + 1) ||
                    ($digits[$i + 1] === $digits[$i] - 1 && $digits[$i + 2] === $digits[$i + 1] - 1)
                ) {
                    $hasConsecutiveSub = true;
                }
            }
            if ($hasConsecutiveSub) {
                $patternScore -= 3;
            }
        }

        $digitCounts = array_count_values($digits);
        $maxDup = max($digitCounts);
        $uniqueDigitsCount = count($digitCounts);

        foreach ($digitCounts as $c) {
            if ($c === 3) {
                $hasTriple = true;
            }
            if ($c >= 4) {
                $hasQuadruple = true;
            }
        }

        if ($hasQuadruple) {
            $patternScore -= 12;
        } elseif ($hasTriple) {
            $patternScore -= 6;
        } elseif ($uniqueDigitsCount === 5) {
            // ตามหลักความน่าจะเป็น เลข 6 หลักที่มีตัวซ้ำ 1 คู่ (มีเลขไม่ซ้ำ 5 ตัว) คือกลุ่มที่เกิดบ่อยที่สุดในธรรมชาติ (50.4% ของสลากทั้งหมด)
            $patternScore = min(18, $patternScore + 2);
        }

        $patternScore = max(2, $patternScore);

        // =========================================================================
        // มิติที่ 2 & 3: สถิติครบทุกหมวด (รวม 3 ตัวบนท้ายรางวัลที่ 1) + ระยะห่างการออกซ้ำ (Recency)
        // =========================================================================
        $firstPrizeCount = LottoPrize::where('prize_id', 'prizeFirst')
            ->whereJsonContains('numbers', $number)
            ->count();

        // สถิติ 3 ตัวบน (3 ตัวท้ายของรางวัลที่ 1) จากประวัติศาสตร์จริง
        $topThreeMatches = LottoPrize::query()
            ->join('lotto_data', 'lotto_data.lotto_id', '=', 'lotto_prizes.lotto_id')
            ->where('lotto_prizes.prize_id', 'prizeFirst')
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(lotto_prizes.numbers, '$[0]')) LIKE ?", ['%' . $lastThree])
            ->orderByDesc('lotto_data.draw_date')
            ->get(['lotto_data.draw_date', 'lotto_data.date_text']);

        $topThreeCount = $topThreeMatches->count();
        $lastTopThreeDate = $topThreeMatches->first()?->draw_date instanceof \DateTimeInterface
            ? $topThreeMatches->first()->draw_date->format('Y-m-d')
            : ($topThreeMatches->first()?->draw_date ? substr((string) $topThreeMatches->first()->draw_date, 0, 10) : null);

        // สถิติเลขท้าย 2 ตัว พร้อมงวดล่าสุดที่เคยออก
        $backTwoMatches = LottoRunningNumber::query()
            ->join('lotto_data', 'lotto_data.lotto_id', '=', 'lotto_running_numbers.lotto_id')
            ->where('lotto_running_numbers.running_id', 'runningNumberBackTwo')
            ->whereJsonContains('lotto_running_numbers.numbers', $lastTwo)
            ->orderByDesc('lotto_data.draw_date')
            ->get(['lotto_data.draw_date', 'lotto_data.date_text']);

        $lastTwoCount = $backTwoMatches->count();
        $lastBackTwoDate = $backTwoMatches->first()?->draw_date instanceof \DateTimeInterface
            ? $backTwoMatches->first()->draw_date->format('Y-m-d')
            : ($backTwoMatches->first()?->draw_date ? substr((string) $backTwoMatches->first()->draw_date, 0, 10) : null);

        // คำนวณว่าเลขท้าย 2 ตัวนี้เว้นว่างจากการออกรางวัลมากี่งวดแล้ว (Draws Since Last Hit)
        $drawsSinceLastTwo = null;
        if ($lastBackTwoDate) {
            $drawsSinceLastTwo = LottoData::query()
                ->where('is_fetched', true)
                ->whereNotNull('draw_date')
                ->where('draw_date', '>', $lastBackTwoDate)
                ->count();
        }

        $lastThreeCount = LottoRunningNumber::where('running_id', 'runningNumberBackThree')
            ->whereJsonContains('numbers', $lastThree)
            ->count();

        $frontThreeCount = LottoRunningNumber::where('running_id', 'runningNumberFrontThree')
            ->whereJsonContains('numbers', $frontThree)
            ->count();

        // คำนวณคะแนนสถิติและวัฏจักรการออกซ้ำ (เต็ม 25 คะแนน)
        $historyScore = 10;
        $historyScore += min(5, $lastTwoCount * 0.9);
        $historyScore += min(4, $topThreeCount * 2.0);
        $historyScore += min(3, $lastThreeCount * 1.2);
        $historyScore += min(3, $frontThreeCount * 1.2);

        // ปรับจูนตามระยะห่างงวด (Recency Cycle)
        $recencyNote = null;
        if ($drawsSinceLastTwo !== null) {
            if ($drawsSinceLastTwo <= 1) {
                // เพิ่งออกในงวดล่าสุด หรือ 1 งวดก่อนหน้า โอกาสออกซ้ำติดกันทันทีต่ำมาก
                $historyScore -= 4;
                $recencyNote = "⚠️ เลขท้าย 2 ตัว '{$lastTwo}' เพิ่งออกรางวัลไปเมื่อเร็วๆ นี้ (วันที่ {$lastBackTwoDate}) ตามสถิติโอกาสออกซ้ำติดกันทันทีจะมีน้อย";
            } elseif ($drawsSinceLastTwo >= 8 && $drawsSinceLastTwo <= 45) {
                // อยู่ในรอบวัฏจักรกำลังสวย (พักตัวมา 8-45 งวด)
                $historyScore += 3;
                $recencyNote = "🔥 เลขท้าย 2 ตัว '{$lastTwo}' พักตัวมาแล้ว {$drawsSinceLastTwo} งวด (ออกล่าสุด {$lastBackTwoDate}) อยู่ในระยะวัฏจักรที่มีโอกาสวนกลับมาออกซ้ำสูง";
            } else {
                $recencyNote = "⏳ เลขท้าย 2 ตัว '{$lastTwo}' ออกครั้งล่าสุดเมื่อ {$lastBackTwoDate} (เว้นระยะมาแล้ว {$drawsSinceLastTwo} งวด)";
            }
        }

        if ($firstPrizeCount > 0) {
            $historyScore -= 6;
        } else {
            $historyScore += 2;
        }

        $historyScore = (int) round(max(3, min(25, $historyScore)));

        // =========================================================================
        // มิติที่ 4: เทียบชนเลขเด็ดสำนักดังในงวดปัจจุบัน (เต็ม 15 คะแนน)
        // =========================================================================
        $latestDrawDateObj = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->value('draw_date');

        $currentDrawDate = $latestDrawDateObj instanceof \DateTimeInterface
            ? $latestDrawDateObj->format('Y-m-d')
            : ($latestDrawDateObj ? substr((string) $latestDrawDateObj, 0, 10) : LotteryNumber::max('draw_date'));

        $matchingSources = [];
        $sourceBonusScore = 0;

        if ($currentDrawDate) {
            $currentNumbers = LotteryNumber::query()
                ->with('source:id,name,status,is_promoted,promoted_until,popularity_score')
                ->where('draw_date', $currentDrawDate)
                ->whereHas('source', fn ($q) => $q->where('status', 'active'))
                ->get();

            $reversedTwo = strrev($lastTwo);

            foreach ($currentNumbers as $row) {
                $srcTwo = preg_replace('/\D/', '', (string) $row->two_digit);
                $srcThree = preg_replace('/\D/', '', (string) $row->three_digit);
                $matchedTags = [];

                if ($srcThree !== '' && $srcThree === $lastThree) {
                    $matchedTags[] = "ตรงเลข 3 ตัว ({$lastThree})";
                    $sourceBonusScore += 6;
                } elseif ($srcThree !== '' && $srcThree === $frontThree) {
                    $matchedTags[] = "ตรงเลขหน้า 3 ตัว ({$frontThree})";
                    $sourceBonusScore += 4;
                }

                if ($srcTwo !== '' && $srcTwo === $lastTwo) {
                    $matchedTags[] = "ตรงเลข 2 ตัว ({$lastTwo})";
                    $sourceBonusScore += 4;
                } elseif ($srcTwo !== '' && $lastTwo !== $reversedTwo && $srcTwo === $reversedTwo) {
                    $matchedTags[] = "ตรงตัวกลับ 2 ตัว ({$srcTwo})";
                    $sourceBonusScore += 2;
                }

                if (!empty($matchedTags) && $row->source) {
                    $matchingSources[] = [
                        'source_id' => $row->source->id,
                        'source_name' => $row->source->name,
                        'is_promoted' => $row->source->isCurrentlyPromoted(),
                        'matched_text' => implode(' + ', $matchedTags),
                    ];
                }
            }
        }

        $sourceBonusScore = min(15, $sourceBonusScore);

        // รวมคะแนนสุทธิเต็ม 100
        $totalScore = $oddEvenScore + $highLowScore + $sumScore + $patternScore + $historyScore + $sourceBonusScore;
        $totalScore = (int) min(99, max(5, $totalScore));

        // =========================================================================
        // สรุปคำอธิบายเชิงลึก
        // =========================================================================
        $analysisDetails = [];

        if (!empty($matchingSources)) {
            $names = collect($matchingSources)->pluck('source_name')->take(4)->implode(', ');
            $analysisDetails[] = "🌟 เด่นมากในงวดนี้! ตัวเลขในสลากของคุณตรงกับแนวทางของสำนักดังงวดปัจจุบันถึง " . count($matchingSources) . " สำนัก (เช่น {$names})";
        } else {
            $analysisDetails[] = "ตัวเลขชุดนี้เป็นเลขเฉพาะตัวที่ยังไม่ซ้ำกับสำนักหลักในงวดปัจจุบัน (เหมาะสำหรับผู้ที่ชอบเลขไม่ชนกระแสอั้น)";
        }

        if ($recencyNote) {
            $analysisDetails[] = $recencyNote;
        } elseif ($lastTwoCount === 0) {
            $analysisDetails[] = "เลขท้าย 2 ตัว '{$lastTwo}' ยังไม่เคยออกรางวัลเลขท้าย 2 ตัวในฐานข้อมูลประวัติศาสตร์";
        }

        if ($topThreeCount > 0) {
            $analysisDetails[] = "🏆 เลขท้าย 3 ตัว '{$lastThree}' เคยออกเป็น '3 ตัวบน (ท้ายรางวัลที่ 1)' มาแล้ว {$topThreeCount} ครั้ง" . ($lastTopThreeDate ? " (ล่าสุดเมื่อ {$lastTopThreeDate})" : "");
        } else {
            $analysisDetails[] = "เลขท้าย 3 ตัว '{$lastThree}' ยังไม่เคยออกเป็น 3 ตัวท้ายของรางวัลที่ 1 มาก่อน มีโอกาสลุ้นปลดล็อกสถิติใหม่";
        }

        if ($oddCount === 3 && $evenCount === 3) {
            $analysisDetails[] = "โครงสร้างคู่/คี่ สมดุลระดับสูงสุด (คู่ 3 : คี่ 3) ซึ่งเป็นสัดส่วนที่ออกรางวัลที่ 1 บ่อยที่สุดตามหลักความน่าจะเป็น";
        } elseif (($oddCount === 4 && $evenCount === 2) || ($oddCount === 2 && $evenCount === 4)) {
            $analysisDetails[] = "โครงสร้างคู่/คี่ อยู่ในเกณฑ์สมดุลดี (คู่ {$evenCount} : คี่ {$oddCount})";
        } else {
            $analysisDetails[] = "โครงสร้างคู่/คี่ ค่อนข้างเอียงไปด้านเดียว (คู่ {$evenCount} : คี่ {$oddCount}) ซึ่งพบได้น้อยกว่ากลุ่มสมดุล";
        }

        $analysisDetails[] = "ผลรวมเลขทั้ง 6 หลักเท่ากับ {$sum} แต้ม (ค่ากึ่งกลางมาตรฐานตามกราฟระฆังคว่ำของกองสลากคือ 27 แต้ม • ห่างจุดกึ่งกลางเพียง {$distanceFromMean} แต้ม)";

        if ($firstPrizeCount > 0) {
            $analysisDetails[] = "⚠️ เลข 6 หลัก '{$number}' เคยออกรางวัลที่ 1 ตรงๆ มาแล้ว {$firstPrizeCount} ครั้ง โอกาสออกรางวัลที่ 1 ซ้ำทั้ง 6 หลักจึงต่ำมาก";
        } else {
            $analysisDetails[] = "✨ เลข 6 หลัก '{$number}' ยังไม่เคยออกรางวัลที่ 1 มาก่อน (อยู่ในกลุ่มเลขที่ยังรอขึ้นแท่นรางวัลที่ 1)";
        }

        return [
            'success' => true,
            'number' => $number,
            'score' => $totalScore,
            'score_breakdown' => [
                'math_balance' => $oddEvenScore + $highLowScore + $sumScore, // เต็ม 42
                'pattern_entropy' => $patternScore, // เต็ม 18
                'historical_cycle' => $historyScore, // เต็ม 25
                'source_consensus' => $sourceBonusScore, // เต็ม 15
            ],
            'metrics' => [
                'odd_even' => "{$oddCount}:{$evenCount}",
                'high_low' => "{$highCount}:{$lowCount}",
                'sum' => $sum,
                'distance_from_mean' => $distanceFromMean,
                'max_dup' => $maxDup,
                'first_prize_drawn' => $firstPrizeCount > 0,
                'top_three_count' => $topThreeCount,
                'last_top_three_date' => $lastTopThreeDate,
                'last_two_count' => $lastTwoCount,
                'last_back_two_date' => $lastBackTwoDate,
                'draws_since_last_two' => $drawsSinceLastTwo,
                'last_three_count' => $lastThreeCount,
                'front_three_count' => $frontThreeCount,
            ],
            'matching_sources_count' => count($matchingSources),
            'matching_sources' => $matchingSources,
            'current_draw_date' => $currentDrawDate,
            'analysis' => $analysisDetails,
        ];
    }
}
