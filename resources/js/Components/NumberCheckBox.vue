<script setup>
import { Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    drawDate: {
        type: String,
        default: '',
    },
});

const inputNumber = ref('');
const isChecking = ref(false);
const errorMessage = ref('');
const result = ref(null);

const sampleNumbers = ['79', '85', '59', '785'];

const sanitizeInput = (e) => {
    const cleaned = (e.target.value || '').replace(/\D/g, '').slice(0, 3);
    inputNumber.value = cleaned;
};

const checkNumber = async (overrideNumber = null) => {
    const target = (overrideNumber !== null ? String(overrideNumber) : inputNumber.value)
        .replace(/\D/g, '')
        .slice(0, 3);

    if (overrideNumber !== null) {
        inputNumber.value = target;
    }

    if (target.length !== 2 && target.length !== 3) {
        errorMessage.value = 'กรุณากรอกเลขในใจ 2 หลัก หรือ 3 หลัก (เช่น 85 หรือ 785)';
        return;
    }

    isChecking.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.post(route('check-my-number'), {
            number: target,
            draw_date: props.drawDate || undefined,
        });
        result.value = response.data;
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.number?.[0] ||
            'ไม่สามารถตรวจสอบได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง';
    } finally {
        isChecking.value = false;
    }
};

const crowdBadgeClass = computed(() => {
    const status = result.value?.sources?.crowd_status;
    if (status === 'hot') return 'bg-red-100 text-red-800 border-red-300';
    if (status === 'warm') return 'bg-amber-100 text-amber-900 border-amber-300';
    if (status === 'reverse') return 'bg-blue-100 text-blue-800 border-blue-300';
    return 'bg-emerald-100 text-emerald-800 border-emerald-300';
});

const freqBadgeClass = computed(() => {
    const level = result.value?.history?.frequency_level;
    if (level === 'high') return 'bg-red-100 text-red-800 border-red-200';
    if (level === 'low') return 'bg-slate-100 text-slate-700 border-slate-200';
    if (level === 'none') return 'bg-amber-100 text-amber-800 border-amber-200';
    return 'bg-emerald-100 text-emerald-800 border-emerald-200';
});
</script>

