<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Services\HouseNumberAnalysisService;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HouseNumberAnalyzerController extends Controller
{
    public function index(Request $request, HouseNumberAnalysisService $service)
    {
        $houseNumberQuery = trim($request->string('house_number')->toString());
        $houseTypeQuery = trim($request->string('house_type')->toString()) ?: 'detached';
        $birthDayQuery = trim($request->string('birth_day')->toString());

        $analysisResult = session('house_analysis_result');
        $analysisError = session('house_analysis_error');

        // รองรับ URL สำหรับแชร์ผลวิเคราะห์ เช่น /house-number-analyzer?house_number=99/15&birth_day=sunday
        if (!$analysisResult && $houseNumberQuery !== '') {
            $res = $service->analyze($houseNumberQuery, $houseTypeQuery, $birthDayQuery ?: null);
            if ($res['success']) {
                $analysisResult = $res;
            } else {
                $analysisError = $res['error'] ?? null;
            }
        }

        // ดึงสินค้าแก้เคล็ด / ป้ายบ้านเลขที่ / สปอนเซอร์ที่เปิดแสดงในหน้าวิเคราะห์บ้านเลขที่มงคล
        $sponsorProducts = AffiliateProduct::query()
            ->with('platform:id,name,logo_url')
            ->where('is_active', true)
            ->whereHas('platform', fn ($q) => $q->where('is_active', true)->forPage('house_number_analyzer'))
            ->orderBy('sort_order')
            ->get(['id', 'platform_id', 'title', 'description', 'image_url', 'affiliate_url'])
            ->sortByDesc(function (AffiliateProduct $p) {
                $haystack = mb_strtolower(($p->title ?? '') . ' ' . ($p->description ?? '') . ' ' . ($p->platform?->name ?? ''));
                foreach (['บ้าน', 'ฮวงจุ้ย', 'ป้ายบ้าน', 'ต้นไม้', 'น้ำพุ', 'หิ้งพระ', 'ประกัน', 'สินเชื่อ', 'รีไฟแนนซ์'] as $kw) {
                    if (str_contains($haystack, $kw)) {
                        return 1;
                    }
                }
                return 0;
            })
            ->take(4)
            ->map(fn (AffiliateProduct $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'description' => $p->description,
                'image_url' => MediaStorageService::url($p->image_url),
                'affiliate_url' => route('affiliate.go', $p->id),
                'platform' => $p->platform ? [
                    'id' => $p->platform->id,
                    'name' => $p->platform->name,
                    'logo_url' => MediaStorageService::url($p->platform->logo_url),
                ] : null,
            ])
            ->values()
            ->all();

        $birthDayOptions = collect(HouseNumberAnalysisService::birthDayOptions())
            ->map(fn ($data, $key) => [
                'value' => $key,
                'label' => $data['label'],
            ])
            ->values()
            ->all();

        $houseTypeOptions = collect(HouseNumberAnalysisService::houseTypeOptions())
            ->map(fn ($label, $key) => [
                'value' => $key,
                'label' => $label,
            ])
            ->values()
            ->all();

        return Inertia::render('HouseNumberAnalyzer/Index', [
            'analysisResult' => $analysisResult,
            'analysisError' => $analysisError,
            'initialForm' => [
                'house_number' => $analysisResult['house_number'] ?? ($houseNumberQuery ?: (string) $request->old('house_number', '')),
                'house_type' => $analysisResult['house_type'] ?? ($houseTypeQuery ?: (string) $request->old('house_type', 'detached')),
                'birth_day' => $analysisResult['birth_day_info']['key'] ?? ($birthDayQuery ?: (string) $request->old('birth_day', '')),
            ],
            'birthDayOptions' => $birthDayOptions,
            'houseTypeOptions' => $houseTypeOptions,
            'sponsorProducts' => $sponsorProducts,
        ]);
    }

    public function analyze(Request $request, HouseNumberAnalysisService $service)
    {
        $houseNumber = preg_replace('/\s+/', '', trim((string) $request->input('house_number', ''))) ?? '';
        $houseType = trim((string) $request->input('house_type', 'detached')) ?: 'detached';
        $birthDay = trim((string) $request->input('birth_day', ''));

        $result = $service->analyze($houseNumber, $houseType, $birthDay ?: null);

        if ($result['success']) {
            $query = array_filter([
                'house_number' => $houseNumber,
                'house_type' => $houseType !== 'detached' ? $houseType : null,
                'birth_day' => $birthDay ?: null,
            ], fn ($v) => $v !== null && $v !== '');

            return redirect()
                ->route('house-number-analyzer.index', $query)
                ->with('house_analysis_result', $result);
        }

        return redirect()
            ->route('house-number-analyzer.index')
            ->withInput([
                'house_number' => $houseNumber,
                'house_type' => $houseType,
                'birth_day' => $birthDay,
            ])
            ->with('house_analysis_error', $result['error'] ?? 'ไม่สามารถวิเคราะห์บ้านเลขที่ได้ กรุณาตรวจสอบข้อมูลอีกครั้ง');
    }
}
