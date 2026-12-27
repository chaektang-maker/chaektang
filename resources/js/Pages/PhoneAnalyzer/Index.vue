<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ShareButtons from '@/Components/ShareButtons.vue';
import StockSearchBox from '@/Components/StockSearchBox.vue';

const props = defineProps({
    analysisResult: {
        type: Object,
        default: null,
    },
    analysisError: {
        type: String,
        default: null,
    },
    initialPhone: {
        type: String,
        default: '',
    },
    affiliateProducts: {
        type: Array,
        default: () => [],
    },
});

const phoneInput = ref(props.initialPhone || '');
const localError = ref(props.analysisError || '');
const isSubmitting = ref(false);

const onPhoneInput = (e) => {
    const digitsOnly = String(e.target.value || '').replace(/\D/g, '').slice(0, 10);
    phoneInput.value = digitsOnly;
    localError.value = '';
};

const submitAnalyze = () => {
    const clean = String(phoneInput.value || '').replace(/\D/g, '');
    if (!/^0[689]\d{8}$/.test(clean)) {
        localError.value = 'กรุณากรอกเบอร์โทรศัพท์มือถือ 10 หลักให้ถูกต้อง (ขึ้นต้นด้วย 06, 08 หรือ 09)';
        return;
    }

    isSubmitting.value = true;
    router.get(
        route('phone-analyzer.index'),
        { phone: clean },
        {
            preserveScroll: false,
            onFinish: () => {
                isSubmitting.value = false;
            },
        }
    );
};

const pairCardClass = (level) => {
    if (level === 'excellent') return 'bg-stone-50 border-amber-500/70';
    if (level === 'good') return 'bg-white border-stone-300';
    if (level === 'neutral') return 'bg-stone-50/70 border-stone-200';
    return 'bg-red-50/50 border-red-300';
};

const pairBadgeClass = (level) => {
    if (level === 'excellent') return 'bg-stone-900 text-amber-300 border border-amber-500/60';
    if (level === 'good') return 'bg-emerald-900 text-emerald-100';
    if (level === 'neutral') return 'bg-stone-600 text-stone-100';
    return 'bg-red-900 text-red-100';
};

const aspectItems = computed(() => {
    if (!props.analysisResult?.aspects) return [];
    const a = props.analysisResult.aspects;
    return [
        { key: 'wealth', label: 'โชคลาภ การเงิน และการเสี่ยงดวง', score: a.wealth },
        { key: 'career', label: 'การงาน สติปัญญา และอำนาจบารมี', score: a.career },
        { key: 'charm', label: 'เสน่ห์ เมตตามหานิยม และคนอุปถัมภ์', score: a.charm },
        { key: 'health', label: 'สุขภาพ ความสงบสุข และแคล้วคลาด', score: a.health },
    ];
});
</script>