<template>
    <div class="rounded-2xl bg-gradient-to-br from-stone-950 via-stone-900 to-stone-950 border-2 border-amber-500/60 shadow-xl overflow-hidden">
        <!-- Top Search Header -->
        <div class="p-5 sm:p-7">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 px-3 py-1 text-xs font-bold">
                        <span>🔍 ผู้ช่วยตัดสินใจก่อนซื้อ • ฟรี 100%</span>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">
                        เช็กเลขในใจของคุณ
                    </h2>
                    <p class="text-stone-300 text-sm sm:text-base max-w-xl">
                        มีเลขเด็ดในใจอยู่แล้ว? พิมพ์เลข 2 หรือ 3 ตัว ระบบจะเทียบให้ทันทีว่า
                        <span class="text-amber-300 font-semibold">ชนสำนักไหนบ้างในงวดนี้</span> +
                        <span class="text-amber-300 font-semibold">สถิติย้อนหลังเคยออกกี่ครั้ง</span>
                    </p>
                </div>

                <!-- Input Form -->
                <form
                    @submit.prevent="checkNumber()"
                    class="w-full lg:w-auto lg:min-w-[380px] space-y-2.5"
                >
                    <div class="flex items-stretch gap-2">
                        <input
                            :value="inputNumber"
                            @input="sanitizeInput"
                            type="text"
                            inputmode="numeric"
                            maxlength="3"
                            placeholder="พิมพ์เลข 2 หรือ 3 ตัว"
                            class="flex-1 rounded-xl border-2 border-amber-400/60 bg-white px-4 py-3 text-center text-2xl font-black tracking-[0.2em] text-stone-900 placeholder:text-base placeholder:font-medium placeholder:tracking-normal placeholder:text-stone-400 focus:border-amber-400 focus:ring-2 focus:ring-amber-400/40"
                        />
                        <button
                            type="submit"
                            :disabled="isChecking"
                            class="shrink-0 rounded-xl bg-amber-400 hover:bg-amber-300 disabled:opacity-60 text-stone-950 font-extrabold px-5 sm:px-6 py-3 text-base shadow-lg transition cursor-pointer"
                        >
                            {{ isChecking ? 'กำลังเช็ก...' : 'เช็กเลย' }}
                        </button>
                    </div>

                    <!-- Quick Example Chips -->
                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-stone-400">
                        <span>ลองกดเช็กด่วน:</span>
                        <button
                            v-for="sample in sampleNumbers"
                            :key="sample"
                            type="button"
                            @click="checkNumber(sample)"
                            class="px-2.5 py-1 rounded-lg bg-stone-800 hover:bg-stone-700 text-amber-300 font-bold border border-stone-700 transition cursor-pointer"
                        >
                            {{ sample }}
                        </button>
                    </div>

                    <p v-if="errorMessage" class="text-sm text-rose-400 font-medium">
                        {{ errorMessage }}
                    </p>
                </form>
            </div>
        </div>

        <!-- Result Panel -->
        <div v-if="result && result.valid" class="bg-stone-50 border-t border-amber-500/30 p-5 sm:p-7 space-y-5 text-stone-900">
            <!-- Result Header Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-stone-200">
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-stone-900 text-amber-300 border-2 border-amber-400 flex items-center justify-center text-3xl sm:text-4xl font-black tracking-wider shadow-md shrink-0">
                        {{ result.number }}
                    </div>
                    <div class="space-y-1.5">
                        <div class="text-xs font-semibold text-stone-500">
                            ผลวิเคราะห์เลข {{ result.digits }} ตัว
                            <span v-if="result.date_label">• ข้อมูลสำนักงวด {{ result.date_label }}</span>
                        </div>
                        <div
                            class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold border"
                            :class="crowdBadgeClass"
                        >
                            {{ result.sources.crowd_label }}
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <Link
                        :href="`${route('my-numbers.index')}?number=${result.number}`"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 font-bold text-sm shadow-sm transition"
                    >
                        <span>📝 จดเลขนี้ลงสมุดหวย</span>
                    </Link>
                    <button
                        type="button"
                        @click="result = null; inputNumber = ''"
                        class="px-3.5 py-2.5 rounded-xl bg-white hover:bg-stone-100 text-stone-600 border border-stone-300 font-semibold text-sm transition cursor-pointer"
                    >
                        ล้างผล
                    </button>
                </div>
            </div>

            <!-- 2-Column Analysis Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <!-- Left: Sources Comparison -->
                <div class="rounded-2xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-lg font-extrabold text-stone-900">
                            🏛️ เทียบเลขสำนักดังงวดนี้
                        </h3>
                        <span class="text-xs font-semibold text-stone-500 bg-stone-100 px-2.5 py-1 rounded-full">
                            จากทั้งหมด {{ result.sources.total_sources }} สำนัก
                        </span>
                    </div>

                    <!-- Direct Matches -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-bold text-stone-700">ให้ตรงตัว ({{ result.number }})</span>
                            <span
                                class="font-extrabold"
                                :class="result.sources.direct_matches.length > 0 ? 'text-red-600' : 'text-stone-400'"
                            >
                                {{ result.sources.direct_matches.length }} สำนัก
                            </span>
                        </div>
                        <div v-if="result.sources.direct_matches.length" class="flex flex-wrap gap-1.5">
                            <Link
                                v-for="src in result.sources.direct_matches"
                                :key="`direct-${src.id}`"
                                :href="route('sources.show', src.id)"
                                class="inline-flex items-center px-3 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-800 border border-red-200 text-sm font-semibold transition"
                            >
                                {{ src.name }} →
                            </Link>
                        </div>
                        <p v-else class="text-sm text-stone-500 bg-stone-50 rounded-lg px-3 py-2">
                            ยังไม่มีสำนักลงเลข {{ result.number }} แบบตรงตัวในงวดนี้
                        </p>
                    </div>

                    <!-- Reverse / Tod Matches -->
                    <div
                        v-if="result.digits === 3 || result.sources.reverse_number"
                        class="space-y-2 pt-3 border-t border-stone-100"
                    >
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-bold text-stone-700">
                                {{ result.digits === 2 ? `ให้ตัวกลับ (${result.sources.reverse_number})` : 'ให้ 3 ตัวโต๊ด (สลับหลัก)' }}
                            </span>
                            <span
                                class="font-extrabold"
                                :class="result.sources.reverse_matches.length > 0 ? 'text-blue-700' : 'text-stone-400'"
                            >
                                {{ result.sources.reverse_matches.length }} สำนัก
                            </span>
                        </div>
                        <div v-if="result.sources.reverse_matches.length" class="flex flex-wrap gap-1.5">
                            <Link
                                v-for="src in result.sources.reverse_matches"
                                :key="`rev-${src.id}`"
                                :href="route('sources.show', src.id)"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-800 border border-blue-200 text-sm font-semibold transition"
                            >
                                <span>{{ src.name }}</span>
                                <span class="text-xs opacity-75">({{ src.matched }})</span>
                            </Link>
                        </div>
                        <p v-else class="text-sm text-stone-500">
                            ไม่มีสำนักที่ให้ตัวกลับ/โต๊ดตรงกัน
                        </p>
                    </div>

                    <!-- Related & Running -->
                    <div class="pt-3 border-t border-stone-100 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl bg-stone-50 border border-stone-200 p-3">
                            <div class="text-xs text-stone-500 font-medium">
                                {{ result.digits === 2 ? 'ติดอยู่ในเลขท้าย 3 ตัวสำนัก' : 'เลขท้าย 2 ตัวตรงกับสำนัก' }}
                            </div>
                            <div class="text-base font-extrabold text-stone-900 mt-0.5">
                                {{ result.sources.related_matches.length }} สำนัก
                            </div>
                        </div>
                        <div class="rounded-xl bg-stone-50 border border-stone-200 p-3">
                            <div class="text-xs text-stone-500 font-medium">
                                มีเลขเด่น/เลขวิ่งตรงหลัก
                            </div>
                            <div class="text-base font-extrabold text-stone-900 mt-0.5">
                                {{ result.sources.running_matches_count }} สำนัก
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Historical Statistics -->
                <div class="rounded-2xl bg-white border border-stone-200 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h3 class="text-lg font-extrabold text-stone-900">
                            📊 สถิติหวยย้อนหลัง
                        </h3>
                        <span class="text-xs font-semibold text-stone-500 bg-stone-100 px-2.5 py-1 rounded-full">
                            วิเคราะห์จาก {{ result.history.total_draws }} งวดจริง
                        </span>
                    </div>

                    <!-- Main History Highlight -->
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-amber-50/70 border border-amber-200 p-4">
                        <div>
                            <div class="text-xs font-semibold text-stone-600">เคยออกรางวัลตรงๆ ทั้งหมด</div>
                            <div class="text-3xl font-black text-stone-900 mt-0.5">
                                {{ result.history.total_hits }} <span class="text-base font-bold text-stone-600">ครั้ง</span>
                            </div>
                            <div v-if="result.history.expected_avg !== undefined" class="text-xs text-stone-500 mt-0.5">
                                ค่าเฉลี่ยของเลขกลุ่มนี้ ~ {{ result.history.expected_avg }} ครั้ง
                            </div>
                        </div>
                        <div class="text-right space-y-1.5">
                            <span
                                class="inline-block px-3 py-1 rounded-full text-xs font-bold border"
                                :class="freqBadgeClass"
                            >
                                {{ result.history.frequency_label }}
                            </span>
                            <div v-if="result.history.last_hit_date" class="text-xs text-stone-600">
                                ออกล่าสุด: <span class="font-bold text-stone-900">{{ result.history.last_hit_date }}</span>
                                <span v-if="result.history.draws_since_last_hit !== null" class="block text-stone-500">
                                    ({{ result.history.draws_since_last_hit === 0 ? 'เพิ่งออกงวดล่าสุด' : `เว้นช่วงมาแล้ว ${result.history.draws_since_last_hit} งวด` }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Breakdown by Prize Type -->
                    <div class="grid grid-cols-2 gap-2.5">
                        <div
                            v-for="(item, idx) in result.history.breakdown"
                            :key="`bd-${idx}`"
                            class="rounded-xl bg-stone-50 border border-stone-200 px-3.5 py-2.5 flex items-center justify-between gap-2"
                        >
                            <span class="text-xs sm:text-sm font-medium text-stone-600">{{ item.label }}</span>
                            <span class="text-base font-extrabold text-stone-900 shrink-0">{{ item.count }}</span>
                        </div>
                    </div>

                    <!-- Recent Hits -->
                    <div v-if="result.history.recent_hits?.length" class="pt-2 border-t border-stone-100 space-y-1.5">
                        <div class="text-xs font-bold text-stone-500 uppercase tracking-wide">
                            งวดล่าสุดที่เลข {{ result.number }} เคยออก
                        </div>
                        <div class="space-y-1">
                            <div
                                v-for="(hit, idx) in result.history.recent_hits"
                                :key="`hit-${idx}`"
                                class="flex items-center justify-between text-sm bg-stone-50 rounded-lg px-3 py-1.5"
                            >
                                <span class="font-semibold text-stone-800">{{ hit.date_label }}</span>
                                <span class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">
                                    {{ hit.types.join(', ') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Decision Insights Box -->
            <div v-if="result.insights?.length" class="rounded-2xl bg-stone-900 text-stone-100 p-4 sm:p-5 space-y-2">
                <div class="text-sm font-extrabold text-amber-300 flex items-center gap-1.5">
                    <span>💡 สรุปช่วยตัดสินใจสำหรับเลข {{ result.number }}</span>
                </div>
                <ul class="space-y-1.5 text-sm sm:text-base text-stone-200 list-disc list-inside">
                    <li v-for="(tip, idx) in result.insights" :key="`tip-${idx}`">
                        {{ tip }}
                    </li>
                </ul>
                <p class="text-xs text-stone-400 pt-1">
                    * ข้อมูลอ้างอิงจากสถิติผลสลากจริงและแนวทางสำนักในระบบ เพื่อประกอบการตัดสินใจและบริหารงบอย่างมีสติ
                </p>
            </div>
        </div>
    </div>
</template>
