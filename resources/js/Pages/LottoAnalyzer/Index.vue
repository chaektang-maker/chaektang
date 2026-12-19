<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    analysisResult: Object,
    analysisError: String,
    oldNumber: String,
});

const form = useForm({
    number: props.oldNumber || props.analysisResult?.number || '',
});

const handleInput = (e) => {
    form.number = e.target.value.replace(/[^0-9]/g, '');
};

const submit = () => {
    if (form.number.length !== 6) {
        form.errors.number = 'กรุณากรอกตัวเลขให้ครบ 6 หลัก';
        return;
    }
    form.post(route('lotto-analyzer.analyze'), {
        preserveState: true,
    });
};

// คำนวณ SVG Gauge Semi-Circle
const dashArray = 125.6;
const dashOffset = computed(() => {
    const scoreVal = props.analysisResult?.score ?? 0;
    return dashArray - (dashArray * scoreVal) / 100;
});

const ratingTier = computed(() => {
    const scoreVal = props.analysisResult?.score ?? 0;
    if (scoreVal >= 80) {
        return {
            text: 'ดีเยี่ยม • ดาวเด่นประจำงวด (Excellent)',
            colorClass: 'text-emerald-700 bg-emerald-50 border-emerald-300',
            bgGlow: 'from-emerald-500/10 to-transparent',
        };
    } else if (scoreVal >= 65) {
        return {
            text: 'โครงสร้างดีมาก (Very Good)',
            colorClass: 'text-teal-700 bg-teal-50 border-teal-300',
            bgGlow: 'from-teal-500/10 to-transparent',
        };
    } else if (scoreVal >= 45) {
        return {
            text: 'ปานกลาง • ลุ้นได้ตามเกณฑ์มาตรฐาน (Fair)',
            colorClass: 'text-amber-800 bg-amber-50 border-amber-300',
            bgGlow: 'from-amber-500/10 to-transparent',
        };
    } else {
        return {
            text: 'โอกาสสุ่มค่อนข้างต่ำ (Low Probability)',
            colorClass: 'text-rose-700 bg-rose-50 border-rose-300',
            bgGlow: 'from-rose-500/10 to-transparent',
        };
    }
});
</script>