<template>
    <Head>
        <title>วิเคราะห์เบอร์โทรมงคล ตามหลักเลขศาสตร์ไทย - จิตตัง</title>
        <meta
            name="description"
            content="เช็กเบอร์โทรมงคลฟรี วิเคราะห์คู่เลข 7 ตัวท้าย ผลรวมเบอร์โทรศัพท์ ตัดเกรดเบอร์ A+ พร้อมถอดรหัสเลขเด็ดนำโชคประจำเบอร์มือถือของคุณตามตำราเลขศาสตร์ไทย"
        />
        <meta
            name="keywords"
            content="วิเคราะห์เบอร์โทรมงคล, เช็กเบอร์โทรมงคล, ทำนายเบอร์โทรศัพท์, ผลรวมเบอร์โทรมงคล, เลขนำโชคจากเบอร์มือถือ, จิตตัง"
        />
    </Head>

    <PublicLayout>
        <div class="bg-stone-100 min-h-screen pb-16">
            <!-- 1. Dark Obsidian & Antique Gold Hero Header -->
            <section class="relative bg-gradient-to-b from-stone-950 via-neutral-900 to-stone-900 text-stone-100 border-b-2 border-amber-600/50 pt-10 pb-14">
                <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 text-center space-y-4">
                    <div class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-amber-500/10 border border-amber-500/40 text-amber-300 text-xs sm:text-sm font-semibold tracking-wider uppercase">
                        <span>ตำราเลขศาสตร์เบอร์โทรมงคลมาตรฐานไทย</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-white">
                        วิเคราะห์<span class="text-amber-400">เบอร์โทรมงคล</span>
                    </h1>
                    <p class="text-base sm:text-lg text-stone-300 max-w-2xl mx-auto leading-relaxed">
                        ผ่าดวงคู่เลข 7 ตัวท้าย และผลรวมเบอร์ 10 หลัก ตรวจพลังโชคลาภ การเงิน การงาน เสน่ห์ พร้อมถอดรหัสเลขนำโชคประจำเบอร์ของคุณ
                    </p>
                </div>
            </section>

            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 -mt-8 space-y-8 relative z-10">
                <!-- ฟอร์มกรอกเบอร์มือถือ -->
                <div class="bg-white rounded-2xl shadow-xl border border-stone-200 p-6 sm:p-8">
                    <form @submit.prevent="submitAnalyze" class="max-w-2xl mx-auto space-y-3">
                        <label class="block text-sm sm:text-base font-bold text-stone-800 text-center">
                            กรอกหมายเลขโทรศัพท์มือถือ 10 หลัก (ขึ้นต้นด้วย 06, 08 หรือ 09)
                        </label>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <input
                                :value="phoneInput"
                                @input="onPhoneInput"
                                type="tel"
                                inputmode="numeric"
                                maxlength="10"
                                placeholder="เช่น 0891234567"
                                class="flex-1 rounded-xl border border-stone-300 bg-stone-50/70 px-5 py-4 text-stone-950 text-2xl sm:text-3xl font-extrabold text-center tracking-widest focus:border-amber-600 focus:ring-amber-600"
                            />
                            <button
                                type="submit"
                                :disabled="isSubmitting"
                                class="inline-flex items-center justify-center gap-2 px-8 py-4 rounded-xl bg-gradient-to-r from-stone-900 via-red-950 to-stone-900 hover:from-stone-800 hover:via-red-900 hover:to-stone-800 text-amber-300 border border-amber-500/60 font-bold text-lg sm:text-xl shadow-lg transition shrink-0 disabled:opacity-60"
                            >
                                <span>{{ isSubmitting ? 'กำลังคำนวณ...' : 'ทำนายเบอร์' }}</span>
                            </button>
                        </div>
                        <div
                            v-if="localError || analysisError"
                            class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-sm sm:text-base text-red-900 font-semibold text-center"
                        >
                            {{ localError || analysisError }}
                        </div>
                    </form>
                </div>

                <!-- ผลลัพธ์การวิเคราะห์เบอร์โทรมงคล -->
                <div v-if="analysisResult" class="space-y-8">
                    <!-- 1. การ์ดสรุปเกรดเบอร์ + กราฟพลัง 4 ด้าน -->
                    <div class="bg-white rounded-2xl shadow-lg border border-stone-200 overflow-hidden">
                        <!-- แถบหัวดำ-ทอง -->
                        <div class="bg-gradient-to-r from-stone-950 via-neutral-900 to-stone-950 text-white p-6 sm:p-8 border-b-2 border-amber-500/60">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                                <div class="space-y-2">
                                    <div class="text-xs sm:text-sm font-semibold uppercase tracking-wider text-amber-400">
                                        ผลคำทำนายเบอร์โทรศัพท์ • ผลรวม 10 หลัก = {{ analysisResult.total_sum?.number }}
                                    </div>
                                    <h2 class="text-3xl sm:text-4xl font-extrabold tracking-wider text-white">
                                        {{ analysisResult.formatted_phone }}
                                    </h2>
                                    <div class="text-lg sm:text-xl font-bold text-amber-300">
                                        {{ analysisResult.grade_title }}
                                    </div>
                                    <p class="text-base text-stone-300 leading-relaxed max-w-2xl">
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
                            <!-- กราฟพลัง 4 ด้าน (โทนทองขลัง) -->
                            <div class="space-y-4">
                                <h3 class="text-lg sm:text-xl font-bold text-stone-900">
                                    พลังดวงชะตาทั้ง 4 ด้านของหมายเลขนี้
                                </h3>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                    <div v-for="asp in aspectItems" :key="asp.key" class="space-y-2">
                                        <div class="flex justify-between text-base font-bold">
                                            <span class="text-stone-800">{{ asp.label }}</span>
                                            <span class="text-amber-700 text-lg font-extrabold">{{ asp.score }}%</span>
                                        </div>
                                        <div class="w-full h-3 bg-stone-200 rounded-full overflow-hidden">
                                            <div
                                                class="h-full bg-gradient-to-r from-amber-700 via-amber-500 to-amber-400 rounded-full transition-all duration-500"
                                                :style="{ width: `${asp.score}%` }"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ความหมายผลรวม 10 หลัก -->
                            <div class="bg-stone-50 rounded-xl p-5 border border-stone-200 border-l-4 border-l-amber-600">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="font-bold text-base sm:text-lg text-stone-900">
                                        {{ analysisResult.total_sum.title }}
                                    </span>
                                    <span class="text-xs sm:text-sm font-bold px-3 py-1 rounded-md bg-stone-900 text-amber-300 border border-amber-500/50">
                                        {{ analysisResult.total_sum.level_label }}
                                    </span>
                                </div>
                                <p class="text-base sm:text-lg text-stone-800 leading-relaxed">
                                    {{ analysisResult.total_sum.meaning }}
                                </p>
                            </div>

                            <!-- ปุ่มแชร์ผลวิเคราะห์เบอร์ -->
                            <div class="pt-4 border-t border-stone-200 flex flex-wrap items-center justify-between gap-3">
                                <ShareButtons
                                    :title="`ผลวิเคราะห์เบอร์โทรมงคล ${analysisResult.formatted_phone} ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100 คะแนน)`"
                                    :text="`ผลวิเคราะห์เบอร์โทรมงคลเว็บจิตตัง! เบอร์นี้ได้ระดับ ${analysisResult.grade} (${analysisResult.overall_score}/100 คะแนน — ${analysisResult.grade_title}) ลองตรวจเบอร์และดูเลขนำโชคฟรีที่นี่`"
                                    label="แชร์ผลคำทำนายเบอร์นี้:"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 2. เลขนำโชคประจำเบอร์มือถือของคุณ (โทนดำนิล-แดงเลือดหมู-ทอง) -->
                    <div class="bg-gradient-to-br from-stone-950 via-red-950 to-stone-950 rounded-2xl border-2 border-amber-500/60 p-6 sm:p-8 text-white shadow-xl">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                            <div class="lg:col-span-7 space-y-2.5">
                                <div class="inline-flex items-center px-3 py-1 rounded-md bg-amber-500/15 border border-amber-400/50 text-amber-300 text-xs sm:text-sm font-bold tracking-wider uppercase">
                                    ถอดรหัสเลขนำโชคเฉพาะหมายเลขนี้
                                </div>
                                <h2 class="text-2xl sm:text-3xl font-bold text-white">
                                    ชุดเลขมงคลประจำเบอร์ <span class="text-amber-400">{{ analysisResult.formatted_phone }}</span>
                                </h2>
                                <p class="text-stone-300 text-base leading-relaxed">
                                    สกัดจากคู่เลขพลังงานดีและผลรวมมงคลในเบอร์มือถือของคุณ สำหรับใช้เป็นแนวทางเสี่ยงโชคสลากกินแบ่งรัฐบาล
                                </p>
                                <div
                                    v-if="analysisResult.lucky_numbers?.matching_sources_count > 0"
                                    class="inline-flex items-center gap-2 rounded-xl bg-amber-500/15 border border-amber-400/60 px-4 py-2.5 text-sm sm:text-base font-bold text-amber-300 mt-2"
                                >
                                    <span>เลขในเบอร์ของคุณตรงกับแนวทางของสำนักดังงวดนี้จำนวน {{ analysisResult.lucky_numbers.matching_sources_count }} สำนัก</span>
                                </div>
                            </div>

                            <div class="lg:col-span-5 space-y-3">
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-stone-900/90 rounded-xl p-4 text-center border border-amber-500/40">
                                        <div class="text-sm font-semibold text-stone-400 mb-1">เลข 2 ตัวประจำเบอร์</div>
                                        <div class="text-3xl sm:text-4xl font-black text-amber-400 tracking-wider">
                                            {{ analysisResult.lucky_numbers?.two_digits?.join(' • ') }}
                                        </div>
                                    </div>
                                    <div class="bg-stone-900/90 rounded-xl p-4 text-center border border-amber-500/40">
                                        <div class="text-sm font-semibold text-stone-400 mb-1">เลข 3 ตัวประจำเบอร์</div>
                                        <div class="text-3xl sm:text-4xl font-black text-amber-400 tracking-wider">
                                            {{ analysisResult.lucky_numbers?.three_digits?.join(' • ') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <Link
                                        :href="route('lucky-numbers.index')"
                                        class="flex-1 text-center py-3.5 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 font-bold text-sm sm:text-base shadow-lg transition-all"
                                    >
                                        เทียบกับเลขชนหลายสำนัก →
                                    </Link>
                                    <Link
                                        :href="route('my-numbers.index')"
                                        class="flex-1 text-center py-3.5 px-4 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 border border-amber-500/60 font-bold text-sm sm:text-base shadow-lg transition-all"
                                    >
                                        บันทึกลงสมุดจดหวย →
                                    </Link>
                                    <Link
                                        v-if="$page.props.siteSettings?.vip_enabled"
                                        :href="route('vip-request.create')"
                                        class="w-full text-center py-3 px-4 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 border border-amber-400 font-bold text-sm shadow transition-all"
                                    >
                                        เปิดเลข VIP
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. ผ่าความหมายคู่เลข 7 ตัวท้าย (6 คู่สำคัญ) -->
                    <div class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-6">
                        <div class="border-b border-stone-200 pb-4">
                            <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">
                                ผ่าความหมายคู่เลข 7 ตัวท้าย (6 คู่ลำดับสำคัญ)
                            </h2>
                            <p class="text-base text-stone-600 mt-1.5 leading-relaxed">
                                ตามหลักเลขศาสตร์เบอร์โทรมงคล ตัวเลข 3 ตัวหน้า (รหัสเครือข่าย) จะมีผลน้อย ส่วน 7 ตัวท้ายที่จับคู่กัน 6 คู่คือหัวใจสำคัญที่ส่งผลต่อผู้ใช้โดยตรง
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div
                                v-for="item in analysisResult.pairs"
                                :key="item.position"
                                :class="[
                                    'rounded-xl p-6 border transition-all flex flex-col justify-between',
                                    pairCardClass(item.level),
                                ]"
                            >
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-3.5">
                                        <span class="text-sm font-bold text-stone-600">{{ item.position_label }}</span>
                                        <span :class="['px-3 py-1 rounded-md text-xs sm:text-sm font-bold', pairBadgeClass(item.level)]">
                                            {{ item.level_label }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-4 mb-3">
                                        <span class="w-16 h-16 rounded-xl bg-stone-900 border border-amber-500/60 shadow-sm flex items-center justify-center text-3xl font-black text-amber-400 shrink-0">
                                            {{ item.pair }}
                                        </span>
                                        <div>
                                            <h3 class="font-bold text-stone-900 text-lg sm:text-xl leading-snug">
                                                {{ item.title }}
                                            </h3>
                                            <div class="text-sm text-amber-800 font-bold mt-1">
                                                คะแนนพลังคู่เลข: {{ item.score }} / 100
                                            </div>
                                        </div>
                                    </div>
                                    <p class="text-base sm:text-lg text-stone-800 leading-relaxed mt-3 pt-3 border-t border-stone-200">
                                        {{ item.meaning }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. คำแนะนำวิธีแก้เคล็ด / เสริมดวงประจำเบอร์ + สินค้าสายมู & สปอนเซอร์ -->
                    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-stone-200 shadow-md space-y-6">
                        <div class="space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-700">
                                คำแนะนำเสริมสิริมงคลประจำหมายเลข
                            </div>
                            <h2 class="text-xl sm:text-2xl font-bold text-stone-900">
                                {{ analysisResult.remedy_advice?.headline }}
                            </h2>
                            <p class="text-base sm:text-lg text-stone-700 leading-relaxed">
                                {{ analysisResult.remedy_advice?.advice }}
                            </p>
                            <div class="inline-block rounded-xl bg-stone-50 border border-amber-500/50 px-4 py-2.5 text-sm sm:text-base font-bold text-stone-900">
                                แนวทางเสริมดวงที่แนะนำ: <span class="text-amber-800">{{ analysisResult.remedy_advice?.recommended_item_type }}</span>
                            </div>
                        </div>

                        <!-- สินค้าสายมู Affiliate -->
                        <div v-if="affiliateProducts && affiliateProducts.length > 0" class="pt-5 border-t border-stone-200">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <h3 class="font-bold text-stone-900 text-lg sm:text-xl">
                                    วัตถุมงคลและของเสริมดวงการเงินแนะนำ (ผู้สนับสนุน)
                                </h3>
                                <Link
                                    v-if="affiliateProducts[0]?.platform?.id"
                                    :href="route('shops.show', affiliateProducts[0].platform.id)"
                                    class="text-sm font-bold text-amber-800 hover:text-red-800 hover:underline"
                                >
                                    ดูสินค้าทั้งหมดของ {{ affiliateProducts[0].platform.name }} →
                                </Link>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <a
                                    v-for="product in affiliateProducts"
                                    :key="product.id"
                                    :href="product.affiliate_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="group block bg-stone-50 hover:bg-white rounded-xl border border-stone-200 overflow-hidden shadow-xs hover:shadow-md hover:border-amber-500/70 transition-all"
                                >
                                    <div class="aspect-square bg-white overflow-hidden">
                                        <img
                                            v-if="product.image_url"
                                            :src="product.image_url"
                                            :alt="product.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                                        />
                                        <div v-else class="w-full h-full flex items-center justify-center text-sm font-semibold text-stone-400">
                                            วัตถุมงคล
                                        </div>
                                    </div>
                                    <div class="p-3.5">
                                        <div class="text-sm sm:text-base font-bold text-stone-900 line-clamp-2 group-hover:text-red-800">
                                            {{ product.title }}
                                        </div>
                                        <span class="inline-block mt-2 text-xs sm:text-sm text-red-800 font-bold">
                                            บูชาที่ {{ product.platform?.name || 'ร้านค้า' }} →
                                        </span>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- พื้นที่สปอนเซอร์ร้านซิมมงคล -->
                        <div class="rounded-xl bg-stone-950 p-5 sm:p-6 text-white flex flex-col md:flex-row md:items-center justify-between gap-4 border border-amber-500/50">
                            <div class="space-y-1">
                                <div class="text-xs font-bold uppercase tracking-wider text-amber-400">
                                    พื้นที่ผู้สนับสนุนเฉพาะกลุ่ม
                                </div>
                                <h4 class="text-lg sm:text-xl font-bold text-white">
                                    สำหรับร้านจำหน่ายซิมเบอร์โทรมงคลและอาจารย์จัดเบอร์
                                </h4>
                                <p class="text-sm text-stone-300 leading-relaxed">
                                    เข้าถึงกลุ่มผู้ที่กำลังตรวจเช็กและมองหาเบอร์มงคลเกรด A+ โดยตรง สามารถลงแบนเนอร์หรือการ์ดร้านในหน้านี้ได้ทันที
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

                <!-- กรณียังไม่ได้กรอกเบอร์: แสดงคู่มือคู่เลขมงคลยอดฮิตเพื่อดึงดูด SEO -->
                <div v-else class="bg-white rounded-2xl shadow-md border border-stone-200 p-6 sm:p-8 space-y-6">
                    <div class="text-center max-w-2xl mx-auto">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700 mb-1">คู่มือเลขศาสตร์เบื้องต้น</div>
                        <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">
                            ตัวอย่างคู่เลขมงคลยอดนิยมตามตำราเลขศาสตร์ไทย
                        </h2>
                        <p class="text-base text-stone-600 mt-1.5">
                            กรอกเบอร์มือถือ 10 หลักด้านบน เพื่อตรวจดูว่าในหมายเลขของคุณมีคู่เลขมงคลเหล่านี้ซ่อนอยู่หรือไม่
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="rounded-xl p-5 bg-stone-50 border border-stone-200 border-t-4 border-t-amber-600">
                            <div class="text-xl font-black text-stone-900 mb-1.5">24 / 42 / 56 / 65</div>
                            <div class="text-base font-bold text-amber-800 mb-1.5">คู่เลขเศรษฐีและมหาเสน่ห์</div>
                            <p class="text-sm sm:text-base text-stone-700 leading-relaxed">ค้าขายคล่อง เงินทองไหลมาเทมา ผู้คนรักใคร่เมตตาและคอยช่วยเหลือ</p>
                        </div>
                        <div class="rounded-xl p-5 bg-stone-50 border border-stone-200 border-t-4 border-t-amber-600">
                            <div class="text-xl font-black text-stone-900 mb-1.5">78 / 87 / 89 / 98</div>
                            <div class="text-base font-bold text-amber-800 mb-1.5">คู่เลขมังกร-หงส์ โชคก้อนโต</div>
                            <p class="text-sm sm:text-base text-stone-700 leading-relaxed">โดดเด่นเรื่องการเสี่ยงโชค ลางสังหรณ์แม่นยำ หมุนเงินก้อนใหญ่และมีบารมีสูง</p>
                        </div>
                        <div class="rounded-xl p-5 bg-stone-50 border border-stone-200 border-t-4 border-t-stone-800">
                            <div class="text-xl font-black text-stone-900 mb-1.5">14 / 41 / 15 / 51</div>
                            <div class="text-base font-bold text-stone-900 mb-1.5">คู่เลขผู้บริหารและปัญญา</div>
                            <p class="text-sm sm:text-base text-stone-700 leading-relaxed">สติปัญญาเฉียบแหลม ผู้ใหญ่อุปถัมภ์ เลื่อนขั้นเลื่อนตำแหน่งและการงานมั่นคง</p>
                        </div>
                        <div class="rounded-xl p-5 bg-red-50/50 border border-red-200 border-t-4 border-t-red-900">
                            <div class="text-xl font-black text-red-900 mb-1.5">13 / 37 / 67 / 76</div>
                            <div class="text-base font-bold text-red-900 mb-1.5">คู่เลขที่ควรระวังและแก้เคล็ด</div>
                            <p class="text-sm sm:text-base text-stone-700 leading-relaxed">ระวังเรื่องเก็บเงินไม่อยู่ อารมณ์ร้อน หรือความรักสะดุด ควรเสริมดวงแก้เคล็ด</p>
                        </div>
                    </div>
                </div>
                <!-- 🔍 ค้นหาสต็อกเบอร์มงคลจากร้านพันธมิตร + ฝากตามหาเบอร์ (Hot Leads) -->
                <StockSearchBox item-type="phone" />
            </div>
        </div>
    </PublicLayout>
</template>
