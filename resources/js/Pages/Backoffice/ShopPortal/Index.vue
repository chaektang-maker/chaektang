<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    platform: {
        type: Object,
        default: null,
    },
    allPlatforms: {
        type: Array,
        default: () => [],
    },
    products: {
        type: Array,
        default: () => [],
    },
    displayPages: {
        type: Array,
        default: () => [],
    },
    wantedLeads: {
        type: Array,
        default: () => [],
    },
    defaultItemType: {
        type: String,
        default: 'general',
    },
    totalClicks: {
        type: Number,
        default: 0,
    },
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();

// Main Portal Tab: products | bulk | leads
const activeTab = ref('products');

// Filter & Search
const statusFilter = ref('all'); // all | active | hidden
const searchQuery = ref('');

const activeCount = computed(() => props.products.filter((p) => p.is_active).length);
const hiddenCount = computed(() => props.products.filter((p) => !p.is_active).length);

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.products.filter((p) => {
        if (statusFilter.value === 'active' && !p.is_active) return false;
        if (statusFilter.value === 'hidden' && p.is_active) return false;
        if (q) {
            const hay = `${p.title || ''} ${p.description || ''} ${p.affiliate_url || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

// Admin switcher
const switchPlatform = (platformId) => {
    router.get(route('backportal.shop.index'), { platform_id: platformId });
};

// ==========================================
// Modal 1: Add / Edit Product
// ==========================================
const showProductModal = ref(false);
const editingProduct = ref(null);
const productPreview = ref('');

const productForm = useForm({
    platform_id: props.platform?.id || '',
    id: null,
    item_type: props.defaultItemType || 'general',
    title: '',
    price: '',
    description: '',
    affiliate_url: '',
    image_url: '',
    image_file: null,
    is_active: true,
});

// Bulk Paste Import Form
const bulkForm = useForm({
    platform_id: props.platform?.id || '',
    item_type: props.defaultItemType === 'general' ? 'phone' : props.defaultItemType,
    affiliate_url: props.products?.[0]?.affiliate_url || '',
    bulk_lines: '',
});

const submitBulkImport = () => {
    bulkForm.platform_id = props.platform?.id || '';
    bulkForm.post(route('backportal.shop.products.bulk'), {
        preserveScroll: true,
        onSuccess: () => {
            bulkForm.bulk_lines = '';
            activeTab.value = 'products';
        },
    });
};

const openCreateModal = () => {
    editingProduct.value = null;
    productForm.reset();
    productForm.clearErrors();
    productForm.platform_id = props.platform?.id || '';
    productForm.id = null;
    productForm.item_type = props.defaultItemType || 'general';
    productForm.price = '';
    productForm.is_active = true;
    productPreview.value = '';
    showProductModal.value = true;
};

const openEditModal = (prod) => {
    editingProduct.value = prod;
    productForm.clearErrors();
    productForm.platform_id = props.platform?.id || '';
    productForm.id = prod.id;
    productForm.item_type = prod.item_type || 'general';
    productForm.title = prod.title || '';
    productForm.price = prod.price ?? '';
    productForm.description = prod.description || '';
    productForm.affiliate_url = prod.affiliate_url || '';
    productForm.image_url = prod.image_url || '';
    productForm.image_file = null;
    productForm.is_active = Boolean(prod.is_active);
    productPreview.value = prod.image_url || '';
    showProductModal.value = true;
};

const closeProductModal = () => {
    showProductModal.value = false;
    editingProduct.value = null;
};

const handleProductImageChange = (e) => {
    const file = e.target.files?.[0] || null;
    productForm.image_file = file;
    if (file) {
        productPreview.value = URL.createObjectURL(file);
    }
};

const saveProduct = () => {
    productForm.platform_id = props.platform?.id || '';
    productForm.post(route('backportal.shop.products.save'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeProductModal();
        },
    });
};

const toggleProduct = (prod) => {
    router.post(
        route('backportal.shop.products.toggle', prod.id),
        { platform_id: props.platform?.id },
        { preserveScroll: true }
    );
};

const deleteProduct = (prod) => {
    if (!confirm(`ยืนยันลบรายการ "${prod.title}" ออกจากร้านค้า?`)) return;
    router.delete(route('backportal.shop.products.delete', prod.id), {
        data: { platform_id: props.platform?.id },
        preserveScroll: true,
    });
};

// ==========================================
// Modal 2: Shop Profile Settings
// ==========================================
const showProfileModal = ref(false);
const logoPreview = ref(props.platform?.logo_url || '');

const profileForm = useForm({
    platform_id: props.platform?.id || '',
    name: props.platform?.name || '',
    logo_file: null,
});

watch(
    () => props.platform,
    (p) => {
        if (p) {
            profileForm.platform_id = p.id;
            profileForm.name = p.name || '';
            logoPreview.value = p.logo_url || '';
        }
    },
    { immediate: true }
);

const openProfileModal = () => {
    profileForm.clearErrors();
    profileForm.platform_id = props.platform?.id || '';
    profileForm.name = props.platform?.name || '';
    profileForm.logo_file = null;
    logoPreview.value = props.platform?.logo_url || '';
    showProfileModal.value = true;
};

const handleLogoChange = (e) => {
    const file = e.target.files?.[0] || null;
    profileForm.logo_file = file;
    if (file) {
        logoPreview.value = URL.createObjectURL(file);
    }
};

const saveProfile = () => {
    profileForm.platform_id = props.platform?.id || '';
    profileForm.post(route('backportal.shop.profile'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showProfileModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="จัดการร้านค้าสปอนเซอร์ - จิตตัง" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <img
                        v-if="platform?.logo_url"
                        :src="platform.logo_url"
                        :alt="platform.name"
                        class="w-11 h-11 rounded-xl object-contain border border-gray-200 bg-white p-1 shrink-0"
                    />
                    <div
                        v-else
                        class="w-11 h-11 rounded-xl bg-stone-900 text-amber-300 flex items-center justify-center font-black text-lg shrink-0"
                    >
                        🏪
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-extrabold text-gray-900">
                                {{ platform ? platform.name : 'พอร์ทัลร้านค้าสปอนเซอร์' }}
                            </h2>
                            <span
                                v-if="platform"
                                :class="platform.is_active ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300'"
                                class="px-2.5 py-0.5 rounded-full text-xs font-bold border"
                            >
                                {{ platform.is_active ? '● เปิดแสดงผล' : '● ปิดชั่วคราว' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">
                            จัดการสินค้า เบอร์มงคล ป้ายทะเบียน และดูยอดคลิกได้เองตลอด 24 ชม.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-if="isAdmin && allPlatforms.length"
                        :value="platform?.id"
                        @change="switchPlatform($event.target.value)"
                        class="rounded-lg border-gray-300 text-sm font-semibold shadow-xs focus:border-amber-500 focus:ring-amber-500"
                    >
                        <option v-for="p in allPlatforms" :key="p.id" :value="p.id">
                            สลับร้าน: {{ p.name }} {{ p.is_active ? '' : '(ปิดอยู่)' }}
                        </option>
                    </select>

                    <button
                        v-if="platform"
                        type="button"
                        @click="openProfileModal"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 font-bold text-xs shadow-xs transition cursor-pointer"
                    >
                        <span>⚙️ แก้ไขชื่อร้าน / โลโก้</span>
                    </button>

                    <a
                        v-if="platform?.shop_url"
                        :href="platform.shop_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-stone-900 hover:bg-stone-800 text-amber-300 font-bold text-xs shadow-xs transition"
                    >
                        <span>เปิดดูหน้าร้านจริง ↗</span>
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6 sm:py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 px-4 py-3 text-sm font-bold"
                >
                    ✅ {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="rounded-xl bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 text-sm font-bold"
                >
                    ⚠️ {{ page.props.flash.error }}
                </div>

                <div v-if="!platform" class="bg-white rounded-2xl p-10 text-center border border-gray-200 text-gray-500">
                    ยังไม่มีร้านค้าสปอนเซอร์ในระบบ กรุณาติดต่อแอดมิน
                </div>

                <template v-else>
                    <!-- 1. Compact Stats + Clickable "Where Your Products Appear" Bar -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                        <!-- Stats (5 cols) -->
                        <div class="lg:col-span-5 grid grid-cols-3 gap-3">
                            <div class="rounded-2xl bg-white border border-gray-200 p-4 shadow-xs text-center">
                                <div class="text-xs font-semibold text-gray-500">ยอดคลิกรวม</div>
                                <div class="text-2xl sm:text-3xl font-black text-amber-700 mt-1">
                                    {{ totalClicks.toLocaleString() }}
                                </div>
                                <div class="text-[11px] text-gray-400">ครั้ง</div>
                            </div>
                            <div class="rounded-2xl bg-white border border-gray-200 p-4 shadow-xs text-center">
                                <div class="text-xs font-semibold text-gray-500">กำลังแสดง</div>
                                <div class="text-2xl sm:text-3xl font-black text-emerald-700 mt-1">
                                    {{ activeCount }}
                                </div>
                                <div class="text-[11px] text-gray-400">รายการ</div>
                            </div>
                            <div class="rounded-2xl bg-white border border-gray-200 p-4 shadow-xs text-center">
                                <div class="text-xs font-semibold text-gray-500">ซ่อน (ขายแล้ว)</div>
                                <div class="text-2xl sm:text-3xl font-black text-gray-600 mt-1">
                                    {{ hiddenCount }}
                                </div>
                                <div class="text-[11px] text-gray-400">รายการ</div>
                            </div>
                        </div>

                        <!-- Where Your Products Show Up (7 cols) -->
                        <div class="lg:col-span-7 rounded-2xl bg-amber-50/70 border border-amber-200 p-4 flex flex-col justify-between gap-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="text-sm font-extrabold text-amber-950">
                                    📍 สินค้าที่คุณเพิ่มจะไปแสดงผลที่หน้าเหล่านี้ (กดเปิดดูตำแหน่งจริงได้):
                                </div>
                                <a
                                    :href="platform.shop_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs font-extrabold text-amber-800 hover:text-amber-950 underline"
                                >
                                    หน้ารวมสินค้าของร้านคุณ ↗
                                </a>
                            </div>
                            <div v-if="displayPages.length" class="flex flex-wrap gap-2">
                                <a
                                    v-for="dp in displayPages"
                                    :key="dp.key"
                                    :href="dp.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 text-amber-950 border border-amber-300 text-xs font-bold shadow-2xs transition"
                                >
                                    <span>{{ dp.label }}</span>
                                    <span class="text-amber-600">↗</span>
                                </a>
                            </div>
                            <p v-else class="text-xs text-amber-800">
                                ยังไม่ได้กำหนดหน้าแสดงผล กรุณาติดต่อแอดมินเพื่อเปิดหน้าแสดงผลตามแพ็กเกจ
                            </p>
                        </div>
                    </div>

                    <!-- 2. Main Navigation Tabs (สินค้า / ลงหลายรายการพร้อมกัน / ลูกค้าฝากตามหาเลข) -->
                    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 pb-3">
                        <button
                            type="button"
                            @click="activeTab = 'products'"
                            :class="activeTab === 'products' ? 'bg-stone-900 text-amber-300 shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                            class="px-4 py-2.5 rounded-xl text-sm font-extrabold transition cursor-pointer"
                        >
                            📦 รายการสินค้าในร้าน ({{ products.length }})
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'bulk'"
                            :class="activeTab === 'bulk' ? 'bg-amber-500 text-stone-950 shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                            class="px-4 py-2.5 rounded-xl text-sm font-extrabold transition cursor-pointer"
                        >
                            ⚡ ลงเบอร์/ป้ายทีละหลายรายการ (Bulk Paste)
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'leads'"
                            :class="activeTab === 'leads' ? 'bg-red-600 text-white shadow-sm' : 'bg-white text-gray-700 hover:bg-gray-100 border border-gray-200'"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-extrabold transition cursor-pointer"
                        >
                            <span>🔥 ลูกค้าฝากตามหาเลข (Hot Leads)</span>
                            <span
                                v-if="wantedLeads.length"
                                :class="activeTab === 'leads' ? 'bg-white text-red-700' : 'bg-red-600 text-white'"
                                class="px-2 py-0.5 rounded-full text-xs font-black"
                            >
                                {{ wantedLeads.length }}
                            </span>
                        </button>
                    </div>

                    <!-- TAB 2: Bulk Paste Import -->
                    <div v-if="activeTab === 'bulk'" class="rounded-2xl bg-white border border-gray-200 shadow-xs p-5 sm:p-6 space-y-5">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                ⚡ ลงสต็อกเบอร์มงคล / ป้ายทะเบียนทีละหลายรายการ (สูงสุด 100 รายการ/ครั้ง)
                            </h3>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                ก๊อปปี้รายการจากโน้ตหรือ Excel มาวางทีเดียวได้เลย — <strong>ไม่ต้องอัปรูป</strong> ระบบจะสร้างการ์ดเบอร์/ป้ายสวยๆ และเปิดให้ลูกค้าค้นหาเลขได้ทันที!
                            </p>
                        </div>

                        <form @submit.prevent="submitBulkImport" class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-gray-800 mb-1">ประเภทสต็อกที่จะนำเข้า</label>
                                    <select
                                        v-model="bulkForm.item_type"
                                        class="w-full rounded-xl border-gray-300 text-sm font-semibold focus:border-amber-500 focus:ring-amber-500"
                                    >
                                        <option value="phone">📱 เบอร์โทรมงคล</option>
                                        <option value="license_plate">🚗 ป้ายทะเบียนมงคล</option>
                                        <option value="general">🎁 สินค้าสายมู / ฮวงจุ้ยทั่วไป</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-800 mb-1">
                                        ลิงก์ LINE OA / เพจของร้าน (ใช้ร่วมกันทุกรายการ) <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        v-model="bulkForm.affiliate_url"
                                        type="url"
                                        required
                                        placeholder="https://lin.ee/xxxxxxx"
                                        class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                                    />
                                    <p v-if="bulkForm.errors.affiliate_url" class="text-xs text-red-600 mt-1">{{ bulkForm.errors.affiliate_url }}</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-800 mb-1">
                                    วางรายการทีละ 1 บรรทัด (รูปแบบ: <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">เลขหรือชื่อ | ราคา | รายละเอียด</code>)
                                </label>
                                <textarea
                                    v-model="bulkForm.bulk_lines"
                                    rows="8"
                                    required
                                    :placeholder="bulkForm.item_type === 'license_plate'
                                        ? 'กข 5888 กทม | 45000 | ป้ายประมูลสวย เกรด A+\n9กฆ 9955 กทม | 29000 | ผลรวมดี เสริมการงาน\nขง 1689 กทม | 18500 | เลขมังกร'
                                        : '089-595-4569 | 4900 | เกรด A+ การเงินเด่น\n081-999-4565 | 15900 | ผู้บริหาร เมตตามหานิยม\n095-456-7895 | 8900 | มังกร 789 พร้อมโอน'"
                                    class="w-full rounded-xl border-gray-300 font-mono text-sm focus:border-amber-500 focus:ring-amber-500"
                                ></textarea>
                                <p v-if="bulkForm.errors.bulk_lines" class="text-xs text-red-600 mt-1">{{ bulkForm.errors.bulk_lines }}</p>
                            </div>

                            <div class="flex items-center justify-end gap-3">
                                <button
                                    type="button"
                                    @click="activeTab = 'products'"
                                    class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm cursor-pointer"
                                >
                                    กลับหน้ารายการ
                                </button>
                                <button
                                    type="submit"
                                    :disabled="bulkForm.processing"
                                    class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-stone-950 font-extrabold text-sm shadow cursor-pointer"
                                >
                                    {{ bulkForm.processing ? 'กำลังนำเข้า...' : '⚡ นำเข้าทุกรายการขึ้นเว็บทันที' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- TAB 3: Customer Wanted Leads (Hot Leads) -->
                    <div v-else-if="activeTab === 'leads'" class="rounded-2xl bg-white border border-gray-200 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 bg-gradient-to-r from-red-700 to-stone-900 text-white">
                            <h3 class="text-base sm:text-lg font-extrabold">
                                🔥 รายการลูกค้าที่กำลังตามหาเลข (Hot Leads)
                            </h3>
                            <p class="text-xs text-red-100 mt-0.5">
                                ลูกค้าเหล่านี้ค้นหาเลขบนเว็บจิตตังแล้วฝากช่องทางติดต่อไว้ — หากร้านคุณมีเลขตรงหรือใกล้เคียง สามารถทักไปเสนอขายได้ทันที!
                            </p>
                        </div>

                        <div v-if="wantedLeads.length" class="divide-y divide-gray-100">
                            <div
                                v-for="lead in wantedLeads"
                                :key="lead.id"
                                class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-amber-50/40 transition"
                            >
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-stone-900 text-amber-300 text-xs font-extrabold">
                                            {{ lead.item_type_label }}
                                        </span>
                                        <span class="text-lg font-black text-red-700 tracking-wide">
                                            {{ lead.desired_number }}
                                        </span>
                                        <span v-if="lead.budget" class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">
                                            งบ: {{ lead.budget }}
                                        </span>
                                    </div>
                                    <div v-if="lead.note" class="text-xs font-semibold text-amber-900 bg-amber-50 inline-block px-2.5 py-0.5 rounded-lg border border-amber-200">
                                        📝 {{ lead.note }}
                                    </div>
                                    <div class="text-sm font-bold text-gray-900">
                                        📞 ช่องทางติดต่อลูกค้า: <span class="text-indigo-700 select-all">{{ lead.contact_info }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        ส่งคำขอเมื่อ: {{ lead.created_at_label }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="p-10 text-center text-sm text-gray-500 space-y-1">
                            <div class="text-3xl">📩</div>
                            <p class="font-bold text-gray-700">ยังไม่มีคำขอฝากตามหาเลขในหมวดร้านของคุณ</p>
                            <p class="text-xs">เมื่อลูกค้าค้นหาเลขบนหน้าเว็บแล้วไม่เจอในสต็อก คำขอจะเด้งเข้ามาแสดงที่นี่ทันทีครับ</p>
                        </div>
                    </div>

                    <!-- TAB 1: Main Full-Width Product Management Panel -->
                    <div v-else class="rounded-2xl bg-white border border-gray-200 shadow-xs overflow-hidden">
                        <!-- Toolbar -->
                        <div class="p-4 sm:p-5 border-b border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <!-- Filter Tabs -->
                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    @click="statusFilter = 'all'"
                                    :class="statusFilter === 'all' ? 'bg-stone-900 text-amber-300' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer"
                                >
                                    ทั้งหมด ({{ products.length }})
                                </button>
                                <button
                                    type="button"
                                    @click="statusFilter = 'active'"
                                    :class="statusFilter === 'active' ? 'bg-emerald-700 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer"
                                >
                                    กำลังแสดง ({{ activeCount }})
                                </button>
                                <button
                                    type="button"
                                    @click="statusFilter = 'hidden'"
                                    :class="statusFilter === 'hidden' ? 'bg-gray-700 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer"
                                >
                                    ซ่อน / ขายแล้ว ({{ hiddenCount }})
                                </button>
                            </div>

                            <!-- Search + Primary Add Button -->
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="ค้นหาชื่อสินค้า / เบอร์ / ป้าย..."
                                    class="rounded-xl border-gray-300 text-sm px-3.5 py-2 focus:border-amber-500 focus:ring-amber-500 sm:w-64"
                                />
                                <button
                                    type="button"
                                    @click="openCreateModal"
                                    class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-stone-950 font-extrabold text-sm shadow-sm transition cursor-pointer shrink-0"
                                >
                                    <span>+ เพิ่มสินค้าใหม่</span>
                                </button>
                            </div>
                        </div>

                        <!-- Product Grid -->
                        <div v-if="filteredProducts.length" class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="prod in filteredProducts"
                                :key="prod.id"
                                :class="[
                                    'rounded-2xl border overflow-hidden flex flex-col justify-between transition',
                                    prod.is_active
                                        ? 'bg-white border-gray-200 shadow-xs hover:shadow-md'
                                        : 'bg-gray-50 border-gray-200 opacity-80',
                                ]"
                            >
                                <div>
                                    <!-- Image + Status Overlay (Auto-Styled Card when no image) -->
                                    <div class="relative aspect-[16/10] bg-gray-100 overflow-hidden flex items-center justify-center border-b border-gray-100">
                                        <img
                                            v-if="prod.image_url"
                                            :src="prod.image_url"
                                            :alt="prod.title"
                                            class="w-full h-full object-cover"
                                        />
                                        <div
                                            v-else-if="prod.item_type === 'license_plate'"
                                            class="w-full h-full bg-gradient-to-b from-stone-100 to-stone-200 flex items-center justify-center p-4"
                                        >
                                            <div class="rounded-xl bg-white border-2 border-stone-900 px-5 py-3 text-center shadow-sm">
                                                <div class="text-lg font-black text-stone-900 tracking-wider">{{ prod.title }}</div>
                                                <div class="text-[10px] font-bold text-stone-500 mt-0.5">ป้ายทะเบียนมงคล</div>
                                            </div>
                                        </div>
                                        <div
                                            v-else-if="prod.item_type === 'phone'"
                                            class="w-full h-full bg-gradient-to-r from-stone-900 to-amber-950 flex flex-col items-center justify-center p-4 text-center"
                                        >
                                            <div class="text-[10px] font-bold text-amber-300 uppercase">เบอร์มงคล</div>
                                            <div class="text-xl font-black text-white tracking-wider mt-0.5">{{ prod.title }}</div>
                                        </div>
                                        <span v-else class="text-sm text-gray-400 font-medium">ยังไม่ได้ใส่รูปภาพ</span>

                                        <span
                                            :class="prod.is_active ? 'bg-emerald-600 text-white' : 'bg-gray-700 text-white'"
                                            class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold shadow"
                                        >
                                            {{ prod.is_active ? 'กำลังแสดงบนเว็บ' : 'ซ่อนอยู่ (ขายแล้ว)' }}
                                        </span>

                                        <span class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-full bg-stone-900/85 text-amber-300 text-xs font-extrabold shadow">
                                            👆 {{ prod.click_count.toLocaleString() }} คลิก
                                        </span>
                                    </div>

                                    <!-- Content -->
                                    <div class="p-4 space-y-1.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="font-extrabold text-gray-900 text-base line-clamp-2">
                                                {{ prod.title }}
                                            </h3>
                                            <span
                                                v-if="prod.price"
                                                class="shrink-0 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-950 text-xs font-extrabold"
                                            >
                                                {{ Number(prod.price).toLocaleString() }} บ.
                                            </span>
                                        </div>
                                        <p v-if="prod.description" class="text-xs text-gray-600 line-clamp-2">
                                            {{ prod.description }}
                                        </p>
                                        <a
                                            :href="prod.affiliate_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-block text-xs font-semibold text-indigo-600 hover:underline truncate max-w-full pt-1"
                                        >
                                            🔗 {{ prod.affiliate_url }}
                                        </a>
                                    </div>
                                </div>

                                <!-- Clear 3-Button Footer -->
                                <div class="px-4 py-3 bg-gray-50 border-t border-gray-100 flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="toggleProduct(prod)"
                                        :class="prod.is_active
                                            ? 'bg-amber-100 hover:bg-amber-200 text-amber-950'
                                            : 'bg-emerald-600 hover:bg-emerald-700 text-white'"
                                        class="flex-1 py-2 px-3 rounded-xl text-xs font-extrabold transition cursor-pointer text-center"
                                    >
                                        {{ prod.is_active ? 'ซ่อน (ขายแล้ว)' : 'เปิดแสดงอีกครั้ง' }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="openEditModal(prod)"
                                        class="py-2 px-3.5 rounded-xl bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-extrabold transition cursor-pointer"
                                    >
                                        ✏️ แก้ไข
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteProduct(prod)"
                                        class="py-2 px-3 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-extrabold transition cursor-pointer"
                                        title="ลบรายการนี้"
                                    >
                                        🗑️
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="p-12 text-center space-y-3">
                            <div class="text-4xl">📦</div>
                            <p class="font-extrabold text-gray-800 text-base">
                                {{ products.length ? 'ไม่พบรายการที่ตรงกับตัวกรอง' : 'ยังไม่มีรายการสินค้าในร้านของคุณ' }}
                            </p>
                            <p class="text-xs text-gray-500">
                                กดปุ่ม "+ เพิ่มสินค้าใหม่" เพื่อลงเบอร์มงคล ป้ายทะเบียน หรือสินค้าสายมูพร้อมรูปและลิงก์ LINE ได้ทันที
                            </p>
                            <button
                                v-if="!products.length"
                                type="button"
                                @click="openCreateModal"
                                class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-stone-950 font-extrabold text-sm shadow transition cursor-pointer"
                            >
                                <span>+ เพิ่มสินค้าชิ้นแรกเลย</span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- Modal 1: เพิ่ม / แก้ไขสินค้า (พร้อม Live Preview) -->
        <!-- ============================================== -->
        <div
            v-if="showProductModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
            @click.self="closeProductModal"
        >
            <div class="bg-white rounded-3xl shadow-2xl max-w-4xl w-full overflow-hidden my-auto">
                <div class="bg-stone-900 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-amber-300">
                        {{ editingProduct ? `✏️ แก้ไขสินค้า: ${editingProduct.title}` : '➕ เพิ่มสินค้าใหม่ขึ้นหน้าเว็บ' }}
                    </h3>
                    <button
                        type="button"
                        @click="closeProductModal"
                        class="text-stone-400 hover:text-white text-xl font-bold px-2 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <form @submit.prevent="saveProduct" class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Left: Form Inputs (7 cols) -->
                    <div class="lg:col-span-7 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-bold text-gray-800 mb-1">ประเภทสินค้า</label>
                                <select
                                    v-model="productForm.item_type"
                                    class="w-full rounded-xl border-gray-300 text-sm font-semibold focus:border-amber-500 focus:ring-amber-500"
                                >
                                    <option value="phone">📱 เบอร์โทรมงคล</option>
                                    <option value="license_plate">🚗 ป้ายทะเบียนมงคล</option>
                                    <option value="general">🎁 สินค้าสายมู / ฮวงจุ้ยทั่วไป</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-800 mb-1">ราคา (บาท — ไม่บังคับ)</label>
                                <input
                                    v-model="productForm.price"
                                    type="number"
                                    min="0"
                                    placeholder="เช่น 4900"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">
                                ชื่อสินค้า / เบอร์มงคล / ป้ายทะเบียน <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="productForm.title"
                                type="text"
                                required
                                placeholder="เช่น เบอร์มงคล 089-995-4569 (เกรด A+ การเงินดี)"
                                class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            />
                            <p v-if="productForm.errors.title" class="text-xs text-red-600 mt-1">{{ productForm.errors.title }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">
                                ลิงก์ติดต่อสั่งซื้อ (LINE OA / Facebook / เว็บไซต์) <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="productForm.affiliate_url"
                                type="url"
                                required
                                placeholder="https://lin.ee/xxxxxxx"
                                class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            />
                            <p class="text-[11px] text-gray-500 mt-1">
                                ลูกค้ากดแล้ววิ่งตรงเข้า LINE / เพจร้านคุณทันที (ไม่หัก GP 0%)
                            </p>
                            <p v-if="productForm.errors.affiliate_url" class="text-xs text-red-600 mt-1">{{ productForm.errors.affiliate_url }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">
                                รายละเอียด / ราคา / จุดเด่น
                            </label>
                            <textarea
                                v-model="productForm.description"
                                rows="3"
                                placeholder="เช่น ราคา 3,900 บาท พร้อมส่งเอกสารโอนสิทธิ์ฟรี..."
                                class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-1">
                                รูปภาพสินค้า (JPG, PNG, WEBP ไม่เกิน 5MB)
                            </label>
                            <input
                                type="file"
                                accept="image/*"
                                @change="handleProductImageChange"
                                class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-900 hover:file:bg-amber-200"
                            />
                            <p v-if="productForm.errors.image_file" class="text-xs text-red-600 mt-1">{{ productForm.errors.image_file }}</p>
                        </div>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-gray-50 border border-gray-200 cursor-pointer">
                            <input
                                v-model="productForm.is_active"
                                type="checkbox"
                                class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
                            />
                            <span class="text-sm font-bold text-gray-800">เปิดแสดงสินค้านี้บนหน้าเว็บทันที</span>
                        </label>
                    </div>

                    <!-- Right: Live Card Preview (5 cols) -->
                    <div class="lg:col-span-5 flex flex-col justify-between bg-stone-100 rounded-2xl p-4 border border-stone-200 space-y-4">
                        <div class="space-y-3">
                            <div class="text-xs font-extrabold text-stone-600 uppercase tracking-wide">
                                👁️ ตัวอย่างการ์ดที่ลูกค้าจะเห็นบนหน้าเว็บ
                            </div>

                            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden shadow-sm">
                                <div class="aspect-[4/3] bg-stone-200 flex items-center justify-center overflow-hidden">
                                    <img
                                        v-if="productPreview"
                                        :src="productPreview"
                                        alt="preview"
                                        class="w-full h-full object-cover"
                                    />
                                    <span v-else class="text-xs text-stone-400">ตัวอย่างรูปภาพสินค้า</span>
                                </div>
                                <div class="p-3.5 space-y-1.5">
                                    <div class="font-extrabold text-stone-900 text-sm line-clamp-2">
                                        {{ productForm.title || 'ชื่อสินค้า / เบอร์มงคล / ป้ายทะเบียนของคุณ' }}
                                    </div>
                                    <p class="text-xs text-stone-500 line-clamp-2">
                                        {{ productForm.description || 'รายละเอียดและราคาสินค้าจะแสดงตรงนี้...' }}
                                    </p>
                                    <div class="pt-1 text-xs font-extrabold text-amber-800">
                                        ดูรายละเอียด / ติดต่อร้าน →
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-stone-200">
                            <button
                                type="button"
                                @click="closeProductModal"
                                class="px-4 py-2.5 rounded-xl bg-white hover:bg-gray-100 text-gray-700 border border-gray-300 font-bold text-sm cursor-pointer"
                            >
                                ยกเลิก
                            </button>
                            <button
                                type="submit"
                                :disabled="productForm.processing"
                                class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-60 text-stone-950 font-extrabold text-sm shadow cursor-pointer"
                            >
                                {{ productForm.processing ? 'กำลังบันทึก...' : (editingProduct ? 'บันทึกการแก้ไข' : 'บันทึกและแสดงผลเลย') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- Modal 2: แก้ไขชื่อร้านค้า / โลโก้ -->
        <!-- ============================================== -->
        <div
            v-if="showProfileModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
            @click.self="showProfileModal = false"
        >
            <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden">
                <div class="bg-stone-900 px-6 py-4 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-amber-300">⚙️ แก้ไขชื่อร้านค้า / โลโก้</h3>
                    <button
                        type="button"
                        @click="showProfileModal = false"
                        class="text-stone-400 hover:text-white text-lg font-bold px-2 cursor-pointer"
                    >
                        ✕
                    </button>
                </div>
                <form @submit.prevent="saveProfile" class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-800 mb-1">ชื่อร้านค้า</label>
                        <input
                            v-model="profileForm.name"
                            type="text"
                            required
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                        <p v-if="profileForm.errors.name" class="text-xs text-red-600 mt-1">{{ profileForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-800 mb-1">อัปโหลดโลโก้ร้านใหม่</label>
                        <input
                            type="file"
                            accept="image/*"
                            @change="handleLogoChange"
                            class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-gray-100 file:text-gray-800 hover:file:bg-gray-200"
                        />
                        <img
                            v-if="logoPreview"
                            :src="logoPreview"
                            alt="logo"
                            class="mt-3 h-16 w-16 rounded-xl object-contain border border-gray-200 p-1 bg-white"
                        />
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showProfileModal = false"
                            class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm cursor-pointer"
                        >
                            ยกเลิก
                        </button>
                        <button
                            type="submit"
                            :disabled="profileForm.processing"
                            class="px-5 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-amber-300 font-extrabold text-sm cursor-pointer"
                        >
                            {{ profileForm.processing ? 'กำลังบันทึก...' : 'บันทึกข้อมูลร้าน' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
