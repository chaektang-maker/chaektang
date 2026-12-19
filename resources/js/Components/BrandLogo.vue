<script setup>
defineProps({
    dark: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md', // sm, md, lg
    },
});
</script>

<template>
    <div class="inline-flex items-center gap-2.5 select-none">
        <div
            :class="[
                'rounded-xl bg-gradient-to-br from-stone-950 via-red-950 to-stone-950 border-2 border-amber-500/80 shadow-md flex items-center justify-center shrink-0 relative overflow-hidden',
                size === 'lg' ? 'w-14 h-14' : size === 'sm' ? 'w-9 h-9' : 'w-11 h-11',
            ]"
        >
            <span
                :class="[
                    'font-black leading-none bg-gradient-to-b from-amber-200 via-amber-400 to-amber-600 bg-clip-text text-transparent',
                    size === 'lg' ? 'text-3xl' : size === 'sm' ? 'text-xl' : 'text-2xl',
                ]"
            >
                จ
            </span>
        </div>
        <div class="leading-tight">
            <div
                :class="[
                    'font-extrabold tracking-tight flex items-baseline',
                    size === 'lg' ? 'text-3xl' : size === 'sm' ? 'text-xl' : 'text-2xl',
                ]"
            >
                <span :class="dark ? 'text-amber-400' : 'text-red-700'">จิต</span>
                <span :class="dark ? 'text-white' : 'text-stone-900'">ตัง</span>
            </div>
            <div
                :class="[
                    'text-[10px] font-bold tracking-[0.18em] uppercase',
                    dark ? 'text-stone-400' : 'text-amber-700',
                ]"
            >
                JITTANG.COM
            </div>
        </div>
    </div>
</template>
