<script setup>
import { computed, ref, watch } from 'vue';
import { THAI_MONTHS, formatThaiDate } from '@/utils/thaiDate';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    withTime: {
        type: Boolean,
        default: false,
    },
    clearable: {
        type: Boolean,
        default: true,
    },
    minYearBe: {
        type: Number,
        default: 2545,
    },
    maxYearBe: {
        type: Number,
        default: () => new Date().getFullYear() + 543 + 5,
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const day = ref('');
const month = ref('');
const yearBe = ref('');
const hour = ref('00');
const minute = ref('00');

const parseValue = (val) => {
    if (!val || typeof val !== 'string') {
        day.value = '';
        month.value = '';
        yearBe.value = '';
        hour.value = '00';
        minute.value = '00';
        return;
    }

    const match = val.trim().match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2}))?/);
    if (!match) {
        day.value = '';
        month.value = '';
        yearBe.value = '';
        return;
    }

    yearBe.value = String(parseInt(match[1], 10) + 543);
    month.value = String(parseInt(match[2], 10));
    day.value = String(parseInt(match[3], 10));
    if (props.withTime) {
        hour.value = match[4] ?? '00';
        minute.value = match[5] ?? '00';
    }
};

watch(
    () => props.modelValue,
    (val) => parseValue(val),
    { immediate: true }
);

const yearOptions = computed(() => {
    const list = [];
    for (let y = props.maxYearBe; y >= props.minYearBe; y--) {
        list.push(y);
    }
    return list;
});

const daysInSelectedMonth = computed(() => {
    const m = parseInt(month.value || '1', 10);
    const yAd = yearBe.value ? parseInt(yearBe.value, 10) - 543 : new Date().getFullYear();
    return new Date(yAd, m, 0).getDate();
});

const emitUpdated = () => {
    if (!day.value || !month.value || !yearBe.value) {
        if (!day.value && !month.value && !yearBe.value) {
            emit('update:modelValue', '');
        }
        return;
    }

    const maxD = daysInSelectedMonth.value;
    let dNum = parseInt(day.value, 10);
    if (dNum > maxD) {
        dNum = maxD;
        day.value = String(dNum);
    }

    const yAd = parseInt(yearBe.value, 10) - 543;
    const mPad = String(parseInt(month.value, 10)).padStart(2, '0');
    const dPad = String(dNum).padStart(2, '0');
    const datePart = `${yAd}-${mPad}-${dPad}`;

    if (props.withTime) {
        const hPad = String(parseInt(hour.value || '0', 10)).padStart(2, '0');
        const minPad = String(parseInt(minute.value || '0', 10)).padStart(2, '0');
        emit('update:modelValue', `${datePart}T${hPad}:${minPad}`);
    } else {
        emit('update:modelValue', datePart);
    }
};

const setToday = () => {
    const now = new Date();
    day.value = String(now.getDate());
    month.value = String(now.getMonth() + 1);
    yearBe.value = String(now.getFullYear() + 543);
    if (props.withTime) {
        hour.value = String(now.getHours()).padStart(2, '0');
        minute.value = String(now.getMinutes()).padStart(2, '0');
    }
    emitUpdated();
};

const clearDate = () => {
    day.value = '';
    month.value = '';
    yearBe.value = '';
    hour.value = '00';
    minute.value = '00';
    emit('update:modelValue', '');
};

const thaiPreview = computed(() => {
    if (!props.modelValue) return '';
    const dateLabel = formatThaiDate(props.modelValue);
    if (!dateLabel) return '';
    if (props.withTime) {
        const match = String(props.modelValue).match(/[T\s](\d{2}):(\d{2})/);
        if (match) {
            return `${dateLabel} เวลา ${match[1]}:${match[2]} น.`;
        }
    }
    return dateLabel;
});
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
            <!-- วัน -->
            <select
                v-model="day"
                @change="emitUpdated"
                :required="required"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 pl-2.5 pr-7"
            >
                <option value="">วัน</option>
                <option v-for="d in daysInSelectedMonth" :key="d" :value="String(d)">
                    {{ d }}
                </option>
            </select>

            <!-- เดือนภาษาไทย -->
            <select
                v-model="month"
                @change="emitUpdated"
                :required="required"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 pl-2.5 pr-8 min-w-[130px]"
            >
                <option value="">เดือน</option>
                <option v-for="(mName, idx) in THAI_MONTHS" :key="mName" :value="String(idx + 1)">
                    {{ mName }}
                </option>
            </select>

            <!-- ปี พ.ศ. -->
            <select
                v-model="yearBe"
                @change="emitUpdated"
                :required="required"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 pl-2.5 pr-8"
            >
                <option value="">พ.ศ.</option>
                <option v-for="y in yearOptions" :key="y" :value="String(y)">
                    {{ y }}
                </option>
            </select>

            <!-- เวลา (กรณี withTime = true) -->
            <template v-if="withTime">
                <span class="text-xs font-semibold text-gray-500">เวลา</span>
                <select
                    v-model="hour"
                    @change="emitUpdated"
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 pl-2 pr-7"
                >
                    <option v-for="h in 24" :key="h - 1" :value="String(h - 1).padStart(2, '0')">
                        {{ String(h - 1).padStart(2, '0') }}
                    </option>
                </select>
                <span class="text-gray-500 font-bold">:</span>
                <select
                    v-model="minute"
                    @change="emitUpdated"
                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-2 pl-2 pr-7"
                >
                    <option v-for="m in 60" :key="m - 1" :value="String(m - 1).padStart(2, '0')">
                        {{ String(m - 1).padStart(2, '0') }}
                    </option>
                </select>
                <span class="text-xs text-gray-500">น.</span>
            </template>

            <!-- ปุ่มด่วน -->
            <button
                type="button"
                @click="setToday"
                class="px-2.5 py-2 rounded-md bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold transition cursor-pointer"
            >
                วันนี้
            </button>
            <button
                v-if="clearable && modelValue"
                type="button"
                @click="clearDate"
                class="px-2.5 py-2 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition cursor-pointer"
            >
                ล้าง
            </button>
        </div>

        <div v-if="thaiPreview" class="text-xs font-semibold text-indigo-700">
            📅 {{ thaiPreview }}
        </div>
    </div>
</template>
