<?php

namespace App\Services;

use App\Models\LotteryNumber;
use App\Models\LottoData;

class ConsensusNumberService
{
    /**
     * สรุปเลขชนหลายสำนักประจำงวด (2 ตัว, 3 ตัว, และเลขวิ่ง)
     *
     * @param string|null $drawDate วันที่งวด (YYYY-MM-DD) ถ้าไม่ส่งจะใช้งวดล่าสุดที่มีเลขในระบบ
     * @param bool $canViewVip สิทธิ์ดูเลข VIP อันดับ 1
     * @param int $limit จำนวนอันดับสูงสุดของเลข 2 ตัว
     * @return array
     */
    public function getConsensusForDraw(?string $drawDate, bool $canViewVip = false, int $limit = 10): array
    {
        if (!$drawDate) {
            return $this->emptyResult(null, null);
        }

        $lottoData = LottoData::whereDate('draw_date', $drawDate)->first();
        $dateLabel = $lottoData ? $this->cleanDateText($lottoData->date_text) : $drawDate;

        $records = LotteryNumber::query()
            ->with(['source:id,name,status,is_promoted,promoted_until'])
            ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
            ->where('lottery_numbers.draw_date', $drawDate)
            ->where('sources.status', 'active')
            ->whereNull('sources.deleted_at')
            ->select('lottery_numbers.*')
            ->get();

        $totalSources = $records->pluck('source_id')->unique()->count();

        if ($totalSources === 0) {
            return $this->emptyResult($drawDate, $dateLabel);
        }

        $twoDigitMap = [];
        $threeDigitMap = [];
        $runningMap = [];

        foreach ($records as $record) {
            $sourceId = (int) $record->source_id;
            $sourceName = trim((string) ($record->source?->name ?? ''));
            if ($sourceName === '') {
                continue;
            }

            // 1. เลข 2 ตัว (รองรับกรณีคั่นด้วยช่องว่างหรือจุลภาค)
            $twoRaw = trim((string) ($record->two_digit ?? ''));
            if ($twoRaw !== '') {
                $parts = preg_split('/[\s,\/|]+/', $twoRaw) ?: [];
                $seenTwo = [];
                foreach ($parts as $p) {
                    $num = preg_replace('/\D/', '', $p);
                    if (strlen($num) === 2 && !isset($seenTwo[$num])) {
                        $seenTwo[$num] = true;
                        $twoDigitMap[$num][$sourceId] = $sourceName;
                    }
                }
            }

            // 2. เลข 3 ตัว
            $threeRaw = trim((string) ($record->three_digit ?? ''));
            if ($threeRaw !== '') {
                $parts = preg_split('/[\s,\/|]+/', $threeRaw) ?: [];
                $seenThree = [];
                foreach ($parts as $p) {
                    $num = preg_replace('/\D/', '', $p);
                    if (strlen($num) === 3 && !isset($seenThree[$num])) {
                        $seenThree[$num] = true;
                        $threeDigitMap[$num][$sourceId] = $sourceName;
                    }
                }
            }

            // 3. เลขวิ่ง (Array หรือ String)
            $runningRaw = $record->running_numbers;
            $runningItems = [];
            if (is_array($runningRaw)) {
                $runningItems = $runningRaw;
            } elseif (is_string($runningRaw) && trim($runningRaw) !== '') {
                $runningItems = preg_split('/[\s,\/|]+/', trim($runningRaw)) ?: [];
            }

            $seenRun = [];
            foreach ($runningItems as $r) {
                $digits = preg_replace('/\D/', '', (string) $r);
                if ($digits === '') {
                    continue;
                }
                foreach (str_split($digits) as $d) {
                    if (!isset($seenRun[$d])) {
                        $seenRun[$d] = true;
                        $runningMap[$d][$sourceId] = $sourceName;
                    }
                }
            }
        }

        // จัดเรียงเลข 2 ตัว: มากไปน้อย แล้วตามเลข
        $twoDigitList = $this->formatRankedList($twoDigitMap, $totalSources, $limit, true, $canViewVip);

        // เลขทางเลือก (คนตามน้อย): เลข 2 ตัวที่ยังไม่ชนกระแส (1 สำนัก) คัดจากสำนักที่มีสถิติเข้าตรงดีใน 10 งวดล่าสุด
        $alternativeTwoDigit = $this->buildAlternativeTwoDigit($twoDigitMap, $twoDigitList, 5);

        // เลข 3 ตัว: เอาเฉพาะที่ชนตั้งแต่ 2 สำนักขึ้นไปก่อน ถ้าไม่มีเลยไม่แสดง (จะได้ไม่รก)
        $threeDigitCollided = array_filter($threeDigitMap, fn ($sources) => count($sources) >= 2);
        $threeDigitList = $this->formatRankedList($threeDigitCollided, $totalSources, 6, false, $canViewVip);

        // เลขวิ่ง: เอามา 5 อันดับสูงสุด
        $runningList = $this->formatRankedList($runningMap, $totalSources, 5, false, true);

        $hasTwoCollision = collect($twoDigitList)->contains(fn ($item) => $item['count'] >= 2);

        return [
            'draw_date' => $drawDate,
            'date_label' => $dateLabel,
            'total_sources' => $totalSources,
            'has_two_collision' => $hasTwoCollision,
            'two_digit' => $twoDigitList,
            'alternative_two_digit' => $alternativeTwoDigit,
            'three_digit' => $threeDigitList,
            'running_numbers' => $runningList,
        ];
    }

