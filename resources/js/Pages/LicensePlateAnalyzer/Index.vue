<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ShareButtons from '@/Components/ShareButtons.vue';
import StockSearchBox from '@/Components/StockSearchBox.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    analysisResult: {
        type: Object,
        default: null,
    },
    analysisError: {
        type: String,
        default: null,
    },
    initialForm: {
        type: Object,
        default: () => ({
            prefix: '',
            digits: '',
            province: 'กรุงเทพมหานคร',
            birth_day: '',
        }),
    },
    birthDayOptions: {
        type: Array,
        default: () => [],
    },
    sponsorProducts: {
        type: Array,
        default: () => [],
    },
});

const popularProvinces = [
    'กรุงเทพมหานคร',
    'เชียงใหม่',
    'ชลบุรี',
    'ภูเก็ต',
    'นนทบุรี',
    'ปทุมธานี',
    'สมุทรปราการ',
    'นครราชสีมา',
    'ขอนแก่น',
    'สงขลา',
    'อุดรธานี',
    'ระยอง',
    'นครปฐม',
    'สุราษฎร์ธานี',
    'อุบลราชธานี',
    'เชียงราย',
    'พิษณุโลก',
    'พระนครศรีอยุธยา',
];

const form = useForm({
    prefix: props.initialForm?.prefix || '',
    digits: props.initialForm?.digits || '',
    province: props.initialForm?.province || 'กรุงเทพมหานคร',
    birth_day: props.initialForm?.birth_day || '',
});

const submitAnalyze = () => {
    form.post(route('license-plate-analyzer.analyze'), {
        preserveScroll: false,
    });
};

const fillSample = (prefix, digits, birthDay = '') => {
    form.prefix = prefix;
    form.digits = digits;
    if (birthDay) {
        form.birth_day = birthDay;
    }
    submitAnalyze();
};

const previewPrefix = computed(() => (form.prefix || props.analysisResult?.plate?.prefix || '1กก').trim());
const previewDigits = computed(() => (form.digits || props.analysisResult?.plate?.digits || '5999').trim());
const previewProvince = computed(() => (form.province || props.analysisResult?.plate?.province || 'กรุงเทพมหานคร').trim());

const isPremiumPlateStyle = computed(() => {
    if (!props.analysisResult) return false;
    return Boolean(props.analysisResult.special_pattern) || props.analysisResult.grade === 'A+';
});

const levelCardClass = (level) => {
    if (level === 'excellent') return 'bg-stone-50 border-amber-500/70';
    if (level === 'good') return 'bg-white border-stone-300';
    if (level === 'neutral') return 'bg-stone-50/70 border-stone-200';
    return 'bg-red-50/50 border-red-300';
};

const levelBadgeClass = (level) => {
    if (level === 'excellent') return 'bg-stone-900 text-amber-300 border border-amber-500/60';
    if (level === 'good') return 'bg-emerald-900 text-emerald-100';
    if (level === 'neutral') return 'bg-stone-600 text-stone-100';
    return 'bg-red-900 text-red-100';
};

const aspectItems = computed(() => {
    if (!props.analysisResult?.aspects) return [];
    const a = props.analysisResult.aspects;
    return [
        { key: 'wealth', label: 'การเงินและโภคทรัพย์', score: a.wealth },
        { key: 'career', label: 'บารมีและหน้าที่การงาน', score: a.career },
        { key: 'safety', label: 'แคล้วคลาดและการเดินทาง', score: a.safety },
        { key: 'charm', label: 'เมตตามหานิยมและอุปถัมภ์', score: a.charm },
    ];
});
</script>

