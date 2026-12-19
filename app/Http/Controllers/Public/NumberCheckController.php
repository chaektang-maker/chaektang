<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\NumberCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NumberCheckController extends Controller
{
    public function __construct(
        protected NumberCheckService $numberCheckService
    ) {
    }

    /**
     * API เช็กเลขในใจ (2 ตัว หรือ 3 ตัว) เทียบเลขสำนักงวดนี้ + สถิติย้อนหลัง
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'max:10'],
            'draw_date' => ['nullable', 'date'],
        ], [
            'number.required' => 'กรุณากรอกเลขในใจที่ต้องการเช็ก (2 หรือ 3 หลัก)',
        ]);

        $result = $this->numberCheckService->check(
            $validated['number'],
            $validated['draw_date'] ?? null
        );

        if (!$result['valid']) {
            return response()->json([
                'message' => $result['error'] ?? 'รูปแบบตัวเลขไม่ถูกต้อง',
            ], 422);
        }

        return response()->json($result);
    }
}
