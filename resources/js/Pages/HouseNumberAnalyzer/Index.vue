<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ShareButtons from '@/Components/ShareButtons.vue';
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
            house_number: '',
            house_type: 'detached',
            birth_day: '',
        }),
    },
    birthDayOptions: {
        type: Array,
        default: () => [],
    },
    houseTypeOptions: {
        type: Array,
        default: () => [],
    },
    sponsorProducts: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    house_number: props.initialForm?.house_number || '',
    house_type: props.initialForm?.house_type || 'detached',
    birth_day: props.initialForm?.birth_day || '',
});

const submitAnalyze = () => {
    form.post(route('house-number-analyzer.analyze'), {
        preserveScroll: false,
    });
};

const fillSample = (houseNumber, houseType = 'detached', birthDay = '') => {
    form.house_number = houseNumber;
    form.house_type = houseType;
    if (birthDay) {
        form.birth_day = birthDay;
    }
    submitAnalyze();
};

const previewHouseNumber = computed(() => (form.house_number || props.analysisResult?.house_number || '99/15').trim());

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
        { key: 'wealth', label: 'โชคลาภ โภคทรัพย์ และการเงิน', score: a.wealth },
        { key: 'harmony', label: 'ความร่มเย็นและครอบครัวอบอุ่น', score: a.harmony },
        { key: 'career', label: 'การงาน บารมี และการค้าขาย', score: a.career },
        { key: 'protection', label: 'ความมั่นคงและสิ่งศักดิ์สิทธิ์คุ้มครอง', score: a.protection },
    ];
});
</script>

