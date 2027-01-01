<script setup>
import { computed, reactive, ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    itemType: {
        type: String,
        required: true, // 'phone' | 'license_plate'
    },
});

const isPhone = computed(() => props.itemType === 'phone');

const query = ref('');
const activeFocusArea = ref('');
const selectedBirthDay = ref('');
const isSearching = ref(false);
const searchError = ref('');
const searchResult = ref(null);

const showWantedForm = ref(false);
const isSubmittingWanted = ref(false);
const wantedSuccess = ref('');
const wantedError = ref('');

const wantedForm = reactive({
    desired_number: '',
    focus_areas: [],
    birth_day: '',
    budget: '',
    contact_info: '',
    note: '',
});

const phoneFocusOptions = [
    { key: 'finance', label: '💰 การเงิน / ค้าขาย' },
    { key: 'love', label: '❤️ ความรัก / เมตตา' },
    { key: 'career', label: '💼 การงาน / บารมี' },
    { key: 'luck', label: '🍀 โชคลาภ / มังกร-หงส์' },
    { key: 'health', label: '🛡️ สุขภาพ / มั่นคง' },
];

const plateFocusOptions = [
    { key: 'auction', label: '💎 ป้ายเลขสวย / ประมูล' },
    { key: 'safety', label: '🛡️ แคล้วคลาด / ปลอดภัย' },
    { key: 'wealth', label: '💰 ค้าขาย / โชคลาภ' },
    { key: 'prestige', label: '👑 บารมี / ผู้บริหาร' },
];

const birthDayOptions = [
    { key: 'sunday', label: 'วันอาทิตย์' },
    { key: 'monday', label: 'วันจันทร์' },
    { key: 'tuesday', label: 'วันอังคาร' },
    { key: 'wednesday_day', label: 'วันพุธ (กลางวัน)' },
    { key: 'wednesday_night', label: 'วันพุธ (กลางคืน)' },
    { key: 'thursday', label: 'วันพฤหัสบดี' },
    { key: 'friday', label: 'วันศุกร์' },
    { key: 'saturday', label: 'วันเสาร์' },
];

const activeFocusOptions = computed(() =>
    isPhone.value ? phoneFocusOptions : plateFocusOptions
);

const toggleWantedFocus = (key) => {
    const idx = wantedForm.focus_areas.indexOf(key);
    if (idx > -1) {
        wantedForm.focus_areas.splice(idx, 1);
    } else {
        wantedForm.focus_areas.push(key);
    }
};

const sampleQueries = computed(() =>
    isPhone.value ? ['456', '999', '089', '595'] : ['5888', '9999', '889', '168']
);

const runSearch = async (overrideQuery = null, focusKey = null, birthDayOverride = null) => {
    const target = (overrideQuery !== null ? overrideQuery : query.value).trim();
    if (overrideQuery !== null) {
        query.value = target;
    }

    const selectedFocus = focusKey !== null ? focusKey : activeFocusArea.value;
    if (focusKey !== null) {
        activeFocusArea.value = focusKey;
    }

    const birthDayVal = birthDayOverride !== null ? birthDayOverride : selectedBirthDay.value;

    if (!target && !selectedFocus && !birthDayVal) {
        searchError.value = isPhone.value
            ? 'กรุณากรอกเลขที่ต้องการหา หรือกดเลือกด้านที่อยากเสริมด้านล่าง'
            : 'กรุณากรอกเลขป้ายที่ต้องการหา หรือเลือกแนวป้าย/วันเกิดด้านล่าง';
        return;
    }

    isSearching.value = true;
    searchError.value = '';
    wantedSuccess.value = '';
    wantedError.value = '';

    try {
        const { data } = await axios.post(route('stock.search'), {
            item_type: props.itemType,
            query: target || null,
            focus_area: selectedFocus || null,
            birth_day: !isPhone.value ? (birthDayVal || null) : null,
        });
        searchResult.value = data;
        wantedForm.desired_number = target;
        if (selectedFocus && !wantedForm.focus_areas.includes(selectedFocus)) {
            wantedForm.focus_areas = [selectedFocus];
        }
        if (birthDayVal) {
            wantedForm.birth_day = birthDayVal;
        }
        // ถ้าไม่เจอเลขตรง ให้เปิดฟอร์มฝากตามหาอัตโนมัติ
        showWantedForm.value = (data.exact_matches || []).length === 0;
    } catch (error) {
        searchError.value =
            error.response?.data?.message ||
            'ไม่สามารถค้นหาได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง';
    } finally {
        isSearching.value = false;
    }
};

