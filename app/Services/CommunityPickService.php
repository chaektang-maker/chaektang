<?php

namespace App\Services;

use App\Models\CommunityPick;
use App\Models\LottoData;
use App\Models\LottoPrize;
use App\Models\LottoRunningNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class CommunityPickService
{
    public const POINTS_THREE_DIRECT = 10;
    public const POINTS_TWO_DIRECT = 5;
    public const POINTS_THREE_TOD = 4;
    public const POINTS_TWO_REVERSE = 2;

    /**
     * ตรวจผลรางวัลให้อัตโนมัติสำหรับโพสต์ที่ยังไม่ได้ตรวจและงวดนั้นออกรางวัลแล้ว
     */
    public function evaluatePendingPicks(): int
    {
        if (!Schema::hasTable('community_picks')) {
            return 0;
        }

        $pendingLottoIds = CommunityPick::query()
            ->whereNull('evaluated_at')
            ->distinct()
            ->pluck('lotto_id')
            ->all();

        if (empty($pendingLottoIds)) {
            return 0;
        }

        $resultsByLottoId = $this->loadDrawResultsMap($pendingLottoIds);
        if (empty($resultsByLottoId)) {
            return 0;
        }

        $evaluatedCount = 0;
        $readyLottoIds = array_keys($resultsByLottoId);

        $picks = CommunityPick::query()
            ->whereNull('evaluated_at')
            ->whereIn('lotto_id', $readyLottoIds)
            ->get();

        foreach ($picks as $pick) {
            $res = $resultsByLottoId[$pick->lotto_id] ?? null;
            if (!$res) {
                continue;
            }

            $eval = $this->evaluateSinglePick($pick->two_digit, $pick->three_digit, $res);

            $pick->update([
                'evaluated_at' => now(),
                'is_two_direct_hit' => $eval['is_two_direct_hit'],
                'is_two_reverse_hit' => $eval['is_two_reverse_hit'],
                'is_three_direct_hit' => $eval['is_three_direct_hit'],
                'is_three_tod_hit' => $eval['is_three_tod_hit'],
                'matched_labels' => $eval['matched_labels'],
                'points' => $eval['points'],
            ]);

            $evaluatedCount++;
        }

        return $evaluatedCount;
    }

    /**
     * ตรวจสอบว่างวดที่เลือกยังเปิดให้ส่งเลขอยู่หรือไม่
     * ล็อกทันทีเมื่อ: 1) มีผลรางวัลแล้ว หรือ 2) เลยเวลา 14:30 น. ของวันออกรางวัล
     */
    public function isDrawOpenForSubmission(?LottoData $lotto): bool
    {
        if (!$lotto || !$lotto->draw_date) {
            return false;
        }

        $resultsMap = $this->loadDrawResultsMap([$lotto->lotto_id]);
        if (isset($resultsMap[$lotto->lotto_id])) {
            return false;
        }

        $tz = config('app.timezone', 'Asia/Bangkok');
        $cutoff = Carbon::parse($lotto->draw_date->format('Y-m-d') . ' 14:30:00', $tz);

        return Carbon::now($tz)->lt($cutoff);
    }

    /**
     * ดึงข้อมูลงวดที่เปิดรับล่าสุด + สถิติเลขมหาชน + ทำเนียบเซียน + โพสต์ในงวด
     */
    public function getBoardData(?string $selectedLottoId, ?int $currentCustomerId): array
    {
        $availableDraws = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->limit(24)
            ->get()
            ->map(fn (LottoData $item) => [
                'value' => $item->lotto_id,
                'label' => $this->cleanDateText($item->date_text) ?: $item->draw_date->format('Y-m-d'),
                'draw_date' => $item->draw_date->format('Y-m-d'),
                'is_fetched' => (bool) $item->is_fetched,
            ])
            ->values()
            ->all();

        // หางวดที่ยังไม่ประกาศผล (เปิดรับอยู่) เป็นค่าเริ่มต้น ถ้าไม่มีให้ใช้งวดล่าสุด
        $defaultLottoId = collect($availableDraws)->firstWhere('is_fetched', false)['value']
            ?? ($availableDraws[0]['value'] ?? '');

        $activeLottoId = $selectedLottoId && collect($availableDraws)->contains('value', $selectedLottoId)
            ? $selectedLottoId
            : $defaultLottoId;

        $activeLotto = $activeLottoId ? LottoData::where('lotto_id', $activeLottoId)->first() : null;
        $isOpen = $this->isDrawOpenForSubmission($activeLotto);
        $drawResult = $activeLottoId ? ($this->loadDrawResultsMap([$activeLottoId])[$activeLottoId] ?? null) : null;

        if (!Schema::hasTable('community_picks')) {
            return [
                'available_draws' => $availableDraws,
                'selected_lotto_id' => $activeLottoId,
                'selected_draw_label' => $activeLotto ? $this->cleanDateText($activeLotto->date_text) : '',
                'is_open' => $isOpen,
                'draw_result' => $drawResult,
                'my_pick' => null,
                'draw_stats' => [
                    'total_picks' => 0,
                    'winners_count' => 0,
                    'top_community_numbers' => [],
                ],
                'draw_winners' => [],
                'picks' => [],
                'leaderboard' => [],
                'my_ranking' => null,
            ];
        }

        // โพสต์ทั้งหมดของงวดที่เลือก
        $drawPicks = CommunityPick::query()
            ->with(['customer:id,name'])
            ->where('lotto_id', $activeLottoId)
            ->orderByDesc('points')
            ->orderByDesc('created_at')
            ->get();

        // คำนวณทำเนียบเซียนรวมทุกงวด (All-time evaluated)
        [$leaderboard, $rankByCustomerId] = $this->buildLeaderboard();

        // สรุปเลขมหาชน (เลข 2 ตัวที่สมาชิกส่งตรงกันมากที่สุดในงวดนี้)
        $twoCounts = [];
        foreach ($drawPicks as $p) {
            $num = $p->two_digit;
            $twoCounts[$num] = ($twoCounts[$num] ?? 0) + 1;
        }
        arsort($twoCounts);
        $topCommunityNumbers = [];
        $totalDrawPicks = $drawPicks->count();
        foreach (array_slice($twoCounts, 0, 8, true) as $num => $cnt) {
            $topCommunityNumbers[] = [
                'number' => (string) $num,
                'count' => (int) $cnt,
                'percent' => $totalDrawPicks > 0 ? (int) round(($cnt / $totalDrawPicks) * 100) : 0,
            ];
        }

        // ผู้ชนะประจำงวดที่เลือก (กรณีออกรางวัลแล้ว)
        $drawWinners = $drawPicks
            ->filter(fn (CommunityPick $p) => $p->points > 0)
            ->take(12)
            ->map(fn (CommunityPick $p) => $this->formatPickItem($p, $rankByCustomerId))
            ->values()
            ->all();

        $myPickModel = $currentCustomerId
            ? $drawPicks->firstWhere('customer_id', $currentCustomerId)
            : null;

        return [
            'available_draws' => $availableDraws,
            'selected_lotto_id' => $activeLottoId,
            'selected_draw_label' => $activeLotto ? $this->cleanDateText($activeLotto->date_text) : '',
            'is_open' => $isOpen,
            'draw_result' => $drawResult,
            'my_pick' => $myPickModel ? $this->formatPickItem($myPickModel, $rankByCustomerId) : null,
            'draw_stats' => [
                'total_picks' => $totalDrawPicks,
                'winners_count' => $drawPicks->where('points', '>', 0)->count(),
                'top_community_numbers' => $topCommunityNumbers,
            ],
            'draw_winners' => $drawWinners,
            'picks' => $drawPicks->take(60)->map(fn (CommunityPick $p) => $this->formatPickItem($p, $rankByCustomerId))->values()->all(),
            'leaderboard' => array_slice($leaderboard, 0, 15),
            'my_ranking' => $currentCustomerId ? ($rankByCustomerId[$currentCustomerId] ?? null) : null,
        ];
    }

    /**
     * จัดอันดับเซียนประจำเว็บจิตตังจากโพสต์ที่ตรวจผลแล้วทั้งหมด
     */
    private function buildLeaderboard(): array
    {
        $evaluatedPicks = CommunityPick::query()
            ->with(['customer:id,name'])
            ->whereNotNull('evaluated_at')
            ->orderByDesc('draw_date')
            ->orderByDesc('created_at')
            ->get();

        if ($evaluatedPicks->isEmpty()) {
            return [[], []];
        }

        $grouped = $evaluatedPicks->groupBy('customer_id');
        $rows = [];

        foreach ($grouped as $customerId => $items) {
            $first = $items->first();
            $customerName = $first->customer?->name ?: ('สมาชิก #' . $customerId);

            $totalPicks = $items->count();
            $totalPoints = (int) $items->sum('points');
            $directHits = $items->filter(fn (CommunityPick $p) => $p->is_two_direct_hit || $p->is_three_direct_hit)->count();
            $anyHits = $items->filter(fn (CommunityPick $p) => $p->points > 0)->count();

            // คำนวณ Streak (เข้าเป้าติดกันกี่งวดล่าสุด)
            $streak = 0;
            foreach ($items as $p) {
                if ($p->points > 0) {
                    $streak++;
                } else {
                    break;
                }
            }

            $rows[] = [
                'customer_id' => (int) $customerId,
                'name' => $customerName,
                'total_points' => $totalPoints,
                'total_picks' => $totalPicks,
                'direct_hits' => $directHits,
                'any_hits' => $anyHits,
                'hit_rate' => $totalPicks > 0 ? (int) round(($anyHits / $totalPicks) * 100) : 0,
                'streak' => $streak,
                'badge' => $this->resolveBadge($totalPoints, $directHits, $streak),
            ];
        }

        usort($rows, function ($a, $b) {
            if ($b['total_points'] !== $a['total_points']) {
                return $b['total_points'] <=> $a['total_points'];
            }
            if ($b['direct_hits'] !== $a['direct_hits']) {
                return $b['direct_hits'] <=> $a['direct_hits'];
            }
            if ($b['streak'] !== $a['streak']) {
                return $b['streak'] <=> $a['streak'];
            }
            return $a['total_picks'] <=> $b['total_picks'];
        });

        $rankByCustomerId = [];
        foreach ($rows as $idx => &$row) {
            $row['rank'] = $idx + 1;
            $rankByCustomerId[$row['customer_id']] = $row;
        }
        unset($row);

        return [$rows, $rankByCustomerId];
    }

    private function resolveBadge(int $points, int $directHits, int $streak): ?string
    {
        if ($streak >= 3) {
            return "🔥 เซียนเข้าติด {$streak} งวด";
        }
        if ($points >= 30 || $directHits >= 4) {
            return '👑 ปรมาจารย์จิตตัง';
        }
        if ($points >= 15 || $directHits >= 2) {
            return '🏅 เซียนมือทอง';
        }
        if ($directHits >= 1) {
            return '✨ เคยเข้าตรงแล้ว';
        }
        return null;
    }

    private function formatPickItem(CommunityPick $p, array $rankByCustomerId): array
    {
        $rankInfo = $rankByCustomerId[$p->customer_id] ?? null;

        return [
            'id' => $p->id,
            'customer_id' => $p->customer_id,
            'customer_name' => $p->customer?->name ?: ('สมาชิก #' . $p->customer_id),
            'customer_rank' => $rankInfo['rank'] ?? null,
            'customer_badge' => $rankInfo['badge'] ?? null,
            'two_digit' => $p->two_digit,
            'three_digit' => $p->three_digit,
            'comment' => $p->comment,
            'evaluated' => $p->evaluated_at !== null,
            'is_two_direct_hit' => (bool) $p->is_two_direct_hit,
            'is_two_reverse_hit' => (bool) $p->is_two_reverse_hit,
            'is_three_direct_hit' => (bool) $p->is_three_direct_hit,
            'is_three_tod_hit' => (bool) $p->is_three_tod_hit,
            'matched_labels' => $p->matched_labels ?? [],
            'points' => (int) $p->points,
            'created_at_label' => $p->created_at?->timezone(config('app.timezone', 'Asia/Bangkok'))->format('d/m/Y H:i น.'),
        ];
    }

    private function evaluateSinglePick(string $twoDigit, ?string $threeDigit, array $res): array
    {
        $twoDirect = false;
        $twoReverse = false;
        $threeDirect = false;
        $threeTod = false;
        $labels = [];
        $points = 0;

        $twoClean = str_pad(preg_replace('/\D/', '', $twoDigit), 2, '0', STR_PAD_LEFT);
        $twoRev = ($twoClean[0] !== $twoClean[1]) ? strrev($twoClean) : null;

        if ($res['top2'] !== '' && $twoClean === $res['top2']) {
            $twoDirect = true;
            $labels[] = '2 ตัวบนตรง';
            $points += self::POINTS_TWO_DIRECT;
        }
        if (in_array($twoClean, $res['bottom2'], true)) {
            $twoDirect = true;
            $labels[] = '2 ตัวล่างตรง';
            $points += self::POINTS_TWO_DIRECT;
        }

        if (!$twoDirect && $twoRev !== null) {
            if ($res['top2'] !== '' && $twoRev === $res['top2']) {
                $twoReverse = true;
                $labels[] = '2 ตัวบน (กลับ)';
                $points += self::POINTS_TWO_REVERSE;
            } elseif (in_array($twoRev, $res['bottom2'], true)) {
                $twoReverse = true;
                $labels[] = '2 ตัวล่าง (กลับ)';
                $points += self::POINTS_TWO_REVERSE;
            }
        }

        if ($threeDigit !== null && trim($threeDigit) !== '') {
            $threeClean = str_pad(preg_replace('/\D/', '', $threeDigit), 3, '0', STR_PAD_LEFT);
            if ($res['top3'] !== '' && $threeClean === $res['top3']) {
                $threeDirect = true;
                $labels[] = '3 ตัวบนตรง';
                $points += self::POINTS_THREE_DIRECT;
            } elseif ($res['top3'] !== '' && $this->sortChars($threeClean) === $this->sortChars($res['top3'])) {
                $threeTod = true;
                $labels[] = '3 ตัวบนโต๊ด';
                $points += self::POINTS_THREE_TOD;
            }

            if (in_array($threeClean, $res['front3'], true)) {
                $threeDirect = true;
                $labels[] = 'เลขหน้า 3 ตัว';
                $points += self::POINTS_THREE_DIRECT;
            }
            if (in_array($threeClean, $res['back3'], true)) {
                $threeDirect = true;
                $labels[] = 'เลขท้าย 3 ตัว';
                $points += self::POINTS_THREE_DIRECT;
            }
        }

        return [
            'is_two_direct_hit' => $twoDirect,
            'is_two_reverse_hit' => $twoReverse,
            'is_three_direct_hit' => $threeDirect,
            'is_three_tod_hit' => $threeTod,
            'matched_labels' => $labels,
            'points' => $points,
        ];
    }

    private function loadDrawResultsMap(array $lottoIds): array
    {
        if (empty($lottoIds)) {
            return [];
        }

        $firstPrizes = LottoPrize::query()
            ->whereIn('lotto_id', $lottoIds)
            ->where('prize_id', 'prizeFirst')
            ->get(['lotto_id', 'numbers'])
            ->keyBy('lotto_id');

        $runningRows = LottoRunningNumber::query()
            ->whereIn('lotto_id', $lottoIds)
            ->whereIn('running_id', ['runningNumberBackTwo', 'runningNumberFrontThree', 'runningNumberBackThree'])
            ->get(['lotto_id', 'running_id', 'numbers']);

        $runningMap = [];
        foreach ($runningRows as $row) {
            $nums = is_array($row->numbers) ? $row->numbers : [];
            $runningMap[$row->lotto_id][$row->running_id] = array_values(array_map(
                fn ($v) => trim((string) $v),
                array_filter($nums, fn ($v) => $v !== null && trim((string) $v) !== '')
            ));
        }

        $map = [];
        foreach ($lottoIds as $lid) {
            $firstArr = $firstPrizes->get($lid)?->numbers;
            $firstNum = (is_array($firstArr) && !empty($firstArr)) ? trim((string) $firstArr[0]) : '';
            $bottom2 = $runningMap[$lid]['runningNumberBackTwo'] ?? [];
            $front3 = $runningMap[$lid]['runningNumberFrontThree'] ?? [];
            $back3 = $runningMap[$lid]['runningNumberBackThree'] ?? [];

            if ($firstNum === '' && empty($bottom2)) {
                continue;
            }

            $map[$lid] = [
                'first_prize' => $firstNum,
                'top2' => strlen($firstNum) >= 2 ? substr($firstNum, -2) : '',
                'top3' => strlen($firstNum) >= 3 ? substr($firstNum, -3) : '',
                'bottom2' => array_map(fn ($v) => str_pad($v, 2, '0', STR_PAD_LEFT), $bottom2),
                'front3' => array_map(fn ($v) => str_pad($v, 3, '0', STR_PAD_LEFT), $front3),
                'back3' => array_map(fn ($v) => str_pad($v, 3, '0', STR_PAD_LEFT), $back3),
            ];
        }

        return $map;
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