    /**
     * แปลง map เป็น array เรียงอันดับพร้อมรายชื่อสำนักที่ให้ตรงกัน
     */
    private function formatRankedList(
        array $map,
        int $totalSources,
        int $limit,
        bool $lockTopForVip,
        bool $canViewVip
    ): array {
        if (empty($map)) {
            return [];
        }

        $items = [];
        foreach ($map as $number => $sourcesById) {
            $sourceNames = array_values($sourcesById);
            $count = count($sourceNames);
            $items[] = [
                'number' => (string) $number,
                'count' => $count,
                'percent' => $totalSources > 0 ? (int) round(($count / $totalSources) * 100) : 0,
                'sources' => array_slice($sourceNames, 0, 5),
                'more_sources_count' => max(0, $count - 5),
            ];
        }

        usort($items, function ($a, $b) {
            if ($b['count'] !== $a['count']) {
                return $b['count'] <=> $a['count'];
            }
            return strcmp($a['number'], $b['number']);
        });

        $items = array_slice($items, 0, $limit);

        $result = [];
        foreach ($items as $index => $item) {
            $isLocked = $lockTopForVip && $index === 0 && !$canViewVip;
            $result[] = [
                'rank' => $index + 1,
                'number' => $isLocked ? str_repeat('•', strlen($item['number'])) : $item['number'],
                'count' => $item['count'],
                'percent' => $item['percent'],
                'sources' => $isLocked ? [] : $item['sources'],
                'more_sources_count' => $isLocked ? 0 : $item['more_sources_count'],
                'is_collision' => $item['count'] >= 2,
                'is_vip_locked' => $isLocked,
            ];
        }

        return $result;
    }

    /**
     * คัดเลือก "เลขทางเลือก (คนตามน้อย)" — เลข 2 ตัวที่ยังไม่ชนกระแส (ให้เพียง 1 สำนัก)
     * โดยเรียงจากสำนักที่มีสถิติเข้าตรงดีใน 10 งวดล่าสุด (แสดงอย่างเป็นกลาง)
     */
    private function buildAlternativeTwoDigit(array $twoDigitMap, array $topTwoDigitList, int $limit = 5): array
    {
        $topNumbers = collect($topTwoDigitList)
            ->pluck('number')
            ->filter(fn ($n) => preg_match('/^\d{2}$/', (string) $n))
            ->flip()
            ->all();

        $uniqueEntries = [];
        foreach ($twoDigitMap as $number => $sourcesById) {
            if (count($sourcesById) !== 1 || isset($topNumbers[(string) $number])) {
                continue;
            }
            $sourceId = (int) array_key_first($sourcesById);
            $sourceName = (string) reset($sourcesById);
            $uniqueEntries[] = [
                'number' => (string) $number,
                'source_id' => $sourceId,
                'source_name' => $sourceName,
            ];
        }

        if (empty($uniqueEntries)) {
            return [];
        }

        $trackRanking = app(SourceTrackRecordService::class)->getTrackRecordRanking(10);
        $trackBySource = collect($trackRanking['track_records'] ?? [])->keyBy('source_id');

        usort($uniqueEntries, function ($a, $b) use ($trackBySource) {
            $ta = $trackBySource->get($a['source_id']);
            $tb = $trackBySource->get($b['source_id']);

            $conA = (int) ($ta['consecutive_direct_draws'] ?? 0);
            $conB = (int) ($tb['consecutive_direct_draws'] ?? 0);
            if ($conB !== $conA) {
                return $conB <=> $conA;
            }

            $dirA = (int) ($ta['draws_direct'] ?? 0);
            $dirB = (int) ($tb['draws_direct'] ?? 0);
            if ($dirB !== $dirA) {
                return $dirB <=> $dirA;
            }

            return strcmp($a['number'], $b['number']);
        });

        // เลือกไม่ซ้ำสำนักก่อนเพื่อให้หลากหลาย
        $picked = [];
        $usedSources = [];
        foreach ($uniqueEntries as $entry) {
            if (isset($usedSources[$entry['source_id']])) {
                continue;
            }
            $track = $trackBySource->get($entry['source_id']);
            $picked[] = [
                'number' => $entry['number'],
                'source_id' => $entry['source_id'],
                'source_name' => $entry['source_name'],
                'draws_direct' => (int) ($track['draws_direct'] ?? 0),
                'last_draws_count' => (int) ($track['last_10_draws_count'] ?? 0),
                'consecutive_direct_draws' => (int) ($track['consecutive_direct_draws'] ?? 0),
            ];
            $usedSources[$entry['source_id']] = true;
            if (count($picked) >= $limit) {
                break;
            }
        }

        return $picked;
    }

    private function emptyResult(?string $drawDate, ?string $dateLabel): array
    {
        return [
            'draw_date' => $drawDate,
            'date_label' => $dateLabel,
            'total_sources' => 0,
            'has_two_collision' => false,
            'two_digit' => [],
            'alternative_two_digit' => [],
            'three_digit' => [],
            'running_numbers' => [],
        ];
    }

    private function cleanDateText(?string $dateText): string
    {
        if (!$dateText) {
            return '';
        }
        $clean = str_replace([
            'ลากกินแบ่งรัฐบาลงวดประจำวันที่-',
            'กกินแบ่งรัฐบาล งวดประจำวันที่',
            'กกินแบ่งรัฐบาล',
            'ลา ',
            'ผสลา',
            'งวด',
            'ผสล',
            'ประจำวันที่',
            '-',
        ], ['', '', '', '', '', '', '', '', ' '], $dateText);

        return trim(preg_replace('/\s+/', ' ', $clean));
    }
}
