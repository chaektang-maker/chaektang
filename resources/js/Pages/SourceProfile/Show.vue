<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import VoteButton from '@/Components/VoteButton.vue';
import ShareButtons from '@/Components/ShareButtons.vue';

const props = defineProps({
    source: {
        type: Object,
        required: true,
    },
    currentDrawDate: {
        type: String,
        default: '',
    },
    currentDrawNumber: {
        type: Object,
        default: null,
    },
    historyRows: {
        type: Array,
        default: () => [],
    },
    summaryStats: {
        type: Object,
        default: () => ({}),
    },
    products: {
        type: Array,
        default: () => [],
    },
    canViewVip: {
        type: Boolean,
        default: false,
    },
    voteStatus: {
        type: Object,
        default: () => ({ is_logged_in: false, remaining_votes: 0 }),
    },
});

const formatThaiDate = (dateString) => {
    if (!dateString) return '-';
    try {
        const date = new Date(dateString);
        const day = date.getDate();
        const month = date.getMonth();
        const year = date.getFullYear() + 543;
        const thaiMonths = [
            'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน',
            'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม',
            'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
        ];
        return `${day} ${thaiMonths[month]} ${year}`;
    } catch {
        return dateString;
    }
};

const statusBadge = (status) => {
    switch (status) {
        case 'direct':
            return {
                label: 'เข้าตรง!',
                cls: 'bg-emerald-100 text-emerald-800 border-emerald-300',
            };
        case 'reverse':
            return {
                label: 'เข้าตัวกลับ',
                cls: 'bg-blue-100 text-blue-800 border-blue-300',
            };
        case 'running':
            return {
                label: 'เข้าเลขวิ่ง',
                cls: 'bg-indigo-100 text-indigo-800 border-indigo-300',
            };
        case 'near':
            return {
                label: 'เฉียด 1 หลัก',
                cls: 'bg-amber-100 text-amber-800 border-amber-300',
            };
        case 'miss':
            return {
                label: 'ไม่เข้า',
                cls: 'bg-gray-100 text-gray-500 border-gray-200',
            };
        default:
            return {
                label: 'รอผลรางวัล',
                cls: 'bg-red-50 text-red-700 border-red-200',
            };
    }
};
</script>

