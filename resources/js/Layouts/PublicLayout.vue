<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Navigation from '@/Components/Navigation.vue';
import Footer from '@/Components/Footer.vue';
import FloatingContactButton from '@/Components/FloatingContactButton.vue';

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const dismissedRetentionBanner = ref(false);

const customer = computed(() => page.props.auth?.customer || null);

// แสดงแบนเนอร์เตือนต่ออายุ VIP เฉพาะลูกค้าที่:
// 1. เคยเป็น VIP แต่หมดอายุแล้ว (is_vip_expired) หรือ เป็น VIP ที่เหลือวันใช้งาน <= 3 วัน
// 2. ยังไม่ได้ส่งสลิปรออนุมัติอยู่ (has_pending_vip_request === false)
// 3. ไม่ได้อยู่หน้า /request-vip อยู่แล้ว
const showVipRetentionBanner = computed(() => {
    if (!page.props.siteSettings?.vip_enabled) return false;
    if (dismissedRetentionBanner.value) return false;
    const c = customer.value;
    if (!c || c.has_pending_vip_request) return false;
    if (typeof route === 'function' && route().current('vip-request.*')) return false;

    return Boolean(c.is_vip_expired || (c.is_vip && c.vip_days_left > 0 && c.vip_days_left <= 3));
});

const formatThaiShortDate = (iso) => {
    if (!iso) return '';
    try {
        return new Date(iso).toLocaleDateString('th-TH', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
        });
    } catch {
        return '';
    }
};
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-red-50 to-white flex flex-col">
        <!-- Navigation -->
        <Navigation :can-login="canLogin" :can-register="canRegister" />

        <!-- Main Content -->
        <main class="pt-20 flex-grow">
            <!-- แบนเนอร์แจ้งเตือนลูกค้าเก่าเมื่อ VIP หมดอายุแล้ว หรือใกล้หมดอายุ (<= 3 วัน) -->
            <div
                v-if="showVipRetentionBanner"
                :class="[
                    'border-b shadow-sm transition-all',
                    customer?.is_vip_expired
                        ? 'bg-gradient-to-r from-red-700 via-red-600 to-amber-600 text-white border-red-800'
                        : 'bg-gradient-to-r from-amber-400 via-yellow-400 to-amber-500 text-gray-950 border-amber-500',
                ]"
            >
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-col sm:flex-row items-center justify-between gap-2.5 text-xs sm:text-sm">
                    <div class="flex items-center gap-2.5 text-center sm:text-left">
                        <span
                            :class="[
                                'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold shrink-0',
                                customer?.is_vip_expired ? 'bg-yellow-300 text-gray-950' : 'bg-red-600 text-white',
                            ]"
                        >
                            {{ customer?.is_vip_expired ? 'VIP หมดอายุแล้ว' : `VIP เหลือ ${customer?.vip_days_left} วัน` }}
                        </span>
                        <span class="font-bold">
                            <template v-if="customer?.is_vip_expired">
                                สวัสดีคุณ {{ customer.name }} สิทธิ์สมาชิก VIP ของคุณหมดอายุแล้ว
                                <span v-if="customer.vip_expired_at" class="opacity-90 font-normal">
                                    (เมื่อ {{ formatThaiShortDate(customer.vip_expired_at) }})
                                </span>
                                — ต่ออายุวันนี้เพื่อเปิดดูเลขเด็ดสำนัก VIP และเลขฝัน 3 ตัวตรงงวดใหม่ทันที!
                            </template>
                            <template v-else>
                                สวัสดีคุณ {{ customer.name }} สิทธิ์ VIP ของคุณกำลังจะหมดอายุในอีก {{ customer.vip_days_left }} วัน — สามารถต่ออายุล่วงหน้าได้ทันทีโดยระบบจะบวกวันเพิ่มจากวันหมดอายุเดิมให้ครบทุกวันครับ
                            </template>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <Link
                            :href="route('vip-request.create')"
                            :class="[
                                'px-4 py-1.5 rounded-xl font-extrabold text-xs shadow transition',
                                customer?.is_vip_expired
                                    ? 'bg-yellow-400 hover:bg-yellow-300 text-gray-950'
                                    : 'bg-gray-950 hover:bg-gray-800 text-yellow-300',
                            ]"
                        >
                            ต่ออายุ VIP ทันที →
                        </Link>
                        <button
                            type="button"
                            @click="dismissedRetentionBanner = true"
                            class="p-1 rounded-lg opacity-75 hover:opacity-100 transition"
                            title="ปิดแถบแจ้งเตือนชั่วคราว"
                        >
                            ✕
                        </button>
                    </div>
                </div>
            </div>

            <slot />
        </main>

        <!-- Footer -->
        <Footer />

        <!-- ปุ่มลอยติดต่อแอดมิน / ลงโฆษณาทาง LINE -->
        <FloatingContactButton />
    </div>
</template>

