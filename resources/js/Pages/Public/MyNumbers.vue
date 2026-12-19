<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    isLoggedInCustomer: {
        type: Boolean,
        default: false,
    },
    availableDraws: {
        type: Array,
        default: () => [],
    },
    defaultLottoId: {
        type: String,
        default: '',
    },
    notes: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total_notes: 0,
            total_tickets: 0,
            pending_count: 0,
            won_count: 0,
            lost_count: 0,
            total_cost: 0,
            total_winnings: 0,
            net_profit: 0,
        }),
    },
});

const page = usePage();
const STORAGE_KEY = 'chaektang_personal_lottery_notes_v1';

// Guest mode states (saved in localStorage + auto-evaluated via API)
const guestEvaluatedNotes = ref([]);
const guestSummary = ref({
    total_notes: 0,
    total_tickets: 0,
    pending_count: 0,
    won_count: 0,
    lost_count: 0,
    total_cost: 0,
    total_winnings: 0,
    net_profit: 0,
});
const isEvaluatingGuest = ref(false);
const localFeedback = ref('');

// Filter states
const filterLottoId = ref('');
const filterStatus = ref('');

// Add form
const form = useForm({
    lotto_id: props.defaultLottoId || (props.availableDraws[0]?.value || ''),
    number: '',
    quantity: 1,
    cost: 80,
    note: '',
});

const costTouched = ref(false);
watch(() => form.quantity, (qty) => {
    if (!costTouched.value) {
        const q = Math.max(1, parseInt(qty || 1, 10) || 1);
        form.cost = q * 80;
    }
});

const activeNotes = computed(() =>
    props.isLoggedInCustomer ? props.notes : guestEvaluatedNotes.value
);

const filteredNotes = computed(() => {
    return activeNotes.value.filter((item) => {
        if (filterLottoId.value && item.lotto_id !== filterLottoId.value) return false;
        if (filterStatus.value && item.status !== filterStatus.value) return false;
        return true;
    });
});

// คำนวณยอดสรุปการ์ด 4 ใบตามตัวกรองงวด/สถานะที่เลือกแบบเรียลไทม์
const activeSummary = computed(() => {
    const list = filteredNotes.value;
    let totalNotes = 0;
    let totalTickets = 0;
    let pendingCount = 0;
    let wonCount = 0;
    let lostCount = 0;
    let totalCost = 0;
    let totalWinnings = 0;

    for (const item of list) {
        totalNotes += 1;
        totalTickets += Number(item.quantity || 1);
        totalCost += Number(item.cost || 0);
        if (item.status === 'pending') {
            pendingCount += 1;
        } else if (item.status === 'won') {
            wonCount += 1;
            totalWinnings += Number(item.total_winnings || 0);
        } else {
            lostCount += 1;
        }
    }

    return {
        total_notes: totalNotes,
        total_tickets: totalTickets,
        pending_count: pendingCount,
        won_count: wonCount,
        lost_count: lostCount,
        total_cost: totalCost,
        total_winnings: totalWinnings,
        net_profit: totalWinnings - totalCost,
    };
});

const loadGuestRawItems = () => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
};

const saveGuestRawItems = (items) => {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
        // ignore storage quota errors
    }
};

const evaluateGuestItems = async () => {
    if (props.isLoggedInCustomer) return;
    const items = loadGuestRawItems();
    if (items.length === 0) {
        guestEvaluatedNotes.value = [];
        guestSummary.value = {
            total_notes: 0,
            total_tickets: 0,
            pending_count: 0,
            won_count: 0,
            lost_count: 0,
            total_cost: 0,
            total_winnings: 0,
            net_profit: 0,
        };
        return;
    }

    isEvaluatingGuest.value = true;
    try {
        const { data } = await axios.post(route('my-numbers.evaluate'), { items });
        guestEvaluatedNotes.value = data.notes || [];
        guestSummary.value = data.summary || guestSummary.value;
    } catch {
        // fallback แสดงรายการดิบถ้า API ไม่ตอบ
        guestEvaluatedNotes.value = items.map((it) => ({
            ...it,
            date_label: props.availableDraws.find((d) => d.value === it.lotto_id)?.label || it.lotto_id,
            status: 'pending',
            matched_prizes: [],
            total_winnings: 0,
        }));
    } finally {
        isEvaluatingGuest.value = false;
    }
};

