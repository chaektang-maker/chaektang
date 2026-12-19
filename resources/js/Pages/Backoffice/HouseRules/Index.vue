<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    rules: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({ total: 9, custom: 0 }),
    },
});

const editingDigit = ref(null);
const form = useForm({
    element: '',
    title: '',
    meaning: '',
    best_for: '',
    caution: '',
    score: 80,
    remedy_items_text: '',
});

const openEdit = (rule) => {
    editingDigit.value = rule.root_digit;
    form.element = rule.element || '';
    form.title = rule.title || '';
    form.meaning = rule.meaning || '';
    form.best_for = rule.best_for || '';
    form.caution = rule.caution || '';
    form.score = rule.score ?? 80;
    form.remedy_items_text = Array.isArray(rule.remedy_items) ? rule.remedy_items.join('\n') : '';
    form.clearErrors();
};

const closeEdit = () => {
    editingDigit.value = null;
};

const submitEdit = () => {
    if (!editingDigit.value) return;
    form.put(route('backoffice.house-rules.update', editingDigit.value), {
        preserveScroll: true,
        onSuccess: () => {
            editingDigit.value = null;
        },
    });
};

const resetRule = (digit) => {
    if (!confirm(`ยืนยันรีเซ็ตเลขฐาน ${digit} กลับไปใช้ค่าตำรามาตรฐานเริ่มต้น?`)) return;
    router.delete(route('backoffice.house-rules.reset', digit), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="จัดการตำราบ้านเลขที่ & ของเสริมฮวงจุ้ย (1-9)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold leading-tight text-gray-900">
                        🏠 ตำราบ้านเลขที่ & ของเสริมฮวงจุ้ย (เลขฐาน 1–9)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        แก้ไขคำทำนาย ธาตุประจำบ้าน ข้อควรระวัง และรายการของเสริมฮวงจุ้ยได้เองทุกเลขฐาน (มีผลกับหน้าวิเคราะห์บ้านเลขที่ทันที)
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-bold">
                        ปรับแต่งเองแล้ว {{ stats.custom }} / {{ stats.total }} เลขฐาน
                    </span>
                    <a
                        :href="route('house-number-analyzer.index')"
                        target="_blank"
                        class="px-3.5 py-1.5 rounded-lg bg-gray-900 text-yellow-300 text-xs font-bold hover:bg-gray-800 transition"
                    >
                        ดูหน้าวิเคราะห์บ้านเลขที่ ↗
                    </a>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 border border-emerald-300 px-4 py-3 text-emerald-900 text-sm font-bold"
                >
                    ✓ {{ $page.props.flash.success }}
                </div>

                <!-- Rules Grid (1 - 9) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="rule in rules"
                        :key="rule.root_digit"
                        class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between gap-4 hover:border-amber-400 transition"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-12 h-12 rounded-xl bg-stone-900 text-amber-400 border border-amber-500/60 flex items-center justify-center text-2xl font-black shrink-0">
                                        {{ rule.root_digit }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-bold text-amber-700">{{ rule.element }}</div>
                                        <div class="text-xs font-semibold text-gray-500">คะแนนฐาน: {{ rule.score }}/100</div>
                                    </div>
                                </div>
                                <span
                                    :class="rule.is_custom ? 'bg-indigo-100 text-indigo-800 border-indigo-200' : 'bg-gray-100 text-gray-600 border-gray-200'"
                                    class="px-2 py-0.5 rounded-full text-[11px] font-bold border shrink-0"
                                >
                                    {{ rule.is_custom ? 'ปรับแต่งเอง' : 'ตำรามาตรฐาน' }}
                                </span>
                            </div>

                            <div>
                                <h3 class="font-extrabold text-gray-900 text-sm">{{ rule.title }}</h3>
                                <p class="text-xs text-gray-600 mt-1 line-clamp-3 leading-relaxed">
                                    {{ rule.meaning }}
                                </p>
                            </div>

                            <div class="pt-2 border-t border-gray-100 space-y-1">
                                <div class="text-[11px] font-bold text-gray-700">ของเสริมฮวงจุ้ยที่แนะนำ:</div>
                                <ul v-if="rule.remedy_items?.length" class="space-y-0.5">
                                    <li
                                        v-for="(item, idx) in rule.remedy_items"
                                        :key="idx"
                                        class="text-xs text-emerald-800 font-medium"
                                    >
                                        • {{ item }}
                                    </li>
                                </ul>
                                <div v-else class="text-xs text-gray-400">ยังไม่ได้ระบุ</div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2">
                            <button
                                type="button"
                                @click="openEdit(rule)"
                                class="flex-1 py-2 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition"
                            >
                                แก้ไขตำรา / ของเสริมฮวงจุ้ย
                            </button>
                            <button
                                v-if="rule.is_custom"
                                type="button"
                                @click="resetRule(rule.root_digit)"
                                class="py-2 px-3 rounded-lg bg-gray-100 hover:bg-red-50 text-gray-600 hover:text-red-700 font-semibold text-xs transition"
                            >
                                รีเซ็ต
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div
            v-if="editingDigit !== null"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 overflow-y-auto"
            @click.self="closeEdit"
        >
            <div class="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-amber-300">
                        แก้ไขตำราบ้านเลขที่ — เลขฐาน {{ editingDigit }}
                    </h3>
                    <button type="button" @click="closeEdit" class="text-gray-400 hover:text-white font-bold">✕</button>
                </div>

                <form @submit.prevent="submitEdit" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">ธาตุประจำบ้าน *</label>
                            <input
                                v-model="form.element"
                                type="text"
                                required
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                            <p v-if="form.errors.element" class="text-xs text-red-600 mt-1">{{ form.errors.element }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">คะแนนฐาน (10–100) *</label>
                            <input
                                v-model.number="form.score"
                                type="number"
                                min="10"
                                max="100"
                                required
                                class="w-full rounded-lg border-gray-300 text-sm font-bold text-center focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">หัวข้อคำทำนาย *</label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">คำอธิบายความหมาย *</label>
                        <textarea
                            v-model="form.meaning"
                            rows="3"
                            required
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        ></textarea>
                        <p v-if="form.errors.meaning" class="text-xs text-red-600 mt-1">{{ form.errors.meaning }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">เหมาะกับใคร / อาชีพอะไร</label>
                            <textarea
                                v-model="form.best_for"
                                rows="2"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">ข้อควรระวัง</label>
                            <textarea
                                v-model="form.caution"
                                rows="2"
                                class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                            ></textarea>
                        </div>
                    </div>

                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-1.5">
                        <label class="block text-xs font-extrabold text-amber-950">
                            ของเสริมฮวงจุ้ยที่แนะนำสำหรับเลขฐาน {{ editingDigit }} (พิมพ์แยกบรรทัดละ 1 รายการ)
                        </label>
                        <textarea
                            v-model="form.remedy_items_text"
                            rows="4"
                            placeholder="น้ำพุตั้งโต๊ะปรับสมดุลธาตุไฟ&#10;ต้นไม้มงคลสีเขียว (กวักมรกต)&#10;ป้ายบ้านเลขที่ไม้สักทอง"
                            class="w-full rounded-lg border-amber-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        ></textarea>
                        <p class="text-[11px] text-amber-900">
                            💡 เคล็ดลับ: สามารถปรับชื่อของเสริมฮวงจุ้ยให้ตรงกับสินค้า Affiliate หรือสินค้าของสปอนเซอร์ที่ขายในหน้าบ้านเลขที่ได้โดยตรง
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                        <SecondaryButton type="button" @click="closeEdit">ยกเลิก</SecondaryButton>
                        <PrimaryButton :disabled="form.processing">
                            {{ form.processing ? 'กำลังบันทึก...' : 'บันทึกตำราเลขฐาน ' + editingDigit }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
