<script setup>
import { ref, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    source: {
        type: Object,
        default: null,
    },
    allSources: {
        type: Array,
        default: () => [],
    },
    availableDrawDates: {
        type: Array,
        default: () => [],
    },
    numbers: {
        type: Array,
        default: () => [],
    },
    products: {
        type: Array,
        default: () => [],
    },
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const switchSource = (e) => {
    const id = e.target.value;
    router.get(route('backportal.index'), id ? { source_id: id } : {});
};

// 1. ฟอร์มข้อมูลสำนัก & ช่องทางติดต่อ
const profileForm = useForm({
    source_id: props.source?.id || '',
    name: props.source?.name || '',
    description: props.source?.description || '',
});

const submitProfile = () => {
    profileForm.source_id = props.source?.id || '';
    profileForm.post(route('backportal.profile'), {
        preserveScroll: true,
    });
};

// 2. ฟอร์มลงเลขเด็ดประจำงวด
const latestDraw = props.availableDrawDates?.[0] || '';
const existingForLatest = props.numbers?.find((n) => n.draw_date === latestDraw);

const numberForm = useForm({
    source_id: props.source?.id || '',
    draw_date: latestDraw,
    two_digit: existingForLatest?.two_digit || '',
    three_digit: existingForLatest?.three_digit || '',
    running_numbers: existingForLatest?.running_numbers || '',
});

const onDrawDateChange = () => {
    const found = props.numbers?.find((n) => n.draw_date === numberForm.draw_date);
    numberForm.two_digit = found?.two_digit || '';
    numberForm.three_digit = found?.three_digit || '';
    numberForm.running_numbers = found?.running_numbers || '';
};

const loadNumberToEdit = (item) => {
    numberForm.draw_date = item.draw_date;
    numberForm.two_digit = item.two_digit || '';
    numberForm.three_digit = item.three_digit || '';
    numberForm.running_numbers = item.running_numbers || '';
};

const submitNumbers = () => {
    numberForm.source_id = props.source?.id || '';
    numberForm.post(route('backportal.numbers'), {
        preserveScroll: true,
    });
};

// 3. ฟอร์มลงสินค้าวัตถุมงคล / สินค้าสายมูของสำนัก
const isProductModalOpen = ref(false);
const productForm = useForm({
    source_id: props.source?.id || '',
    id: null,
    title: '',
    description: '',
    affiliate_url: '',
    image_url: '',
    image_file: null,
    is_active: true,
});

// เมื่อแอดมินสลับดูสำนักอื่นใน Dropdown ให้ซิงค์ค่าในฟอร์มทั้งหมดตามสำนักที่เลือกใหม่ทันที
watch(
    () => props.source,
    (newSource) => {
        profileForm.source_id = newSource?.id || '';
        profileForm.name = newSource?.name || '';
        profileForm.description = newSource?.description || '';

        const draw = numberForm.draw_date || props.availableDrawDates?.[0] || '';
        const found = props.numbers?.find((n) => n.draw_date === draw);
        numberForm.source_id = newSource?.id || '';
        numberForm.draw_date = draw;
        numberForm.two_digit = found?.two_digit || '';
        numberForm.three_digit = found?.three_digit || '';
        numberForm.running_numbers = found?.running_numbers || '';

        productForm.source_id = newSource?.id || '';
    },
    { deep: true }
);

const localImagePreview = ref('');
const copiedProfileLink = ref(false);

const formatThaiDate = (dateStr) => {
    if (!dateStr) return '-';
    const parts = String(dateStr).split('-');
    if (parts.length !== 3) return dateStr;
    const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const y = parseInt(parts[0], 10) + 543;
    const m = months[parseInt(parts[1], 10) - 1] || parts[1];
    const d = parseInt(parts[2], 10);
    return `${d} ${m} ${y}`;
};

const copyProfileLink = async () => {
    if (!props.source?.id) return;
    const url = route('sources.show', props.source.id);
    try {
        await navigator.clipboard.writeText(url);
        copiedProfileLink.value = true;
        setTimeout(() => {
            copiedProfileLink.value = false;
        }, 2500);
    } catch {
        window.prompt('คัดลอกลิงก์หน้าโปรไฟล์สำนักของคุณ:', url);
    }
};

const openCreateProduct = () => {
    productForm.source_id = props.source?.id || '';
    productForm.id = null;
    productForm.title = '';
    productForm.description = '';
    productForm.affiliate_url = '';
    productForm.image_url = '';
    productForm.image_file = null;
    productForm.is_active = true;
    localImagePreview.value = '';
    productForm.clearErrors();
    isProductModalOpen.value = true;
};

const openEditProduct = (p) => {
    productForm.source_id = props.source?.id || '';
    productForm.id = p.id;
    productForm.title = p.title;
    productForm.description = p.description || '';
    productForm.affiliate_url = p.affiliate_url || '';
    productForm.image_url = p.image_url || '';
    productForm.image_file = null;
    productForm.is_active = Boolean(p.is_active);
    localImagePreview.value = '';
    productForm.clearErrors();
    isProductModalOpen.value = true;
};

const onProductImageChange = (e) => {
    const file = e.target.files?.[0] || null;
    productForm.image_file = file;
    if (localImagePreview.value) {
        URL.revokeObjectURL(localImagePreview.value);
    }
    localImagePreview.value = file ? URL.createObjectURL(file) : '';
};

const submitProduct = () => {
    productForm.source_id = props.source?.id || '';
    productForm.post(route('backportal.products.save'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            isProductModalOpen.value = false;
        },
    });
};