<template>
    <Head>
        <title>โปรไฟล์สำนัก {{ source.name }} - สถิติเลขเด็ดย้อนหลัง & วัตถุมงคล | จิตตัง</title>
        <meta
            name="description"
            :content="`ดูแนวทางเลขเด็ดงวดนี้และสถิติความแม่นยำย้อนหลังของสำนัก ${source.name} เปรียบเทียบผลหวยย้อนหลังทุกงวด พร้อมวัตถุมงคลสายมูประจำสำนัก`"
        />
    </Head>

    <PublicLayout>
        <div class="py-8 sm:py-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <!-- Breadcrumb -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <Link
                        :href="route('lucky-numbers.index')"
                        class="inline-flex items-center gap-1.5 text-sm font-bold text-gray-600 hover:text-red-600 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>กลับหน้ารวมเลขเด็ดทุกสำนัก</span>
                    </Link>

                    <ShareButtons
                        compact
                        :title="`โปรไฟล์สำนัก ${source.name} - เว็บจิตตัง`"
                        :text="`🎯 ส่องแนวทางเลขเด็ดและสถิติความแม่นย้อนหลังของสำนัก '${source.name}' บนเว็บจิตตัง`"
                    />
                </div>

                <!-- 1. Hero Profile Header -->
                <div
                    :class="[
                        'rounded-3xl p-6 sm:p-8 shadow-xl relative overflow-hidden',
                        source.is_currently_promoted
                            ? 'bg-gradient-to-br from-gray-900 via-red-950 to-amber-950 text-white border-4 border-yellow-400 ring-4 ring-yellow-300/30'
                            : 'bg-white text-gray-900 border-2 border-red-100',
                    ]"
                >
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        <div class="space-y-3 max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="source.is_currently_promoted"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-yellow-400 text-gray-950 text-xs font-extrabold shadow"
                                >
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                                    </svg>
                                    <span>สำนักแนะนำอย่างเป็นทางการ (Official Partner)</span>
                                </span>
                                <span
                                    v-else-if="source.is_vip_source"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-600 text-white text-xs font-extrabold"
                                >
                                    <span>สำนักสถิติแม่นยำ (VIP)</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-3 py-1 rounded-full bg-red-50 text-red-700 border border-red-200 text-xs font-bold"
                                >
                                    <span>โปรไฟล์สำนักหวย</span>
                                </span>
                            </div>

                            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                                {{ source.name }}
                            </h1>

                            <!-- กล่องช่องทางติดต่อ Line ID / ชื่อเพจ (แสดงเฉพาะสำนักที่จ่ายเงินโปรโมทเท่านั้น!) -->
                            <div
                                v-if="source.is_currently_promoted && source.description"
                                class="p-4 rounded-2xl bg-gradient-to-r from-yellow-400/20 to-amber-500/20 border-2 border-yellow-400 text-yellow-100 shadow-inner"
                            >
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-yellow-300 mb-1 flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                                    </svg>
                                    <span>ช่องทางติดต่ออาจารย์ / เข้ากลุ่มแนวทางสำนักนี้</span>
                                </div>
                                <div class="text-sm sm:text-base font-bold text-white whitespace-pre-line">
                                    {{ source.description }}
                                </div>
                            </div>
                        </div>

                        <!-- สถิติภาพรวมของสำนัก -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
                            <div
                                :class="[
                                    'p-4 rounded-2xl text-center border',
                                    source.is_currently_promoted
                                        ? 'bg-white/10 border-white/20 text-white'
                                        : 'bg-gray-50 border-gray-200 text-gray-900',
                                ]"
                            >
                                <div class="text-xs opacity-75">ยอดผู้เข้าชม</div>
                                <div class="text-xl sm:text-2xl font-black mt-1" :class="source.is_currently_promoted ? 'text-yellow-300' : 'text-red-600'">
                                    {{ (source.view_count || 0).toLocaleString() }}
                                </div>
                                <div class="text-[11px] opacity-70">ครั้ง</div>
                            </div>

                            <div
                                :class="[
                                    'p-4 rounded-2xl text-center border',
                                    source.is_currently_promoted
                                        ? 'bg-white/10 border-white/20 text-white'
                                        : 'bg-emerald-50 border-emerald-200 text-emerald-900',
                                ]"
                            >
                                <div class="text-xs opacity-75">เข้าตรง (10 งวด)</div>
                                <div class="text-xl sm:text-2xl font-black mt-1" :class="source.is_currently_promoted ? 'text-emerald-300' : 'text-emerald-700'">
                                    {{ summaryStats.direct_draws || 0 }}/{{ summaryStats.evaluated_draws || 0 }}
                                </div>
                                <div class="text-[11px] opacity-70">งวด</div>
                            </div>

                            <div
                                :class="[
                                    'p-4 rounded-2xl text-center border',
                                    source.is_currently_promoted
                                        ? 'bg-white/10 border-white/20 text-white'
                                        : 'bg-blue-50 border-blue-200 text-blue-900',
                                ]"
                            >
                                <div class="text-xs opacity-75">ตัวกลับ / เฉียด</div>
                                <div class="text-xl sm:text-2xl font-black mt-1" :class="source.is_currently_promoted ? 'text-blue-300' : 'text-blue-700'">
                                    {{ (summaryStats.reverse_draws || 0) + (summaryStats.near_draws || 0) }}
                                </div>
                                <div class="text-[11px] opacity-70">งวด</div>
                            </div>

                            <div
                                :class="[
                                    'p-4 rounded-2xl text-center border',
                                    source.is_currently_promoted
                                        ? 'bg-white/10 border-white/20 text-white'
                                        : 'bg-amber-50 border-amber-200 text-amber-900',
                                ]"
                            >
                                <div class="text-xs opacity-75">คะแนนโหวตสะสม</div>
                                <div class="text-xl sm:text-2xl font-black mt-1" :class="source.is_currently_promoted ? 'text-amber-300' : 'text-amber-700'">
                                    {{ (summaryStats.total_votes || 0).toLocaleString() }}
                                </div>
                                <div class="text-[11px] opacity-70">โหวต</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. เลขเด็ดงวดปัจจุบันของสำนักนี้ -->
                <div class="bg-white rounded-3xl shadow-lg border-2 border-red-200 p-6 sm:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-100">
                        <div>
                            <span class="inline-block px-3 py-0.5 rounded-full bg-red-100 text-red-700 text-xs font-extrabold mb-1.5">
                                แนวทางล่าสุดประจำงวด
                            </span>
                            <h2 class="text-2xl font-extrabold text-gray-900">
                                เลขเด็ด "{{ source.name }}" งวดวันที่ {{ formatThaiDate(currentDrawNumber?.draw_date || currentDrawDate) }}
                            </h2>
                        </div>

                        <div v-if="currentDrawNumber">
                            <VoteButton
                                :source-id="source.id"
                                :draw-date="currentDrawNumber.draw_date"
                                :initial-vote-count="summaryStats.current_draw_votes || 0"
                                :initial-is-logged-in="voteStatus?.is_logged_in || false"
                                :initial-remaining-votes="voteStatus?.remaining_votes ?? 0"
                            />
                        </div>
                    </div>

                    <div v-if="currentDrawNumber" class="mt-6">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- เลข 2 ตัว -->
                            <div class="rounded-2xl bg-gradient-to-br from-red-50 to-orange-50 p-6 border-2 border-red-200 text-center">
                                <div class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">เลขเด่น 2 ตัว</div>
                                <div v-if="currentDrawNumber.is_vip_locked" class="py-2 space-y-2">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold">
                                        <span>🔒 สงวนสิทธิ์สมาชิก VIP</span>
                                    </div>
                                </div>
                                <div v-else class="text-4xl sm:text-5xl font-black text-red-600 tracking-wider">
                                    {{ currentDrawNumber.two_digit }}
                                </div>
                            </div>

                            <!-- เลข 3 ตัว -->
                            <div class="rounded-2xl bg-gradient-to-br from-amber-50 to-yellow-50 p-6 border-2 border-amber-200 text-center">
                                <div class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">เลขเด็ด 3 ตัว</div>
                                <div v-if="currentDrawNumber.is_vip_locked" class="py-2 space-y-2">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold">
                                        <span>🔒 สงวนสิทธิ์สมาชิก VIP</span>
                                    </div>
                                </div>
                                <div v-else class="text-4xl sm:text-5xl font-black text-amber-700 tracking-wider">
                                    {{ currentDrawNumber.three_digit }}
                                </div>
                            </div>

                            <!-- เลขวิ่ง -->
                            <div class="rounded-2xl bg-gray-50 p-6 border-2 border-gray-200 text-center">
                                <div class="text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">เลขวิ่ง</div>
                                <div class="text-3xl sm:text-4xl font-black text-gray-900">
                                    {{ currentDrawNumber.running_numbers }}
                                </div>
                            </div>
                        </div>

                        <!-- ปุ่มปลดล็อกกรณีเป็นสำนัก VIP และผู้ชมยังไม่เป็น VIP -->
                        <div v-if="currentDrawNumber.is_vip_locked" class="mt-5 p-4 rounded-2xl bg-gradient-to-r from-amber-500 to-yellow-500 text-gray-950 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="text-sm font-bold">
                                สำนัก "{{ source.name }}" ติดอันดับสำนักแม่นยำ/ยอดนิยมประจำงวด สมัครสมาชิก VIP เพื่อเปิดดูเลข 2 ตัว และ 3 ตัวได้ทันที
                            </div>
                            <Link
                                :href="route('vip-request.create')"
                                class="shrink-0 px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs sm:text-sm shadow-md transition"
                            >
                                ปลดล็อกเลข VIP ทันที →
                            </Link>
                        </div>
                    </div>

                    <div v-else class="py-8 text-center text-gray-500 text-sm">
                        สำนักนี้ยังไม่ได้ลงเลขเด็ดสำหรับงวดปัจจุบัน
                    </div>
                </div>

                <!-- 3. ตู้โชว์สินค้าวัตถุมงคล & เครื่องรางประจำสำนัก (แสดงเฉพาะสำนักที่จ่ายเงินโปรโมทเท่านั้น!) -->
                <div
                    v-if="source.is_currently_promoted && products.length > 0"
                    class="bg-gradient-to-b from-amber-50/80 to-white rounded-3xl shadow-lg border-2 border-yellow-400 p-6 sm:p-8 space-y-6"
                >
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-yellow-400 text-gray-950 text-xs font-extrabold mb-2">
                                <span>วัตถุมงคล & ของสายมูประจำสำนัก</span>
                            </div>
                            <h2 class="text-2xl font-extrabold text-gray-900">
                                บูชาวัตถุมงคล / ของนำโชคจาก "{{ source.name }}"
                            </h2>
                            <p class="text-sm text-gray-600 mt-0.5">
                                คลิกที่รายการสินค้าเพื่อติดต่อเช่าบูชาหรือสั่งซื้อผ่านช่องทางของทางสำนักโดยตรง
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        <a
                            v-for="product in products"
                            :key="product.id"
                            :href="product.affiliate_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group bg-white rounded-2xl border-2 border-amber-200 hover:border-red-500 overflow-hidden shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between"
                        >
                            <div>
                                <div class="aspect-square bg-gray-100 overflow-hidden relative">
                                    <img
                                        v-if="product.image_url"
                                        :src="product.image_url"
                                        :alt="product.title"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    />
                                    <div v-else class="w-full h-full flex items-center justify-center text-gray-400 text-sm">
                                        ไม่มีรูปภาพ
                                    </div>
                                    <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-yellow-400 text-gray-950 text-[11px] font-extrabold shadow">
                                        {{ source.name }}
                                    </span>
                                </div>
                                <div class="p-4">
                                    <h3 class="font-extrabold text-gray-900 text-sm line-clamp-2 group-hover:text-red-600 transition">
                                        {{ product.title }}
                                    </h3>
                                    <p v-if="product.description" class="text-xs text-gray-600 mt-1.5 line-clamp-2">
                                        {{ product.description }}
                                    </p>
                                </div>
                            </div>
                            <div class="px-4 pb-4 pt-2 border-t border-gray-100">
                                <span class="w-full inline-flex items-center justify-center py-2 px-3 rounded-xl bg-red-600 group-hover:bg-red-700 text-white font-extrabold text-xs transition">
                                    สั่งซื้อ / ติดต่อบูชา →
                                </span>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- 4. ตารางสถิติผลงานเลขเด็ดย้อนหลัง (Track Record History) -->
                <div class="bg-white rounded-3xl shadow-lg border border-gray-200 overflow-hidden">
                    <div class="p-6 sm:p-8 border-b border-gray-200 bg-gray-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900">
                                สถิติผลงานเลขเด็ดย้อนหลังของ "{{ source.name }}"
                            </h2>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                เปรียบเทียบเลขที่สำนักให้ในแต่ละงวด เทียบกับผลสลากกินแบ่งรัฐบาลที่ออกจริงแบบโปร่งใส
                            </p>
                        </div>
                        <Link
                            :href="route('accuracy.index')"
                            class="text-xs font-extrabold text-red-600 hover:underline"
                        >
                            ดูตารางเปรียบเทียบทุกสำนัก →
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-5 py-3.5 text-left text-xs font-extrabold text-gray-600 uppercase">งวดวันที่</th>
                                    <th class="px-5 py-3.5 text-center text-xs font-extrabold text-gray-600 uppercase">เลข 2 ตัวที่ให้</th>
                                    <th class="px-5 py-3.5 text-center text-xs font-extrabold text-gray-600 uppercase">เลข 3 ตัวที่ให้</th>
                                    <th class="px-5 py-3.5 text-center text-xs font-extrabold text-gray-600 uppercase">เลขวิ่ง</th>
                                    <th class="px-5 py-3.5 text-center text-xs font-extrabold text-gray-600 uppercase">ผลหวยที่ออก (3 ตัว / 2 ตัว)</th>
                                    <th class="px-5 py-3.5 text-center text-xs font-extrabold text-gray-600 uppercase">สรุปผลงาน</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr
                                    v-for="row in historyRows"
                                    :key="row.id"
                                    :class="row.overall_status === 'direct' ? 'bg-emerald-50/50' : 'hover:bg-gray-50'"
                                >
                                    <td class="px-5 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                        {{ formatThaiDate(row.draw_date) }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span
                                            v-if="row.is_vip_locked"
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800"
                                        >
                                            🔒 VIP
                                        </span>
                                        <span
                                            v-else
                                            class="text-lg font-black"
                                            :class="row.two_hit_type === 'direct' ? 'text-emerald-600 underline' : 'text-red-600'"
                                        >
                                            {{ row.two_digit }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span
                                            v-if="row.is_vip_locked"
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800"
                                        >
                                            🔒 VIP
                                        </span>
                                        <span
                                            v-else
                                            class="text-lg font-black"
                                            :class="row.three_hit_type === 'direct' ? 'text-emerald-600 underline' : 'text-amber-700'"
                                        >
                                            {{ row.three_digit }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center text-sm font-bold" :class="row.running_hit ? 'text-indigo-700 underline' : 'text-gray-800'">
                                        {{ row.running_numbers }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center text-xs">
                                        <template v-if="row.has_result">
                                            <div class="font-bold text-gray-900">
                                                ท้าย 3 ตัว: <span class="text-purple-700">{{ row.actual_three_digit || '-' }}</span> •
                                                ท้าย 2 ตัว: <span class="text-blue-700">{{ row.actual_two_digit || '-' }}</span>
                                            </div>
                                            <div v-if="row.actual_first_prize" class="text-[11px] text-gray-500">
                                                รางวัลที่ 1: {{ row.actual_first_prize }}
                                            </div>
                                        </template>
                                        <span v-else class="text-gray-400 font-medium">รอผลออกรางวัล</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span
                                            class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold border"
                                            :class="statusBadge(row.overall_status).cls"
                                        >
                                            {{ statusBadge(row.overall_status).label }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="historyRows.length === 0">
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                        ยังไม่มีประวัติการลงเลขเด็ดของสำนักนี้
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 5. แบนเนอร์สำหรับเจ้าสำนัก (กรณีสำนักนี้ยังไม่ได้เป็นสำนักแนะนำ Sponsored) -->
                <div
                    v-if="!source.is_currently_promoted"
                    class="rounded-3xl bg-gradient-to-r from-gray-900 via-gray-800 to-gray-900 p-6 sm:p-8 border-2 border-yellow-400 text-white shadow-xl flex flex-col md:flex-row items-center justify-between gap-6"
                >
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-yellow-400 text-gray-950 text-xs font-extrabold">
                            <span>สำหรับเจ้าของสำนัก "{{ source.name }}" หรืออาจารย์ใบ้หวย</span>
                        </div>
                        <h3 class="text-lg sm:text-xl font-extrabold">
                            ต้องการเปิดแสดง Line ID / เพจของคุณ และเปิดตู้โชว์วัตถุมงคลในหน้าโปรไฟล์สำนักนี้?
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-300">
                            อัปเกรดเป็น "สำนักแนะนำกรอบทอง" เพื่อปักหมุดหน้าแรก เปิดโชว์เลขครบ 100% พร้อมแสดงช่องทางติดต่อและร้านค้าวัตถุมงคลของสำนักคุณทันที
                        </p>
                    </div>
                    <Link
                        :href="route('advertise.index')"
                        class="shrink-0 px-6 py-3.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-gray-950 font-extrabold text-sm shadow-lg transition"
                    >
                        ดูสิทธิพิเศษเจ้าสำนัก →
                    </Link>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
