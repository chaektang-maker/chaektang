<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LottoData;
use App\Models\Platform;
use App\Services\PersonalLuckySummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PersonalLuckyController extends Controller
{
    public function __construct(
        protected PersonalLuckySummaryService $summaryService
    ) {}

    public function index()
    {
        $latestLotto = LottoData::query()
            ->whereNotNull('draw_date')
            ->orderByDesc('draw_date')
            ->first();

        $drawLabel = '';
        if ($latestLotto && $latestLotto->date_text) {
            $clean = str_replace([
                'ตรวจสลากกินแบ่งรัฐบาล', 'ตรวจหวย', 'ลากกินแบ่งรัฐบาลงวดประจำวันที่-',
                'กกินแบ่งรัฐบาล งวดประจำวันที่', 'กกินแบ่งรัฐบาล', 'งวดประจำวันที่', 'งวดวันที่',
            ], '', $latestLotto->date_text);
            $drawLabel = trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', $clean)) ?? '');
        }

        // ดึงสปอนเซอร์/สินค้าสายมูที่เกี่ยวข้อง (เบอร์มงคล / ป้ายทะเบียน / ฮวงจุ้ยบ้าน / หน้าแรก)
        $affiliateSections = Platform::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('display_pages')
                    ->orWhereJsonContains('display_pages', 'phone_analyzer')
                    ->orWhereJsonContains('display_pages', 'license_plate_analyzer')
                    ->orWhereJsonContains('display_pages', 'house_number_analyzer')
                    ->orWhereJsonContains('display_pages', 'home');
            })
            ->with(['affiliateProducts' => function ($q) {
                $q->where('is_active', true)->orderBy('sort_order')->limit(4);
            }])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Platform $p) => $p->affiliateProducts->isNotEmpty())
            ->map(fn (Platform $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'logo_url' => $p->logo_url,
                'shop_url' => route('shops.show', $p->id),
                'products' => $p->affiliateProducts->map(fn ($prod) => [
                    'id' => $prod->id,
                    'title' => $prod->title,
                    'description' => $prod->description,
                    'image_url' => $prod->image_url,
                    'go_url' => route('affiliate.go', $prod->id),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        $birthDayOptions = collect(PersonalLuckySummaryService::birthDayMeta())
            ->map(fn ($meta, $key) => ['value' => $key, 'label' => $meta['label']])
            ->values()
            ->all();

        return Inertia::render('Public/PersonalLucky', [
            'drawLabel' => $drawLabel,
            'birthDayOptions' => $birthDayOptions,
            'affiliateSections' => $affiliateSections,
        ]);
    }

    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:20'],
            'plate_prefix' => ['nullable', 'string', 'max:10'],
            'plate_digits' => ['nullable', 'string', 'max:10'],
            'house_number' => ['nullable', 'string', 'max:30'],
            'birth_day' => ['nullable', 'string', 'in:sunday,monday,tuesday,wednesday_day,wednesday_night,thursday,friday,saturday'],
        ]);

        $hasAny = trim((string) ($validated['phone'] ?? '')) !== ''
            || trim((string) ($validated['plate_digits'] ?? '')) !== ''
            || trim((string) ($validated['house_number'] ?? '')) !== ''
            || trim((string) ($validated['birth_day'] ?? '')) !== '';

        if (!$hasAny) {
            return response()->json([
                'message' => 'กรุณากรอกข้อมูลอย่างน้อย 1 อย่าง (เบอร์โทร, ทะเบียนรถ, บ้านเลขที่ หรือวันเกิด)',
            ], 422);
        }

        $result = $this->summaryService->summarize($validated);

        return response()->json($result);
    }
}
