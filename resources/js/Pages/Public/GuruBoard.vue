<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ShareButtons from '@/Components/ShareButtons.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    isLoggedInCustomer: {
        type: Boolean,
        default: false,
    },
    customerName: {
        type: String,
        default: '',
    },
    board: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const selectedLottoId = ref(props.board?.selected_lotto_id || '');

watch(
    () => props.board?.selected_lotto_id,
    (val) => {
        if (val) selectedLottoId.value = val;
    }
);

const changeDraw = () => {
    router.get(
        route('guru-board.index'),
        { lotto_id: selectedLottoId.value },
        { preserveScroll: true }
    );
};

const form = useForm({
    lotto_id: props.board?.selected_lotto_id || '',
    two_digit: '',
    three_digit: '',
    comment: '',
});

watch(selectedLottoId, (val) => {
    form.lotto_id = val;
});

const sanitizeTwo = (e) => {
    form.two_digit = (e.target.value || '').replace(/\D/g, '').slice(0, 2);
};

const sanitizeThree = (e) => {
    form.three_digit = (e.target.value || '').replace(/\D/g, '').slice(0, 3);
};

const submitPick = () => {
    form.lotto_id = selectedLottoId.value;
    form.post(route('guru-board.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('two_digit', 'three_digit', 'comment');
        },
    });
};

const shareSummaryText = computed(() => {
    const label = props.board?.selected_draw_label || '';
    const winners = props.board?.draw_winners || [];
    if (winners.length > 0) {
        const top = winners[0];
        return `🏆 กระดานเซียนจิตตัง งวด ${label} มีสมาชิกเข้าเป้า ${props.board.draw_stats.winners_count} คน! นำโดย ${top.customer_name} (${top.matched_labels.join(', ')}) มาส่งเลขงวดหน้าฟรีที่ jittang.com`;
    }
    return `🏆 ชวนส่งเลขเด็ดประจำงวด ${label} บนกระดานเซียนจิตตัง ฟรี! ระบบล็อกเวลาก่อนออกรางวัลและตรวจผลจัดอันดับให้อัตโนมัติ`;
});
</script>

