<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Models\LotteryNumber;
use App\Models\LotteryResult;
use App\Models\LottoData;
use App\Models\Platform;
use App\Models\Source;
use App\Models\SourceAccuracyRecord;
use App\Models\UserVote;
use App\Services\SourceTrackRecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SourceProfileController extends Controller
{
    /**
     * หน้าโปรไฟล์สำนัก & สถิติผลงานเลขเด็ดย้อนหลัง (/sources/{source})
     * - สำนักทั่วไป (Free): แสดงเลขงวดปัจจุบัน + ตารางผลงานย้อนหลัง 15 งวดเทียบผลรางวัลจริง
     * - สำนักแนะนำ (Sponsored / is_currently_promoted): ปลดล็อกเลข 100% + แสดงกล่องช่องทางติดต่อ Line ID/เพจ + ตู้โชว์สินค้าวัตถุมงคลของสำนัก
     */
    public function show(Request $request, Source $source)
    {
        $admin = $request->user('web');
        $isAdmin = $admin && $admin->isAdmin();
        $isOwner = $admin && (int) $admin->source_id === (int) $source->id;

        if ($source->status !== 'active' && !$isAdmin && !$isOwner) {
            abort(404);
        }

        // นับยอดการเข้าชมหน้าโปรไฟล์สำนัก (1 ครั้งต่อ Session ต่อสำนัก)
        $sessionKey = 'viewed_source_profile_' . $source->id;
        if (!$request->session()->has($sessionKey)) {
            $source->increment('view_count');
            $source->refresh();
            $request->session()->put($sessionKey, true);
        }

        $isPromoted = $source->isCurrentlyPromoted();
        $canViewVip = \App\Services\SiteSettingService::canUserViewVip($request) || $isOwner;

        // ตรวจสอบว่าสำนักนี้เป็นสำนัก VIP ในงวดล่าสุดหรือไม่
        $trackRanking = app(SourceTrackRecordService::class)->getTrackRecordRanking(10);
        $vipSourceIds = collect($trackRanking['recommended_source_ids'] ?? []);

        $latestDrawDateObj = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->value('draw_date');

        $currentDrawDate = $latestDrawDateObj instanceof \DateTimeInterface
            ? $latestDrawDateObj->format('Y-m-d')
            : ($latestDrawDateObj ? substr((string) $latestDrawDateObj, 0, 10) : now()->toDateString());

        $topPopularSourceIds = LotteryNumber::query()
            ->join('sources', 'sources.id', '=', 'lottery_numbers.source_id')
            ->where('lottery_numbers.draw_date', $currentDrawDate)
            ->where('sources.status', 'active')
            ->whereNull('sources.deleted_at')
            ->whereRaw('NOT (sources.is_promoted = 1 AND (sources.promoted_until IS NULL OR DATE(sources.promoted_until) >= CURDATE()))')
            ->orderByDesc('sources.popularity_score')
            ->pluck('sources.id')
            ->unique()
            ->values();

        if ($topPopularSourceIds->count() > 1) {
            $vipSourceIds->push($topPopularSourceIds->first());
        }

        $isVipSource = !$isPromoted && $vipSourceIds->unique()->contains($source->id);
        $isCurrentDrawLocked = $isVipSource && !$canViewVip;

        // ดึงประวัติการให้เลขของสำนักนี้ 15 งวดล่าสุด
        $numbers = LotteryNumber::query()
            ->where('source_id', $source->id)
            ->orderByDesc('draw_date')
            ->limit(15)
            ->get();

        $drawDates = $numbers->map(fn ($n) => $n->draw_date instanceof \DateTimeInterface
            ? $n->draw_date->format('Y-m-d')
            : substr((string) $n->draw_date, 0, 10)
        )->filter()->unique()->values()->all();

        // ดึงผลรางวัลจริงของงวดเหล่านั้นมาเทียบ
        $resultsByDate = !empty($drawDates)
            ? LotteryResult::whereIn('draw_date', $drawDates)->get()->keyBy(fn ($r) => $r->draw_date instanceof \DateTimeInterface ? $r->draw_date->format('Y-m-d') : substr((string) $r->draw_date, 0, 10))
            : collect();

        // กรณีงวดไหนใน lotto_data ดึงผลหวยมาแล้ว (is_fetched = true) แต่แอดมินยังไม่ได้กดปุ่ม "ซิงค์ผลหวย & คำนวณความแม่นยำ" ลงตาราง lottery_results
        // ให้ซิงค์ผลของงวดนั้นและคำนวณให้อัตโนมัติทันที เพื่อให้หน้าโปรไฟล์สำนักแสดงผลรางวัลและสรุปผลงาน (เข้าตรง/ตัวกลับ/เฉียด/ไม่เข้า) ได้ครบทุกงวดที่ออกผลแล้ว
        if (!empty($drawDates)) {
            $missingDates = array_values(array_diff($drawDates, $resultsByDate->keys()->all()));
            if (!empty($missingDates)) {
                $fetchedLottos = LottoData::whereIn('draw_date', $missingDates)
                    ->where('is_fetched', true)
                    ->get();

                if ($fetchedLottos->isNotEmpty()) {
                    $calcService = app(\App\Services\AccuracyCalculationService::class);
                    foreach ($fetchedLottos as $lottoRow) {
                        try {
                            $syncedResult = $calcService->syncFromLottoDetail($lottoRow->lotto_id, true);
                            if ($syncedResult) {
                                $dKey = $syncedResult->draw_date instanceof \DateTimeInterface
                                    ? $syncedResult->draw_date->format('Y-m-d')
                                    : substr((string) $syncedResult->draw_date, 0, 10);
                                $resultsByDate->put($dKey, $syncedResult);
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }
        }

        $accuracyRecordsByDate = !empty($drawDates)
            ? SourceAccuracyRecord::where('source_id', $source->id)
                ->whereIn('draw_date', $drawDates)
                ->get()
                ->keyBy(fn ($r) => $r->draw_date instanceof \DateTimeInterface ? $r->draw_date->format('Y-m-d') : substr((string) $r->draw_date, 0, 10))
            : collect();

        $trackService = app(SourceTrackRecordService::class);

        $historyRows = $numbers->map(function (LotteryNumber $n, int $idx) use (
            $resultsByDate,
            $accuracyRecordsByDate,
            $trackService,
            $currentDrawDate,
            $isCurrentDrawLocked
        ) {
            $dStr = $n->draw_date instanceof \DateTimeInterface
                ? $n->draw_date->format('Y-m-d')
                : substr((string) $n->draw_date, 0, 10);

            /** @var LotteryResult|null $res */
            $res = $resultsByDate->get($dStr);
            /** @var SourceAccuracyRecord|null $acc */
            $acc = $accuracyRecordsByDate->get($dStr);

            $isPendingDraw = !$res && ($dStr >= $currentDrawDate || $idx === 0);
            $shouldLock = $isPendingDraw && $isCurrentDrawLocked;

            $twoClass = 'none';
            $threeClass = 'none';
            $runningHit = false;

            if ($res) {
                $firstPrizeDigits = preg_replace('/\D/', '', (string) ($res->first_prize ?? '')) ?? '';
                $twoActuals = array_values(array_unique(array_filter([
                    preg_replace('/\D/', '', (string) ($res->last_two_digit ?? '')),
                    strlen($firstPrizeDigits) >= 2 ? substr($firstPrizeDigits, -2) : '',
                ], fn ($v) => strlen($v) === 2)));

                $threeActuals = array_values(array_unique(array_filter([
                    preg_replace('/\D/', '', (string) ($res->last_three_digit ?? '')),
                    strlen($firstPrizeDigits) >= 3 ? substr($firstPrizeDigits, -3) : '',
                ], fn ($v) => strlen($v) === 3)));

                if (!empty($n->two_digit)) {
                    $twoClass = $trackService->classifyAgainstMany((string) $n->two_digit, $twoActuals, 2);
                }
                if (!empty($n->three_digit)) {
                    $threeClass = $trackService->classifyAgainstMany((string) $n->three_digit, $threeActuals, 3);
                }
                if (!empty($n->running_numbers) && is_array($n->running_numbers) && is_array($res->running_numbers)) {
                    $predRun = array_map(fn ($v) => trim((string) $v), $n->running_numbers);
                    $actRun = array_map(fn ($v) => trim((string) $v), $res->running_numbers);
                    $runningHit = !empty(array_intersect($predRun, $actRun));
                }
            }

            // เงื่อนไขสรุปผลงานแบบตรงไปตรงมา:
            // - "เข้าตรง" เฉพาะ 2 ตัวเข้าตรง (บน/ล่าง) หรือ 3 ตัวเข้าตรง เท่านั้น!
            // - เลขวิ่งแยกเป็นสถานะ "running" (เข้าเลขวิ่ง) ไม่เหมารวมเป็นเข้าตรง
            $overallStatus = 'pending';
            if ($res) {
                if ($twoClass === 'direct' || $threeClass === 'direct') {
                    $overallStatus = 'direct';
                } elseif ($twoClass === 'reverse' || $threeClass === 'reverse') {
                    $overallStatus = 'reverse';
                } elseif ($runningHit) {
                    $overallStatus = 'running';
                } elseif ($twoClass === 'near' || $threeClass === 'near') {
                    $overallStatus = 'near';
                } else {
                    $overallStatus = 'miss';
                }
            }

            return [
                'id' => $n->id,
                'draw_date' => $dStr,
                'is_latest_draw' => $dStr === $currentDrawDate,
                'is_vip_locked' => $shouldLock,
                'two_digit' => $shouldLock ? '••' : ($n->two_digit ?: '-'),
                'three_digit' => $shouldLock ? '•••' : ($n->three_digit ?: '-'),
                'running_numbers' => is_array($n->running_numbers) && count($n->running_numbers) > 0
                    ? implode(', ', $n->running_numbers)
                    : '-',
                'has_result' => (bool) $res,
                'actual_first_prize' => $res?->first_prize,
                'actual_two_digit' => $res?->last_two_digit,
                'actual_three_digit' => $res?->last_three_digit,
                'two_hit_type' => $twoClass,
                'three_hit_type' => $threeClass,
                'running_hit' => $runningHit,
                'overall_status' => $overallStatus,
            ];
        })->values();

        $currentDrawNumber = $historyRows->firstWhere('draw_date', $currentDrawDate) ?? $historyRows->first();

        // สถิติสรุป 10 งวดล่าสุดที่มีผลรางวัลแล้ว
        $evaluatedRows = $historyRows->where('has_result', true)->take(10);
        $summaryStats = [
            'evaluated_draws' => $evaluatedRows->count(),
            'direct_draws' => $evaluatedRows->where('overall_status', 'direct')->count(),
            'reverse_draws' => $evaluatedRows->where('overall_status', 'reverse')->count(),
            'running_draws' => $evaluatedRows->where('overall_status', 'running')->count(),
            'near_draws' => $evaluatedRows->where('overall_status', 'near')->count(),
            'total_votes' => UserVote::where('source_id', $source->id)->count(),
            'current_draw_votes' => UserVote::where('source_id', $source->id)->where('draw_date', $currentDrawDate)->count(),
        ];

        // ดึงสินค้าวัตถุมงคลของสำนักนี้ (แสดงเฉพาะเมื่อสำนักเป็นสำนักแนะนำ Sponsored เท่านั้น!)
        $products = [];
        if ($isPromoted) {
            $platform = Platform::where('slug', 'source-' . $source->id)->first();

            if ($platform) {
                $products = AffiliateProduct::where('platform_id', $platform->id)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderByDesc('id')
                    ->get()
                    ->map(fn (AffiliateProduct $p) => [
                        'id' => $p->id,
                        'title' => $p->title,
                        'description' => $p->description,
                        'image_url' => \App\Services\MediaStorageService::url($p->image_url),
                        'affiliate_url' => route('affiliate.go', $p->id),
                    ])
                    ->values()
                    ->all();
            }
        }

        // สถานะการโหวตของผู้ชมปัจจุบัน
        $customerId = Auth::guard('customer')->id();
        $userId = $customerId ? null : Auth::guard('web')->id();
        $isVoterLoggedIn = (bool) ($customerId || $userId);
        $remainingVotes = 0;
        if ($isVoterLoggedIn) {
            $voterColumn = $customerId ? 'customer_id' : 'user_id';
            $voterId = $customerId ?: $userId;
            $usedVotes = UserVote::where($voterColumn, $voterId)
                ->where('draw_date', $currentDrawDate)
                ->count();
            $remainingVotes = max(0, 3 - $usedVotes);
        }

        return Inertia::render('SourceProfile/Show', [
            'source' => [
                'id' => $source->id,
                'name' => $source->name,
                // ล็อกคำโปรย / Line ID / ชื่อเพจ ให้แสดงเฉพาะสำนักที่จ่ายเงินโปรโมท (Sponsored) เท่านั้น!
                'description' => $isPromoted ? $source->description : null,
                'view_count' => (int) ($source->view_count ?? 0),
                'popularity_score' => (int) ($source->popularity_score ?? 0),
                'is_currently_promoted' => $isPromoted,
                'is_vip_source' => $isVipSource,
                'status' => $source->status,
            ],
            'currentDrawDate' => $currentDrawDate,
            'currentDrawNumber' => $currentDrawNumber,
            'historyRows' => $historyRows,
            'summaryStats' => $summaryStats,
            'products' => $products,
            'canViewVip' => $canViewVip,
            'voteStatus' => [
                'is_logged_in' => $isVoterLoggedIn,
                'remaining_votes' => $remainingVotes,
            ],
        ]);
    }
}