const submitWanted = async () => {
    wantedError.value = '';
    wantedSuccess.value = '';

    if (
        (!wantedForm.desired_number.trim() && wantedForm.focus_areas.length === 0 && !wantedForm.birth_day) ||
        !wantedForm.contact_info.trim()
    ) {
        wantedError.value = 'กรุณาระบุเลขที่อยากได้ (หรือเลือกด้านที่อยากเสริม/วันเกิด) และ LINE ID / เบอร์ติดต่อกลับ';
        return;
    }

    isSubmittingWanted.value = true;
    try {
        const { data } = await axios.post(route('stock.wanted'), {
            item_type: props.itemType,
            desired_number: wantedForm.desired_number.trim() || null,
            focus_areas: wantedForm.focus_areas,
            birth_day: !isPhone.value ? (wantedForm.birth_day || null) : null,
            budget: wantedForm.budget.trim() || null,
            contact_info: wantedForm.contact_info.trim(),
            note: wantedForm.note.trim() || null,
        });
        wantedSuccess.value = data.message || 'ส่งคำขอฝากตามหาเลขเรียบร้อยแล้ว!';
        wantedForm.budget = '';
        wantedForm.note = '';
    } catch (error) {
        wantedError.value =
            error.response?.data?.message ||
            'ไม่สามารถส่งคำขอได้ กรุณาตรวจสอบข้อมูลแล้วลองใหม่';
    } finally {
        isSubmittingWanted.value = false;
    }
};

const formatPrice = (price) => {
    if (price === null || price === undefined || price === '') return '';
    return Number(price).toLocaleString('th-TH') + ' บาท';
};
</script>

