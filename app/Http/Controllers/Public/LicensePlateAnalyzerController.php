<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AffiliateProduct;
use App\Services\LicensePlateAnalysisService;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LicensePlateAnalyzerController extends Controller
{
    public function index(Request $request, LicensePlateAnalysisService $service)
    {
        $prefixQuery = trim($request->string('prefix')->toString());
        $digitsQuery = trim($request->string('digits')->toString());
        $provinceQuery = trim($request->string('province')->toString()) ?: 'กรุงเทพมหานคร';
        $birthDayQuery = trim($request->string('birth_day')->toString());

        $analysisResult = session('plate_analysis_result');
        $analysisError = session('plate_analysis_error');

        // รองรับการเปิดผ่านลิงก์ที่แชร์ เช่น /license-plate-analyzer?prefix=1กก&digits=5999&birth_day=sunday
        if (!$analysisResult && $digitsQuery !== '') {
            $res = $service->analyze($prefixQuery, $digitsQuery, $provinceQuery, $birthDayQuery ?: null);
            if ($res['success']) {
                $analysisResult = $res;
            } else {
                $analysisError = $res['error'] ?? null;
            }
        }

        // ดึงสินค้า/ร้านสปอนเซอร์ที่เปิดแสดงในหน้าวิเคราะห์ป้ายทะเบียนมงคล
        $allActiveProducts = AffiliateProduct::query()
            ->with('platform:id,name,logo_url')
            ->where('is_active', true)
            ->whereHas('platform', fn ($q) => $q->where('is_active', true)->forPage('license_plate_analyzer'))
            ->orderBy('sort_order')
            ->get(['id', 'platform_id', 'title', 'description', 'image_url', 'affiliate_url']);

        $sortedProducts = $allActiveProducts
            ->sortByDesc(function (AffiliateProduct $p) {
                $haystack = mb_strtolower(($p->title ?? '') . ' ' . ($p->description ?? '') . ' ' . ($p->platform?->name ?? ''));
                foreach (['ทะเบียน', 'ป้าย', 'รถ', 'ประมูล'] as $kw) {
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

        $birthDayOptions = collect(LicensePlateAnalysisService::birthDayOptions())
            ->map(fn ($data, $key) => [
                'value' => $key,
                'label' => $data['label'],
            ])
            ->values()
            ->all();

        return Inertia::render('LicensePlateAnalyzer/Index', [
            'analysisResult' => $analysisResult,
            'analysisError' => $analysisError,
            'initialForm' => [
                'prefix' => $analysisResult['plate']['prefix'] ?? ($prefixQuery ?: (string) $request->old('prefix', '')),
                'digits' => $analysisResult['plate']['digits'] ?? ($digitsQuery ?: (string) $request->old('digits', '')),
                'province' => $analysisResult['plate']['province'] ?? ($provinceQuery ?: (string) $request->old('province', 'กรุงเทพมหานคร')),
                'birth_day' => $analysisResult['birth_day_info']['key'] ?? ($birthDayQuery ?: (string) $request->old('birth_day', '')),
            ],
            'birthDayOptions' => $birthDayOptions,
            'sponsorProducts' => $sortedProducts,
        ]);
    }

    public function analyze(Request $request, LicensePlateAnalysisService $service)
    {
        $prefix = preg_replace('/\s+/u', '', trim((string) $request->input('prefix', ''))) ?? '';
        $digits = preg_replace('/\D/', '', trim((string) $request->input('digits', ''))) ?? '';
        $province = trim((string) $request->input('province', 'กรุงเทพมหานคร')) ?: 'กรุงเทพมหานคร';
        $birthDay = trim((string) $request->input('birth_day', ''));

        $result = $service->analyze($prefix, $digits, $province, $birthDay ?: null);

        if ($result['success']) {
            $query = array_filter([
                'prefix' => $prefix,
                'digits' => $digits,
                'province' => $province !== 'กรุงเทพมหานคร' ? $province : null,
                'birth_day' => $birthDay ?: null,
            ], fn ($v) => $v !== null && $v !== '');

            return redirect()
                ->route('license-plate-analyzer.index', $query)
                ->with('plate_analysis_result', $result);
        }

        return redirect()
            ->route('license-plate-analyzer.index')
            ->withInput([
                'prefix' => $prefix,
                'digits' => $digits,
                'province' => $province,
                'birth_day' => $birthDay,
            ])
            ->with('plate_analysis_error', $result['error'] ?? 'ไม่สามารถวิเคราะห์ป้ายทะเบียนได้ กรุณาตรวจสอบข้อมูลอีกครั้ง');
    }
}