const deleteProduct = (p) => {
    if (!confirm(`ต้องการลบสินค้า "${p.title}" ออกจากหน้าเว็บใช่หรือไม่?`)) {
        return;
    }
    router.delete(route('backportal.products.delete', { productId: p.id, source_id: props.source?.id }), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="จัดการสำนัก & สินค้าของฉัน - พอร์ทัลเจ้าสำนัก" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 leading-tight">
                        จัดการสำนัก & สินค้าสายมูของฉัน (ขึ้นหน้าเว็บทันที)
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">
                        ลงเลขเด็ดประจำงวด แก้ไขช่องทางติดต่อสำนัก และเพิ่มสินค้าวัตถุมงคลของสำนักคุณขึ้นแสดงบนหน้าเว็บได้ทันทีโดยไม่ต้องรออนุมัติ
                    </p>
                </div>

                <!-- สำหรับแอดมิน: เลือกสลับดูสำนักไหนก็ได้ -->
                <div v-if="isAdmin && allSources.length > 0" class="flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-600 whitespace-nowrap">มุมมองแอดมิน (เลือกสำนัก):</span>
                    <select
                        :value="source?.id"
                        @change="switchSource"
                        class="rounded-xl border-gray-300 text-sm font-bold text-gray-900 focus:border-red-500 focus:ring-red-500"
                    >
                        <option v-for="s in allSources" :key="s.id" :value="s.id">
                            {{ s.name }} {{ s.is_promoted ? '(โปรโมท)' : '' }}
                        </option>
                    </select>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-400 text-emerald-900 text-sm font-bold shadow-sm"
                >
                    ✓ {{ $page.props.flash.success }}
                </div>

                <div v-if="!source" class="bg-white rounded-2xl p-8 text-center border border-gray-200">
                    <p class="text-gray-600">ยังไม่มีสำนักหวยในระบบ กรุณาสร้างสำนักหวยก่อน</p>
                </div>

                <template v-else>
                    <!-- แจ้งเตือนกรณีสำนักยังอยู่ในสถานะซ่อนไว้ / รอแอดมินกดเปิดแสดงผล -->
                    <div
                        v-if="source.status !== 'active'"
                        class="p-4 sm:p-5 rounded-2xl bg-amber-50 border-2 border-amber-400 text-amber-950 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                    >
                        <div class="space-y-1">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-xs font-extrabold">
                                <span>⏳ สถานะสำนัก: รอแอดมินเปิดแสดงผลบนหน้าเว็บ (ซ่อนอยู่ชั่วคราว)</span>
                            </div>
                            <p class="text-xs sm:text-sm text-amber-900 leading-relaxed">
                                คุณสามารถ <strong>บันทึกข้อมูลสำนัก ลงเลขเด็ดประจำงวด และเพิ่มสินค้าสายมูไว้ล่วงหน้าได้ตามปกติ</strong> ข้อมูลทั้งหมดจะถูกเก็บไว้ในระบบและจะแสดงขึ้นหน้าเว็บทันทีที่แอดมินกดเปิดแสดงสำนักของคุณครับ
                            </p>
                        </div>
                        <Link
                            v-if="isAdmin"
                            :href="route('backoffice.sources.index', { q: source.name })"
                            class="shrink-0 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow transition text-center"
                        >
                            ไปหน้าเปิดแสดงสำนักนี้ →
                        </Link>
                    </div>

                    <!-- แถบสถานะสำนัก & ยอดคนดู -->
                    <div class="bg-gradient-to-r from-red-700 via-red-600 to-amber-600 rounded-3xl p-6 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="source.is_currently_promoted"
                                    class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full bg-yellow-400 text-gray-950 text-xs font-extrabold"
                                >
                                    สถานะ: สำนักแนะนำกรอบทอง (แสดงหน้าแรก + แถวบนสุด)
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full bg-white/20 text-white text-xs font-bold"
                                >
                                    สถานะ: สำนักมาตรฐาน
                                </span>
                                <span v-if="source.promoted_until" class="text-xs text-yellow-200">
                                    (โปรโมทถึง {{ formatThaiDate(source.promoted_until) }})
                                </span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-extrabold">
                                {{ source.name }}
                            </h3>
                            <p class="text-xs sm:text-sm text-red-100">
                                {{ source.description || 'ยังไม่ได้ระบุคำโปรยหรือช่องทางติดต่อ Line ID / เพจ' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <div class="px-5 py-3 rounded-2xl bg-white/15 backdrop-blur-xs border border-white/25 text-center">
                                <div class="text-xs text-red-100">ยอดผู้เข้าชมสำนักของคุณ</div>
                                <div class="text-2xl font-black text-yellow-300">
                                    {{ (source.view_count || 0).toLocaleString() }} ครั้ง
                                </div>
                            </div>
                            <a
                                :href="route('sources.show', source.id)"
                                target="_blank"
                                class="px-4 py-3 rounded-2xl bg-yellow-400 hover:bg-yellow-300 text-gray-950 font-extrabold text-xs sm:text-sm shadow transition"
                            >
                                ดูหน้าโปรไฟล์สำนักของคุณ ↗
                            </a>
                            <button
                                type="button"
                                @click="copyProfileLink"
                                class="px-4 py-3 rounded-2xl bg-white/15 hover:bg-white/25 text-white border border-white/30 font-extrabold text-xs sm:text-sm shadow transition"
                            >
                                {{ copiedProfileLink ? '✓ คัดลอกลิงก์แล้ว!' : '📋 คัดลอกลิงก์แชร์' }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <!-- คอลัมน์ซ้าย: 1. ข้อมูลสำนัก & 2. ลงเลขเด็ดประจำงวด -->
                        <div class="lg:col-span-5 space-y-6">
                            <!-- กล่องที่ 1: แก้ไขชื่อสำนัก & ช่องทางติดต่อ (Line ID / ชื่อเพจ) -->
                            <div class="bg-white rounded-2xl shadow-md border border-gray-200 p-6 space-y-4">
                                <div>
                                    <h3 class="text-base font-extrabold text-gray-900">
                                        1. ข้อมูลสำนัก & ช่องทางติดต่อบนการ์ด
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        ข้อความนี้จะแสดงใต้ชื่อสำนักบนการ์ดเลขเด็ดเพื่อให้คอหวยแอด LINE หรือติดตามเพจของคุณ
                                    </p>
                                </div>

                                <form @submit.prevent="submitProfile" class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">ชื่อสำนัก *</label>
                                        <input
                                            v-model="profileForm.name"
                                            type="text"
                                            required
                                            class="w-full rounded-xl border-gray-300 text-sm font-bold text-gray-900 focus:border-red-500 focus:ring-red-500"
                                        />
                                        <p v-if="profileForm.errors.name" class="mt-1 text-xs text-red-600 font-semibold">{{ profileForm.errors.name }}</p>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <label class="block text-xs font-bold text-gray-700">
                                                คำโปรย / ชื่อเพจ / Line ID ติดต่อสำนัก
                                            </label>
                                            <span
                                                v-if="source.is_currently_promoted"
                                                class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold"
                                            >
                                                ✓ แสดงบนการ์ด & หน้าโปรไฟล์แล้ว
                                            </span>
                                            <span
                                                v-else
                                                class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold"
                                            >
                                                🔒 แสดงเมื่อเปิดแพ็กเกจสำนักแนะนำ
                                            </span>
                                        </div>
                                        <textarea
                                            v-model="profileForm.description"
                                            rows="2"
                                            placeholder="เช่น เข้ากลุ่มแนวทางฟรี แอด Line: @myline หรือเพจ: อาจารย์ดังพารวย"
                                            class="w-full rounded-xl border-gray-300 text-sm text-gray-900 focus:border-red-500 focus:ring-red-500"
                                        ></textarea>
                                        <p v-if="profileForm.errors.description" class="mt-1 text-xs text-red-600 font-semibold">{{ profileForm.errors.description }}</p>
                                        <p v-if="!source.is_currently_promoted" class="mt-1.5 text-[11px] text-amber-800 bg-amber-50 p-2 rounded-lg border border-amber-200 leading-relaxed">
                                            💡 คุณสามารถกรอกบันทึกช่องทางติดต่อไว้ก่อนได้ และเมื่ออัปเกรดเป็น <strong>"สำนักแนะนำกรอบทอง"</strong> ข้อความ Line ID / เพจนี้จะแสดงเด่นบนการ์ดและหน้าโปรไฟล์สำนักทันที
                                            <Link :href="route('advertise.index')" class="text-red-600 font-extrabold underline ms-1">ดูแพ็กเกจโปรโมท →</Link>
                                        </p>
                                    </div>
                                    <button
                                        type="submit"
                                        :disabled="profileForm.processing"
                                        class="w-full py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-extrabold text-xs sm:text-sm shadow transition disabled:opacity-50"
                                    >
                                        บันทึกข้อมูลสำนักขึ้นหน้าเว็บทันที
                                    </button>
                                </form>
                            </div>

                            <!-- กล่องที่ 2: ลงเลขเด็ดประจำงวด -->
                            <div class="bg-white rounded-2xl shadow-md border-2 border-red-200 p-6 space-y-4">
                                <div>
                                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 text-[11px] font-extrabold mb-1">
                                        อัปเดตสดทันที
                                    </span>
                                    <h3 class="text-base font-extrabold text-gray-900">
                                        2. ลงเลขเด็ดประจำงวดของสำนัก
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        เลือกงวดแล้วกรอกเลข 2 ตัว, 3 ตัว และเลขวิ่ง กดบันทึกแล้วขึ้นหน้าเว็บทันที
                                    </p>
                                </div>

                                <form @submit.prevent="submitNumbers" class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">เลือกงวดวันที่ *</label>
                                        <select
                                            v-model="numberForm.draw_date"
                                            @change="onDrawDateChange"
                                            required
                                            class="w-full rounded-xl border-gray-300 text-sm font-bold text-gray-900 focus:border-red-500 focus:ring-red-500"
                                        >
                                            <option v-for="d in availableDrawDates" :key="d" :value="d">
                                                งวดวันที่ {{ formatThaiDate(d) }}
                                            </option>
                                        </select>
                                        <p v-if="numberForm.errors.draw_date" class="mt-1 text-xs text-red-600 font-semibold">{{ numberForm.errors.draw_date }}</p>
                                    </div>

                                    <div class="grid grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">เลข 2 ตัว</label>
                                            <input
                                                v-model="numberForm.two_digit"
                                                type="text"
                                                maxlength="10"
                                                placeholder="เช่น 89"
                                                class="w-full rounded-xl border-gray-300 text-center text-lg font-black text-red-600 focus:border-red-500 focus:ring-red-500"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">เลข 3 ตัว</label>
                                            <input
                                                v-model="numberForm.three_digit"
                                                type="text"
                                                maxlength="10"
                                                placeholder="เช่น 589"
                                                class="w-full rounded-xl border-gray-300 text-center text-lg font-black text-red-600 focus:border-red-500 focus:ring-red-500"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">เลขวิ่ง</label>
                                            <input
                                                v-model="numberForm.running_numbers"
                                                type="text"
                                                placeholder="เช่น 8, 9"
                                                class="w-full rounded-xl border-gray-300 text-center text-base font-black text-gray-900 focus:border-red-500 focus:ring-red-500"
                                            />
                                        </div>
                                    </div>

                                    <button
                                        type="submit"
                                        :disabled="numberForm.processing"
                                        class="w-full py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-sm shadow-lg transition disabled:opacity-50"
                                    >
                                        บันทึกเลขเด็ดขึ้นหน้าเว็บทันที
                                    </button>
                                </form>

                                <!-- ประวัติเลขเด็ดที่ลงไว้ -->
                                <div v-if="numbers.length > 0" class="pt-4 border-t border-gray-100 space-y-2">
                                    <div class="text-xs font-bold text-gray-600">ประวัติเลขที่คุณลงไว้ (คลิกเพื่อแก้ไข):</div>
                                    <div class="max-h-52 overflow-y-auto space-y-1.5 pr-1">
                                        <button
                                            v-for="n in numbers"
                                            :key="n.id"
                                            type="button"
                                            @click="loadNumberToEdit(n)"
                                            class="w-full text-left p-2.5 rounded-xl border border-gray-200 hover:border-red-300 hover:bg-red-50/40 flex items-center justify-between text-xs transition"
                                        >
                                            <span class="font-bold text-gray-800">งวด {{ formatThaiDate(n.draw_date) }}</span>
                                            <span class="space-x-2">
                                                <strong class="text-red-600">2 ตัว: {{ n.two_digit || '-' }}</strong>
                                                <strong class="text-amber-700">3 ตัว: {{ n.three_digit || '-' }}</strong>
                                                <span class="text-gray-600">วิ่ง: {{ n.running_numbers || '-' }}</span>
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- คอลัมน์ขวา: 3. ลงสินค้าวัตถุมงคล & ของแก้เคล็ดของสำนัก (โชว์ 3 หน้าหลักทันที) -->
                        <div class="lg:col-span-7">
                            <div class="bg-white rounded-2xl shadow-md border-2 border-amber-300 p-6 space-y-5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-100">
                                    <div>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[11px] font-extrabold mb-1">
                                            แสดงผลใน 4 จุดหลัก (หน้าโปรไฟล์สำนัก • หน้าแรก • เบอร์โทรมงคล • ทำนายฝัน)
                                        </span>
                                        <h3 class="text-lg font-extrabold text-gray-900">
                                            3. ตู้โชว์สินค้าสายมู & วัตถุมงคลของสำนัก ({{ products.length }} รายการ)
                                        </h3>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            สิทธิพิเศษสำหรับสำนักแนะนำ (Sponsored): ลงรูปวัตถุมงคลพร้อมลิงก์สั่งซื้อขึ้นแสดงในหน้าโปรไฟล์สำนักและหน้าหลักของเว็บ
                                        </p>
                                    </div>
                                    <button
                                        v-if="source.is_currently_promoted || isAdmin"
                                        type="button"
                                        @click="openCreateProduct"
                                        class="shrink-0 px-4 py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-yellow-500 hover:from-amber-500 hover:to-yellow-600 text-gray-950 font-extrabold text-xs sm:text-sm shadow transition"
                                    >
                                        + เพิ่มสินค้าของสำนัก
                                    </button>
                                </div>

                                <!-- กรณีเป็นสำนักทั่วไป (ยังไม่ได้สมัครแพ็กเกจสำนักแนะนำ) และไม่ใช่แอดมิน: แสดงการ์ดล็อกสิทธิ์ชวนอัปเกรด -->
                                <div
                                    v-if="!source.is_currently_promoted && !isAdmin"
                                    class="p-6 sm:p-8 rounded-2xl bg-gradient-to-br from-gray-900 via-red-950 to-amber-950 text-white border-2 border-yellow-400 shadow-lg space-y-5"
                                >
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-yellow-400 text-gray-950 text-xs font-extrabold">
                                        <span>🔒 สิทธิพิเศษเฉพาะสำนักแนะนำ (Official Partner)</span>
                                    </div>
                                    <div class="space-y-2">
                                        <h4 class="text-xl font-extrabold text-white">
                                            ปลดล็อกตู้โชว์วัตถุมงคล + ปักหมุดสำนักกรอบทอง + โชว์ Line ID ดึงคนเข้ากลุ่ม!
                                        </h4>
                                        <p class="text-xs sm:text-sm text-gray-200 leading-relaxed">
                                            เพียงอัปเกรดเป็น <strong>"สำนักแนะนำ" (เริ่มต้นเพียง 490 บาท/งวด)</strong> สำนักของคุณจะได้รับสิทธิพิเศษครบชุดทันที:
                                        </p>
                                    </div>
                                    <ul class="space-y-2 text-xs sm:text-sm text-amber-100 font-medium">
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-400 font-bold">✓</span>
                                            <span><strong>ปักหมุดแถวบนสุด</strong> ในหน้ารวมเลขเด็ด และขึ้นโชว์ในโซนพิเศษบน <strong>หน้าแรกของเว็บ</strong></span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-400 font-bold">✓</span>
                                            <span><strong>เปิดโชว์เลขเด็ด 2 ตัว / 3 ตัว ครบ 100%</strong> ให้ผู้เข้าชมทุกคนเห็นฟรีโดยไม่ถูกล็อก VIP</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-400 font-bold">✓</span>
                                            <span><strong>เปิดแสดงช่องทางติดต่อ Line ID / ชื่อเพจ</strong> ของคุณทั้งบนการ์ดและในหน้าโปรไฟล์สำนัก</span>
                                        </li>
                                        <li class="flex items-start gap-2">
                                            <span class="text-yellow-400 font-bold">✓</span>
                                            <span><strong>เปิดตู้โชว์ขายวัตถุมงคล / เครื่องรางของสำนักคุณ</strong> แสดงในหน้าโปรไฟล์สำนัก, หน้าแรก, หน้าเบอร์โทรมงคล และหน้าทำนายฝัน</span>
                                        </li>
                                    </ul>
                                    <div class="pt-2 flex flex-wrap items-center gap-3">
                                        <Link
                                            :href="route('advertise.index')"
                                            class="px-6 py-3 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-gray-950 font-extrabold text-xs sm:text-sm shadow-lg transition"
                                        >
                                            ดูแพ็กเกจ & ติดต่อเปิดสิทธิ์สำนักแนะนำ →
                                        </Link>
                                        <a
                                            :href="route('sources.show', source.id)"
                                            target="_blank"
                                            class="px-4 py-3 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-xs sm:text-sm border border-white/30 transition"
                                        >
                                            ดูหน้าโปรไฟล์สำนักของคุณตอนนี้ ↗
                                        </a>
                                    </div>
                                </div>

                                <div v-else-if="products.length === 0" class="py-12 text-center space-y-3 bg-amber-50/40 rounded-2xl border border-dashed border-amber-300">
                                    <div class="text-sm font-bold text-gray-700">
                                        ยังไม่มีสินค้าสายมูของสำนักคุณบนหน้าเว็บ
                                    </div>
                                    <p class="text-xs text-gray-500 max-w-md mx-auto">
                                        กดปุ่ม "+ เพิ่มสินค้าของสำนัก" เพื่อนำวัตถุมงคล แผ่นทอง หรือเครื่องรางของสำนักคุณขึ้นโปรโมทบนหน้าแรก หน้าวิเคราะห์เบอร์โทรมงคล และหน้าทำนายฝันได้ทันทีครับ
                                    </p>
                                    <button
                                        type="button"
                                        @click="openCreateProduct"
                                        class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs shadow transition"
                                    >
                                        + ลงสินค้าชิ้นแรกเลย
                                    </button>
                                </div>

                                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div
                                        v-for="p in products"
                                        :key="p.id"
                                        class="rounded-2xl border border-gray-200 overflow-hidden bg-gray-50 flex flex-col justify-between"
                                    >
                                        <div>
                                            <div class="aspect-square bg-gray-100 overflow-hidden relative">
                                                <img
                                                    v-if="p.image_url"
                                                    :src="p.image_url"
                                                    :alt="p.title"
                                                    class="w-full h-full object-cover"
                                                />
                                                <div v-else class="w-full h-full flex items-center justify-center text-xs text-gray-400">
                                                    ไม่มีรูปภาพ
                                                </div>
                                                <span
                                                    :class="p.is_active ? 'bg-emerald-600 text-white' : 'bg-gray-600 text-white'"
                                                    class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow"
                                                >
                                                    {{ p.is_active ? 'แสดงอยู่บนหน้าเว็บ' : 'ซ่อนชั่วคราว' }}
                                                </span>
                                            </div>
                                            <div class="p-4 space-y-1">
                                                <h4 class="font-extrabold text-sm text-gray-900 line-clamp-1">
                                                    {{ p.title }}
                                                </h4>
                                                <p v-if="p.description" class="text-xs text-gray-600 line-clamp-2">
                                                    {{ p.description }}
                                                </p>
                                                <div class="flex items-center justify-between gap-2 pt-1">
                                                    <a
                                                        :href="p.affiliate_url"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-block text-xs text-red-600 font-bold hover:underline truncate"
                                                    >
                                                        ลิงก์ปลายทาง ↗
                                                    </a>
                                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                                        {{ (p.click_count || 0).toLocaleString() }} คลิก
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="px-4 py-3 bg-white border-t border-gray-200 flex items-center justify-between gap-2">
                                            <button
                                                type="button"
                                                @click="openEditProduct(p)"
                                                class="px-3 py-1.5 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold text-xs transition"
                                            >
                                                แก้ไขสินค้า
                                            </button>
                                            <button
                                                type="button"
                                                @click="deleteProduct(p)"
                                                class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-rose-100 text-gray-600 hover:text-rose-700 font-medium text-xs transition"
                                            >
                                                ลบ
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Modal เพิ่ม/แก้ไขสินค้าของสำนัก -->
        <div
            v-if="isProductModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-xs overflow-y-auto"
        >
            <div class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-gray-200 overflow-hidden my-8">
                <div class="px-6 py-4 bg-gray-900 text-white flex items-center justify-between">
                    <h3 class="text-base font-extrabold">
                        {{ productForm.id ? 'แก้ไขสินค้าสายมูของสำนัก' : 'เพิ่มสินค้าสายมูขึ้นหน้าเว็บทันที' }}
                    </h3>
                    <button
                        type="button"
                        @click="isProductModalOpen = false"
                        class="text-gray-400 hover:text-white text-lg font-bold"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="submitProduct" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">ชื่อสินค้า / วัตถุมงคล *</label>
                        <input
                            v-model="productForm.title"
                            type="text"
                            required
                            placeholder="เช่น แผ่นทองท้าวเวสสุวรรณ เสริมโชคลาภแก้เคล็ด"
                            class="w-full rounded-xl border-gray-300 text-sm text-gray-900 focus:border-red-500 focus:ring-red-500"
                        />
                        <p v-if="productForm.errors.title" class="mt-1 text-xs text-red-600 font-semibold">{{ productForm.errors.title }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">คำอธิบายสั้นๆ (พุทธคุณ / จุดเด่น)</label>
                        <textarea
                            v-model="productForm.description"
                            rows="2"
                            placeholder="เช่น ผ่านพิธีปลุกเสก พกติดเคสมือถือหรือกระเป๋าสตางค์เรียกทรัพย์"
                            class="w-full rounded-xl border-gray-300 text-sm text-gray-900 focus:border-red-500 focus:ring-red-500"
                        ></textarea>
                    </div>

                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-amber-950 mb-1">
                                อัปโหลดรูปภาพสินค้าจากเครื่อง / มือถือ
                            </label>
                            <input
                                type="file"
                                accept="image/*"
                                @change="onProductImageChange"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-red-600 file:text-white file:font-bold hover:file:bg-red-700"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">
                                หรือวางลิงก์รูปภาพ (Image URL)
                            </label>
                            <input
                                v-model="productForm.image_url"
                                type="text"
                                placeholder="https://..."
                                class="w-full rounded-xl border-gray-300 text-xs text-gray-900"
                            />
                        </div>
                        <div v-if="localImagePreview || productForm.image_url" class="flex items-center gap-3 pt-1">
                            <img
                                :src="localImagePreview || productForm.image_url"
                                alt="ตัวอย่างรูปสินค้า"
                                class="w-16 h-16 rounded-xl object-cover border border-amber-300 bg-white shadow-xs"
                            />
                            <span class="text-xs font-semibold text-amber-900">ตัวอย่างรูปสินค้าที่จะแสดง</span>
                        </div>
                        <p v-if="productForm.errors.image_file" class="text-xs text-red-600 font-semibold">{{ productForm.errors.image_file }}</p>
                        <p v-if="productForm.errors.image_url" class="text-xs text-red-600 font-semibold">{{ productForm.errors.image_url }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">
                            ลิงก์สั่งซื้อ / ลิงก์ LINE หรือเพจของสำนัก *
                        </label>
                        <input
                            v-model="productForm.affiliate_url"
                            type="text"
                            required
                            placeholder="เช่น https://line.me/ti/p/~@myline หรือลิงก์ Shopee / TikTok"
                            class="w-full rounded-xl border-gray-300 text-sm text-gray-900 focus:border-red-500 focus:ring-red-500"
                        />
                        <p v-if="productForm.errors.affiliate_url" class="mt-1 text-xs text-red-600 font-semibold">{{ productForm.errors.affiliate_url }}</p>
                        <p class="text-[11px] text-gray-500 mt-1">
                            เมื่อลูกค้าคลิกที่การ์ดสินค้าบนหน้าเว็บ ระบบจะพาลูกค้าไปยังลิงก์นี้ทันที (หากเป็นสินค้าชิ้นเดียว เช่น เบอร์/ป้าย แนะนำลงแบบหมวดหมู่หรือลิงก์หน้าร้าน)
                        </p>
                    </div>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                        <input
                            v-model="productForm.is_active"
                            type="checkbox"
                            class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <span class="text-xs font-bold text-gray-800">
                            เปิดแสดงสินค้านี้บนหน้าเว็บ (ติ๊กออกเพื่อซ่อนชั่วคราวโดยไม่ต้องลบ)
                        </span>
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                        <button
                            type="button"
                            @click="isProductModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-bold text-gray-700"
                        >
                            ยกเลิก
                        </button>
                        <button
                            type="submit"
                            :disabled="productForm.processing"
                            class="px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs sm:text-sm shadow-lg transition disabled:opacity-50"
                        >
                            {{ productForm.processing ? 'กำลังบันทึก...' : 'ลงสินค้าขึ้นหน้าเว็บทันที' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
