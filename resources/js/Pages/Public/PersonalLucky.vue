<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import ShareButtons from '@/Components/ShareButtons.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    drawLabel: {
        type: String,
        default: '',
    },
    birthDayOptions: {
        type: Array,
        default: () => [],
    },
    affiliateSections: {
        type: Array,
        default: () => [],
    },
});

const STORAGE_KEY = 'jittang_personal_lucky_profile_v1';

const form = reactive({
    phone: '',
    plate_prefix: '',
    plate_digits: '',
    house_number: '',
    birth_day: '',
});

const isAnalyzing = ref(false);
const errorMessage = ref('');
const result = ref(null);
const hasSavedProfile = ref(false);

onMounted(() => {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) {
            const parsed = JSON.parse(saved);
            form.phone = parsed.phone || '';
            form.plate_prefix = parsed.plate_prefix || '';
            form.plate_digits = parsed.plate_digits || '';
            form.house_number = parsed.house_number || '';
            form.birth_day = parsed.birth_day || '';
            hasSavedProfile.value = true;

            if (form.phone || form.plate_digits || form.house_number || form.birth_day) {
                analyze();
            }
        }
    } catch {
        // ignore storage errors
    }
});

const analyze = async () => {
    errorMessage.value = '';
    if (!form.phone.trim() && !form.plate_digits.trim() && !form.house_number.trim() && !form.birth_day) {
        errorMessage.value = 'กรุณากรอกข้อมูลอย่างน้อย 1 อย่าง (เบอร์โทร, ทะเบียนรถ, บ้านเลขที่ หรือวันเกิด)';
        return;
    }

    isAnalyzing.value = true;
    try {
        const { data } = await axios.post(route('personal-lucky.analyze'), {
            phone: form.phone.trim() || null,
            plate_prefix: form.plate_prefix.trim() || null,
            plate_digits: form.plate_digits.trim() || null,
            house_number: form.house_number.trim() || null,
            birth_day: form.birth_day || null,
        });
        result.value = data;
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify({ ...form }));
            hasSavedProfile.value = true;
        } catch {
            // ignore
        }
    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            'ไม่สามารถประมวลผลได้ในขณะนี้ กรุณาตรวจสอบข้อมูลและลองใหม่อีกครั้ง';
    } finally {
        isAnalyzing.value = false;
    }
};

const clearProfile = () => {
    form.phone = '';
    form.plate_prefix = '';
    form.plate_digits = '';
    form.house_number = '';
    form.birth_day = '';
    result.value = null;
    errorMessage.value = '';
    hasSavedProfile.value = false;
    try {
        localStorage.removeItem(STORAGE_KEY);
    } catch {
        // ignore
    }
};

const gradeBadgeClass = (grade) => {
    if (grade === 'A+' || grade === 'A') return 'bg-emerald-900/15 text-emerald-800 border-emerald-300';
    if (grade === 'B+') return 'bg-amber-900/15 text-amber-900 border-amber-300';
    return 'bg-rose-900/15 text-rose-800 border-rose-300';
};
</script>

