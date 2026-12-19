<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    platforms: Array,
    pageOptions: {
        type: Object,
        default: () => ({}),
    },
});

const shortPageLabel = (key) => {
    const map = {
        home: 'หน้าแรก',
        phone_analyzer: 'เบอร์มงคล',
        license_plate_analyzer: 'ป้ายทะเบียน',
        house_number_analyzer: 'บ้านเลขที่',
        dream_interpretation: 'ทำนายฝัน',
        blog: 'บทความ',
    };
    return map[key] || key;
};

const destroy = (id, name) => {
    if (!confirm(`ยืนยันลบแพลตฟอร์ม "${name}"? สินค้าในแพลตฟอร์มนี้จะถูกลบด้วย`)) return;
    router.delete(route('backoffice.platforms.destroy', id));
};
</script>

<template>
    <Head title="จัดการแพลตฟอร์ม" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    จัดการแพลตฟอร์ม
                </h2>
                <div class="flex items-center gap-2">
                    <Link
                        :href="route('backoffice.marketing-guide.index')"
                        class="inline-flex items-center px-3.5 py-2 rounded-md bg-amber-50 border border-amber-300 text-amber-900 hover:bg-amber-100 text-xs font-bold transition"
                    >
                        📘 คู่มือการตลาด (1 SKU)
                    </Link>
                    <Link :href="route('backoffice.platforms.create')">
                        <PrimaryButton>+ เพิ่มแพลตฟอร์ม</PrimaryButton>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <div v-if="platforms.length === 0" class="text-center py-8 text-gray-500">
                            ยังไม่มีแพลตฟอร์ม — เพิ่มแพลตฟอร์มก่อน แล้วค่อยเพิ่มสินค้าวัตถุมงคลในแต่ละแพลตฟอร์ม
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            ชื่อ
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Slug
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            ลำดับ
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            หน้าแสดงผล
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            สินค้า
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            ยอดคลิกรวม
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            แสดง
                                        </th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            จัดการ
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="p in platforms" :key="p.id">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <img
                                                    v-if="p.logo_url"
                                                    :src="p.logo_url"
                                                    :alt="p.name"
                                                    class="h-8 w-8 rounded object-contain"
                                                />
                                                <span class="text-sm font-medium text-gray-900">{{ p.name }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ p.slug || '—' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ p.sort_order }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <div v-if="p.display_pages?.length" class="flex flex-wrap gap-1 max-w-xs">
                                                <span
                                                    v-for="pk in p.display_pages"
                                                    :key="pk"
                                                    class="px-2 py-0.5 text-[11px] font-semibold rounded bg-indigo-50 text-indigo-700 border border-indigo-200"
                                                >
                                                    {{ shortPageLabel(pk) }}
                                                </span>
                                            </div>
                                            <span v-else class="text-xs text-gray-400">ไม่ได้เลือกหน้า</span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <Link
                                                :href="route('backoffice.affiliate-products.index', { platform_id: p.id })"
                                                class="text-indigo-600 hover:text-indigo-800 font-medium"
                                            >
                                                {{ p.affiliate_products_count }} รายการ
                                            </Link>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                                {{ (p.total_clicks || 0).toLocaleString() }} คลิก
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                :class="p.is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600'"
                                                class="px-2 py-1 text-xs font-semibold rounded-full"
                                            >
                                                {{ p.is_active ? 'เปิด' : 'ปิด' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                            <a
                                                :href="route('shops.show', p.id)"
                                                target="_blank"
                                                class="text-emerald-600 hover:text-emerald-800"
                                            >
                                                หน้าร้าน
                                            </a>
                                            <Link
                                                :href="route('backoffice.platforms.edit', p.id)"
                                                class="text-indigo-600 hover:text-indigo-800"
                                            >
                                                แก้ไข
                                            </Link>
                                            <button
                                                @click="destroy(p.id, p.name)"
                                                class="text-red-600 hover:text-red-800"
                                            >
                                                ลบ
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