const syncGuestItemsToAccount = async () => {
    const guestItems = loadGuestRawItems();
    if (!props.isLoggedInCustomer || guestItems.length === 0) return;

    try {
        const { data } = await axios.post(route('my-numbers.import'), { items: guestItems });
        if ((data?.imported || 0) > 0) {
            saveGuestRawItems([]);
            localFeedback.value = `ซิงค์รายการที่จดไว้ในเครื่องจำนวน ${data.imported} รายการเข้าบัญชีของคุณเรียบร้อยแล้ว!`;
            router.reload({ only: ['notes', 'summary'] });
        }
    } catch {
        // คงข้อมูลใน localStorage ไว้เพื่อลองซิงค์ใหม่ครั้งหน้า
    }
};

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const prefillNum = (params.get('number') || '').replace(/\D/g, '').slice(0, 6);
    if (prefillNum) {
        form.number = prefillNum;
    }

    if (props.isLoggedInCustomer) {
        syncGuestItemsToAccount();
    } else {
        evaluateGuestItems();
    }
});

const submitNote = async () => {
    const cleanNum = String(form.number || '').replace(/\D/g, '');
    if (![2, 3, 6].includes(cleanNum.length)) {
        form.setError('number', 'กรุณากรอกตัวเลข 2 หลัก, 3 หลัก หรือ 6 หลักเท่านั้น');
        return;
    }
    form.clearErrors('number');
    form.number = cleanNum;

    if (props.isLoggedInCustomer) {
        form.post(route('my-numbers.store'), {
            preserveScroll: true,
            onSuccess: () => {
                form.number = '';
                form.quantity = 1;
                form.cost = 80;
                form.note = '';
                costTouched.value = false;
            },
        });
    } else {
        const items = loadGuestRawItems();
        const now = new Date();
        const createdAt = `${String(now.getDate()).padStart(2, '0')}/${String(now.getMonth() + 1).padStart(2, '0')}/${now.getFullYear()} ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        items.unshift({
            id: `guest-${Date.now()}`,
            lotto_id: form.lotto_id,
            number: cleanNum,
            quantity: Math.max(1, parseInt(form.quantity || 1, 10) || 1),
            cost: Math.max(0, parseInt(form.cost || 0, 10) || 0),
            note: (form.note || '').trim() || null,
            created_at: createdAt,
        });
        saveGuestRawItems(items.slice(0, 100));
        form.number = '';
        form.quantity = 1;
        form.cost = 80;
        form.note = '';
        costTouched.value = false;
        localFeedback.value = `บันทึกเลข ${cleanNum} ลงสมุดจดหวยเรียบร้อยแล้ว!`;
        setTimeout(() => {
            localFeedback.value = '';
        }, 4000);
        await evaluateGuestItems();
    }
};

const deleteNote = async (item) => {
    if (!confirm(`ต้องการลบเลข ${item.number} ออกจากสมุดจดหวยใช่หรือไม่?`)) return;

    if (props.isLoggedInCustomer) {
        router.delete(route('my-numbers.destroy', item.id), {
            preserveScroll: true,
        });
    } else {
        const items = loadGuestRawItems().filter((it) => it.id !== item.id);
        saveGuestRawItems(items);
        await evaluateGuestItems();
    }
};

const formatMoney = (n) => {
    const num = Number(n || 0);
    return num.toLocaleString('th-TH');
};
</script>

<template>
    <Head>
        <title>สมุดจดหวยส่วนตัว ตรวจผลให้อัตโนมัติ - จิตตัง</title>
        <meta
            name="description"
            content="สมุดจดหวยส่วนตัว จดเลขสลากที่ซื้อไว้ล่วงหน้า พอผลสลากกินแบ่งรัฐบาลออก ระบบตรวจรางวัลและสรุปยอดรับ-จ่ายให้อัตโนมัติทันที ฟรี!"
        />
    </Head>

    <PublicLayout>
        <div class="py-10 bg-gradient-to-b from-red-50/70 via-white to-gray-50 min-h-screen">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Hero Header -->
                <div class="bg-gradient-to-r from-red-600 via-red-700 to-rose-700 rounded-2xl shadow-xl p-6 sm:p-8 text-white">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-1.5 rounded-full bg-yellow-400 text-gray-900 px-3 py-1 text-xs font-extrabold mb-2 shadow-sm">
                                <span>✨ ฟีเจอร์ช่วยจัดการสลากฟรี</span>
                            </div>
                            <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">
                                📓 สมุดจดหวยส่วนตัว — ตรวจผลให้อัตโนมัติ
                            </h1>
                            <p class="text-red-100 text-sm sm:text-base mt-2 max-w-2xl leading-relaxed">
                                จดเลขที่ซื้อไว้ล่วงหน้าพร้อมบันทึกช่วยจำ พอผลสลากกินแบ่งรัฐบาลออก ระบบจะตรวจรางวัลและสรุปยอดถูก-ยอดซื้อให้ทันที ไม่ต้องมานั่งไล่ตรวจทีละใบ
                            </p>
                        </div>
                        <div class="shrink-0 flex flex-wrap gap-2">
                            <Link
                                :href="route('lucky-numbers.index')"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-white font-bold text-sm transition"
                            >
                                <span>🔥 ดูเลขชนหลายสำนัก</span>
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Guest Mode Notice -->
                <div
                    v-if="!isLoggedInCustomer"
                    class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                    <div>
                        <h2 class="text-base font-extrabold text-amber-950">
                            💡 คุณกำลังใช้งานโหมดบันทึกในเครื่องนี้ (ยังไม่ได้เข้าสู่ระบบ)
                        </h2>
                        <p class="text-sm text-amber-900 mt-0.5">
                            สามารถจดเลขและให้ระบบตรวจผลอัตโนมัติได้ทันที! หากต้องการให้ข้อมูลซิงค์ออนไลน์ไม่หายเมื่อเปลี่ยนเครื่อง แนะนำให้เข้าสู่ระบบหรือสมัครสมาชิกฟรี
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <Link
                            :href="route('login')"
                            class="px-4 py-2 rounded-xl bg-white border border-amber-400 text-amber-950 font-bold text-sm hover:bg-amber-100 transition"
                        >
                            เข้าสู่ระบบ
                        </Link>
                        <Link
                            :href="route('register')"
                            class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold text-sm hover:bg-red-700 shadow transition"
                        >
                            สมัครสมาชิกฟรี
                        </Link>
                    </div>
                </div>

                <!-- Flash Alerts -->
                <div
                    v-if="page.props.flash?.success || localFeedback"
                    class="rounded-xl bg-emerald-50 border border-emerald-300 px-4 py-3 text-emerald-900 font-semibold text-sm shadow-sm"
                >
                    ✅ {{ page.props.flash?.success || localFeedback }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-red-800 font-semibold text-sm shadow-sm"
                >
                    ⚠️ {{ page.props.flash.error }}
                </div>

                <!-- Summary Dashboard Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                        <div class="text-xs sm:text-sm font-bold text-gray-500">รายการที่จดทั้งหมด</div>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-black text-gray-900">{{ activeSummary.total_notes }}</span>
                            <span class="text-sm text-gray-500">รายการ ({{ activeSummary.total_tickets }} ใบ)</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            ยอดซื้อสะสม {{ formatMoney(activeSummary.total_cost) }} บาท
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-5">
                        <div class="text-xs sm:text-sm font-bold text-amber-700">⏳ รอผลออก</div>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-black text-amber-600">{{ activeSummary.pending_count }}</span>
                            <span class="text-sm text-gray-500">รายการ</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            ตรวจให้อัตโนมัติทันทีที่ผลออก
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-5">
                        <div class="text-xs sm:text-sm font-bold text-emerald-700">🎉 ถูกรางวัลแล้ว</div>
                        <div class="mt-2 flex items-baseline gap-1.5">
                            <span class="text-3xl font-black text-emerald-600">{{ activeSummary.won_count }}</span>
                            <span class="text-sm text-gray-500">รายการ</span>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            ไม่ถูก {{ activeSummary.lost_count }} รายการ
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-2xl border-2 border-emerald-300 shadow-sm p-5">
                        <div class="text-xs sm:text-sm font-bold text-emerald-800">💰 รวมเงินรางวัลสะสม</div>
                        <div class="mt-2 flex items-baseline gap-1">
                            <span class="text-2xl sm:text-3xl font-black text-emerald-700">
                                {{ formatMoney(activeSummary.total_winnings) }}
                            </span>
                            <span class="text-sm font-bold text-emerald-800">บาท</span>
                        </div>
                        <div
                            class="text-xs font-bold mt-1"
                            :class="activeSummary.net_profit >= 0 ? 'text-emerald-700' : 'text-red-600'"
                        >
                            สุทธิ {{ activeSummary.net_profit >= 0 ? '+' : '' }}{{ formatMoney(activeSummary.net_profit) }} บาท
                        </div>
                    </div>
                </div>

                <!-- Add New Number Form -->
                <div class="bg-white rounded-2xl shadow-lg border-2 border-red-100 p-6">
                    <h2 class="text-xl font-extrabold text-gray-900 mb-1">
                        ✍️ จดเลขสลากที่ซื้อเก็บไว้
                    </h2>
                    <p class="text-sm text-gray-600 mb-5">
                        รองรับทั้งสลาก 6 หลัก (ตรวจครบทุกรางวัล) และเลข 2 ตัว / 3 ตัว (ตรวจเลขหน้า-ท้ายให้อัตโนมัติ)
                    </p>

                    <form @submit.prevent="submitNote" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                        <div class="md:col-span-3">
                            <label class="block text-sm font-bold text-gray-700 mb-1">งวดสลาก *</label>
                            <select
                                v-model="form.lotto_id"
                                required
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-base"
                            >
                                <option v-for="draw in availableDraws" :key="draw.value" :value="draw.value">
                                    {{ draw.label }} {{ draw.is_fetched ? '(ออกผลแล้ว)' : '(รอผลออก)' }}
                                </option>
                            </select>
                            <div v-if="form.errors.lotto_id" class="text-xs text-red-600 mt-1">{{ form.errors.lotto_id }}</div>
                        </div>

                        <div class="md:col-span-3">
                            <label class="block text-sm font-bold text-gray-700 mb-1">หมายเลขที่ซื้อ (2, 3 หรือ 6 หลัก) *</label>
                            <input
                                v-model="form.number"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                required
                                placeholder="เช่น 123456 หรือ 89"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-xl font-black tracking-widest text-center text-red-700"
                            />
                            <div v-if="form.errors.number" class="text-xs text-red-600 mt-1">{{ form.errors.number }}</div>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 mb-1">จำนวน (ใบ)</label>
                            <input
                                v-model.number="form.quantity"
                                type="number"
                                min="1"
                                max="999"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-base text-center font-bold"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-gray-700 mb-1">ยอดซื้อ (บาท)</label>
                            <input
                                v-model.number="form.cost"
                                type="number"
                                min="0"
                                step="1"
                                @input="costTouched = true"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-base text-center font-bold"
                            />
                        </div>

                        <div class="md:col-span-2 flex items-end md:pt-6">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full py-3 px-4 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-base shadow-md transition disabled:opacity-50"
                            >
                                {{ form.processing ? 'กำลังบันทึก...' : '+ บันทึกเลข' }}
                            </button>
                        </div>

                        <div class="md:col-span-12">
                            <label class="block text-sm font-bold text-gray-700 mb-1">บันทึกช่วยจำ (ไม่บังคับ)</label>
                            <input
                                v-model="form.note"
                                type="text"
                                maxlength="255"
                                placeholder="เช่น เลขทะเบียนรถ, ฝันเห็นงู, ตามเลขชน 5 สำนัก..."
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500 text-sm"
                            />
                        </div>
                    </form>
                </div>

                <!-- Saved Notes List -->
                <div class="bg-white rounded-2xl shadow-md border border-gray-200 overflow-hidden">
                    <div class="p-5 bg-gray-50 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-gray-900">
                                รายการสลากในสมุดจดของคุณ ({{ filteredNotes.length }} รายการ)
                            </h2>
                            <p v-if="isEvaluatingGuest" class="text-xs text-blue-600 font-semibold mt-0.5">
                                กำลังตรวจผลรางวัลอัตโนมัติ...
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <select
                                v-model="filterLottoId"
                                class="rounded-xl border-gray-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500"
                            >
                                <option value="">ทุกงวด</option>
                                <option v-for="draw in availableDraws" :key="`f-${draw.value}`" :value="draw.value">
                                    {{ draw.label }}
                                </option>
                            </select>
                            <select
                                v-model="filterStatus"
                                class="rounded-xl border-gray-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500"
                            >
                                <option value="">ทุกสถานะ</option>
                                <option value="won">🎉 ถูกรางวัล</option>
                                <option value="pending">⏳ รอผลออก</option>
                                <option value="lost">ไม่ถูกรางวัล</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="filteredNotes.length === 0" class="p-10 text-center space-y-3">
                        <div class="text-5xl">📓</div>
                        <h3 class="text-lg font-bold text-gray-800">ยังไม่มีรายการเลขในสมุดจด</h3>
                        <p class="text-sm text-gray-500 max-w-md mx-auto">
                            ลองกรอกเลขสลากที่ซื้อไว้ด้านบนได้เลย พอผลออกระบบจะตรวจให้ครบทุกรางวัลและสรุปเงินรางวัลให้อัตโนมัติทันที
                        </p>
                    </div>

                    <div v-else class="divide-y divide-gray-100">
                        <div
                            v-for="item in filteredNotes"
                            :key="item.id"
                            :class="[
                                'p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 transition',
                                item.status === 'won' ? 'bg-emerald-50/70' : 'hover:bg-gray-50',
                            ]"
                        >
                            <div class="flex items-start sm:items-center gap-4">
                                <!-- Number Badge -->
                                <div
                                    :class="[
                                        'px-4 py-3 rounded-2xl border-2 text-center min-w-[115px] shrink-0 shadow-xs',
                                        item.status === 'won'
                                            ? 'bg-gradient-to-b from-yellow-300 to-amber-400 border-amber-500 text-gray-900'
                                            : item.status === 'pending'
                                                ? 'bg-red-50 border-red-200 text-red-700'
                                                : 'bg-gray-100 border-gray-200 text-gray-700',
                                    ]"
                                >
                                    <div class="text-2xl sm:text-3xl font-black tracking-widest leading-none">
                                        {{ item.number }}
                                    </div>
                                    <div class="text-[11px] font-bold mt-1 opacity-80">
                                        {{ item.number.length }} หลัก • {{ item.quantity }} ใบ
                                    </div>
                                </div>

                                <!-- Details -->
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-extrabold text-gray-900">
                                            งวด {{ item.date_label }}
                                        </span>
                                        <span
                                            v-if="item.status === 'won'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-xs font-extrabold shadow-xs"
                                        >
                                            🎉 ถูกรางวัล!
                                        </span>
                                        <span
                                            v-else-if="item.status === 'pending'"
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold"
                                        >
                                            ⏳ รอผลออก
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-gray-200 text-gray-700 text-xs font-bold"
                                        >
                                            ไม่ถูกรางวัล
                                        </span>
                                    </div>

                                    <div class="text-xs sm:text-sm text-gray-600 flex flex-wrap gap-x-3 gap-y-1">
                                        <span>ยอดซื้อ: <strong>{{ formatMoney(item.cost) }} บาท</strong></span>
                                        <span v-if="item.note" class="text-indigo-700 font-semibold">
                                            📝 {{ item.note }}
                                        </span>
                                    </div>

                                    <!-- Matched prizes breakdown -->
                                    <div v-if="item.matched_prizes?.length" class="pt-1 flex flex-wrap gap-1.5">
                                        <span
                                            v-for="(p, idx) in item.matched_prizes"
                                            :key="idx"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 text-xs font-extrabold border border-emerald-300"
                                        >
                                            <span>🏆 {{ p.name }}</span>
                                            <span v-if="p.reward > 0">({{ formatMoney(p.reward) }} บ./ใบ)</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Winnings + Delete -->
                            <div class="flex items-center justify-between md:justify-end gap-4 shrink-0">
                                <div v-if="item.status === 'won' && item.total_winnings > 0" class="text-right">
                                    <div class="text-xs text-emerald-700 font-bold">รับเงินรางวัล</div>
                                    <div class="text-xl font-black text-emerald-700">
                                        +{{ formatMoney(item.total_winnings) }} บาท
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="deleteNote(item)"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold text-red-600 hover:bg-red-50 border border-red-200 transition"
                                >
                                    ลบ
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