<template>
    <Head>
        <title>กระดานเซียนประจำเว็บ - จิตตัง | ส่งเลขเด็ดประจำงวด ตรวจผลออโต้ จัดอันดับเซียน</title>
        <meta
            name="description"
            content="กระดานเซียนประจำเว็บจิตตัง เปิดให้สมาชิกส่งแนวทางเลขเด็ด 2 ตัว / 3 ตัวประจำงวดฟรี ล็อกเวลาก่อนออกรางวัล ตรวจผลสลากกินแบ่งรัฐบาลและจัดอันดับเซียนให้อัตโนมัติ"
        />
    </Head>

    <PublicLayout>
        <div class="min-h-screen bg-stone-50 py-8 sm:py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7">
                <!-- Hero Header -->
                <div class="rounded-3xl bg-gradient-to-br from-stone-950 via-stone-900 to-red-950 border-2 border-amber-500/60 p-6 sm:p-8 text-white shadow-xl">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        <div class="space-y-2.5 max-w-2xl">
                            <div class="inline-flex flex-wrap items-center gap-2 rounded-full bg-amber-400/15 border border-amber-400/40 px-3.5 py-1 text-xs font-extrabold text-amber-300">
                                <span>🏆 COMMUNITY GURU BOARD</span>
                                <span>• ล็อกเลขก่อนออกรางวัล 14:30 น.</span>
                                <span>• ตรวจผลอัตโนมัติ</span>
                            </div>
                            <h1 class="text-3xl sm:text-4xl font-black tracking-tight text-white">
                                กระดานเซียนประจำเว็บจิตตัง
                            </h1>
                            <p class="text-stone-300 text-sm sm:text-base leading-relaxed">
                                เปลี่ยนผู้ชมให้เป็นสำนัก! สมาชิกทุกคนส่งแนวทางเลขเด็ดได้ฟรีงวดละ 1 ชุด (2 ตัว + 3 ตัว)
                                ระบบล็อกเวลาห้ามแก้ไขย้อนหลัง และตรวจผลสลากกินแบ่งรัฐบาลพร้อมจัดอันดับเซียนให้อัตโนมัติทุกงวด
                            </p>
                        </div>

                        <!-- Draw Selector & Share -->
                        <div class="w-full lg:w-80 space-y-3 bg-white/10 backdrop-blur-sm rounded-2xl p-4 border border-white/15">
                            <label class="block text-xs font-bold text-amber-300 uppercase tracking-wide">
                                เลือกดูข้อมูลงวดสลาก
                            </label>
                            <select
                                v-model="selectedLottoId"
                                @change="changeDraw"
                                class="w-full rounded-xl border-0 bg-white text-stone-900 font-bold text-sm py-2.5 px-3 shadow focus:ring-2 focus:ring-amber-400"
                            >
                                <option
                                    v-for="d in board.available_draws"
                                    :key="d.value"
                                    :value="d.value"
                                >
                                    งวด {{ d.label }} {{ d.is_fetched ? '(ประกาศผลแล้ว)' : '(เปิดรับอยู่)' }}
                                </option>
                            </select>
                            <div class="flex items-center justify-between text-xs">
                                <span
                                    :class="board.is_open ? 'text-emerald-300 font-bold' : 'text-amber-200 font-bold'"
                                >
                                    {{ board.is_open ? '🟢 กำลังเปิดรับเลขงวดนี้' : '🔒 ปิดรับ/ล็อกข้อมูลแล้ว' }}
                                </span>
                                <span class="text-stone-300">
                                    ร่วมส่งแล้ว {{ board.draw_stats.total_picks }} คน
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Flash Messages -->
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-900 px-5 py-4 text-sm font-bold shadow-xs"
                >
                    ✅ {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="rounded-2xl bg-rose-50 border border-rose-300 text-rose-900 px-5 py-4 text-sm font-bold shadow-xs"
                >
                    ⚠️ {{ page.props.flash.error }}
                </div>

                <!-- Draw Result & Winners Spotlight (ถ้าออกรางวัลแล้ว) -->
                <div
                    v-if="board.draw_result"
                    class="rounded-2xl bg-gradient-to-r from-amber-50 via-yellow-50 to-orange-50 border-2 border-amber-300 p-5 sm:p-6 shadow-md space-y-4"
                >
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">
                                ผลสลากกินแบ่งรัฐบาล งวด {{ board.selected_draw_label }}
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                <div class="px-3.5 py-1.5 rounded-xl bg-white border border-amber-300 shadow-xs">
                                    <span class="text-xs text-stone-500 mr-1.5">รางวัลที่ 1</span>
                                    <span class="text-lg font-black text-red-600 tracking-wider">{{ board.draw_result.first_prize || '-' }}</span>
                                </div>
                                <div class="px-3.5 py-1.5 rounded-xl bg-white border border-amber-300 shadow-xs">
                                    <span class="text-xs text-stone-500 mr-1.5">2 ตัวล่าง</span>
                                    <span class="text-lg font-black text-stone-900 tracking-wider">{{ (board.draw_result.bottom2 || []).join(', ') || '-' }}</span>
                                </div>
                                <div v-if="board.draw_result.front3?.length" class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 text-sm">
                                    <span class="text-xs text-stone-500 mr-1">3 ตัวหน้า:</span>
                                    <span class="font-bold text-stone-800">{{ board.draw_result.front3.join(', ') }}</span>
                                </div>
                                <div v-if="board.draw_result.back3?.length" class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 text-sm">
                                    <span class="text-xs text-stone-500 mr-1">3 ตัวท้าย:</span>
                                    <span class="font-bold text-stone-800">{{ board.draw_result.back3.join(', ') }}</span>
                                </div>
                            </div>
                        </div>

                        <ShareButtons
                            compact
                            title="ประกาศผลเซียนประจำเว็บจิตตัง"
                            :text="shareSummaryText"
                        />
                    </div>

                    <!-- Winners List -->
                    <div v-if="board.draw_winners?.length" class="pt-4 border-t border-amber-200/80 space-y-3">
                        <h2 class="text-lg font-extrabold text-stone-900 flex items-center gap-2">
                            <span>🎉 สมาชิกที่เข้าเป้าประจำงวดนี้ ({{ board.draw_stats.winners_count }} คน)</span>
                        </h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div
                                v-for="w in board.draw_winners"
                                :key="`win-${w.id}`"
                                class="rounded-xl bg-white border border-amber-300 p-3.5 shadow-xs flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <div class="font-extrabold text-stone-900 truncate">{{ w.customer_name }}</div>
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        <span
                                            v-for="(lbl, i) in w.matched_labels"
                                            :key="i"
                                            class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold"
                                        >
                                            ✓ {{ lbl }}
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xl font-black text-red-600 leading-none">{{ w.two_digit }}</div>
                                    <div v-if="w.three_digit" class="text-xs font-bold text-stone-600 mt-0.5">{{ w.three_digit }}</div>
                                    <div class="text-xs font-extrabold text-amber-700 mt-1">+{{ w.points }} คะแนน</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Grid: Left (Submission + Picks) / Right (Leaderboard + Community Consensus) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
                    <!-- Left Column (7 cols) -->
                    <div class="lg:col-span-7 space-y-6">
                        <!-- Submission Form Card -->
                        <div class="rounded-2xl bg-white border border-stone-200 shadow-sm overflow-hidden">
                            <div class="bg-stone-900 px-5 py-4 flex items-center justify-between gap-3">
                                <h2 class="text-lg font-extrabold text-amber-300">
                                    ✍️ ส่งเลขเด็ดประจำงวด {{ board.selected_draw_label }}
                                </h2>
                                <span class="text-xs font-bold text-stone-300">
                                    จำกัด 1 ชุด / งวด
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <!-- Already Submitted -->
                                <div v-if="board.my_pick" class="rounded-xl bg-emerald-50 border-2 border-emerald-200 p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-extrabold text-emerald-900">
                                            ✅ คุณส่งเลขประจำงวดนี้เรียบร้อยแล้ว
                                        </span>
                                        <span class="text-xs font-semibold text-emerald-700">
                                            🔒 {{ board.my_pick.created_at_label }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 pt-1">
                                        <div class="px-4 py-2 rounded-xl bg-white border border-emerald-300 text-center">
                                            <div class="text-[11px] text-stone-500">เลข 2 ตัวของคุณ</div>
                                            <div class="text-2xl font-black text-red-600 tracking-wider">{{ board.my_pick.two_digit }}</div>
                                        </div>
                                        <div v-if="board.my_pick.three_digit" class="px-4 py-2 rounded-xl bg-white border border-emerald-300 text-center">
                                            <div class="text-[11px] text-stone-500">เลข 3 ตัวของคุณ</div>
                                            <div class="text-2xl font-black text-stone-900 tracking-wider">{{ board.my_pick.three_digit }}</div>
                                        </div>
                                        <div v-if="board.my_pick.evaluated" class="ml-auto text-right">
                                            <span
                                                v-if="board.my_pick.points > 0"
                                                class="inline-block px-3 py-1 rounded-full bg-amber-400 text-stone-950 text-xs font-black"
                                            >
                                                🏆 ได้ +{{ board.my_pick.points }} คะแนน
                                            </span>
                                            <span v-else class="inline-block px-3 py-1 rounded-full bg-stone-200 text-stone-700 text-xs font-bold">
                                                งวดนี้ยังไม่เข้าเป้า ลุ้นต่อได้งวดหน้า!
                                            </span>
                                        </div>
                                    </div>
                                    <p v-if="board.my_pick.comment" class="text-sm text-stone-700 italic pt-1">
                                        "{{ board.my_pick.comment }}"
                                    </p>
                                </div>

                                <!-- Not Logged In -->
                                <div v-else-if="!isLoggedInCustomer" class="text-center py-4 space-y-3">
                                    <p class="text-stone-700 font-medium text-base">
                                        เข้าสู่ระบบหรือสมัครสมาชิกฟรี เพื่อส่งเลขเด็ดประจำงวดและเก็บสะสมคะแนนขึ้นทำเนียบเซียนจิตตัง
                                    </p>
                                    <div class="flex flex-wrap items-center justify-center gap-3">
                                        <Link
                                            :href="route('login')"
                                            class="px-5 py-2.5 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 font-extrabold text-sm shadow transition"
                                        >
                                            เข้าสู่ระบบเพื่อส่งเลข
                                        </Link>
                                        <Link
                                            :href="route('register')"
                                            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-sm shadow transition"
                                        >
                                            สมัครสมาชิกฟรี
                                        </Link>
                                    </div>
                                </div>

                                <!-- Closed Draw -->
                                <div v-else-if="!board.is_open" class="rounded-xl bg-stone-100 border border-stone-200 p-4 text-center space-y-1">
                                    <div class="text-sm font-extrabold text-stone-800">
                                        🔒 งวดนี้ปิดรับการส่งเลขแล้ว
                                    </div>
                                    <p class="text-xs text-stone-600">
                                        ระบบล็อกข้อมูลก่อนออกรางวัลเวลา 14:30 น. เพื่อความโปร่งใสในการจัดอันดับ — เลือกงวดถัดไปด้านบนเพื่อส่งเลขได้เลยครับ
                                    </p>
                                </div>

                                <!-- Active Submission Form -->
                                <form v-else @submit.prevent="submitPick" class="space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-bold text-stone-800 mb-1.5">
                                                เลขเด็ด 2 ตัว (บังคับ) <span class="text-red-600">*</span>
                                            </label>
                                            <input
                                                :value="form.two_digit"
                                                @input="sanitizeTwo"
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="2"
                                                required
                                                placeholder="เช่น 85"
                                                class="w-full rounded-xl border-2 border-stone-300 focus:border-red-600 focus:ring-red-500 text-center text-2xl font-black tracking-[0.25em] py-2.5"
                                            />
                                            <p v-if="form.errors.two_digit" class="text-xs text-red-600 font-semibold mt-1">
                                                {{ form.errors.two_digit }}
                                            </p>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-bold text-stone-800 mb-1.5">
                                                เลขเด็ด 3 ตัว (ไม่บังคับ)
                                            </label>
                                            <input
                                                :value="form.three_digit"
                                                @input="sanitizeThree"
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="3"
                                                placeholder="เช่น 785"
                                                class="w-full rounded-xl border-2 border-stone-300 focus:border-amber-500 focus:ring-amber-400 text-center text-2xl font-black tracking-[0.2em] py-2.5"
                                            />
                                            <p v-if="form.errors.three_digit" class="text-xs text-red-600 font-semibold mt-1">
                                                {{ form.errors.three_digit }}
                                            </p>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-bold text-stone-800 mb-1.5">
                                            ที่มา / เหตุผลสั้นๆ (ไม่บังคับ)
                                        </label>
                                        <input
                                            v-model="form.comment"
                                            type="text"
                                            maxlength="160"
                                            placeholder="เช่น ฝันเห็นปลาตัวใหญ่, เลขทะเบียนรถใหม่, ชนสถิติวันศุกร์..."
                                            class="w-full rounded-xl border border-stone-300 focus:border-stone-900 focus:ring-stone-800 text-sm py-2.5 px-3.5"
                                        />
                                        <p v-if="form.errors.comment" class="text-xs text-red-600 font-semibold mt-1">
                                            {{ form.errors.comment }}
                                        </p>
                                        <p v-if="form.errors.lotto_id" class="text-xs text-red-600 font-semibold mt-1">
                                            {{ form.errors.lotto_id }}
                                        </p>
                                    </div>

                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                                        <p class="text-xs text-stone-500">
                                            ⚠️ กดส่งแล้วจะถูกล็อกเวลาและไม่สามารถแก้ไขได้ เพื่อความยุติธรรมในการจัดอันดับ
                                        </p>
                                        <button
                                            type="submit"
                                            :disabled="form.processing"
                                            class="shrink-0 px-6 py-3 rounded-xl bg-red-600 hover:bg-red-700 disabled:opacity-60 text-white font-extrabold text-sm shadow-md transition cursor-pointer"
                                        >
                                            {{ form.processing ? 'กำลังบันทึก...' : 'ส่งเลขขึ้นกระดานเซียน →' }}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Community Consensus (เลขมหาชนงวดนี้) -->
                        <div
                            v-if="board.draw_stats.top_community_numbers?.length"
                            class="rounded-2xl bg-white border border-stone-200 p-5 shadow-sm space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-extrabold text-stone-900">
                                    🔥 เลขมหาชนประจำงวดนี้ (สมาชิกส่งตรงกันมากสุด)
                                </h2>
                                <span class="text-xs font-semibold text-stone-500">
                                    รวม {{ board.draw_stats.total_picks }} โพสต์
                                </span>
                            </div>
                            <div class="grid grid-cols-4 sm:grid-cols-8 gap-2">
                                <div
                                    v-for="(item, idx) in board.draw_stats.top_community_numbers"
                                    :key="`comm-${item.number}`"
                                    :class="[
                                        'rounded-xl p-2.5 text-center border',
                                        idx === 0
                                            ? 'bg-amber-50 border-amber-400 ring-1 ring-amber-300'
                                            : 'bg-stone-50 border-stone-200',
                                    ]"
                                >
                                    <div class="text-xl font-black text-red-600 leading-none">{{ item.number }}</div>
                                    <div class="text-[11px] font-bold text-stone-600 mt-1">{{ item.count }} คน</div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Picks Feed -->
                        <div class="rounded-2xl bg-white border border-stone-200 p-5 sm:p-6 shadow-sm space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-extrabold text-stone-900">
                                    📋 แนวทางจากสมาชิกงวด {{ board.selected_draw_label }}
                                </h2>
                                <span class="text-xs font-semibold text-stone-500">
                                    {{ board.picks.length }} รายการ
                                </span>
                            </div>

                            <div v-if="board.picks.length" class="space-y-3">
                                <div
                                    v-for="p in board.picks"
                                    :key="p.id"
                                    :class="[
                                        'rounded-xl p-4 border transition',
                                        p.points > 0
                                            ? 'bg-emerald-50/70 border-emerald-300'
                                            : 'bg-stone-50/70 border-stone-200',
                                    ]"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-extrabold text-stone-900">{{ p.customer_name }}</span>
                                                <span
                                                    v-if="p.customer_rank && p.customer_rank <= 10"
                                                    class="px-2 py-0.5 rounded-full bg-stone-900 text-amber-300 text-[11px] font-bold"
                                                >
                                                    อันดับ #{{ p.customer_rank }}
                                                </span>
                                                <span
                                                    v-if="p.customer_badge"
                                                    class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[11px] font-bold"
                                                >
                                                    {{ p.customer_badge }}
                                                </span>
                                            </div>
                                            <p v-if="p.comment" class="text-sm text-stone-700">
                                                "{{ p.comment }}"
                                            </p>
                                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                                <span class="text-[11px] text-stone-500">
                                                    🔒 บันทึกเมื่อ {{ p.created_at_label }}
                                                </span>
                                                <template v-if="p.evaluated && p.matched_labels?.length">
                                                    <span
                                                        v-for="(lbl, idx) in p.matched_labels"
                                                        :key="idx"
                                                        class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[11px] font-bold"
                                                    >
                                                        ✓ {{ lbl }}
                                                    </span>
                                                </template>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">
                                            <div class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 text-center min-w-[58px]">
                                                <div class="text-[10px] text-stone-400 font-semibold">2 ตัว</div>
                                                <div class="text-xl font-black text-red-600 leading-tight">{{ p.two_digit }}</div>
                                            </div>
                                            <div
                                                v-if="p.three_digit"
                                                class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 text-center min-w-[64px]"
                                            >
                                                <div class="text-[10px] text-stone-400 font-semibold">3 ตัว</div>
                                                <div class="text-xl font-black text-stone-900 leading-tight">{{ p.three_digit }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="text-center py-10 space-y-2 text-stone-500">
                                <div class="text-3xl">🎯</div>
                                <p class="font-bold text-stone-700">ยังไม่มีสมาชิกส่งเลขในงวดนี้</p>
                                <p class="text-sm">ประเดิมเป็นคนแรกของงวดนี้ได้เลยที่แบบฟอร์มด้านบน!</p>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column (5 cols): All-Time Leaderboard & Scoring Rules -->
                    <div class="lg:col-span-5 space-y-6">
                        <!-- My Ranking Summary (if logged in & ranked) -->
                        <div
                            v-if="board.my_ranking"
                            class="rounded-2xl bg-gradient-to-br from-stone-900 to-stone-800 text-white p-5 border-2 border-amber-400/70 shadow-md"
                        >
                            <div class="text-xs font-bold text-amber-300 uppercase tracking-wide mb-2">
                                สถิติของคุณบนกระดานเซียน
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-2xl font-black text-white">อันดับ #{{ board.my_ranking.rank }}</div>
                                    <div class="text-xs text-stone-300 mt-0.5">
                                        ส่งแล้ว {{ board.my_ranking.total_picks }} งวด • เข้าตรง {{ board.my_ranking.direct_hits }} งวด
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-black text-amber-300">{{ board.my_ranking.total_points }}</div>
                                    <div class="text-xs text-stone-300">คะแนนสะสม</div>
                                </div>
                            </div>
                        </div>

                        <!-- Leaderboard Card -->
                        <div class="rounded-2xl bg-white border border-stone-200 shadow-sm overflow-hidden">
                            <div class="bg-gradient-to-r from-red-700 to-red-800 px-5 py-4 text-white">
                                <h2 class="text-lg font-extrabold flex items-center gap-2">
                                    <span>🏆 ทำเนียบเซียนประจำเว็บจิตตัง</span>
                                </h2>
                                <p class="text-xs text-red-100 mt-0.5">
                                    จัดอันดับจากคะแนนสะสมจริง (ตรวจผลอัตโนมัติทุกงวด)
                                </p>
                            </div>

                            <div v-if="board.leaderboard?.length" class="divide-y divide-stone-100">
                                <div
                                    v-for="row in board.leaderboard"
                                    :key="`lb-${row.customer_id}`"
                                    class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-stone-50 transition"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            :class="[
                                                'w-8 h-8 rounded-full flex items-center justify-center text-sm font-black shrink-0',
                                                row.rank === 1
                                                    ? 'bg-amber-400 text-stone-950 shadow'
                                                    : row.rank === 2
                                                        ? 'bg-stone-300 text-stone-900'
                                                        : row.rank === 3
                                                            ? 'bg-orange-300 text-stone-900'
                                                            : 'bg-stone-100 text-stone-600',
                                            ]"
                                        >
                                            {{ row.rank }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-extrabold text-stone-900 text-sm truncate">
                                                {{ row.name }}
                                            </div>
                                            <div class="text-xs text-stone-500">
                                                เข้าตรง {{ row.direct_hits }}/{{ row.total_picks }} งวด
                                                <span v-if="row.streak >= 2" class="text-orange-600 font-bold">
                                                    • 🔥 ติด {{ row.streak }} งวด
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-lg font-black text-red-600 leading-none">{{ row.total_points }}</div>
                                        <div class="text-[11px] text-stone-400 font-semibold">คะแนน</div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="p-6 text-center text-sm text-stone-500 space-y-1">
                                <p class="font-bold text-stone-700">รอประกาศผลงวดแรกเพื่อขึ้นทำเนียบเซียน</p>
                                <p class="text-xs">เมื่อผลสลากกินแบ่งรัฐบาลออก ระบบจะคำนวณคะแนนและจัดอันดับให้อัตโนมัติทันที</p>
                            </div>
                        </div>

                        <!-- Scoring Rules Card -->
                        <div class="rounded-2xl bg-stone-900 text-stone-200 p-5 space-y-3">
                            <h3 class="text-base font-extrabold text-amber-300">
                                📐 กติกาการให้คะแนนอัตโนมัติ
                            </h3>
                            <ul class="space-y-2 text-sm">
                                <li class="flex items-center justify-between border-b border-stone-800 pb-1.5">
                                    <span>3 ตัวตรง (บน / หน้า / ท้าย)</span>
                                    <span class="font-extrabold text-amber-300">+10 คะแนน</span>
                                </li>
                                <li class="flex items-center justify-between border-b border-stone-800 pb-1.5">
                                    <span>2 ตัวตรง (2 ตัวบน หรือ 2 ตัวล่าง)</span>
                                    <span class="font-extrabold text-amber-300">+5 คะแนน</span>
                                </li>
                                <li class="flex items-center justify-between border-b border-stone-800 pb-1.5">
                                    <span>3 ตัวบนโต๊ด (สลับหลัก)</span>
                                    <span class="font-extrabold text-emerald-300">+4 คะแนน</span>
                                </li>
                                <li class="flex items-center justify-between">
                                    <span>2 ตัวกลับ (บน หรือ ล่าง)</span>
                                    <span class="font-extrabold text-emerald-300">+2 คะแนน</span>
                                </li>
                            </ul>
                            <p class="text-xs text-stone-400 pt-1 leading-relaxed">
                                * จัดทำขึ้นเพื่อความบันเทิงและแลกเปลี่ยนแนวทางสลากกินแบ่งรัฐบาลเท่านั้น ไม่มีค่าใช้จ่ายใดๆ ทั้งสิ้น
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