<template>
    <Head>
        <title>สรุปเลขมงคลส่วนตัวประจำงวด - จิตตัง | ถอดรหัสดวงเฉพาะตัว เบอร์โทร ทะเบียนรถ บ้านเลขที่</title>
        <meta
            name="description"
            content="สรุปเลขมงคลส่วนตัวประจำงวดนี้จากข้อมูลเฉพาะตัวของคุณ ทั้งเบอร์โทรศัพท์ ป้ายทะเบียนรถ บ้านเลขที่ และวันเกิด ตามแนวคิด นานาจิตตัง ดวงใครดวงมัน"
        />
    </Head>

    <PublicLayout>
        <div class="min-h-screen bg-stone-100 py-8 sm:py-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Sacred Obsidian & Gold Hero -->
                <div class="rounded-3xl bg-gradient-to-br from-stone-950 via-stone-900 to-stone-950 border-2 border-amber-500/60 p-6 sm:p-9 text-stone-100 shadow-2xl">
                    <div class="max-w-3xl space-y-3">
                        <div class="inline-flex flex-wrap items-center gap-2 rounded-full bg-amber-400/10 border border-amber-400/40 px-3.5 py-1 text-xs font-bold text-amber-300 tracking-wide">
                            <span>นานาจิตตัง • ดวงใครดวงมัน</span>
                            <span v-if="drawLabel">• ประจำงวด {{ drawLabel }}</span>
                        </div>
                        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight">
                            สรุปเลขมงคลส่วนตัวประจำงวดนี้
                        </h1>
                        <p class="text-stone-300 text-base sm:text-lg leading-relaxed">
                            เลขสำนักคือเลขสาธารณะที่คนเห็นเหมือนกันทั้งประเทศ แต่ <strong class="text-amber-300">เลขเฉพาะตัว</strong> ผูกจากพลังตัวเลขรอบตัวคุณจริง
                            — รวมรหัสจากเบอร์มือถือ ป้ายทะเบียนรถ บ้านเลขที่ และวันเกิด เพื่อคัดชุดเลขที่สอดคล้องกับดวงคุณในงวดนี้โดยเฉพาะ
                        </p>
                    </div>

                    <!-- Personal Profile Form -->
                    <form @submit.prevent="analyze" class="mt-7 pt-6 border-t border-stone-800 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <!-- Phone -->
                            <div class="space-y-1.5">
                                <label class="block text-sm font-bold text-amber-200">
                                    เบอร์โทรศัพท์มือถือ
                                </label>
                                <input
                                    v-model="form.phone"
                                    type="text"
                                    inputmode="tel"
                                    maxlength="12"
                                    placeholder="เช่น 0891234567"
                                    class="w-full rounded-xl border border-stone-700 bg-stone-900/90 text-white placeholder:text-stone-500 px-3.5 py-3 text-base font-semibold focus:border-amber-400 focus:ring-amber-400"
                                />
                            </div>

                            <!-- License Plate -->
                            <div class="space-y-1.5">
                                <label class="block text-sm font-bold text-amber-200">
                                    ป้ายทะเบียนรถ (หมวด + ตัวเลข)
                                </label>
                                <div class="flex gap-2">
                                    <input
                                        v-model="form.plate_prefix"
                                        type="text"
                                        maxlength="6"
                                        placeholder="กข"
                                        class="w-20 rounded-xl border border-stone-700 bg-stone-900/90 text-white placeholder:text-stone-500 px-3 py-3 text-base font-semibold text-center focus:border-amber-400 focus:ring-amber-400"
                                    />
                                    <input
                                        v-model="form.plate_digits"
                                        type="text"
                                        inputmode="numeric"
                                        maxlength="6"
                                        placeholder="เช่น 5945"
                                        class="flex-1 rounded-xl border border-stone-700 bg-stone-900/90 text-white placeholder:text-stone-500 px-3.5 py-3 text-base font-semibold focus:border-amber-400 focus:ring-amber-400"
                                    />
                                </div>
                            </div>

                            <!-- House Number -->
                            <div class="space-y-1.5">
                                <label class="block text-sm font-bold text-amber-200">
                                    บ้านเลขที่
                                </label>
                                <input
                                    v-model="form.house_number"
                                    type="text"
                                    maxlength="20"
                                    placeholder="เช่น 99/15"
                                    class="w-full rounded-xl border border-stone-700 bg-stone-900/90 text-white placeholder:text-stone-500 px-3.5 py-3 text-base font-semibold focus:border-amber-400 focus:ring-amber-400"
                                />
                            </div>

                            <!-- Birth Day -->
                            <div class="space-y-1.5">
                                <label class="block text-sm font-bold text-amber-200">
                                    วันเกิด (ตามโหราศาสตร์ไทย)
                                </label>
                                <select
                                    v-model="form.birth_day"
                                    class="w-full rounded-xl border border-stone-700 bg-stone-900/90 text-white px-3.5 py-3 text-base font-semibold focus:border-amber-400 focus:ring-amber-400"
                                >
                                    <option value="">-- ไม่ระบุ --</option>
                                    <option v-for="opt in birthDayOptions" :key="opt.value" :value="opt.value">
                                        {{ opt.label }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs sm:text-sm text-stone-400">
                                กรอกอย่างน้อย 1 ช่อง (ยิ่งกรอกครบ ยิ่งคัดเลขซ้อนพลังได้แม่นยำขึ้น • ระบบจำข้อมูลไว้ในเครื่องของคุณอัตโนมัติ ไม่เผยแพร่สู่สาธารณะ)
                            </p>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <button
                                    v-if="hasSavedProfile || result"
                                    type="button"
                                    @click="clearProfile"
                                    class="px-4 py-3 rounded-xl bg-stone-800 hover:bg-stone-700 text-stone-300 font-semibold text-sm border border-stone-700 transition cursor-pointer"
                                >
                                    ล้างข้อมูล
                                </button>
                                <button
                                    type="submit"
                                    :disabled="isAnalyzing"
                                    class="px-7 py-3 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 disabled:opacity-60 text-stone-950 font-extrabold text-base shadow-lg transition cursor-pointer"
                                >
                                    {{ isAnalyzing ? 'กำลังถอดรหัส...' : 'สรุปเลขมงคลส่วนตัวงวดนี้' }}
                                </button>
                            </div>
                        </div>

                        <p v-if="errorMessage" class="text-sm font-bold text-rose-400">
                            {{ errorMessage }}
                        </p>
                    </form>
                </div>

                <!-- Result Section -->
                <div v-if="result && result.success" class="space-y-7">
                    <!-- Top Personal Lucky Numbers Banner -->
                    <div class="rounded-3xl bg-white border-2 border-amber-400/80 shadow-xl p-6 sm:p-8 space-y-6">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-stone-200">
                            <div>
                                <div class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">
                                    ชุดเลขเฉพาะตัวประจำงวด {{ result.draw_label }}
                                </div>
                                <h2 class="text-2xl sm:text-3xl font-black text-stone-900 mt-1">
                                    เลขมงคลส่วนตัวของคุณในงวดนี้
                                </h2>
                                <p v-if="result.birth_day" class="text-sm sm:text-base text-stone-600 mt-1">
                                    พลังประจำ{{ result.birth_day.label }}: <strong class="text-stone-900">{{ result.birth_day.power }}</strong>
                                    • สีเสริมดวงงวดนี้: <strong class="text-amber-800">{{ result.birth_day.lucky_color }}</strong>
                                </p>
                            </div>

                            <div class="flex items-center gap-4 shrink-0">
                                <div class="px-5 py-3 rounded-2xl bg-stone-950 text-center border border-amber-400/60">
                                    <div class="text-[11px] font-bold text-amber-300">พลังดวงรวม</div>
                                    <div class="text-3xl font-black text-white leading-none mt-1">
                                        {{ result.overall_harmony_score }}<span class="text-sm text-stone-400 font-semibold">/100</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2-Digit Personal Picks -->
                        <div v-if="result.top_two_digits?.length" class="space-y-3">
                            <h3 class="text-lg font-extrabold text-stone-900">
                                ชุดเลข 2 ตัวเฉพาะตัว (คัดตามน้ำหนักพลังตัวเลขรอบตัวคุณ)
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div
                                    v-for="item in result.top_two_digits"
                                    :key="`p2-${item.number}`"
                                    :class="[
                                        'rounded-2xl p-5 border-2 flex flex-col justify-between gap-3 transition',
                                        item.is_cross_pillar
                                            ? 'bg-gradient-to-b from-amber-50 to-white border-amber-400 shadow-md'
                                            : 'bg-stone-50 border-stone-200',
                                    ]"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-stone-900 text-amber-300 text-xs font-extrabold">
                                            เด่นอันดับ #{{ item.rank }}
                                        </span>
                                        <span
                                            v-if="item.is_cross_pillar"
                                            class="px-2 py-0.5 rounded-full bg-red-600 text-white text-[11px] font-bold"
                                        >
                                            ซ้อนพลังหลายมิติ
                                        </span>
                                    </div>

                                    <div class="text-center py-1">
                                        <div class="text-5xl font-black text-red-700 tracking-wider leading-none">
                                            {{ item.number }}
                                        </div>
                                        <div class="text-xs font-semibold text-stone-600 mt-2">
                                            ที่มา: {{ item.origins.join(' + ') }}
                                        </div>
                                        <div
                                            v-if="item.matching_sources > 0"
                                            class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold"
                                        >
                                            ตรงกับ {{ item.matching_sources }} สำนักในงวดนี้
                                        </div>
                                    </div>

                                    <Link
                                        :href="`${route('my-numbers.index')}?number=${item.number}`"
                                        class="w-full text-center py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 font-bold text-xs transition"
                                    >
                                        📝 จดเลข {{ item.number }} ลงสมุดหวย
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- 3-Digit Personal Picks -->
                        <div v-if="result.top_three_digits?.length" class="pt-4 border-t border-stone-200 space-y-3">
                            <h3 class="text-lg font-extrabold text-stone-900">
                                ชุดเลข 3 ตัวเฉพาะตัวประจำงวด
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div
                                    v-for="item in result.top_three_digits"
                                    :key="`p3-${item.number}`"
                                    class="rounded-2xl bg-stone-950 text-white p-5 border border-amber-500/50 flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <div class="text-xs font-bold text-amber-300">เลข 3 ตัวเฉพาะตัว #{{ item.rank }}</div>
                                        <div class="text-4xl font-black tracking-[0.18em] text-white mt-1">{{ item.number }}</div>
                                        <div class="text-xs text-stone-400 mt-1">ที่มา: {{ item.origins.join(' + ') }}</div>
                                    </div>
                                    <Link
                                        :href="`${route('my-numbers.index')}?number=${item.number}`"
                                        class="shrink-0 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-stone-950 font-extrabold text-xs transition"
                                    >
                                        📝 จดลงสมุด
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Share Strip -->
                        <div class="pt-4 border-t border-stone-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <p class="text-xs text-stone-500">
                                * เป็นแนวทางตามหลักเลขศาสตร์ไทยเพื่อความบันเทิงและการเลือกสลากกินแบ่งรัฐบาลอย่างมีสติ
                            </p>
                            <ShareButtons
                                compact
                                title="สรุปเลขมงคลส่วนตัวประจำงวด - เว็บจิตตัง"
                                :text="`✨ เช็กเลขมงคลส่วนตัวประจำงวด ${result.draw_label} จากเบอร์โทร ทะเบียนรถ บ้านเลขที่ และวันเกิด ฟรีที่เว็บจิตตัง (jittang.com)`"
                            />
                        </div>
                    </div>

                    <!-- Personal Destiny Pillars Breakdown -->
                    <div v-if="result.pillars?.length" class="space-y-4">
                        <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900">
                            ผลสรุปพลังดวงรอบตัวคุณ ({{ result.pillars.length }} มิติ)
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div
                                v-for="(p, idx) in result.pillars"
                                :key="`pil-${idx}`"
                                class="rounded-2xl bg-white border border-stone-200 p-5 shadow-sm flex flex-col justify-between gap-4"
                            >
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-stone-500 uppercase">{{ p.title }}</span>
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-extrabold border"
                                            :class="gradeBadgeClass(p.grade)"
                                        >
                                            เกรด {{ p.grade }} ({{ p.score }}/100)
                                        </span>
                                    </div>
                                    <div class="text-2xl font-black text-stone-900 tracking-wide">
                                        {{ p.value }}
                                    </div>
                                    <p class="text-sm text-stone-600">
                                        {{ p.grade_title }}
                                    </p>
                                    <div v-if="p.lucky_two?.length" class="pt-1 flex flex-wrap gap-1.5">
                                        <span
                                            v-for="n in p.lucky_two"
                                            :key="n"
                                            class="px-2.5 py-0.5 rounded-lg bg-stone-100 text-stone-800 font-bold text-xs border border-stone-200"
                                        >
                                            {{ n }}
                                        </span>
                                    </div>
                                </div>

                                <Link
                                    :href="p.detail_url"
                                    class="inline-flex items-center justify-center w-full py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-900 font-bold text-sm transition"
                                >
                                    ดูผลวิเคราะห์เชิงลึก →
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Personalized Enhancement Advice (Monetization Bridge) -->
                    <div
                        v-if="result.upgrade_suggestions?.length"
                        class="rounded-2xl bg-gradient-to-r from-stone-900 via-stone-900 to-amber-950 text-white p-6 sm:p-7 border border-amber-500/50 space-y-4"
                    >
                        <div>
                            <div class="text-xs font-bold text-amber-300 uppercase tracking-wider">
                                แนวทางเสริมพลังมงคลเฉพาะบุคคล
                            </div>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-white mt-1">
                                จุดที่แนะนำให้เสริมดวงเพื่อเปิดรับโชคลาภ
                            </h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="(s, idx) in result.upgrade_suggestions"
                                :key="`sug-${idx}`"
                                class="rounded-xl bg-white/10 border border-white/15 p-4 flex flex-col justify-between gap-3"
                            >
                                <div class="space-y-1.5">
                                    <div class="font-extrabold text-amber-300 text-base">{{ s.title }}</div>
                                    <p class="text-sm text-stone-200 leading-relaxed">{{ s.desc }}</p>
                                </div>
                                <Link
                                    :href="s.action_url"
                                    class="text-xs font-bold text-amber-300 hover:text-amber-200 underline"
                                >
                                    {{ s.action_label }}
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sponsor / Affiliate Products (Monetization Showcase) -->
                <div v-if="affiliateSections.length" class="space-y-6 pt-4">
                    <div class="text-center space-y-1">
                        <h2 class="text-2xl font-extrabold text-stone-900">
                            แหล่งรวมเบอร์มงคล ป้ายทะเบียนมงคล และของเสริมฮวงจุ้ยแนะนำ
                        </h2>
                        <p class="text-sm sm:text-base text-stone-600">
                            คัดสรรร้านค้าพันธมิตรสำหรับผู้ที่ต้องการเสริมพลังตัวเลขและโชคลาภเฉพาะตัว
                        </p>
                    </div>

                    <div
                        v-for="section in affiliateSections"
                        :key="section.id"
                        class="rounded-2xl bg-white border border-stone-200 p-5 sm:p-6 shadow-sm space-y-4"
                    >
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="section.logo_url"
                                    :src="section.logo_url"
                                    :alt="section.name"
                                    class="w-10 h-10 rounded-xl object-contain border border-stone-200 bg-white p-1"
                                />
                                <h3 class="text-lg font-extrabold text-stone-900">{{ section.name }}</h3>
                            </div>
                            <Link
                                :href="section.shop_url"
                                class="text-sm font-bold text-amber-800 hover:text-amber-900 underline"
                            >
                                ดูสินค้าทั้งหมดในร้าน →
                            </Link>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <a
                                v-for="prod in section.products"
                                :key="prod.id"
                                :href="prod.go_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="group rounded-xl border border-stone-200 hover:border-amber-400 bg-stone-50 hover:bg-white overflow-hidden transition shadow-xs hover:shadow-md flex flex-col"
                            >
                                <div v-if="prod.image_url" class="aspect-[4/3] bg-stone-100 overflow-hidden">
                                    <img
                                        :src="prod.image_url"
                                        :alt="prod.title"
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                    />
                                </div>
                                <div class="p-3.5 flex-1 flex flex-col justify-between gap-2">
                                    <div>
                                        <div class="font-bold text-stone-900 text-sm line-clamp-2 group-hover:text-red-700">
                                            {{ prod.title }}
                                        </div>
                                        <p v-if="prod.description" class="text-xs text-stone-500 line-clamp-2 mt-1">
                                            {{ prod.description }}
                                        </p>
                                    </div>
                                    <div class="text-xs font-extrabold text-amber-800">
                                        ดูรายละเอียดสินค้า →
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