<template>
    <Head>
        <title>วิเคราะห์เลขนำโชค 6 หลัก - จิตตัง | ตรวจสถิติกองสลาก & เทียบชนสำนักดัง</title>
        <meta
            name="description"
            content="วิเคราะห์เลขสลากกินแบ่ง 6 หลักของคุณ ตรวจสอบสถิติ 3 ตัวบน เลขท้าย 2 ตัว ระยะห่างงวดที่ออก กราฟระฆังคว่ำ และเทียบชนเลขเด็ดสำนักดังงวดนี้"
        />
    </Head>

    <PublicLayout>
        <div class="py-10 sm:py-12">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Header -->
                <div class="text-center">
                    <h1 class="text-3xl sm:text-5xl font-extrabold text-gray-900 mb-3 tracking-tight">
                        วิเคราะห์ <span class="text-red-600">เลขสลากนำโชค 4 มิติ</span>
                    </h1>
                    <p class="text-base sm:text-lg text-gray-600 max-w-2xl mx-auto leading-relaxed">
                        กรอกเลขสลาก 6 หลักเพื่อคำนวณความน่าจะเป็นตามกราฟระฆังคว่ำ (Bell Curve), เช็กสถิติ 3 ตัวบน & ระยะห่างงวดที่เคยออก
                        พร้อมเทียบชนเลขเด็ดสำนักดังงวดปัจจุบันทันที
                    </p>
                </div>

                <!-- Input Card -->
                <div class="bg-white rounded-3xl shadow-xl border-2 border-red-100 p-6 md:p-8 max-w-xl mx-auto">
                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <InputLabel
                                for="number"
                                value="กรอกหมายเลขสลาก 6 หลักที่คุณต้องการวิเคราะห์"
                                class="text-gray-800 font-extrabold text-base mb-2"
                            />
                            <div class="relative rounded-2xl shadow-inner bg-gray-50 border-2 border-gray-300 focus-within:ring-2 focus-within:ring-red-500 focus-within:border-red-500 transition-all">
                                <input
                                    id="number"
                                    type="tel"
                                    inputmode="numeric"
                                    maxlength="6"
                                    v-model="form.number"
                                    @input="handleInput"
                                    placeholder="เช่น 589789"
                                    class="w-full bg-transparent border-0 text-center font-mono text-4xl md:text-5xl font-extrabold tracking-widest text-gray-900 placeholder-gray-300 py-4 focus:ring-0 focus:outline-none"
                                    required
                                />
                            </div>
                            <InputError class="mt-2 text-center text-sm" :message="form.errors.number || analysisError" />
                        </div>

                        <div class="flex justify-center">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full px-8 py-4 bg-gradient-to-r from-red-600 to-red-700 text-white text-lg font-extrabold rounded-2xl hover:from-red-700 hover:to-red-800 active:scale-95 disabled:opacity-50 transition-all shadow-lg flex items-center justify-center gap-2"
                            >
                                <svg v-if="form.processing" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ form.processing ? 'กำลังประมวลผลสถิติ 4 มิติ...' : 'วิเคราะห์ความน่าจะเป็นของเลขนี้' }}</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Analysis Results Section -->
                <div v-if="analysisResult && analysisResult.success" class="space-y-8 animate-fade-in">
                    <!-- 1. Main Score Card & 4-Pillar Breakdown -->
                    <div class="bg-white rounded-3xl shadow-xl border-2 border-amber-200 p-6 sm:p-8 relative overflow-hidden">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                            <!-- ฝั่งซ้าย: เกจคะแนนรวม -->
                            <div class="lg:col-span-5 text-center lg:border-r lg:border-gray-200 lg:pr-6">
                                <div class="text-gray-600 font-extrabold text-sm uppercase tracking-wider mb-2">
                                    ดัชนีความน่าจะเป็นเชิงสถิติ 4 มิติ
                                </div>

                                <div class="relative w-full max-w-[240px] mx-auto mb-3">
                                    <svg viewBox="0 0 100 55" class="w-full">
                                        <path
                                            d="M 10 50 A 40 40 0 0 1 90 50"
                                            fill="none"
                                            stroke="#E5E7EB"
                                            stroke-width="8"
                                            stroke-linecap="round"
                                        />
                                        <path
                                            d="M 10 50 A 40 40 0 0 1 90 50"
                                            fill="none"
                                            stroke="url(#scoreGradient)"
                                            stroke-width="8"
                                            stroke-linecap="round"
                                            :stroke-dasharray="dashArray"
                                            :stroke-dashoffset="dashOffset"
                                            class="transition-all duration-1000 ease-out"
                                        />
                                        <defs>
                                            <linearGradient id="scoreGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                                <stop offset="0%" stop-color="#F43F5E" />
                                                <stop offset="50%" stop-color="#F59E0B" />
                                                <stop offset="100%" stop-color="#10B981" />
                                            </linearGradient>
                                        </defs>
                                    </svg>
                                    <div class="absolute bottom-1 left-0 right-0 text-center">
                                        <div class="text-5xl font-black text-gray-900 tracking-tight">
                                            {{ analysisResult.score }}<span class="text-xl font-bold text-gray-500">%</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="inline-flex items-center px-4 py-1.5 rounded-full border-2 text-sm sm:text-base font-extrabold shadow-xs" :class="ratingTier.colorClass">
                                    {{ ratingTier.text }}
                                </div>

                                <div class="mt-4">
                                    <div class="font-mono text-3xl sm:text-4xl font-black text-gray-900 tracking-widest bg-gray-50 rounded-2xl py-3 border-2 border-gray-200">
                                        {{ analysisResult.number }}
                                    </div>
                                </div>
                            </div>

                            <!-- ฝั่งขวา: แยกคะแนนทั้ง 4 มิติให้เห็นชัดเจน -->
                            <div class="lg:col-span-7 space-y-4">
                                <h2 class="text-lg sm:text-xl font-extrabold text-gray-900">
                                    โครงสร้างคะแนนวิเคราะห์เจาะลึกทั้ง 4 มิติ
                                </h2>

                                <div v-if="analysisResult.score_breakdown" class="space-y-3.5 text-sm sm:text-base">
                                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-200 flex items-center justify-between">
                                        <div>
                                            <div class="font-extrabold text-gray-900">1. สมดุลคณิตศาสตร์ & กราฟระฆังคว่ำ (Bell Curve)</div>
                                            <div class="text-xs sm:text-sm text-gray-600">
                                                คู่/คี่ ({{ analysisResult.metrics.odd_even }}) • สูง/ต่ำ ({{ analysisResult.metrics.high_low }}) • ผลรวม {{ analysisResult.metrics.sum }} แต้ม (ค่ากลางคือ 27)
                                            </div>
                                        </div>
                                        <span class="text-lg font-black text-emerald-700 shrink-0">
                                            {{ analysisResult.score_breakdown.math_balance }} / 42
                                        </span>
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-200 flex items-center justify-between">
                                        <div>
                                            <div class="font-extrabold text-gray-900">2. การกระจายตัวของตัวเลข (Pattern Entropy)</div>
                                            <div class="text-xs sm:text-sm text-gray-600">
                                                ตรวจการเรียงตัวและการซ้ำของหลัก (ซ้ำสูงสุด {{ analysisResult.metrics.max_dup }} ตัว)
                                            </div>
                                        </div>
                                        <span class="text-lg font-black text-blue-700 shrink-0">
                                            {{ analysisResult.score_breakdown.pattern_entropy }} / 18
                                        </span>
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-200 flex items-center justify-between">
                                        <div>
                                            <div class="font-extrabold text-gray-900">3. สถิติกองสลาก & ระยะห่างการออกซ้ำ (Recency Cycle)</div>
                                            <div class="text-xs sm:text-sm text-gray-600">
                                                ความถี่ 3 ตัวบน, เลขท้าย 2 ตัว และระยะพักตัวจากงวดล่าสุดที่เคยออก
                                            </div>
                                        </div>
                                        <span class="text-lg font-black text-purple-700 shrink-0">
                                            {{ analysisResult.score_breakdown.historical_cycle }} / 25
                                        </span>
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-300 flex items-center justify-between">
                                        <div>
                                            <div class="font-extrabold text-amber-950">4. โบนัสเลขชนสำนักดังงวดปัจจุบัน</div>
                                            <div class="text-xs sm:text-sm text-amber-800">
                                                ตรวจเทียบกับแนวทางเลขเด็ดของสำนักดังในงวดนี้ ({{ analysisResult.matching_sources_count || 0 }} สำนัก)
                                            </div>
                                        </div>
                                        <span class="text-lg font-black text-red-600 shrink-0">
                                            +{{ analysisResult.score_breakdown.source_consensus }} / 15
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. โซนใหม่: เทียบชนเลขเด็ดสำนักดังในงวดปัจจุบัน -->
                    <div
                        :class="[
                            'rounded-3xl p-6 sm:p-8 shadow-xl border-2',
                            analysisResult.matching_sources_count > 0
                                ? 'bg-gradient-to-br from-red-700 via-red-600 to-amber-600 text-white border-yellow-400'
                                : 'bg-white text-gray-900 border-gray-200',
                        ]"
                    >
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                            <div>
                                <span
                                    :class="[
                                        'inline-block px-3 py-1 rounded-full text-xs sm:text-sm font-extrabold mb-2',
                                        analysisResult.matching_sources_count > 0
                                            ? 'bg-yellow-400 text-gray-950'
                                            : 'bg-gray-100 text-gray-700',
                                    ]"
                                >
                                    มิติที่ 4 • เทียบชนสำนักดังประจำงวด {{ analysisResult.current_draw_date || '' }}
                                </span>
                                <h2 class="text-2xl sm:text-3xl font-extrabold">
                                    <template v-if="analysisResult.matching_sources_count > 0">
                                        🔥 เลขในสลากใบนี้ ตรงกับสำนักดังงวดนี้ {{ analysisResult.matching_sources_count }} สำนัก!
                                    </template>
                                    <template v-else>
                                        สลากใบนี้เป็น "เลขม้ามืดนอกกระแส" (ยังไม่ซ้ำกับสำนักหลักในงวดนี้)
                                    </template>
                                </h2>
                            </div>
                            <Link
                                :href="route('lucky-numbers.index')"
                                :class="[
                                    'shrink-0 px-5 py-3 rounded-xl font-extrabold text-sm sm:text-base shadow transition text-center',
                                    analysisResult.matching_sources_count > 0
                                        ? 'bg-yellow-400 hover:bg-yellow-300 text-gray-950'
                                        : 'bg-red-600 hover:bg-red-700 text-white',
                                ]"
                            >
                                ดูเลขเด็ดทุกสำนักงวดนี้ →
                            </Link>
                        </div>

                        <div
                            v-if="analysisResult.matching_sources && analysisResult.matching_sources.length > 0"
                            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5"
                        >
                            <Link
                                v-for="src in analysisResult.matching_sources"
                                :key="src.source_id"
                                :href="route('sources.show', src.source_id)"
                                class="p-4 rounded-2xl bg-white text-gray-900 border-2 border-yellow-300 shadow-md hover:shadow-xl hover:-translate-y-0.5 transition flex items-center justify-between gap-3"
                            >
                                <div>
                                    <div class="font-extrabold text-base sm:text-lg text-gray-900 flex items-center gap-1.5">
                                        <span>{{ src.source_name }}</span>
                                        <span
                                            v-if="src.is_promoted"
                                            class="px-2 py-0.5 rounded-full bg-yellow-400 text-gray-950 text-[11px] font-extrabold"
                                        >
                                            สำนักแนะนำ
                                        </span>
                                    </div>
                                    <div class="text-sm font-bold text-red-600 mt-0.5">
                                        ✓ {{ src.matched_text }}
                                    </div>
                                </div>
                                <span class="text-xs font-extrabold text-gray-500 shrink-0">ดูโปรไฟล์ →</span>
                            </Link>
                        </div>
                        <p v-else class="text-base text-gray-600 leading-relaxed">
                            ข้อดีของเลขที่ไม่ชนสำนักดังคือ <strong>ไม่เสี่ยงเจอเลขอั้นหรือจ่ายครึ่งราคา</strong> และตามสถิติกองสลาก รางวัลที่ 1 มักสุ่มออกเลขที่อยู่นอกกระแสอยู่บ่อยครั้งครับ
                        </p>
                    </div>

                    <!-- 3. History Statistics Card (เพิ่มสถิติ 3 ตัวบน + ระยะห่างงวดล่าสุด) -->
                    <div class="bg-white rounded-3xl shadow-xl border border-gray-200 p-6 md:p-8">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-100 pb-4">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            สถิติการออกรางวัลในอดีต & ระยะห่างงวดล่าสุด
                        </h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 text-center">
                            <!-- 3 ตัวบน (ท้ายรางวัลที่ 1) -->
                            <div class="p-4 bg-amber-50 rounded-2xl border-2 border-amber-300">
                                <div class="text-sm text-amber-950 font-extrabold mb-1">
                                    3 ตัวบน • ท้ายรางวัลที่ 1 ({{ analysisResult.number.substring(3) }})
                                </div>
                                <div class="text-3xl font-black text-amber-700">
                                    {{ analysisResult.metrics.top_three_count ?? 0 }}
                                    <span class="text-sm font-bold text-gray-600">ครั้ง</span>
                                </div>
                                <div class="text-xs font-semibold text-amber-900 mt-1">
                                    {{ analysisResult.metrics.last_top_three_date ? `ล่าสุด: ${analysisResult.metrics.last_top_three_date}` : 'ยังไม่เคยออก 3 ตัวบน' }}
                                </div>
                            </div>

                            <!-- เลขท้าย 2 ตัว -->
                            <div class="p-4 bg-red-50 rounded-2xl border-2 border-red-200">
                                <div class="text-sm text-gray-800 font-extrabold mb-1">
                                    เลขท้าย 2 ตัว ({{ analysisResult.number.substring(4) }})
                                </div>
                                <div class="text-3xl font-black text-red-600">
                                    {{ analysisResult.metrics.last_two_count }}
                                    <span class="text-sm font-bold text-gray-600">ครั้ง</span>
                                </div>
                                <div class="text-xs font-semibold text-gray-700 mt-1">
                                    <template v-if="analysisResult.metrics.draws_since_last_two !== null && analysisResult.metrics.draws_since_last_two !== undefined">
                                        เว้นมาแล้ว {{ analysisResult.metrics.draws_since_last_two }} งวด
                                    </template>
                                    <template v-else>
                                        ยังไม่เคยออก
                                    </template>
                                </div>
                            </div>

                            <!-- เลขหน้า 3 ตัว -->
                            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                <div class="text-sm text-gray-700 font-extrabold mb-1">
                                    เลขหน้า 3 ตัว ({{ analysisResult.number.substring(0, 3) }})
                                </div>
                                <div class="text-3xl font-black text-gray-900">
                                    {{ analysisResult.metrics.front_three_count }}
                                    <span class="text-sm font-bold text-gray-500">ครั้ง</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">หมุน 2 ครั้ง/งวด</div>
                            </div>

                            <!-- เลขท้าย 3 ตัว -->
                            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200">
                                <div class="text-sm text-gray-700 font-extrabold mb-1">
                                    เลขท้าย 3 ตัว ({{ analysisResult.number.substring(3) }})
                                </div>
                                <div class="text-3xl font-black text-gray-900">
                                    {{ analysisResult.metrics.last_three_count }}
                                    <span class="text-sm font-bold text-gray-500">ครั้ง</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">หมุน 2 ครั้ง/งวด</div>
                            </div>

                            <!-- รางวัลที่ 1 ตรง 6 หลัก -->
                            <div class="p-4 bg-gray-50 rounded-2xl border border-gray-200 flex flex-col justify-center">
                                <div class="text-sm text-gray-700 font-extrabold mb-1">
                                    รางวัลที่ 1 ({{ analysisResult.number }})
                                </div>
                                <div class="text-xl font-black" :class="analysisResult.metrics.first_prize_drawn ? 'text-red-600' : 'text-emerald-600'">
                                    {{ analysisResult.metrics.first_prize_drawn ? 'เคยออกแล้ว' : 'ยังไม่เคยออก' }}
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ analysisResult.metrics.first_prize_drawn ? 'โอกาสออกซ้ำต่ำ' : 'มีโอกาสลุ้นรางวัลที่ 1 ใหม่' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Analysis Bullet Points (ตัวหนังสือใหญ่ อ่านง่าย) -->
                    <div class="bg-white rounded-3xl shadow-xl border border-gray-200 p-6 md:p-8">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-100 pb-4">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            สรุปบทวิเคราะห์เจาะลึกสำหรับสลากหมายเลข {{ analysisResult.number }}
                        </h2>

                        <ul class="space-y-4">
                            <li
                                v-for="(comment, index) in analysisResult.analysis"
                                :key="index"
                                class="flex items-start gap-3.5 text-gray-800 p-3.5 rounded-2xl bg-gray-50 border border-gray-100"
                            >
                                <svg class="w-6 h-6 text-red-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="text-base sm:text-lg font-medium leading-relaxed">{{ comment }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
