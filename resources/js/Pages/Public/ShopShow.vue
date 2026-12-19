<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    platform: {
        type: Object,
        required: true,
    },
    products: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ q: '' }),
    },
    otherPlatforms: {
        type: Array,
        default: () => [],
    },
});

const search = ref(props.filters?.q || '');

const submitSearch = () => {
    router.get(
        route('shops.show', props.platform.id),
        search.value.trim() ? { q: search.value.trim() } : {},
        { preserveState: true, replace: true }
    );
};

const clearSearch = () => {
    search.value = '';
    router.get(route('shops.show', props.platform.id), {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head>
        <title>สินค้าและรายการแนะนำจาก {{ platform.name }} - จิตตัง</title>
        <meta
            name="description"
            :content="`รวมสินค้า วัตถุมงคล เบอร์มงคล หรือป้ายทะเบียนแนะนำทั้งหมดจาก ${platform.name} บนเว็บไซต์จิตตัง`"
        />
    </Head>

    <PublicLayout>
        <div class="bg-stone-100 min-h-screen pb-16">
            <!-- Hero Header -->
            <section class="bg-gradient-to-b from-stone-950 via-neutral-900 to-stone-900 text-white border-b-2 border-amber-600/50 py-10">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-white p-2 border-2 border-amber-500/60 shadow-lg flex items-center justify-center shrink-0">
                                <img
                                    v-if="platform.logo_url"
                                    :src="platform.logo_url"
                                    :alt="platform.name"
                                    class="w-full h-full object-contain"
                                />
                                <span v-else class="text-2xl font-black text-stone-800">
                                    {{ platform.name?.charAt(0) }}
                                </span>
                            </div>
                            <div>
                                <div class="text-xs font-bold uppercase tracking-wider text-amber-400">
                                    ร้านค้าและผู้สนับสนุนอย่างเป็นทางการ
                                </div>
                                <h1 class="text-2xl sm:text-4xl font-bold text-white mt-0.5">
                                    {{ platform.name }}
                                </h1>
                                <p class="text-sm sm:text-base text-stone-300 mt-1">
                                    รวมรายการแนะนำทั้งหมด {{ products.total || 0 }} รายการ
                                </p>
                            </div>
                        </div>

                        <!-- Search Form -->
                        <form @submit.prevent="submitSearch" class="flex gap-2 w-full md:w-auto md:min-w-[320px]">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="ค้นหารายการในร้านนี้..."
                                class="flex-1 rounded-xl border border-stone-600 bg-stone-800 text-white placeholder-stone-400 px-4 py-2.5 text-sm focus:border-amber-400 focus:ring-amber-400"
                            />
                            <button
                                type="submit"
                                class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-stone-950 font-bold text-sm transition shrink-0"
                            >
                                ค้นหา
                            </button>
                            <button
                                v-if="filters?.q"
                                type="button"
                                @click="clearSearch"
                                class="px-3 py-2.5 rounded-xl bg-stone-700 hover:bg-stone-600 text-stone-200 font-semibold text-sm transition shrink-0"
                            >
                                ล้าง
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-10">
                <!-- Products Grid -->
                <div v-if="products.data?.length" class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                    <a
                        v-for="product in products.data"
                        :key="product.id"
                        :href="product.affiliate_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-xs hover:shadow-lg hover:border-amber-500/70 transition-all flex flex-col"
                    >
                        <div class="aspect-square bg-stone-50 overflow-hidden">
                            <img
                                v-if="product.image_url"
                                :src="product.image_url"
                                :alt="product.title"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                            <div v-else class="w-full h-full flex items-center justify-center text-stone-400 text-sm font-semibold">
                                {{ platform.name }}
                            </div>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-between">
                            <div>
                                <h2 class="font-bold text-stone-900 text-base line-clamp-2 group-hover:text-red-800 transition-colors">
                                    {{ product.title }}
                                </h2>
                                <p v-if="product.description" class="text-sm text-stone-600 mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ product.description }}
                                </p>
                            </div>
                            <span class="inline-block mt-3 text-sm text-red-800 font-bold">
                                ดูรายละเอียด / ติดต่อร้าน →
                            </span>
                        </div>
                    </a>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-white rounded-2xl border border-stone-200 p-12 text-center space-y-3">
                    <h2 class="text-xl font-bold text-stone-800">ไม่พบรายการสินค้าที่ค้นหา</h2>
                    <p class="text-sm text-stone-500">ลองเปลี่ยนคำค้นหา หรือดูรายการทั้งหมดของร้านนี้</p>
                    <button
                        v-if="filters?.q"
                        type="button"
                        @click="clearSearch"
                        class="px-5 py-2.5 rounded-xl bg-stone-900 text-amber-300 font-bold text-sm"
                    >
                        แสดงทุกรายการในร้าน
                    </button>
                </div>

                <!-- Pagination -->
                <div v-if="products.links?.length > 3" class="flex flex-wrap items-center justify-center gap-1.5">
                    <template v-for="(link, idx) in products.links" :key="`${idx}-${link.label}`">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="px-3.5 py-2 rounded-lg border text-sm font-semibold transition"
                            :class="link.active
                                ? 'bg-stone-900 text-amber-300 border-stone-900'
                                : 'bg-white text-stone-700 border-stone-300 hover:bg-stone-50'"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="px-3.5 py-2 rounded-lg border text-sm font-semibold bg-stone-100 text-stone-400 border-stone-200 cursor-not-allowed select-none"
                            v-html="link.label"
                        />
                    </template>
                </div>

                <!-- Other Partner Platforms -->
                <div v-if="otherPlatforms.length" class="pt-6 border-t border-stone-200 space-y-4">
                    <h3 class="text-lg font-bold text-stone-900">ร้านค้าและแพลตฟอร์มพันธมิตรอื่นๆ</h3>
                    <div class="flex flex-wrap gap-3">
                        <Link
                            v-for="op in otherPlatforms"
                            :key="op.id"
                            :href="route('shops.show', op.id)"
                            class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-white border border-stone-200 hover:border-amber-500 shadow-xs transition"
                        >
                            <img
                                v-if="op.logo_url"
                                :src="op.logo_url"
                                :alt="op.name"
                                class="w-6 h-6 object-contain rounded"
                            />
                            <span class="font-bold text-sm text-stone-800">{{ op.name }}</span>
                            <span class="text-xs text-stone-500">({{ op.products_count }})</span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
