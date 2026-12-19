<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    consensus: {
        type: Object,
        default: null,
    },
    showCtaLink: {
        type: Boolean,
        default: false,
    },
    canViewVip: {
        type: Boolean,
        default: false,
    },
});

const hasData = computed(() => {
    if (!props.consensus || !props.consensus.total_sources) return false;
    return (
        (props.consensus.two_digit && props.consensus.two_digit.length > 0) ||
        (props.consensus.three_digit && props.consensus.three_digit.length > 0) ||
        (props.consensus.running_numbers && props.consensus.running_numbers.length > 0)
    );
});
</script>

<template>
    <div
        v-if="hasData"
        class="bg-gradient-to-br from-red-600 via-red-700 to-rose-800 rounded-2xl shadow-xl border-2 border-yellow-400/80 p-5 sm:p-7 text-white"
    >
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-yellow-400 text-gray-900 px-3 py-1 text-xs font-extrabold shadow-sm mb-2">
                    <span>🔥 สรุปอัตโนมัติจาก {{ consensus.total_sources }} สำนัก</span>
                    <span v-if="consensus.date_label">• งวด {{ consensus.date_label }}</span>
                </div>
                <h2 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight">
                    🔥 เลขชนหลายสำนักประจำงวดนี้
                </h2>
                <p class="text-red-100 text-sm md:text-base mt-1">
                    ระบบคัดกรองเลขที่หลายสำนักลงตรงกันอัตโนมัติ ช่วยลดการเดาสุ่มและเทียบแนวทางทุกสำนักในจุดเดียว
                </p>
            </div>
            <div v-if="showCtaLink" class="shrink-0">
                <Link
                    :href="route('lucky-numbers.index')"
                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-gray-900 font-extrabold text-sm shadow-md transition"
                >
                    <span>ดูเลขเด็ดทุกสำนัก</span>
                    <span>→</span>
                </Link>
            </div>
        </div>

        <!-- 1. เลข 2 ตัวชนหลายสำนัก -->
        <div v-if="consensus.two_digit?.length" class="mb-6">
            <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
                <h3 class="text-base md:text-lg font-bold text-yellow-300 flex items-center gap-2">
                    <span>🎯 เลข 2 ตัว{{ consensus.has_two_collision ? 'ชนหลายสำนักสูงสุด' : 'เด่นประจำงวด' }}</span>
                </h3>
                <span v-if="!canViewVip" class="text-xs text-red-100 bg-black/20 px-3 py-1 rounded-full">
                    อันดับ 1 สงวนสิทธิ์สำหรับสมาชิก VIP
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                <div
                    v-for="(item, idx) in consensus.two_digit"
                    :key="`two-${idx}-${item.number}`"
                    :class="[
                        'rounded-xl p-3.5 shadow-lg border-2 transition-all duration-200 flex flex-col justify-between',
                        idx === 0
                            ? 'bg-gradient-to-b from-amber-50 to-yellow-100 border-yellow-400 text-gray-900 ring-2 ring-yellow-300/60'
                            : item.is_collision
                                ? 'bg-white border-yellow-300 text-gray-900 hover:scale-[1.03]'
                                : 'bg-white/95 border-red-200 text-gray-900 hover:scale-[1.02]',
                    ]"
                >
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span
                            :class="[
                                'text-[11px] font-extrabold px-2 py-0.5 rounded-full',
                                idx === 0
                                    ? 'bg-red-600 text-white'
                                    : item.is_collision
                                        ? 'bg-amber-100 text-amber-900'
                                        : 'bg-gray-100 text-gray-700',
                            ]"
                        >
                            #{{ item.rank }}
                        </span>
                        <span
                            :class="[
                                'text-xs font-extrabold',
                                item.is_collision ? 'text-red-600' : 'text-gray-600',
                            ]"
                        >
                            {{ item.is_collision ? `ชน ${item.count} สำนัก` : `${item.count} สำนัก` }}
                        </span>
                    </div>

                    <div v-if="item.is_vip_locked" class="py-2 text-center">
                        <div class="text-3xl font-black text-amber-600 tracking-widest mb-1">••</div>
                        <Link
                            :href="route('vip-request.create')"
                            class="inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-[11px] font-bold transition"
                        >
                            <span>🔒 ปลดล็อก VIP</span>
                        </Link>
                    </div>
                    <div v-else class="py-1 text-center">
                        <div class="text-3xl sm:text-4xl font-black text-red-600 tracking-wider leading-none my-1">
                            {{ item.number }}
                        </div>
                        <div
                            v-if="item.sources?.length"
                            class="mt-2 pt-1.5 border-t border-gray-100 text-[11px] text-gray-600 leading-snug line-clamp-2"
                            :title="item.sources.join(', ')"
                        >
                            {{ item.sources.join(' • ') }}<span v-if="item.more_sources_count > 0"> +{{ item.more_sources_count }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. เลขวิ่งชนสูงสุด & 3 ตัวชนหลายสำนัก -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- เลขวิ่งชนสูงสุด -->
            <div v-if="consensus.running_numbers?.length" class="bg-black/20 backdrop-blur-sm rounded-xl p-4 border border-white/15">
                <h3 class="text-sm md:text-base font-bold text-yellow-300 mb-3 flex items-center gap-2">
                    <span>⚡ เลขวิ่งชนกันมากที่สุด</span>
                    <span class="text-xs font-normal text-red-100">(โอกาสเข้าสูงกว่าเลขชุด)</span>
                </h3>
                <div class="space-y-2.5">
                    <div
                        v-for="run in consensus.running_numbers"
                        :key="`run-${run.number}`"
                        class="flex items-center gap-3"
                    >
                        <div class="w-10 h-10 rounded-xl bg-yellow-400 text-gray-900 font-black text-xl flex items-center justify-center shrink-0 shadow">
                            {{ run.number }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between text-xs sm:text-sm font-bold mb-1">
                                <span class="text-white truncate">
                                    ชน {{ run.count }} จาก {{ consensus.total_sources }} สำนัก
                                </span>
                                <span class="text-yellow-300 ml-2 shrink-0">{{ run.percent }}%</span>
                            </div>
                            <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden">
                                <div
                                    class="bg-gradient-to-r from-yellow-300 to-amber-400 h-2 rounded-full transition-all duration-500"
                                    :style="{ width: `${Math.max(10, Math.min(100, run.percent))}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- เลข 3 ตัวชนหลายสำนัก (แสดงเฉพาะเมื่อมีชน >= 2 สำนัก หรือแสดงคำแนะนำสมุดจดหวยแทน) -->
            <div v-if="consensus.three_digit?.length" class="bg-black/20 backdrop-blur-sm rounded-xl p-4 border border-white/15">
                <h3 class="text-sm md:text-base font-bold text-yellow-300 mb-3">
                    💎 เลข 3 ตัวชนหลายสำนัก
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    <div
                        v-for="t in consensus.three_digit"
                        :key="`three-${t.number}`"
                        class="bg-white rounded-xl p-3 text-center shadow border border-yellow-300"
                    >
                        <div class="text-2xl font-black text-red-600 tracking-wider">{{ t.number }}</div>
                        <div class="text-xs font-bold text-amber-700 mt-0.5">ชน {{ t.count }} สำนัก</div>
                        <div
                            v-if="t.sources?.length"
                            class="text-[11px] text-gray-500 mt-1 line-clamp-1"
                            :title="t.sources.join(', ')"
                        >
                            {{ t.sources.join(', ') }}
                        </div>
                    </div>
                </div>
            </div>
            <div v-else class="bg-black/20 backdrop-blur-sm rounded-xl p-4 border border-white/15 flex flex-col justify-between">
                <div>
                    <h3 class="text-sm md:text-base font-bold text-yellow-300 mb-2">
                        📓 ได้เลขที่ถูกใจแล้ว? จดเก็บไว้ตรวจอัตโนมัติเลย!
                    </h3>
                    <p class="text-xs sm:text-sm text-red-100 leading-relaxed">
                        บันทึกเลขที่ซื้อไว้ใน <strong class="text-white">สมุดจดหวยส่วนตัว</strong> พอผลสลากออก ระบบจะตรวจรางวัลและสรุปยอดถูกให้อัตโนมัติ ไม่ต้องมานั่งไล่ตรวจทีละใบ
                    </p>
                </div>
                <div class="mt-4">
                    <Link
                        :href="route('my-numbers.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-yellow-50 text-red-700 font-extrabold text-sm shadow transition"
                    >
                        <span>📓 เปิดสมุดจดหวยส่วนตัว</span>
                        <span>→</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- 🌿 เลขทางเลือก (คนตามน้อย — ยังไม่ชนกระแสหลัก คัดจากสำนักสถิติดี) -->
        <div
            v-if="consensus.alternative_two_digit?.length"
            class="mt-5 bg-black/25 backdrop-blur-sm rounded-xl p-4 border border-emerald-300/40"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 mb-3">
                <h3 class="text-sm md:text-base font-bold text-emerald-300 flex items-center gap-1.5">
                    <span>🌿 เลขทางเลือก (คนตามน้อย • ยังไม่ชนกระแสหลัก)</span>
                </h3>
                <span class="text-xs text-red-100/90">
                    คัดจากเลขเฉพาะสำนักที่สถิติย้อนหลังดี เหมาะสำหรับหาซื้อสลากได้ง่ายกว่า
                </span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5">
                <Link
                    v-for="alt in consensus.alternative_two_digit"
                    :key="`alt-${alt.number}-${alt.source_id}`"
                    :href="route('sources.show', alt.source_id)"
                    class="rounded-xl bg-white/95 hover:bg-white text-gray-900 p-3 text-center shadow border border-emerald-200 transition hover:scale-[1.02]"
                >
                    <div class="text-2xl font-black text-emerald-700 tracking-wider leading-none">
                        {{ alt.number }}
                    </div>
                    <div class="text-xs font-bold text-gray-800 mt-1.5 line-clamp-1" :title="alt.source_name">
                        {{ alt.source_name }}
                    </div>
                    <div
                        v-if="alt.last_draws_count > 0"
                        class="text-[11px] font-semibold text-emerald-700 mt-0.5"
                    >
                        เข้า {{ alt.draws_direct }}/{{ alt.last_draws_count }} งวดล่าสุด
                    </div>
                </Link>
            </div>
        </div>
    </div>
</template>
