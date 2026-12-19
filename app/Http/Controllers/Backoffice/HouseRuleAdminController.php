<?php

namespace App\Http\Controllers\Backoffice;

use App\Http\Controllers\Controller;
use App\Models\HouseNumberRule;
use App\Services\HouseNumberAnalysisService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HouseRuleAdminController extends Controller
{
    public function index(Request $request, HouseNumberAnalysisService $service)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403);
        }

        HouseNumberRule::ensureTableExists();

        $rules = $service->getAllRulesForAdmin();
        $customCount = collect($rules)->where('is_custom', true)->count();

        return Inertia::render('Backoffice/HouseRules/Index', [
            'rules' => $rules,
            'stats' => [
                'total' => count($rules),
                'custom' => $customCount,
            ],
        ]);
    }

    public function update(Request $request, int $digit)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403);
        }

        if ($digit < 1 || $digit > 9) {
            abort(404);
        }

        HouseNumberRule::ensureTableExists();

        $validated = $request->validate([
            'element' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'meaning' => ['required', 'string', 'max:2000'],
            'best_for' => ['nullable', 'string', 'max:1000'],
            'caution' => ['nullable', 'string', 'max:1000'],
            'score' => ['required', 'integer', 'min:10', 'max:100'],
            'remedy_items_text' => ['nullable', 'string', 'max:2000'],
        ], [
            'element.required' => 'กรุณาระบุธาตุประจำบ้าน',
            'title.required' => 'กรุณาระบุหัวข้อคำทำนาย',
            'meaning.required' => 'กรุณาระบุคำอธิบายความหมาย',
        ]);

        // แยกรายการของเสริมฮวงจุ้ยทีละบรรทัด
        $items = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['remedy_items_text'] ?? '')) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        HouseNumberRule::updateOrCreate(
            ['root_digit' => $digit],
            [
                'element' => trim($validated['element']),
                'title' => trim($validated['title']),
                'meaning' => trim($validated['meaning']),
                'best_for' => trim((string) ($validated['best_for'] ?? '')) ?: null,
                'caution' => trim((string) ($validated['caution'] ?? '')) ?: null,
                'score' => (int) $validated['score'],
                'remedy_items' => $items,
            ]
        );

        return redirect()->route('backoffice.house-rules.index')
            ->with('success', "บันทึกตำราบ้านเลขที่เลขฐาน {$digit} เรียบร้อยแล้ว (มีผลกับหน้าวิเคราะห์บ้านเลขที่ทันที)");
    }

    public function reset(Request $request, int $digit)
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403);
        }

        if ($digit < 1 || $digit > 9) {
            abort(404);
        }

        HouseNumberRule::ensureTableExists();
        HouseNumberRule::where('root_digit', $digit)->delete();

        return redirect()->route('backoffice.house-rules.index')
            ->with('success', "รีเซ็ตตำราบ้านเลขที่เลขฐาน {$digit} กลับไปใช้ค่ามาตรฐานเดิมเรียบร้อยแล้ว");
    }
}