<template>
    <Head>
        <title>วิเคราะห์บ้านเลขที่มงคล ดูดวงบ้านเลขที่ & ฮวงจุ้ยฟรี - จิตตัง</title>
        <meta
            name="description"
            content="โปรแกรมวิเคราะห์บ้านเลขที่มงคลตามตำราเลขศาสตร์ไทยและฮวงจุ้ย คำนวณผลรวมบ้านเลขที่ เลขฐาน 1-9 ธาตุประจำบ้าน สีตกแต่งตามวันเกิดเจ้าบ้าน วิธีแก้เคล็ด และถอดรหัสเลขนำโชคจากบ้านเลขที่"
        />
        <meta
            name="keywords"
            content="ดูดวงบ้านเลขที่, วิเคราะห์บ้านเลขที่มงคล, ผลรวมบ้านเลขที่, ฮวงจุ้ยบ้านเลขที่, ป้ายบ้านเลขที่มงคล, เลขที่บ้านให้โชค"
        />
    </Head>

    <PublicLayout>
        <div class="bg-stone-100 min-h-screen pb-16">
            <!-- 1. Dark Obsidian & Antique Gold Hero Header -->
            <section class="relative bg-gradient-to-b from-stone-950 via-neutral-900 to-stone-900 text-stone-100 border-b-2 border-amber-600/50 pt-10 pb-14">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 text-center space-y-4">
                    <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-500/10 border border-amber-500/40 text-amber-300 text-xs sm:text-sm font-semibold tracking-wider uppercase">
                        <span>ตำราเลขศาสตร์บ้านเลขที่และฮวงจุ้ยมาตรฐานไทย</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-white">
                        วิเคราะห์<span class="text-amber-400">บ้านเลขที่มงคล</span>
                    </h1>
                    <p class="text-base sm:text-lg text-stone-300 max-w-2xl mx-auto leading-relaxed">
                        คำนวณเลขฐาน 1–9 และผลรวมเลขศาสตร์ ตรวจธาตุประจำบ้าน คู่เลขมงคล แนวทางเสริมฮวงจุ้ย สีถูกโฉลกตามวันเกิดเจ้าบ้าน พร้อมถอดรหัสเลขนำโชคประจำบ้านของคุณ
                    </p>
                </div>
            </section>

            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 -mt-8 space-y-8 relative z-10">
                <!-- 2. Input Card + Realistic Luxury House Number Plaque Preview -->
                <div class="bg-white rounded-2xl shadow-xl border border-stone-200 overflow-hidden">
                    <!-- Luxury House Plaque Showcase -->
                    <div class="bg-gradient-to-b from-stone-900 to-stone-800 px-6 py-7 flex flex-col items-center border-b border-amber-600/40">
                        <div class="text-xs font-semibold text-amber-300/90 tracking-widest uppercase mb-3">
                            จำลองป้ายบ้านเลขที่มงคล
                        </div>
                        <div class="relative w-full max-w-[320px] rounded-xl bg-gradient-to-br from-stone-950 via-neutral-900 to-stone-950 border-2 border-amber-500/80 px-8 py-5 shadow-2xl text-center select-none">
                            <!-- หมุดทอง 4 มุม -->
                            <span class="absolute top-2.5 left-3 w-2 h-2 rounded-full bg-amber-400/90"></span>
                            <span class="absolute top-2.5 right-3 w-2 h-2 rounded-full bg-amber-400/90"></span>
                            <span class="absolute bottom-2.5 left-3 w-2 h-2 rounded-full bg-amber-400/90"></span>
                            <span class="absolute bottom-2.5 right-3 w-2 h-2 rounded-full bg-amber-400/90"></span>

                            <div class="text-[11px] font-semibold tracking-widest uppercase text-amber-300/80 mb-1">
                                บ้านเลขที่
                            </div>
                            <div class="text-4xl sm:text-5xl font-black tracking-widest text-amber-400 leading-none py-1">
                                {{ previewHouseNumber }}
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

                        <!-- Form -->
                        <form @submit.prevent="submitAnalyze" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                            <div class="lg:col-span-4">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    บ้านเลขที่ (ใส่เครื่องหมาย / ได้) *
                                </label>
                                <input
                                    v-model="form.house_number"
                                    type="text"
                                    maxlength="12"
                                    required
                                    placeholder="เช่น 99/15 หรือ 123"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-2xl font-extrabold tracking-widest text-center text-red-900 py-3 bg-stone-50/50"
                                />
                            </div>

                            <div class="lg:col-span-4">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    ประเภทที่อยู่อาศัย
                                </label>
                                <select
                                    v-model="form.house_type"
                                    class="w-full rounded-xl border border-stone-300 focus:border-amber-600 focus:ring-amber-600 text-base font-semibold text-stone-800 py-3.5 bg-stone-50/50"
                                >
                                    <option v-for="t in houseTypeOptions" :key="t.value" :value="t.value">
                                        {{ t.label }}
                                    </option>
                                </select>
                            </div>

                            <div class="lg:col-span-4">
                                <label class="block text-sm sm:text-base font-bold text-stone-800 mb-1.5">
                                    วันเกิดเจ้าบ้าน (ดูสีมงคล/ทิศบ้าน)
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

                            <div class="sm:col-span-2 lg:col-span-12 pt-1">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="w-full py-4 px-6 rounded-xl bg-gradient-to-r from-stone-900 via-red-950 to-stone-900 hover:from-stone-800 hover:via-red-900 hover:to-stone-800 text-amber-300 border border-amber-500/60 font-bold text-lg sm:text-xl shadow-lg transition disabled:opacity-50"
                                >
                                    {{ form.processing ? 'กำลังคำนวณตามหลักเลขศาสตร์และฮวงจุ้ย...' : 'ทำนายและวิเคราะห์บ้านเลขที่' }}
                                </button>
                            </div>
                        </form>

                        <!-- Quick Samples -->
                        <div class="pt-4 border-t border-stone-200 flex flex-wrap items-center justify-center gap-2 text-sm">
                            <span class="font-semibold text-stone-500">ตัวอย่างบ้านเลขที่:</span>
                            <button
                                type="button"
                                @click="fillSample('99/15', 'detached', 'sunday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                99/15 (บ้านเดี่ยว)
                            </button>
                            <button
                                type="button"
                                @click="fillSample('88/88', 'commercial', 'thursday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                88/88 (อาคารพาณิชย์)
                            </button>
                            <button
                                type="button"
                                @click="fillSample('168/9', 'condo', 'friday')"
                                class="px-3.5 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-200 border border-stone-300 text-stone-800 font-semibold transition"
                            >
                                168/9 (คอนโด)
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
                                    <div class="inline-flex items-center px-3 py-1 rounded-md bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs sm:text-sm font-bold tracking-wide">
                                        {{ analysisResult.house_type_label }} • {{ analysisResult.root_digit.element }}
                                    </div>
                                    <h2 class="text-2xl sm:text-3xl font-bold leading-snug text-white">
                                        บ้านเลขที่ <span class="text-amber-400">{{ analysisResult.house_number }}</span> — {{ analysisResult.grade_title }}
                                    </h2>
                                    <p class="text-base sm:text-lg text-stone-300 leading-relaxed max-w-2xl">
                                        {{ analysisResult.grade_summary }}
                                    </p>
                                </div>

                                <div class="shrink-0 flex items-center gap-5 bg-stone-900/90 rounded-xl px-6 py-4 border border-amber-500/50 self-start md:self-center">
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

                            <!-- Share Result -->
                            <div class="pt-4 border-t border-stone-200 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-sm sm:text-base font-semibold text-stone-600">แชร์ผลคำทำนายบ้านเลขที่นี้:</span>
                                <ShareButtons
                                    :title="`ผลวิเคราะห์บ้านเลขที่ ${analysisResult.house_number} ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100) - จิตตัง`"
                                    :text="`วิเคราะห์บ้านเลขที่ ${analysisResult.house_number} ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100) | เลขฐาน ${analysisResult.root_digit.value} | เช็กดวงบ้านเลขที่ฟรีที่เว็บจิตตัง`"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 3.2 เลขฐาน 1-9 & ผลรวมเลขศาสตร์ -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- เลขฐานหลักเดียว (1-9) -->
                        <div class="bg-stone-50 rounded-2xl shadow-md border border-amber-500/70 p-6 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-stone-600">เลขฐานประจำบ้าน (ตำรา 1–9)</span>
                                <span class="px-3 py-1 rounded-md text-xs font-bold bg-stone-900 text-amber-300 border border-amber-500/60">
                                    {{ analysisResult.root_digit.element }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="text-5xl font-black text-stone-900">{{ analysisResult.root_digit.value }}</span>
                                <span class="text-lg font-bold text-stone-900">{{ analysisResult.root_digit.title }}</span>
                            </div>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.root_digit.meaning }}
                            </p>
                            <div class="pt-2 space-y-1.5 text-sm border-t border-stone-200">
                                <div class="text-stone-800"><strong>เหมาะกับ:</strong> {{ analysisResult.root_digit.best_for }}</div>
                                <div class="text-red-900"><strong>ข้อควรระวัง:</strong> {{ analysisResult.root_digit.caution }}</div>
                            </div>
                        </div>

                        <!-- ผลรวมเต็ม + หน้าทับ/หลังทับ -->
                        <div class="rounded-2xl shadow-md border p-6 space-y-3" :class="levelCardClass(analysisResult.full_sum.level)">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-stone-600">ผลรวมเลขศาสตร์ทั้งหมด</span>
                                <span class="px-3 py-1 rounded-md text-xs font-bold" :class="levelBadgeClass(analysisResult.full_sum.level)">
                                    {{ analysisResult.full_sum.level_label }}
                                </span>
                            </div>
                            <div class="flex items-baseline gap-3">
                                <span class="text-5xl font-black text-stone-900">{{ analysisResult.full_sum.value }}</span>
                                <span class="text-lg font-bold text-stone-800">{{ analysisResult.full_sum.title }}</span>
                            </div>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.full_sum.meaning }}
                            </p>
                            <div v-if="analysisResult.has_slash" class="pt-3 border-t border-stone-200 grid grid-cols-2 gap-3 text-sm">
                                <div class="bg-stone-50 rounded-lg p-3 border border-stone-200">
                                    <div class="text-xs font-bold text-stone-500">เลขหน้าทับ (พลังรากฐาน)</div>
                                    <div class="text-lg font-extrabold text-stone-900 mt-0.5">
                                        {{ analysisResult.front_part }} <span class="text-xs font-semibold text-amber-800">(รวม {{ analysisResult.front_sum }})</span>
                                    </div>
                                </div>
                                <div class="bg-stone-50 rounded-lg p-3 border border-stone-200">
                                    <div class="text-xs font-bold text-stone-500">เลขหลังทับ (กระแสเงินเข้าบ้าน)</div>
                                    <div class="text-lg font-extrabold text-stone-900 mt-0.5">
                                        {{ analysisResult.back_part }} <span class="text-xs font-semibold text-amber-800">(รวม {{ analysisResult.back_sum }})</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3.3 โฉลกสีตกแต่งบ้าน & ทิศมงคลตามวันเกิดเจ้าบ้าน -->
                    <div
                        v-if="analysisResult.birth_day_info"
                        class="bg-white rounded-2xl shadow-md border border-amber-500/50 p-6 sm:p-8 space-y-4"
                    >
                        <div class="border-b border-stone-200 pb-3">
                            <div class="text-xs sm:text-sm font-bold uppercase tracking-wider text-amber-700">
                                ฮวงจุ้ยและสีมงคลประจำวันเกิดเจ้าบ้าน ({{ analysisResult.birth_day_info.label }})
                            </div>
                            <h3 class="text-xl font-bold text-stone-900 mt-0.5">
                                ทิศมงคลเสริมบารมี: <span class="text-amber-800">{{ analysisResult.birth_day_info.good_directions }}</span>
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-stone-50 rounded-xl p-4 border border-stone-200">
                                <div class="text-sm font-bold text-stone-800 mb-2">สีป้ายบ้านเลขที่ / ผ้าม่าน / ตกแต่งถูกโฉลก</div>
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
                                <div class="text-sm font-bold text-red-900 mb-2">โทนสีหลักที่ควรหลีกเลี่ยงบริเวณหน้าบ้าน</div>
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

                    <!-- 3.4 ผ่าคู่เลขศาสตร์ภายในบ้านเลขที่ -->
                    <div v-if="analysisResult.pairs?.length" class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-5">
                        <div class="border-b border-stone-200 pb-4">
                            <h3 class="text-xl sm:text-2xl font-bold text-stone-900">
                                วิเคราะห์คู่เลขศาสตร์ภายในบ้านเลขที่ ({{ analysisResult.pairs.length }} คู่)
                            </h3>
                            <p class="text-sm sm:text-base text-stone-600 mt-1">
                                อ้างอิงจากตำราคู่เลขมงคล 00–99 มาตรฐานเดียวกับศาสตร์เบอร์โทรมงคลและป้ายทะเบียนมงคล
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

                    <!-- 3.5 ถอดรหัสเลขนำโชคจากบ้านเลขที่ (เชื่อมระบบหวยและสมุดจดหวย) -->
                    <div class="bg-gradient-to-br from-stone-950 via-red-950 to-stone-950 rounded-2xl shadow-xl border-2 border-amber-500/60 p-6 sm:p-8 text-white space-y-6">
                        <div>
                            <div class="inline-flex items-center px-3 py-1 rounded-md bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs font-bold tracking-wider uppercase mb-2">
                                ถอดรหัสเลขนำโชคประจำบ้านเลขที่
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-bold text-white">
                                ชุดเลขมงคลจากบ้านเลขที่ <span class="text-amber-400">{{ analysisResult.house_number }}</span>
                            </h3>
                            <p class="text-stone-300 text-sm sm:text-base mt-1">
                                <template v-if="analysisResult.lucky_numbers?.matching_sources_count > 0">
                                    เลขจากบ้านเลขที่ของคุณตรงกับแนวทางสำนักดังในงวดนี้จำนวน <strong class="text-amber-300">{{ analysisResult.lucky_numbers.matching_sources_count }} สำนัก</strong>
                                </template>
                                <template v-else>
                                    ชุดเลขเด่นที่สกัดจากเลขหน้าทับ-หลังทับและผลรวมบ้านเลขที่ของคุณ
                                </template>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="bg-stone-900/90 rounded-xl p-5 text-center border border-amber-500/40">
                                <div class="text-sm font-semibold text-stone-400 mb-1.5">ชุดเลข 2 ตัวประจำบ้าน</div>
                                <div class="text-3xl sm:text-4xl font-black text-amber-400 tracking-widest">
                                    {{ analysisResult.lucky_numbers?.two_digits?.join(' • ') }}
                                </div>
                            </div>
                            <div class="bg-stone-900/90 rounded-xl p-5 text-center border border-amber-500/40">
                                <div class="text-sm font-semibold text-stone-400 mb-1.5">ชุดเลข 3 ตัวประจำบ้าน</div>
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

                    <!-- 3.6 แนวทางแก้เคล็ด / ของเสริมฮวงจุ้ย + โซนสปอนเซอร์ & Affiliate -->
                    <div class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-6">
                        <div class="space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-700">คำแนะนำเสริมฮวงจุ้ยและแก้เคล็ด</div>
                            <h3 class="text-xl sm:text-2xl font-bold text-stone-900">
                                {{ analysisResult.remedy?.headline }}
                            </h3>
                            <p class="text-base text-stone-700 leading-relaxed">
                                {{ analysisResult.remedy?.detail }}
                            </p>
                            <div v-if="analysisResult.remedy?.recommended_items?.length" class="pt-2">
                                <div class="text-sm font-bold text-stone-800 mb-2">ของเสริมฮวงจุ้ยที่เหมาะกับบ้านเลขที่นี้:</div>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="(item, idx) in analysisResult.remedy.recommended_items"
                                        :key="idx"
                                        class="px-3.5 py-1.5 rounded-lg bg-stone-50 border border-amber-500/50 text-stone-900 text-sm font-semibold"
                                    >
                                        • {{ item }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- สินค้าแก้เคล็ด / ป้ายบ้านเลขที่ / ประกันบ้าน จาก Affiliate & Sponsor -->
                        <div v-if="sponsorProducts.length > 0" class="pt-5 border-t border-stone-200 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-lg font-bold text-stone-900">
                                    ป้ายบ้านเลขที่มงคลและของเสริมฮวงจุ้ยแนะนำ (ผู้สนับสนุน)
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
                                            ของมงคลแต่งบ้าน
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

                        <!-- B2B Sponsor Banner สำหรับร้านป้ายบ้านเลขที่ / ซินแสฮวงจุ้ย / อสังหาฯ -->
                        <div class="rounded-xl bg-stone-950 p-5 sm:p-6 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 border border-amber-500/50">
                            <div class="space-y-1">
                                <div class="text-xs font-bold uppercase tracking-wider text-amber-400">
                                    พื้นที่ผู้สนับสนุนเฉพาะกลุ่มเจ้าของบ้าน
                                </div>
                                <h4 class="text-lg sm:text-xl font-bold text-white">
                                    สำหรับร้านทำป้ายบ้านเลขที่มงคล ซินแสฮวงจุ้ย และธุรกิจอสังหาริมทรัพย์
                                </h4>
                                <p class="text-sm text-stone-300 leading-relaxed">
                                    เข้าถึงกลุ่มเจ้าของบ้านและผู้ที่กำลังซื้อบ้านใหม่โดยตรง สามารถลงการ์ดสินค้าหรือบริการในหน้านี้พร้อมระบบนับยอดคลิกจริง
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
                        <h3 class="text-lg font-bold text-stone-900">วิเคราะห์เลขฐาน 1–9 และผลรวม</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            คำนวณทั้งเลขฐานหลักเดียว ธาตุประจำบ้าน และแยกวิเคราะห์เลขหน้าทับ-หลังทับอย่างละเอียด
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200 border-t-4 border-t-amber-600 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">หลักฮวงจุ้ย 02</div>
                        <h3 class="text-lg font-bold text-stone-900">แนวทางแก้เคล็ดและสีถูกโฉลก</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            แนะนำของเสริมฮวงจุ้ยที่เหมาะกับธาตุประจำบ้าน พร้อมสีป้ายบ้านและทิศมงคลตามวันเกิดเจ้าบ้าน
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-stone-200 border-t-4 border-t-stone-900 space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">พันธมิตรธุรกิจ 03</div>
                        <h3 class="text-lg font-bold text-stone-900">พื้นที่สปอนเซอร์สายบ้านและฮวงจุ้ย</h3>
                        <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                            ร้านทำป้ายบ้านเลขที่ ซินแสฮวงจุ้ย และธุรกิจตกแต่งบ้านสามารถลงโฆษณาตรงกลุ่มผ่านหน้า
                            <Link :href="route('advertise.index')" class="text-red-800 font-bold hover:underline">ติดต่อลงโฆษณา</Link>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