<template>
    <Head>
        <title>วิเคราะห์ป้ายทะเบียนมงคล ตามหลักเลขศาสตร์ไทย - จิตตัง</title>
        <meta
            name="description"
            content="ตำราวิเคราะห์ป้ายทะเบียนมงคลตามหลักเลขศาสตร์ไทย คำนวณผลรวมตัวเลขและหมวดอักษร เช็กอักษรกาลกิณีประจำวันเกิด สีรถถูกโฉลก ผ่าคู่เลข และถอดรหัสเลขนำโชคจากทะเบียนรถ"
        />
        <meta
            name="keywords"
            content="วิเคราะห์ป้ายทะเบียน, ป้ายทะเบียนมงคล, ดูดวงทะเบียนรถ, ผลรวมทะเบียนรถ, อักษรกาลกิณีวันเกิด, สีรถถูกโฉลก, เลขทะเบียนรถให้โชค"
        />
    </Head>

    <PublicLayout>
        <div class="bg-stone-100 min-h-screen pb-16">
            <!-- 1. Dark Obsidian & Antique Gold Hero Header -->
            <section class="relative bg-gradient-to-b from-stone-950 via-neutral-900 to-stone-900 text-stone-100 border-b-2 border-amber-600/50 pt-10 pb-14">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 text-center space-y-4">
                    <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-500/10 border border-amber-500/40 text-amber-300 text-xs sm:text-sm font-semibold tracking-wider uppercase">
                        <span>ตำราเลขศาสตร์ป้ายทะเบียนมงคลมาตรฐานไทย</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-white">
                        วิเคราะห์<span class="text-amber-400">ป้ายทะเบียนมงคล</span>
                    </h1>
                    <p class="text-base sm:text-lg text-stone-300 max-w-2xl mx-auto leading-relaxed">
                        คำนวณผลรวมอักษรและตัวเลข ตรวจอักษรกาลกิณีตามวันเกิด สีรถถูกโฉลก ผ่าคู่เลขศาสตร์ 00–99 และถอดรหัสเลขมงคลประจำยานพาหนะของคุณ
                    </p>
                </div>
            </section>

            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 -mt-8 space-y-8 relative z-10">
                <!-- 2. Input Card + Realistic Plate Pedestal -->
                <div class="bg-white rounded-2xl shadow-xl border border-stone-200 overflow-hidden">
                    <!-- Showcase Pedestal -->
                    <div class="bg-gradient-to-b from-stone-900 to-stone-800 px-6 py-7 flex flex-col items-center border-b border-amber-600/40">
                        <div class="text-xs font-semibold text-amber-300/90 tracking-widest uppercase mb-3">
                            จำลองป้ายทะเบียนรถยนต์
                        </div>
                        <div
                            :class="[
                                'relative w-full max-w-[330px] rounded-xl border-[3px] px-6 py-4 shadow-2xl text-center transition-all duration-300 select-none',
                                isPremiumPlateStyle
                                    ? 'bg-gradient-to-b from-amber-50 via-stone-50 to-amber-100/90 border-amber-500 ring-2 ring-amber-400/40'
                                    : 'bg-gradient-to-b from-white via-stone-50 to-stone-200/80 border-stone-900',
                            ]"
                        >
                            <!-- น็อตยึดป้าย -->
                            <span class="absolute top-3 left-4 w-2 h-2 rounded-full bg-stone-400 shadow-inner"></span>
                            <span class="absolute top-3 right-4 w-2 h-2 rounded-full bg-stone-400 shadow-inner"></span>
                            <!-- ตรา ขส -->
                            <span class="absolute bottom-2 right-3 text-[10px] font-bold tracking-tighter text-stone-400 border border-stone-300 rounded px-1">
                                ขส
                            </span>

                            <div class="text-3xl sm:text-4xl font-extrabold tracking-widest text-stone-950 leading-none py-1">
                                <span v-if="previewPrefix" class="mr-2.5">{{ previewPrefix }}</span>
                                <span>{{ previewDigits }}</span>
                            </div>
                            <div class="mt-2 text-base sm:text-lg font-bold text-stone-800 tracking-wide">
                                {{ previewProvince }}
                            </div>
                        </div>
                    </div>

                    <div class="p-6 sm:p-8 space-y-5">
                        <!-- Error Alert -->
                        <div
                            v-if="analysisError"
                            class="rounded-xl bg-red-50 border border-red-300 p-4 text-red-900 font-semibold text-base text-center"
                        >
                            {{ analysisError }}
                        </div>

                        <!-- Form Fields -->
                        <form @submit.prevent="submitAnalyze" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                            <div class="lg:col-span-3">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    หมวดอักษร (เช่น 1กก, กข)
                                </label>
                                <input
                                    v-model="form.prefix"
                                    type="text"
                                    maxlength="4"
                                    placeholder="เช่น 1กก"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-xl font-bold text-center text-stone-900 py-3 bg-stone-50/50"
                                />
                            </div>

                            <div class="lg:col-span-3">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    หมายเลขทะเบียน (1–4 หลัก) *
                                </label>
                                <input
                                    v-model="form.digits"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="4"
                                    required
                                    placeholder="เช่น 5999"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-xl font-extrabold tracking-widest text-center text-red-900 py-3 bg-stone-50/50"
                                />
                            </div>

                            <div class="lg:col-span-3">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    วันเกิดเจ้าของรถ
                                </label>
                                <select
                                    v-model="form.birth_day"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-base font-semibold text-stone-800 py-3.5 bg-stone-50/50"
                                >
                                    <option value="">-- ไม่ระบุวันเกิด --</option>
                                    <option v-for="day in birthDayOptions" :key="day.value" :value="day.value">
                                        {{ day.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="lg:col-span-3">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    จังหวัด
                                </label>
                                <select
                                    v-model="form.province"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-base font-semibold text-stone-800 py-3.5 bg-stone-50/50"
                                >
                                    <option v-for="prov in popularProvinces" :key="prov" :value="prov">
                                        {{ prov }}
                                    </option>
                                </select>
                            </div>

                            <div class="sm:col-span-2 lg:col-span-12 pt-1">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="w-full py-4 px-6 rounded-xl bg-gradient-to-r from-stone-900 via-red-950 to-stone-900 hover:from-stone-800 hover:via-red-900 hover:to-stone-800 text-amber-300 border border-amber-500/60 font-bold text-lg sm:text-xl shadow-lg transition disabled:opacity-50"
                                >
                                    {{ form.processing ? 'กำลังคำนวณตามหลักเลขศาสตร์...' : 'ทำนายและวิเคราะห์ป้ายทะเบียน' }}
                                </button>
                            </div>
                        </form>

                        <!-- Quick Sample Plates -->
                        <div class="pt-4 border-t border-stone-200 flex flex-wrap items-center justify-center gap-2 text-sm">
                            <span class="font-semibold text-stone-500">ตัวอย่างป้ายยอดนิยม:</span>
                            <button
                                type="button"
                                @click="fillSample('1กก', '5999', 'sunday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                1กก 5999 (วันอาทิตย์)
                            </button>
                            <button
                                type="button"
                                @click="fillSample('9กฮ', '45', 'thursday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                9กฮ 45 (วันพฤหัสบดี)
                            </button>
                            <button
                                type="button"
                                @click="fillSample('กข', '889', 'tuesday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                กข 889 (วันอังคาร)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. Analysis Results -->
                <div v-if="analysisResult" class="space-y-6">
                    <!-- 3.1 Hero Grade & 4-Dimension Scores -->
                    <div class="bg-white rounded-2xl shadow-lg border border-stone-200 overflow-hidden">
                        <div class="bg-gradient-to-r from-stone-950 via-neutral-900 to-stone-950 text-white p-6 sm:p-8 border-b-2 border-amber-500/60">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                                <div class="space-y-2">
                                    <div v-if="analysisResult.special_pattern" class="inline-flex items-center px-3 py-1 rounded-md bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs sm:text-sm font-bold tracking-wide">
                                        {{ analysisResult.special_pattern.badge }}
                                    </div>
                                    <h2 class="text-2xl sm:text-3xl font-bold leading-snug text-white">
                                        ทะเบียน <span class="text-amber-400">{{ analysisResult.plate.display }}</span> — {{ analysisResult.grade_title }}
                                    </h2>
                                    <p class="text-base sm:text-lg text-stone-300 leading-relaxed max-w-2xl">
                                        {{ analysisResult.grade_summary }}
                                    </p>
                                </div>

                                <div class="shrink-0 flex items-center gap-5 bg-stone-900/90 rounded-xl px-6 py-4 border border-amber-500/50">
                                    <div class="text-center">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">ระดับมงคล</div>
                                        <div class="text-5xl font-black text-amber-400 leading-none mt-1">{{ analysisResult.grade }}</div>
                                    </div>
                                    <div class="h-12 w-px bg-amber-500/30"></div>
                                    <div class="text-center">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">คะแนนศาสตร์</div>
                                        <div class="text-4xl font-extrabold text-white leading-none mt-1">
                                            {{ analysisResult.overall_score }}<span class="text-base font-normal text-stone-400">/100</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- 4-Dimension Aspect Bars -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div v-for="asp in aspectItems" :key="asp.key" class="space-y-2">
                                    <div class="flex items-center justify-between text-base font-bold text-stone-800">
                                        <span>{{ asp.label }}</span>
                                        <span class="text-amber-700 font-extrabold">{{ asp.score }} / 100</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-stone-200 rounded-full overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-amber-700 via-amber-500 to-amber-400 transition-all duration-700"
                                            :style="{ width: `${asp.score}%` }"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Special Pattern Info -->
                            <div v-if="analysisResult.special_pattern" class="rounded-xl bg-stone-50 border-l-4 border-amber-600 p-4 sm:p-5">
                                <div class="text-base sm:text-lg font-bold text-stone-900">
                                    ลักษณะพิเศษ: {{ analysisResult.special_pattern.badge }}
                                </div>
                                <p class="text-sm sm:text-base text-stone-700 mt-1 leading-relaxed">
                                    {{ analysisResult.special_pattern.description }}
                                </p>
                            </div>

                            <!-- Share Result -->
                            <div class="pt-4 border-t border-stone-200 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-sm sm:text-base font-semibold text-stone-600">แชร์ผลคำทำนายป้ายทะเบียนนี้:</span>
                                <ShareButtons
                                    :title="`ผลวิเคราะห์ป้ายทะเบียน ${analysisResult.plate.display} ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100) - จิตตัง`"
                                    :text="`วิเคราะห์ป้ายทะเบียน ${analysisResult.plate.display} ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100) | ผลรวม ${analysisResult.total_sum.value} | ตรวจดวงทะเบียนรถฟรีที่เว็บจิตตัง`"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 3.2 Birth Day Check (อักษรกาลกิณี + สีรถถูกโฉลก) -->
                    <div
                        v-if="analysisResult.birth_day_info"
                        class="bg-white rounded-2xl shadow-md border p-6 sm:p-8 space-y-5"
                        :class="analysisResult.birth_day_info.has_forbidden ? 'border-red-300' : 'border-amber-500/50'"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-stone-200">
                            <div>
                                <div class="text-xs sm:text-sm font-bold uppercase tracking-wider text-amber-700">
                                    โฉลกประจำวันเกิดเจ้าของรถ ({{ analysisResult.birth_day_info.label }})
                                </div>
                                <h3 class="text-xl sm:text-2xl font-bold text-stone-900 mt-1">
                                    <template v-if="analysisResult.birth_day_info.has_forbidden">
                                        พบอักษรกาลกิณีในหมวดทะเบียน: "{{ analysisResult.birth_day_info.forbidden_found.join(', ') }}"
                                    </template>
                                    <template v-else>
                                        ปลอดอักษรกาลกิณี ถูกโฉลกกับผู้เกิด{{ analysisResult.birth_day_info.label }}
                                    </template>
                                </h3>
                            </div>
                            <span
                                :class="[
                                    'px-4 py-1.5 rounded-lg text-sm font-bold shrink-0 self-start sm:self-center',
                                    analysisResult.birth_day_info.has_forbidden
                                        ? 'bg-red-900 text-red-100'
                                        : 'bg-stone-900 text-amber-300 border border-amber-500/50',
                                ]"
                            >
                                {{ analysisResult.birth_day_info.has_forbidden ? 'ควรแก้เคล็ดหรือเปลี่ยนหมวด' : 'ผ่านเกณฑ์โหราศาสตร์' }}
                            </span>
                        </div>

                        <p class="text-sm sm:text-base text-stone-700 leading-relaxed">
                            อักษรกาลกิณีประจำ{{ analysisResult.birth_day_info.label }} ได้แก่:
                            <strong class="text-red-900 ml-1">{{ analysisResult.birth_day_info.forbidden_chars.join(' • ') }}</strong>
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-stone-50 rounded-xl p-4 border border-stone-200">
                                <div class="text-sm font-bold text-stone-800 mb-2.5">สีรถถูกโฉลก (เสริมทรัพย์และแคล้วคลาด)</div>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="c in analysisResult.birth_day_info.good_colors"
                                        :key="c"
                                        class="px-3 py-1 rounded-md bg-white border border-amber-500/50 text-stone-900 text-sm font-semibold"
                                    >
                                        {{ c }}
                                    </span>
                                </div>
                            </div>
                            <div class="bg-stone-50 rounded-xl p-4 border border-stone-200">
                                <div class="text-sm font-bold text-red-900 mb-2.5">สีรถต้องห้าม (ควรหลีกเลี่ยง)</div>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="c in analysisResult.birth_day_info.bad_colors"
                                        :key="c"
                                        class="px-3 py-1 rounded-md bg-red-50 border border-red-200 text-red-900 text-sm font-semibold"
                                    >
                                        {{ c }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3.3 Dual Sum Analysis -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="rounded-2xl shadow-md border p-6 space-y-3" :class="levelCardClass(analysisResult.digits_sum.level)">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-stone-600">ผลรวมเฉพาะตัวเลข ({{ analysisResult.plate.digits }})</span>
                                <span class="px-3 py-1 rounded-md text-xs font-bold" :class="levelBadgeClass(analysisResult.digits_sum.level)">
                                    {{ analysisResult.digits_sum.level_label }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="text-5xl font-black text-stone-900">{{ analysisResult.digits_sum.value }}</span>
                                <span class="text-lg font-bold text-stone-800">{{ analysisResult.digits_sum.title }}</span>
                            </div>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.digits_sum.meaning }}
                            </p>
                        </div>

                        <div class="rounded-2xl shadow-md border p-6 space-y-3" :class="levelCardClass(analysisResult.total_sum.level)">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-stone-600">ผลรวมทั้งหมด (อักษร + ตัวเลข)</span>
                                <span class="px-3 py-1 rounded-md text-xs font-bold" :class="levelBadgeClass(analysisResult.total_sum.level)">
                                    {{ analysisResult.total_sum.level_label }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="text-5xl font-black text-stone-900">{{ analysisResult.total_sum.value }}</span>
                                <span class="text-lg font-bold text-stone-800">{{ analysisResult.total_sum.title }}</span>
                            </div>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.total_sum.meaning }}
                            </p>
                            <div v-if="analysisResult.prefix_breakdown?.length" class="pt-3 border-t border-stone-200 text-xs sm:text-sm text-stone-600">
                                <span class="font-bold text-stone-700">ถอดค่าอักษร: </span>
                                <span v-for="(item, idx) in analysisResult.prefix_breakdown" :key="idx" class="inline-block mr-2 font-mono font-bold text-stone-800">
                                    {{ item.char }}={{ item.value }}
                                </span>
                                <span>(+ ตัวเลข {{ analysisResult.digits_sum.value }} = <strong class="text-stone-900">{{ analysisResult.total_sum.value }}</strong>)</span>
                            </div>
                        </div>
                    </div>

                    <!-- 3.4 Pair-by-Pair Analysis -->
                    <div v-if="analysisResult.pairs?.length" class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-5">
                        <div class="border-b border-stone-200 pb-4">
                            <h3 class="text-xl sm:text-2xl font-bold text-stone-900">
                                วิเคราะห์คู่เลขศาสตร์ภายในป้ายทะเบียน ({{ analysisResult.pairs.length }} คู่)
                            </h3>
                            <p class="text-sm sm:text-base text-stone-600 mt-1">
                                อ้างอิงจากตำราคู่เลขมงคล 00–99 มาตรฐานเดียวกับศาสตร์เบอร์โทรมงคล
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div
                                v-for="p in analysisResult.pairs"
                                :key="`${p.position}-${p.pair}`"
                                class="rounded-xl border p-5 space-y-2"
                                :class="levelCardClass(p.level)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-3xl font-black text-stone-900 tracking-wider">{{ p.pair }}</span>
                                    <span class="px-2.5 py-1 rounded-md text-xs font-bold" :class="levelBadgeClass(p.level)">
                                        {{ p.level_label }}
                                    </span>
                                </div>
                                <div class="text-base font-bold text-stone-900">{{ p.title }}</div>
                                <p class="text-sm sm:text-base text-stone-700 leading-relaxed">{{ p.meaning }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 3.5 ถอดรหัสเลขมงคลประจำทะเบียนรถ (โทนขลัง ดำ-แดงเลือดหมู-ทอง) -->
                    <div class="bg-gradient-to-br from-stone-950 via-red-950 to-stone-950 rounded-2xl shadow-xl border-2 border-amber-500/60 p-6 sm:p-8 text-white space-y-6">
                        <div>
                            <div class="inline-flex items-center px-3 py-1 rounded-md bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs font-bold tracking-wider uppercase mb-2">
                                ถอดรหัสเลขนำโชคประจำยานพาหนะ
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-bold text-white">
                                ชุดเลขมงคลจากทะเบียน <span class="text-amber-400">{{ analysisResult.plate.display }}</span>
                            </h3>
                            <p class="text-stone-300 text-sm sm:text-base mt-1">
                                <template v-if="analysisResult.lucky_numbers?.matching_sources_count > 0">
                                    เลขจากป้ายทะเบียนของคุณตรงกับแนวทางสำนักดังในงวดนี้จำนวน <strong class="text-amber-300">{{ analysisResult.lucky_numbers.matching_sources_count }} สำนัก</strong>
                                </template>
                                <template v-else>
                                    ชุดเลขเด่นที่สกัดจากคู่เลขและผลรวมของป้ายทะเบียนรถของคุณ
                                </template>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="bg-stone-900/90 rounded-xl p-5 text-center border border-amber-500/40">
                                <div class="text-sm font-semibold text-stone-400 mb-1.5">ชุดเลข 2 ตัวประจำทะเบียน</div>
                                <div class="text-3xl sm:text-4xl font-black text-amber-400 tracking-widest">
                                    {{ analysisResult.lucky_numbers?.two_digits?.join(' • ') }}
                                </div>
                            </div>
                            <div class="bg-stone-900/90 rounded-xl p-5 text-center border border-amber-500/40">
                                <div class="text-sm font-semibold text-stone-400 mb-1.5">ชุดเลข 3 ตัวประจำทะเบียน</div>
                                <div class="text-3xl sm:text-4xl font-black text-amber-400 tracking-widest">
                                    {{ analysisResult.lucky_numbers?.three_digits?.join(' • ') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <Link
                                :href="route('lucky-numbers.index')"
                                class="flex-1 text-center py-3.5 px-5 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 font-bold text-sm sm:text-base shadow-lg transition"
                            >
                                เทียบกับเลขชนหลายสำนักงวดนี้ →
                            </Link>
                            <Link
                                :href="route('my-numbers.index')"
                                class="flex-1 text-center py-3.5 px-5 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 border border-amber-500/60 font-bold text-sm sm:text-base shadow-lg transition"
                            >
                                บันทึกลงสมุดจดหวยส่วนตัว →
                            </Link>
                        </div>
                    </div>

                    <!-- 3.6 คำแนะนำเสริมสิริมงคล + โซนสปอนเซอร์ร้านป้ายทะเบียน -->
                    <div class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-6">
                        <div class="space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-700">คำแนะนำเสริมสิริมงคล</div>
                            <h3 class="text-xl sm:text-2xl font-bold text-stone-900">
                                {{ analysisResult.advice?.headline }}
                            </h3>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.advice?.detail }}
                            </p>
                            <ul v-if="analysisResult.advice?.issues?.length" class="pt-2 space-y-1">
                                <li
                                    v-for="(issue, i) in analysisResult.advice.issues"
                                    :key="i"
                                    class="text-sm sm:text-base font-bold text-red-900"
                                >
                                    • {{ issue }}
                                </li>
                            </ul>
                        </div>

                        <!-- สินค้า/ป้ายทะเบียนแนะนำจากสปอนเซอร์ -->
                        <div v-if="sponsorProducts.length > 0" class="pt-5 border-t border-stone-200 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-lg font-bold text-stone-900">
                                    ป้ายทะเบียนมงคลและวัตถุมงคลติดรถแนะนำ (ผู้สนับสนุน)
                                </h4>
                                <Link
                                    v-if="sponsorProducts[0]?.platform?.id"
                                    :href="route('shops.show', sponsorProducts[0].platform.id)"
                                    class="text-sm font-bold text-amber-800 hover:text-red-800 hover:underline"
                                >
                                    ดูรายการทั้งหมดของ {{ sponsorProducts[0].platform.name }} →
                                </Link>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                <a
                                    v-for="prod in sponsorProducts"
                                    :key="prod.id"
                                    :href="prod.affiliate_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="group bg-stone-50 hover:bg-white rounded-xl border border-stone-200 hover:border-amber-500/70 overflow-hidden transition flex flex-col shadow-xs"
                                >
                                    <div class="aspect-square bg-white overflow-hidden">
                                        <img
                                            v-if="prod.image_url"
                                            :src="prod.image_url"
                                            :alt="prod.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                        />
                                        <div v-else class="w-full h-full flex items-center justify-center text-stone-400 text-sm font-semibold">
                                            ป้ายมงคล
                                        </div>
                                    </div>
                                    <div class="p-3.5 flex-1 flex flex-col justify-between">
                                        <div>
                                            <div v-if="prod.platform?.name" class="text-[11px] font-bold text-amber-700 mb-0.5">
                                                {{ prod.platform.name }}
                                            </div>
                                            <div class="font-bold text-sm text-stone-900 line-clamp-2 group-hover:text-red-800">
                                                {{ prod.title }}
                                            </div>
                                        </div>
                                        <div class="mt-2 text-xs font-bold text-red-800">ดูรายละเอียด →</div>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- B2B Sponsor Banner สำหรับร้านขายป้ายทะเบียนมงคล -->
                        <div class="rounded-xl bg-stone-950 p-5 sm:p-6 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 border border-amber-500/50">
                            <div class="space-y-1">
                                <div class="text-xs font-bold uppercase tracking-wider text-amber-400">
                                    พื้นที่ผู้สนับสนุนเฉพาะกลุ่ม
                                </div>
                                <h4 class="text-lg sm:text-xl font-bold text-white">
                                    สำหรับร้านจำหน่ายป้ายทะเบียนประมูลและป้ายทะเบียนมงคล
                                </h4>
                                <p class="text-sm text-stone-300 leading-relaxed">
                                    เข้าถึงกลุ่มเจ้าของรถที่กำลังมองหาป้ายทะเบียนมงคลโดยตรง สามารถลงแบนเนอร์หรือรายการป้ายแนะนำในหน้านี้ได้ทันที
                                </p>
                            </div>
                            <Link
                                :href="route('advertise.index')"
                                class="shrink-0 px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 font-bold text-sm shadow-lg transition text-center"
                            >
                                ติดต่อลงสปอนเซอร์ →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- 4. Refined Info Footer (ก่อนกดวิเคราะห์) -->
                <div v-else class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200 border-t-4 border-t-amber-600 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">หลักเลขศาสตร์ 01</div>
                        <h3 class="text-lg font-bold text-stone-900">คำนวณผลรวม 2 รูปแบบ</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            วิเคราะห์ทั้งผลรวมเฉพาะตัวเลข และผลรวมทั้งหมดโดยแปลงพยัญชนะไทยทุกตัวตามหลักเลขศาสตร์มาตรฐาน
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200 border-t-4 border-t-amber-600 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">หลักโหราศาสตร์ 02</div>
                        <h3 class="text-lg font-bold text-stone-900">ตรวจอักษรกาลกิณีและสีรถ</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            ตรวจสอบอักษรกาลกิณีประจำวันเกิดครบทั้ง 8 วัน (รวมพุธกลางวันและกลางคืน) พร้อมสีรถถูกโฉลกและสีต้องห้าม
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200 border-t-4 border-t-stone-900 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">พันธมิตรธุรกิจ 03</div>
                        <h3 class="text-lg font-bold text-stone-900">พื้นที่สปอนเซอร์ร้านป้ายทะเบียน</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            ร้านจำหน่ายป้ายทะเบียนประมูลและป้ายเลขสวยสามารถลงโฆษณาเข้าถึงกลุ่มเป้าหมายตรงได้ผ่านหน้า
                            <Link :href="route('advertise.index')" class="text-red-800 font-bold hover:underline">ติดต่อลงโฆษณา</Link>
                        </p>
                    </div>
                </div>
                <!-- 🔍 ค้นหาสต็อกป้ายทะเบียนมงคลจากร้านพันธมิตร + ฝากตามหาป้าย (Hot Leads) -->
                <StockSearchBox item-type="license_plate" />
            </div>
        </div>
    </PublicLayout>
</template>