<template>
    <div class="rounded-3xl bg-gradient-to-br from-stone-950 via-stone-900 to-stone-950 border-2 border-amber-500/60 shadow-xl overflow-hidden">
        <!-- Search Header -->
        <div class="p-5 sm:p-7 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-1.5 rounded-full bg-amber-400/15 border border-amber-400/40 px-3 py-0.5 text-xs font-bold text-amber-300">
                        <span>🔍 เช็กสต็อกร้านพันธมิตรทันที • ไม่ผ่านคนกลาง 0% GP</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                        {{ isPhone ? 'กำลังตามหาเบอร์มงคลเลขไหนอยู่? ค้นหาเลย!' : 'กำลังตามหาป้ายทะเบียนเลขไหนอยู่? ค้นหาเลย!' }}
                    </h2>
                    <p class="text-stone-300 text-sm">
                        {{ isPhone
                            ? 'พิมพ์เลขที่อยากได้ เช่น 081111, 456, 999 ระบบค้นหาจากร้านเบอร์มงคลพันธมิตรให้ทันที หรือฝากแจ้งร้านช่วยหาให้ฟรี'
                            : 'พิมพ์เลขป้ายที่อยากได้ เช่น 5888, 9999, 168 ระบบค้นหาจากร้านป้ายทะเบียนพันธมิตรให้ทันที หรือฝากแจ้งร้านช่วยหาให้ฟรี' }}
                    </p>
                </div>

                <form @submit.prevent="runSearch()" class="w-full lg:w-auto lg:min-w-[400px] space-y-2">
                    <div class="flex items-stretch gap-2">
                        <input
                            v-model="query"
                            type="text"
                            maxlength="30"
                            :placeholder="isPhone ? 'พิมพ์เลขที่อยากได้ เช่น 456, 081111' : 'พิมพ์เลขป้าย เช่น 5888, กข 999'"
                            class="flex-1 rounded-xl border-2 border-amber-400/60 bg-white px-4 py-3 text-base sm:text-lg font-extrabold text-stone-900 placeholder:text-sm placeholder:font-medium placeholder:text-stone-400 focus:border-amber-400 focus:ring-2 focus:ring-amber-400/40"
                        />
                        <button
                            type="submit"
                            :disabled="isSearching"
                            class="shrink-0 rounded-xl bg-amber-400 hover:bg-amber-300 disabled:opacity-60 text-stone-950 font-extrabold px-5 py-3 text-sm sm:text-base shadow-lg transition cursor-pointer"
                        >
                            {{ isSearching ? 'กำลังหา...' : 'ค้นหาเลขนี้' }}
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-stone-400">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span>ลองค้นหา:</span>
                            <button
                                v-for="s in sampleQueries"
                                :key="s"
                                type="button"
                                @click="runSearch(s)"
                                class="px-2.5 py-0.5 rounded-lg bg-stone-800 hover:bg-stone-700 text-amber-300 font-bold border border-stone-700 transition cursor-pointer"
                            >
                                {{ s }}
                            </button>
                        </div>
                        <button
                            type="button"
                            @click="showWantedForm = !showWantedForm; if (!wantedForm.desired_number) wantedForm.desired_number = query;"
                            class="text-amber-300 hover:text-amber-200 font-bold underline cursor-pointer"
                        >
                            📩 ฝากร้านช่วยหาเลข
                        </button>
                    </div>

                    <p v-if="searchError" class="text-xs font-bold text-rose-400">
                        {{ searchError }}
                    </p>
                </form>
            </div>

            <!-- ปุ่มเลือกตาม "ด้านที่อยากเสริม" (รองรับทั้งเบอร์มงคล & ป้ายทะเบียนมงคล) -->
            <div class="pt-3 border-t border-stone-800 space-y-2.5">
                <div class="text-xs font-bold text-amber-300">
                    {{ isPhone
                        ? 'หรือเลือกตามด้านที่อยากเสริม (ไม่รู้เลขก็หาได้ — ระบบคัดจากคู่เลขในเบอร์ให้อัตโนมัติ):'
                        : 'หรือเลือกแนวป้ายที่ต้องการ / กรองปลอดอักษรกาลกิณีตามวันเกิด:' }}
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="opt in activeFocusOptions"
                        :key="opt.key"
                        type="button"
                        @click="runSearch('', activeFocusArea === opt.key ? '' : opt.key)"
                        :class="[
                            'px-3.5 py-2 rounded-xl text-xs sm:text-sm font-extrabold border transition cursor-pointer',
                            activeFocusArea === opt.key
                                ? 'bg-amber-400 text-stone-950 border-amber-300 shadow'
                                : 'bg-stone-800/90 hover:bg-stone-700 text-stone-100 border-stone-700',
                        ]"
                    >
                        {{ opt.label }}
                    </button>

                    <!-- ตัวกรองปลอดอักษรกาลกิณีตามวันเกิด (เฉพาะป้ายทะเบียน) -->
                    <select
                        v-if="!isPhone"
                        v-model="selectedBirthDay"
                        @change="runSearch(query, activeFocusArea, selectedBirthDay)"
                        class="rounded-xl border border-amber-400/50 bg-stone-900 text-amber-200 text-xs sm:text-sm font-bold py-2 pl-3 pr-8 focus:border-amber-400 focus:ring-amber-400"
                    >
                        <option value="">📅 ปลอดกาลกิณีวันเกิด (ทั้งหมด)</option>
                        <option v-for="bd in birthDayOptions" :key="bd.key" :value="bd.key">
                            ปลอดกาลกิณี {{ bd.label }}
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Results Area -->
        <div v-if="searchResult" class="bg-stone-50 border-t border-amber-500/30 p-5 sm:p-7 space-y-6 text-stone-900">
            <!-- Exact Matches -->
            <div v-if="searchResult.exact_matches?.length" class="space-y-3">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <h3 class="text-base sm:text-lg font-extrabold text-stone-900">
                        ✅ พบ {{ searchResult.exact_matches.length }} รายการที่มีเลข "{{ searchResult.query }}"
                    </h3>
                    <button
                        type="button"
                        @click="showWantedForm = !showWantedForm"
                        class="text-xs font-bold text-amber-800 hover:underline cursor-pointer"
                    >
                        ยังไม่ถูกใจ? ฝากแจ้งร้านช่วยหาเพิ่ม →
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <a
                        v-for="item in searchResult.exact_matches"
                        :key="`ex-${item.id}`"
                        :href="item.go_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group rounded-2xl bg-white border-2 border-stone-200 hover:border-amber-400 overflow-hidden shadow-xs hover:shadow-md transition flex flex-col justify-between"
                    >
                        <!-- Auto-Styled Visual when no image -->
                        <div v-if="item.image_url" class="aspect-[16/9] bg-stone-100 overflow-hidden">
                            <img :src="item.image_url" :alt="item.title" class="w-full h-full object-cover group-hover:scale-105 transition" />
                        </div>
                        <div
                            v-else-if="item.item_type === 'license_plate'"
                            class="p-4 bg-gradient-to-b from-stone-100 to-stone-200 flex items-center justify-center"
                        >
                            <div class="w-full max-w-[220px] rounded-xl bg-white border-2 border-stone-900 px-4 py-3 text-center shadow-sm">
                                <div class="text-xl font-black text-stone-900 tracking-wider leading-tight">
                                    {{ item.item_code || item.title }}
                                </div>
                                <div class="text-[10px] font-bold text-stone-500 mt-1 border-t border-stone-200 pt-1">
                                    ป้ายทะเบียนมงคล
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="p-4 bg-gradient-to-r from-stone-900 via-stone-800 to-amber-950 flex items-center justify-center"
                        >
                            <div class="text-center">
                                <div class="text-[10px] font-bold text-amber-300 uppercase tracking-widest">เบอร์มงคลพร้อมโอน</div>
                                <div class="text-2xl font-black text-white tracking-wider mt-0.5">
                                    {{ item.title }}
                                </div>
                            </div>
                        </div>

                        <div class="p-4 space-y-1.5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="font-extrabold text-stone-900 text-sm group-hover:text-red-700 line-clamp-2">
                                        {{ item.title }}
                                    </div>
                                    <span
                                        v-if="item.price"
                                        class="shrink-0 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-950 text-xs font-extrabold"
                                    >
                                        {{ formatPrice(item.price) }}
                                    </span>
                                </div>
                                <p v-if="item.description" class="text-xs text-stone-600 line-clamp-2 mt-1">
                                    {{ item.description }}
                                </p>
                                <div v-if="item.matched_pairs?.length" class="flex flex-wrap gap-1 mt-1.5">
                                    <span
                                        v-for="mp in item.matched_pairs"
                                        :key="mp"
                                        class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-bold"
                                    >
                                        {{ isPhone ? `คู่เด่น ${mp}` : mp }}
                                    </span>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-stone-100 flex items-center justify-between text-xs">
                                <span class="font-semibold text-stone-500 truncate">{{ item.platform_name }}</span>
                                <span class="font-extrabold text-emerald-700 shrink-0">ทักร้าน / สั่งซื้อ →</span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- No Exact Match -->
            <div v-else class="rounded-2xl bg-amber-50 border border-amber-300 p-4 text-sm text-amber-950">
                <span class="font-extrabold">ยังไม่พบเลข "{{ searchResult.query }}" แบบตรงตัวในสต็อกตอนนี้</span> —
                คุณสามารถกรอกแบบฟอร์มด้านล่างเพื่อ <strong>ฝากแจ้งร้านพันธมิตรช่วยหาเลขนี้ให้ฟรี</strong> ได้ทันทีครับ
            </div>

            <!-- Nearby Matches -->
            <div v-if="searchResult.nearby_matches?.length" class="space-y-3">
                <h3 class="text-sm sm:text-base font-extrabold text-stone-700">
                    ✨ เลขใกล้เคียงที่มีพร้อมขายตอนนี้
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <a
                        v-for="item in searchResult.nearby_matches"
                        :key="`nb-${item.id}`"
                        :href="item.go_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-xl bg-white border border-stone-200 hover:border-amber-400 p-3.5 shadow-2xs transition flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="font-extrabold text-stone-900 text-sm truncate">{{ item.title }}</div>
                            <div class="text-xs text-stone-500 truncate">{{ item.platform_name }}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div v-if="item.price" class="text-xs font-extrabold text-amber-800">{{ formatPrice(item.price) }}</div>
                            <div class="text-[11px] font-bold text-emerald-700">ดูร้าน →</div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Wanted Lead Form (ฝากตามหาเลข) -->
        <div
            v-if="showWantedForm"
            class="bg-amber-50/90 border-t-2 border-amber-400 p-5 sm:p-7 text-stone-900 space-y-4"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-extrabold text-stone-900">
                        📩 ฝากตามหา{{ isPhone ? 'เบอร์มงคล' : 'ป้ายทะเบียนมงคล' }}กับร้านพันธมิตร (ฟรี)
                    </h3>
                    <p class="text-xs sm:text-sm text-stone-600 mt-0.5">
                        กรอกเลขที่อยากได้และงบประมาณไว้ ร้านพันธมิตรที่มีเลขตรงหรือใกล้เคียงจะติดต่อกลับคุณโดยตรง
                    </p>
                </div>
                <button
                    type="button"
                    @click="showWantedForm = false"
                    class="text-stone-400 hover:text-stone-700 font-bold text-lg px-2 cursor-pointer"
                >
                    ✕
                </button>
            </div>

            <div
                v-if="wantedSuccess"
                class="rounded-xl bg-emerald-100 border border-emerald-400 text-emerald-950 px-4 py-3 text-sm font-bold"
            >
                ✅ {{ wantedSuccess }}
            </div>

            <form v-else @submit.prevent="submitWanted" class="space-y-3">
                <!-- ตัวเลือกด้านที่อยากเสริม + วันเกิด (รองรับทั้งเบอร์มงคลและป้ายทะเบียน) -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-stone-700">
                        {{ isPhone
                            ? 'เลือกด้านที่อยากเสริมให้ร้านช่วยจัดเบอร์ (เลือกได้หลายด้าน):'
                            : 'เลือกแนวป้ายที่ต้องการให้ร้านช่วยคัดให้ (เลือกได้หลายด้าน):' }}
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            v-for="opt in activeFocusOptions"
                            :key="`wf-${opt.key}`"
                            type="button"
                            @click="toggleWantedFocus(opt.key)"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-xs font-extrabold border transition cursor-pointer',
                                wantedForm.focus_areas.includes(opt.key)
                                    ? 'bg-stone-900 text-amber-300 border-stone-900 shadow-xs'
                                    : 'bg-white text-stone-700 border-stone-300 hover:bg-amber-100/60',
                            ]"
                        >
                            {{ wantedForm.focus_areas.includes(opt.key) ? '✓ ' : '' }}{{ opt.label }}
                        </button>

                        <select
                            v-if="!isPhone"
                            v-model="wantedForm.birth_day"
                            class="rounded-xl border-stone-300 bg-white text-xs font-bold text-stone-800 py-1.5 pl-3 pr-8 focus:border-amber-500 focus:ring-amber-500"
                        >
                            <option value="">📅 วันเกิด (ถ้าต้องการปลอดกาลกิณี)</option>
                            <option v-for="bd in birthDayOptions" :key="`wbd-${bd.key}`" :value="bd.key">
                                เกิด{{ bd.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">
                            {{ isPhone ? 'เลขที่ชอบ (ไม่บังคับถ้าเลือกด้านบน)' : 'เลขป้ายที่ชอบ (ไม่บังคับถ้าเลือกแนว/วันเกิด)' }}
                        </label>
                        <input
                            v-model="wantedForm.desired_number"
                            type="text"
                            :placeholder="isPhone ? 'เช่น 081111 หรือเว้นว่างให้ร้านจัดให้' : 'เช่น 5888 หรือเว้นว่างให้ร้านคัดให้'"
                            class="w-full rounded-xl border-stone-300 text-sm font-bold focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">งบประมาณโดยประมาณ</label>
                        <input
                            v-model="wantedForm.budget"
                            type="text"
                            :placeholder="isPhone ? 'เช่น ไม่เกิน 5,000 บาท' : 'เช่น 20,000 - 50,000 บาท'"
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">
                            LINE ID หรือ เบอร์โทรติดต่อกลับ <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="wantedForm.contact_info"
                            type="text"
                            required
                            placeholder="เช่น Line: @myid หรือ 089-xxx-xxxx"
                            class="w-full rounded-xl border-stone-300 text-sm focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                    <div>
                        <button
                            type="submit"
                            :disabled="isSubmittingWanted"
                            class="w-full py-2.5 px-4 rounded-xl bg-stone-900 hover:bg-stone-800 disabled:opacity-60 text-amber-300 font-extrabold text-sm shadow transition cursor-pointer"
                        >
                            {{ isSubmittingWanted ? 'กำลังส่ง...' : (isPhone ? 'ให้ร้านช่วยจัดเบอร์ให้ →' : 'ให้ร้านช่วยคัดป้ายให้ →') }}
                        </button>
                    </div>
                </div>
            </form>

            <p v-if="wantedError" class="text-xs font-bold text-rose-600">
                {{ wantedError }}
            </p>
        </div>
    </div>
</template>
