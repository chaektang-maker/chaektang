<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CommunityPick;
use App\Models\LottoData;
use App\Services\CommunityPickService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class CommunityPickController extends Controller
{
    public function __construct(
        protected CommunityPickService $communityPickService
    ) {
    }

    /**
     * แสดงหน้ากระดานเซียนประจำเว็บจิตตัง (/guru-board)
     */
    public function index(Request $request)
    {
        // ตรวจผลอัตโนมัติสำหรับงวดที่ประกาศผลแล้ว
        $this->communityPickService->evaluatePendingPicks();

        $customer = $request->user('customer');
        $selectedLottoId = $request->string('lotto_id')->toString() ?: null;

        $boardData = $this->communityPickService->getBoardData(
            $selectedLottoId,
            $customer?->id
        );

        return Inertia::render('Public/GuruBoard', [
            'isLoggedInCustomer' => (bool) $customer,
            'customerName' => $customer?->name,
            'board' => $boardData,
        ]);
    }

    /**
     * สมาชิกส่งแนวทางเลขเด็ดประจำงวด (จำกัด 1 ชุดต่อ 1 งวด ห้ามแก้ไขหลังปิดรับ/ออกรางวัล)
     */
    public function store(Request $request)
    {
        $customer = $request->user('customer');
        if (!$customer) {
            return redirect()->route('login');
        }

        if (!Schema::hasTable('community_picks')) {
            return back()->with('error', 'ระบบกระดานเซียนกำลังปรับปรุงฐานข้อมูล กรุณาลองใหม่ภายหลัง');
        }

        $validated = $request->validate([
            'lotto_id' => ['required', 'string', 'exists:lotto_data,lotto_id'],
            'two_digit' => ['required', 'string', 'regex:/^[0-9]{2}$/'],
            'three_digit' => ['nullable', 'string', 'regex:/^[0-9]{3}$/'],
            'comment' => ['nullable', 'string', 'max:160'],
        ], [
            'lotto_id.required' => 'กรุณาเลือกงวดสลาก',
            'lotto_id.exists' => 'ไม่พบงวดสลากที่เลือกในระบบ',
            'two_digit.required' => 'กรุณากรอกเลขเด็ด 2 ตัว (2 หลัก)',
            'two_digit.regex' => 'เลข 2 ตัวต้องเป็นตัวเลข 2 หลักเท่านั้น (เช่น 85)',
            'three_digit.regex' => 'เลข 3 ตัวต้องเป็นตัวเลข 3 หลักเท่านั้น (เช่น 785)',
            'comment.max' => 'คำอธิบายต้องไม่เกิน 160 ตัวอักษร',
        ]);

        $lotto = LottoData::where('lotto_id', $validated['lotto_id'])->first();
        if (!$this->communityPickService->isDrawOpenForSubmission($lotto)) {
            return back()->withErrors([
                'lotto_id' => 'งวดนี้ปิดรับการส่งเลขแล้ว (ระบบล็อกข้อมูลก่อนออกรางวัลเวลา 14:30 น.)',
            ]);
        }

        $exists = CommunityPick::query()
            ->where('customer_id', $customer->id)
            ->where('lotto_id', $validated['lotto_id'])
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'two_digit' => 'คุณได้ส่งเลขเด็ดสำหรับงวดนี้ไปแล้ว (จำกัดสมาชิก 1 คนต่อ 1 ชุด และไม่สามารถแก้ไขได้เพื่อความโปร่งใส)',
            ]);
        }

        $threeDigit = trim((string) ($validated['three_digit'] ?? ''));
        $comment = trim((string) ($validated['comment'] ?? ''));

        CommunityPick::create([
            'customer_id' => $customer->id,
            'lotto_id' => $validated['lotto_id'],
            'draw_date' => $lotto?->draw_date,
            'two_digit' => $validated['two_digit'],
            'three_digit' => $threeDigit !== '' ? $threeDigit : null,
            'comment' => $comment !== '' ? $comment : null,
        ]);

        return redirect()
            ->route('guru-board.index', ['lotto_id' => $validated['lotto_id']])
            ->with('success', 'บันทึกเลขเด็ดประจำงวดของคุณขึ้นกระดานเซียนเรียบร้อยแล้ว! ระบบจะตรวจผลและคำนวณคะแนนให้อัตโนมัติหลังออกรางวัล');
    }
}
