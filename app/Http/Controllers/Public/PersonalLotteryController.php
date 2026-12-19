<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LottoData;
use App\Models\LottoPrize;
use App\Models\LottoRunningNumber;
use App\Models\PersonalLotteryNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class PersonalLotteryController extends Controller
{
    public function index(Request $request)
    {
        $availableDraws = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->limit(50)
            ->get()
            ->map(fn (LottoData $item) => [
                'value' => $item->lotto_id,
                'label' => $this->cleanDateText($item->date_text),
                'draw_date' => $item->draw_date?->format('Y-m-d'),
                'is_fetched' => (bool) $item->is_fetched,
            ])
            ->values()
            ->all();

        $customer = $request->user('customer');
        $evaluatedNotes = [];
        $summary = $this->emptySummary();

        if ($customer && Schema::hasTable('personal_lottery_notes')) {
            $rawNotes = PersonalLotteryNote::query()
                ->where('customer_id', $customer->id)
                ->orderByDesc('draw_date')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (PersonalLotteryNote $n) => [
                    'id' => $n->id,
                    'lotto_id' => $n->lotto_id,
                    'draw_date' => $n->draw_date?->format('Y-m-d'),
                    'number' => $n->number,
                    'quantity' => (int) $n->quantity,
                    'cost' => (int) $n->cost,
                    'note' => $n->note,
                    'created_at' => $n->created_at?->format('d/m/Y H:i'),
                ])
                ->all();

            [$evaluatedNotes, $summary] = $this->evaluateItems($rawNotes);
        }

        // Default draw สำหรับฟอร์มจดเลข: เลือกงวดล่าสุดที่ยังไม่ประกาศผลก่อน ถ้าไม่มีให้ใช้งวดล่าสุด
        $defaultLottoId = collect($availableDraws)->firstWhere('is_fetched', false)['value']
            ?? ($availableDraws[0]['value'] ?? '');

        return Inertia::render('Public/MyNumbers', [
            'isLoggedInCustomer' => (bool) $customer,
            'availableDraws' => $availableDraws,
            'defaultLottoId' => $defaultLottoId,
            'notes' => $evaluatedNotes,
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return redirect()->route('login');
        }

        if (!Schema::hasTable('personal_lottery_notes')) {
            return back()->with('error', 'ระบบฐานข้อมูลสมุดจดหวยยังไม่ได้อัปเดต กรุณาแจ้งผู้ดูแลระบบ');
        }

        $validated = $request->validate([
            'lotto_id' => ['required', 'string', 'exists:lotto_data,lotto_id'],
            'number' => ['required', 'string', 'regex:/^([0-9]{2}|[0-9]{3}|[0-9]{6})$/'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'lotto_id.required' => 'กรุณาเลือกงวดสลาก',
            'lotto_id.exists' => 'ไม่พบงวดสลากที่เลือกในระบบ',
            'number.required' => 'กรุณากรอกหมายเลขที่ซื้อ',
            'number.regex' => 'กรุณากรอกเฉพาะตัวเลข 2 หลัก, 3 หลัก หรือ 6 หลักเท่านั้น',
        ]);

        $lotto = LottoData::where('lotto_id', $validated['lotto_id'])->first();
        $qty = (int) ($validated['quantity'] ?? 1);
        $cost = array_key_exists('cost', $validated) && $validated['cost'] !== null
            ? (int) $validated['cost']
            : $qty * 80;

        PersonalLotteryNote::create([
            'customer_id' => $customer->id,
            'lotto_id' => $validated['lotto_id'],
            'draw_date' => $lotto?->draw_date,
            'number' => $validated['number'],
            'quantity' => $qty,
            'cost' => $cost,
            'note' => trim((string) ($validated['note'] ?? '')) ?: null,
        ]);

        return redirect()->route('my-numbers.index')
            ->with('success', 'บันทึกเลข ' . $validated['number'] . ' ลงสมุดจดหวยเรียบร้อยแล้ว');
    }

    public function destroy(Request $request, PersonalLotteryNote $note)
    {
        $customer = $request->user('customer');
        if (!$customer || (int) $note->customer_id !== (int) $customer->id) {
            abort(403, 'คุณไม่มีสิทธิ์ลบรายการนี้');
        }

        $note->delete();

        return redirect()->route('my-numbers.index')
            ->with('success', 'ลบรายการออกจากสมุดจดหวยแล้ว');
    }

    /**
     * ตรวจผลรางวัลอัตโนมัติสำหรับผู้ใช้งานที่ยังไม่ล็อกอิน (เก็บรายการใน localStorage)
     */
    public function evaluateGuest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'max:100'],
            'items.*.id' => ['required'],
            'items.*.lotto_id' => ['required', 'string', 'max:20'],
            'items.*.number' => ['required', 'string', 'regex:/^([0-9]{2}|[0-9]{3}|[0-9]{6})$/'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'items.*.cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.created_at' => ['nullable', 'string', 'max:40'],
        ]);

        [$evaluated, $summary] = $this->evaluateItems($validated['items']);

        return response()->json([
            'notes' => $evaluated,
            'summary' => $summary,
        ]);
    }

    /**
     * นำเข้ารายการที่จดไว้ในเครื่อง (Guest localStorage) เข้าบัญชีสมาชิกเมื่อล็อกอิน/สมัครสมาชิก
     */
    public function importGuest(Request $request): JsonResponse
    {
        $customer = $request->user('customer');
        if (!$customer || !Schema::hasTable('personal_lottery_notes')) {
            return response()->json(['imported' => 0]);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'max:100'],
            'items.*.lotto_id' => ['required', 'string', 'max:20'],
            'items.*.number' => ['required', 'string', 'regex:/^([0-9]{2}|[0-9]{3}|[0-9]{6})$/'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'items.*.cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $lottoIds = collect($validated['items'])->pluck('lotto_id')->unique()->values()->all();
        $lottoMap = LottoData::whereIn('lotto_id', $lottoIds)->get()->keyBy('lotto_id');

        $imported = 0;
        foreach ($validated['items'] as $item) {
            $lotto = $lottoMap->get($item['lotto_id']);
            if (!$lotto) {
                continue;
            }

            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $cost = array_key_exists('cost', $item) && $item['cost'] !== null
                ? max(0, (int) $item['cost'])
                : $qty * 80;
            $note = trim((string) ($item['note'] ?? '')) ?: null;

            PersonalLotteryNote::create([
                'customer_id' => $customer->id,
                'lotto_id' => $lotto->lotto_id,
                'draw_date' => $lotto->draw_date,
                'number' => $item['number'],
                'quantity' => $qty,
                'cost' => $cost,
                'note' => $note,
            ]);
            $imported++;
        }

        return response()->json(['imported' => $imported]);
    }

    /**
     * ตรวจผลรางวัลอัตโนมัติให้กับรายการเลขทั้งหมด (โหลดผลรางวัลแบบ Batch ไม่เกิด N+1)
     */
    private function evaluateItems(array $items): array
    {
        if (empty($items)) {
            return [[], $this->emptySummary()];
        }

        $lottoIds = collect($items)->pluck('lotto_id')->unique()->values()->all();

        $lottoMap = LottoData::whereIn('lotto_id', $lottoIds)
            ->get()
            ->keyBy('lotto_id');

        $prizesByLotto = LottoPrize::whereIn('lotto_id', $lottoIds)
            ->get()
            ->groupBy('lotto_id');

        $runningByLotto = LottoRunningNumber::whereIn('lotto_id', $lottoIds)
            ->get()
            ->groupBy('lotto_id');

        $evaluated = [];
        $summary = $this->emptySummary();

        foreach ($items as $item) {
            $lottoId = (string) ($item['lotto_id'] ?? '');
            $number = (string) ($item['number'] ?? '');
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $cost = max(0, (int) ($item['cost'] ?? ($qty * 80)));

            $lotto = $lottoMap->get($lottoId);
            $dateLabel = $lotto ? $this->cleanDateText($lotto->date_text) : $lottoId;
            $drawDate = $lotto?->draw_date?->format('Y-m-d') ?? ($item['draw_date'] ?? null);

            $prizes = $prizesByLotto->get($lottoId) ?? collect();
            $runnings = $runningByLotto->get($lottoId) ?? collect();

            $isFetched = $lotto && $lotto->is_fetched && ($prizes->isNotEmpty() || $runnings->isNotEmpty());

            $status = 'pending';
            $matchedPrizes = [];
            $winPerTicket = 0;
            $totalWin = 0;

            if ($isFetched) {
                $check = $this->checkSingleNumber($number, $prizes, $runnings);
                $matchedPrizes = $check['matched_prizes'];
                $winPerTicket = $check['win_per_ticket'];
                $totalWin = $winPerTicket * $qty;
                $status = !empty($matchedPrizes) ? 'won' : 'lost';
            }

            $summary['total_notes']++;
            $summary['total_tickets'] += $qty;
            $summary['total_cost'] += $cost;

            if ($status === 'pending') {
                $summary['pending_count']++;
            } elseif ($status === 'won') {
                $summary['won_count']++;
                $summary['total_winnings'] += $totalWin;
            } else {
                $summary['lost_count']++;
            }

            $evaluated[] = [
                'id' => $item['id'],
                'lotto_id' => $lottoId,
                'draw_date' => $drawDate,
                'date_label' => $dateLabel,
                'number' => $number,
                'quantity' => $qty,
                'cost' => $cost,
                'note' => $item['note'] ?? null,
                'created_at' => $item['created_at'] ?? null,
                'status' => $status,
                'matched_prizes' => $matchedPrizes,
                'win_per_ticket' => $winPerTicket,
                'total_winnings' => $totalWin,
            ];
        }

        $summary['net_profit'] = $summary['total_winnings'] - $summary['total_cost'];

        return [$evaluated, $summary];
    }

    /**
     * ตรวจเลข 1 รายการ (รองรับ 6 หลัก, 3 หลัก, 2 หลัก)
     */
    private function checkSingleNumber(string $number, $prizes, $runnings): array
    {
        $matched = [];
        $winPerTicket = 0;
        $number = trim($number);
        $len = strlen($number);

        $containsNumber = static function ($list, string $target): bool {
            if (!is_array($list) || empty($list)) {
                return false;
            }
            $normalizedTarget = trim($target);
            foreach ($list as $val) {
                if (trim((string) $val) === $normalizedTarget) {
                    return true;
                }
            }
            return false;
        };

        $firstPrizeRow = $prizes->firstWhere('prize_id', 'prizeFirst');
        $firstPrizeNum = trim((string) ($firstPrizeRow->numbers[0] ?? ''));

        if ($len === 6) {
            $prizeMap = [
                'prizeFirst' => 'รางวัลที่ 1',
                'prizeFirstNear' => 'รางวัลข้างเคียงรางวัลที่ 1',
                'prizeSecond' => 'รางวัลที่ 2',
                'prizeThird' => 'รางวัลที่ 3',
                'prizeForth' => 'รางวัลที่ 4',
                'prizeFifth' => 'รางวัลที่ 5',
            ];

            foreach ($prizeMap as $prizeId => $label) {
                $row = $prizes->firstWhere('prize_id', $prizeId);
                if ($row && $containsNumber($row->numbers ?? [], $number)) {
                    $reward = (int) str_replace(',', '', (string) $row->reward);
                    $matched[] = ['name' => $label, 'reward' => $reward];
                    $winPerTicket += $reward;
                }
            }

            // เลขหน้า 3 ตัว / เลขท้าย 3 ตัว / เลขท้าย 2 ตัว สำหรับสลาก 6 หลัก
            $front3 = substr($number, 0, 3);
            $back3 = substr($number, -3);
            $back2 = substr($number, -2);

            $frontThreeRow = $runnings->firstWhere('running_id', 'runningNumberFrontThree');
            if ($frontThreeRow && $containsNumber($frontThreeRow->numbers ?? [], $front3)) {
                $reward = (int) str_replace(',', '', (string) $frontThreeRow->reward);
                $matched[] = ['name' => 'รางวัลเลขหน้า 3 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }

            $backThreeRow = $runnings->firstWhere('running_id', 'runningNumberBackThree');
            if ($backThreeRow && $containsNumber($backThreeRow->numbers ?? [], $back3)) {
                $reward = (int) str_replace(',', '', (string) $backThreeRow->reward);
                $matched[] = ['name' => 'รางวัลเลขท้าย 3 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }

            $backTwoRow = $runnings->firstWhere('running_id', 'runningNumberBackTwo');
            if ($backTwoRow && $containsNumber($backTwoRow->numbers ?? [], $back2)) {
                $reward = (int) str_replace(',', '', (string) $backTwoRow->reward);
                $matched[] = ['name' => 'รางวัลเลขท้าย 2 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }
        } elseif ($len === 3) {
            $frontThreeRow = $runnings->firstWhere('running_id', 'runningNumberFrontThree');
            if ($frontThreeRow && $containsNumber($frontThreeRow->numbers ?? [], $number)) {
                $reward = (int) str_replace(',', '', (string) $frontThreeRow->reward);
                $matched[] = ['name' => 'รางวัลเลขหน้า 3 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }

            $backThreeRow = $runnings->firstWhere('running_id', 'runningNumberBackThree');
            if ($backThreeRow && $containsNumber($backThreeRow->numbers ?? [], $number)) {
                $reward = (int) str_replace(',', '', (string) $backThreeRow->reward);
                $matched[] = ['name' => 'รางวัลเลขท้าย 3 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }

            if ($firstPrizeNum !== '' && strlen($firstPrizeNum) >= 3 && substr($firstPrizeNum, -3) === $number) {
                $matched[] = ['name' => 'ตรง 3 ตัวท้ายรางวัลที่ 1', 'reward' => 0];
            }
        } elseif ($len === 2) {
            $backTwoRow = $runnings->firstWhere('running_id', 'runningNumberBackTwo');
            if ($backTwoRow && $containsNumber($backTwoRow->numbers ?? [], $number)) {
                $reward = (int) str_replace(',', '', (string) $backTwoRow->reward);
                $matched[] = ['name' => 'รางวัลเลขท้าย 2 ตัว', 'reward' => $reward];
                $winPerTicket += $reward;
            }

            if ($firstPrizeNum !== '' && strlen($firstPrizeNum) >= 2 && substr($firstPrizeNum, -2) === $number) {
                $matched[] = ['name' => 'ตรง 2 ตัวท้ายรางวัลที่ 1', 'reward' => 0];
            }
        }

        return [
            'matched_prizes' => $matched,
            'win_per_ticket' => $winPerTicket,
        ];
    }

    private function emptySummary(): array
    {
        return [
            'total_notes' => 0,
            'total_tickets' => 0,
            'pending_count' => 0,
            'won_count' => 0,
            'lost_count' => 0,
            'total_cost' => 0,
            'total_winnings' => 0,
            'net_profit' => 0,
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
