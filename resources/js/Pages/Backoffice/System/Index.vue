<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    systemInfo: {
        type: Object,
        default: () => ({}),
    },
    contactSettings: {
        type: Object,
        default: () => ({}),
    },
    recentLogs: {
        type: String,
        default: '',
    },
    commandResult: {
        type: Object,
        default: null,
    },
});

const contactForm = useForm({
    line_id: props.contactSettings?.line_id || '',
    line_url: props.contactSettings?.line_url || '',
    phone: props.contactSettings?.phone || '',
    email: props.contactSettings?.email || '',
    facebook_url: props.contactSettings?.facebook_url || '',
    tiktok_url: props.contactSettings?.tiktok_url || '',
    footer_description: props.contactSettings?.footer_description || '',
    footer_disclaimer: props.contactSettings?.footer_disclaimer || '',
});

const saveContactSettings = () => {
    contactForm.post(route('backoffice.system.contact'), {
        preserveScroll: true,
    });
};

const page = usePage();
const runningAction = ref('');

const runCommand = (action, confirmMessage = '') => {
    if (runningAction.value) return;
    if (confirmMessage && !confirm(confirmMessage)) {
        return;
    }

    runningAction.value = action;
    router.post(
        route('backoffice.system.run'),
        { action },
        {
            preserveScroll: true,
            onFinish: () => {
                runningAction.value = '';
            },
        }
    );
};
</script>

<template>
    <Head title="เครื่องมือระบบ & บำรุงรักษา (System Tools)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold leading-tight text-gray-900">
                        ⚙️ เครื่องมือจัดการระบบ & บำรุงรักษา (Production Tools)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        กดรันคำสั่ง Clear Cache, Clear Config, Migrate ฐานข้อมูล และ Build Frontend ได้ในคลิกเดียวโดยไม่ต้องพิมพ์ Command
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Success -->
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-2xl bg-emerald-50 border-2 border-emerald-400 p-4 text-emerald-900 font-bold text-sm shadow-xs"
                >
                    ✓ {{ page.props.flash.success }}
                </div>

                <!-- 1. กล่องแสดงผลลัพธ์ของคำสั่งล่าสุด (Console Output) -->
                <div
                    v-if="commandResult || page.props.flash?.command_result"
                    class="rounded-2xl bg-slate-900 text-slate-100 border-2 shadow-xl overflow-hidden"
                    :class="(commandResult?.success ?? true) ? 'border-emerald-500' : 'border-amber-500'"
                >
                    <div class="px-5 py-3 bg-slate-800 border-b border-slate-700 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-3 h-3 rounded-full"
                                :class="(commandResult?.success ?? true) ? 'bg-emerald-400' : 'bg-amber-400'"
                            ></span>
                            <span class="font-extrabold text-sm text-white">
                                ผลลัพธ์คำสั่ง: {{ commandResult?.title }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-400">
                            เวลาที่รัน: {{ commandResult?.executed_at }}
                        </span>
                    </div>
                    <pre class="p-5 text-xs sm:text-sm font-mono text-emerald-300 whitespace-pre-wrap overflow-x-auto max-h-96 leading-relaxed">{{ commandResult?.output }}</pre>
                </div>

                <!-- 0. สวิตช์เปิด/ปิดโหมด VIP (1-Click Feature Toggle) -->
                <div
                    :class="[
                        'rounded-2xl p-6 shadow-sm border-2 flex flex-col md:flex-row md:items-center justify-between gap-4 transition-colors',
                        systemInfo.vip_enabled
                            ? 'bg-amber-50 border-amber-400'
                            : 'bg-emerald-50 border-emerald-400',
                    ]"
                >
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="[
                                    'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold',
                                    systemInfo.vip_enabled
                                        ? 'bg-amber-500 text-gray-950'
                                        : 'bg-emerald-600 text-white',
                                ]"
                            >
                                {{ systemInfo.vip_enabled ? '👑 โหมด VIP: เปิดใช้งานอยู่' : '🎁 โหมดเปิดฟรี 100%: ปิดการล็อก VIP อยู่' }}
                            </span>
                            <span class="text-xs font-semibold text-gray-600">
                                (กดสลับได้ตลอดเวลาโดยไม่ต้องแก้โค้ด)
                            </span>
                        </div>
                        <h3 class="text-lg font-extrabold text-gray-900">
                            สวิตช์เปิด / ปิด ระบบสมาชิก VIP หน้าเว็บไซต์
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-700 leading-relaxed max-w-3xl">
                            <template v-if="systemInfo.vip_enabled">
                                ขณะนี้ระบบกำลัง <strong>ล็อกเลขอันดับ 1 / สำนัก VIP / เลขฝัน 3 ตัวตรง</strong> และแสดงปุ่ม "สมัคร VIP" บนหน้าเว็บ — หากต้องการเปิดให้ทุกคนใช้งานฟรีทั้งหมด กดปิดโหมด VIP ได้ทันที
                            </template>
                            <template v-else>
                                ขณะนี้เว็บไซต์ <strong>เปิดให้ทุกคนดูฟรีทั้งหมด 100%</strong> (ปลดล็อกเลขชนอันดับ 1, เลขทุกสำนัก, ทำนายฝัน 3 ตัวตรง และซ่อนปุ่ม/แบนเนอร์สมัคร VIP ออกทั้งหมด) — วันไหนอยากเปิดกลับมาขาย VIP ค่อยมากดเปิดใหม่ได้ทันที
                            </template>
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="Boolean(runningAction)"
                        @click="runCommand('toggle_vip')"
                        :class="[
                            'shrink-0 px-6 py-3.5 rounded-xl font-extrabold text-sm shadow-md transition disabled:opacity-50',
                            systemInfo.vip_enabled
                                ? 'bg-emerald-600 hover:bg-emerald-700 text-white'
                                : 'bg-gray-900 hover:bg-gray-800 text-yellow-300 border border-yellow-400',
                        ]"
                    >
                        <span v-if="runningAction === 'toggle_vip'">กำลังบันทึกการตั้งค่า...</span>
                        <span v-else-if="systemInfo.vip_enabled">🎁 กดปิดโหมด VIP (เปิดฟรีทั้งหมด)</span>
                        <span v-else>👑 กดเปิดโหมด VIP กลับมาใช้งาน</span>
                    </button>
                </div>

                <!-- 1.5 ตั้งค่าข้อมูลติดต่อ & Footer หน้าเว็บไซต์ -->
                <div class="bg-white rounded-2xl shadow-sm border-2 border-indigo-200 overflow-hidden">
                    <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                📞 ตั้งค่าข้อมูลติดต่อ & Footer หน้าเว็บไซต์ (Site Config)
                            </h3>
                            <p class="text-xs text-indigo-900 mt-0.5">
                                แก้ไขทีเดียวอัปเดตพร้อมกันทั้ง <strong>Footer ทุกหน้า</strong>, <strong>ปุ่มแชทลอยมุมขวาล่าง</strong>, และ <strong>หน้าลงโฆษณา (/advertise)</strong> โดยไม่ต้องแก้ไฟล์ `.env`
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="saveContactSettings" class="p-6 space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">LINE Official ID (ชื่อแสดงผล)</label>
                                <input
                                    v-model="contactForm.line_id"
                                    type="text"
                                    placeholder="เช่น @jittang"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.line_id" class="text-xs text-red-600 mt-1">{{ contactForm.errors.line_id }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">ลิงก์แอด LINE OA (URL)</label>
                                <input
                                    v-model="contactForm.line_url"
                                    type="url"
                                    placeholder="เช่น https://lin.ee/xxxxxxx"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.line_url" class="text-xs text-red-600 mt-1">{{ contactForm.errors.line_url }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">เบอร์โทรศัพท์ติดต่อ</label>
                                <input
                                    v-model="contactForm.phone"
                                    type="text"
                                    placeholder="เช่น 08x-xxx-xxxx"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.phone" class="text-xs text-red-600 mt-1">{{ contactForm.errors.phone }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">อีเมลติดต่อ</label>
                                <input
                                    v-model="contactForm.email"
                                    type="email"
                                    placeholder="เช่น contact@jittang.com"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.email" class="text-xs text-red-600 mt-1">{{ contactForm.errors.email }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">ลิงก์เพจ Facebook (ไม่บังคับ)</label>
                                <input
                                    v-model="contactForm.facebook_url"
                                    type="url"
                                    placeholder="https://www.facebook.com/..."
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.facebook_url" class="text-xs text-red-600 mt-1">{{ contactForm.errors.facebook_url }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">ลิงก์ช่อง TikTok (ไม่บังคับ)</label>
                                <input
                                    v-model="contactForm.tiktok_url"
                                    type="url"
                                    placeholder="https://www.tiktok.com/@..."
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p v-if="contactForm.errors.tiktok_url" class="text-xs text-red-600 mt-1">{{ contactForm.errors.tiktok_url }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">คำอธิบายแบรนด์ใต้โลโก้ (Footer)</label>
                                <textarea
                                    v-model="contactForm.footer_description"
                                    rows="3"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                ></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">ข้อความข้อตกลงและคำเตือน (Disclaimer ท้ายเว็บ)</label>
                                <textarea
                                    v-model="contactForm.footer_disclaimer"
                                    rows="3"
                                    class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                                ></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end">
                            <button
                                type="submit"
                                :disabled="contactForm.processing"
                                class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white font-extrabold text-sm shadow transition cursor-pointer"
                            >
                                {{ contactForm.processing ? 'กำลังบันทึก...' : '💾 บันทึกข้อมูลติดต่อ & Footer' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 2. ปุ่มคำสั่งหลัก 1-Click (Clear Cache / Clear Config / Migrate / NPM Build) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <!-- การ์ดที่ 1: Clear Cache ทั้งระบบ -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-emerald-200 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                                <span>ใช้บ่อยที่สุด • ปลอดภัย 100%</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                1. ล้าง Cache ทั้งระบบ (Clear All Cache)
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                รันคำสั่ง <code class="bg-gray-100 px-1.5 py-0.5 rounded text-red-600 font-bold">cache:clear</code>,
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded text-red-600 font-bold">config:clear</code>,
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded text-red-600 font-bold">route:clear</code> และ
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded text-red-600 font-bold">view:clear</code> พร้อมกันในคลิกเดียว
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('clear_cache')"
                            class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'clear_cache'">กำลังล้าง Cache ทั้งหมด...</span>
                            <span v-else>🧹 กดล้าง Cache ทั้งระบบ</span>
                        </button>
                    </div>

                    <!-- การ์ดที่ 2: Clear Config & Route (หลังแก้ไฟล์ .env) -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-blue-200 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-extrabold">
                                <span>ใช้หลังแก้ไฟล์ .env</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                2. รีโหลดค่า Config (.env) & Route
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                รันคำสั่ง <code class="bg-gray-100 px-1.5 py-0.5 rounded text-blue-700 font-bold">php artisan config:clear</code> และ
                                <code class="bg-gray-100 px-1.5 py-0.5 rounded text-blue-700 font-bold">route:clear</code> เพื่อให้ค่าใหม่ในไฟล์ <code>.env</code> มีผลทันที
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('clear_config')"
                            class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm shadow transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'clear_config'">กำลังรีโหลด Config...</span>
                            <span v-else>🔄 กด Clear Config & Route</span>
                        </button>
                    </div>

                    <!-- การ์ดที่ 3: php artisan migrate -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-indigo-200 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-800 text-xs font-extrabold">
                                    <span>อัปเดตตารางฐานข้อมูล</span>
                                </span>
                                <span
                                    v-if="systemInfo.pending_migrations_count > 0"
                                    class="px-2.5 py-0.5 rounded-full bg-red-600 text-white text-xs font-extrabold"
                                >
                                    รออัปเดต {{ systemInfo.pending_migrations_count }} รายการ
                                </span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                3. รัน Migrate ฐานข้อมูล
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                รันคำสั่ง <code class="bg-gray-100 px-1.5 py-0.5 rounded text-indigo-700 font-bold">php artisan migrate --force</code>
                                เพื่อสร้างหรืออัปเดตตารางใหม่โดยไม่ลบข้อมูลเก่า
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('migrate', 'ยืนยันการรัน php artisan migrate เพื่ออัปเดตโครงสร้างฐานข้อมูลใช่หรือไม่?')"
                            class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-sm shadow transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'migrate'">กำลังรัน Migrate ฐานข้อมูล...</span>
                            <span v-else>🗄️ กดรัน php artisan migrate</span>
                        </button>
                    </div>

                    <!-- การ์ดที่ 4: npm run build -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-amber-300 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold">
                                    <span>Build หน้าบ้าน (Vite / Vue)</span>
                                </span>
                                <span v-if="systemInfo.last_build_time" class="text-[11px] text-gray-500 font-medium">
                                    ล่าสุด: {{ systemInfo.last_build_time }}
                                </span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                4. รัน Build Frontend (npm run build)
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                สั่งรัน <code class="bg-gray-100 px-1.5 py-0.5 rounded text-amber-800 font-bold">npm run build</code> บนเซิร์ฟเวอร์ (ใช้เวลาประมาณ 10–30 วินาที สำหรับเซิร์ฟเวอร์ที่ติดตั้ง Node.js ไว้)
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('npm_build', 'ยืนยันการรัน npm run build? (ระบบจะใช้เวลาประมวลผลประมาณ 10-30 วินาที)')"
                            class="w-full py-3 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-gray-950 font-extrabold text-sm shadow transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'npm_build'">⏳ กำลัง Build Frontend (กรุณารอ 10-30 วินาที)...</span>
                            <span v-else>⚡ กดรัน npm run build</span>
                        </button>
                    </div>

                    <!-- การ์ดที่ 5: เชื่อมโฟลเดอร์รูปภาพ storage:link -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-extrabold">
                                <span>จัดการระบบไฟล์รูปภาพ</span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                5. เชื่อมลิงก์รูปภาพ (storage:link)
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                รันคำสั่ง <code class="bg-gray-100 px-1.5 py-0.5 rounded text-gray-800 font-bold">php artisan storage:link</code> เพื่อให้แสดงรูปสลิป VIP, รูปบทความ และรูปสินค้าสายมูได้ครบถ้วน
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('storage_link')"
                            class="w-full py-3 px-4 rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-extrabold text-sm shadow transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'storage_link'">กำลังเชื่อมโฟลเดอร์รูปภาพ...</span>
                            <span v-else>🖼️ กดรัน storage:link</span>
                        </button>
                    </div>

                    <!-- การ์ดที่ 6: ล้างไฟล์ Log -->
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-200 flex flex-col justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-extrabold">
                                    <span>ขนาดไฟล์ Log: {{ systemInfo.log_file_size }}</span>
                                </span>
                            </div>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                6. ล้างประวัติไฟล์ Log (laravel.log)
                            </h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ล้างข้อความเก่าในไฟล์ <code>storage/logs/laravel.log</code> เพื่อประหยัดพื้นที่เซิร์ฟเวอร์และดู Log ใหม่ได้ง่ายขึ้น
                            </p>
                        </div>

                        <button
                            type="button"
                            :disabled="Boolean(runningAction)"
                            @click="runCommand('clear_logs', 'ยืนยันการล้างข้อมูลในไฟล์ laravel.log ทั้งหมดใช่หรือไม่?')"
                            class="w-full py-3 px-4 rounded-xl bg-white hover:bg-rose-50 text-rose-700 border-2 border-rose-200 font-extrabold text-sm transition disabled:opacity-50"
                        >
                            <span v-if="runningAction === 'clear_logs'">กำลังล้างไฟล์ Log...</span>
                            <span v-else>🗑️ ล้างไฟล์ Error Log</span>
                        </button>
                    </div>
                </div>

                <!-- 3. ตารางตรวจสุขภาพระบบ (System Health Check) -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-base font-extrabold text-gray-900 mb-4">
                        สถานะความพร้อมของเซิร์ฟเวอร์ (Production Health Check)
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">PHP / Laravel</div>
                            <div class="font-extrabold text-gray-900 mt-1">
                                PHP {{ systemInfo.php_version }}
                            </div>
                            <div class="text-[11px] text-gray-500">Laravel {{ systemInfo.laravel_version }}</div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">โหมดแสดง Error (APP_DEBUG)</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="systemInfo.app_debug ? 'text-amber-600' : 'text-emerald-600'"
                            >
                                {{ systemInfo.app_debug ? 'เปิด Debug อยู่' : '✓ ปิด Debug (ปลอดภัย)' }}
                            </div>
                            <div class="text-[11px] text-gray-500">ENV: {{ systemInfo.app_env }}</div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">ฐานข้อมูล MySQL</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="systemInfo.db_connected ? 'text-emerald-600' : 'text-red-600'"
                            >
                                {{ systemInfo.db_connected ? '✓ เชื่อมต่อปกติ' : '✗ เชื่อมต่อไม่ได้' }}
                            </div>
                            <div class="text-[11px] text-gray-500 truncate">DB: {{ systemInfo.db_name }}</div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">สถานะ Migration</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="systemInfo.pending_migrations_count === 0 ? 'text-emerald-600' : 'text-amber-600'"
                            >
                                {{ systemInfo.pending_migrations_count === 0 ? '✓ อัปเดตครบทุกตาราง' : `ค้าง ${systemInfo.pending_migrations_count} รายการ` }}
                            </div>
                            <div class="text-[11px] text-gray-500">ตารางฐานข้อมูล</div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">ไฟล์ Build หน้าบ้าน</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="systemInfo.manifest_exists ? 'text-emerald-600' : 'text-red-600'"
                            >
                                {{ systemInfo.manifest_exists ? '✓ พร้อมใช้งาน' : '✗ ยังไม่ได้ Build' }}
                            </div>
                            <div class="text-[11px] text-gray-500 truncate">{{ systemInfo.last_build_time || '-' }}</div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="text-gray-500">แจ้งเตือน Telegram</div>
                            <div
                                class="font-extrabold mt-1"
                                :class="systemInfo.telegram_configured ? 'text-emerald-600' : 'text-amber-600'"
                            >
                                {{ systemInfo.telegram_configured ? '✓ เชื่อมต่อแล้ว' : 'ยังไม่ใส่ Token ใน .env' }}
                            </div>
                            <div class="text-[11px] text-gray-500">แจ้งเตือนสลิป VIP</div>
                        </div>
                    </div>
                </div>

                <!-- 4. บันทึก Log ล่าสุดของระบบ (50 บรรทัดสุดท้าย) -->
                <details class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                    <summary class="px-6 py-4 cursor-pointer font-extrabold text-sm text-gray-800 hover:bg-gray-50 flex items-center justify-between">
                        <span>📋 ดูบันทึก System Log ล่าสุด (storage/logs/laravel.log — 50 บรรทัดสุดท้าย)</span>
                        <span class="text-xs font-medium text-indigo-600">คลิกเพื่อเปิด/ปิด</span>
                    </summary>
                    <div class="p-4 bg-slate-950 text-slate-200">
                        <pre v-if="recentLogs" class="text-xs font-mono whitespace-pre-wrap overflow-x-auto max-h-96 leading-relaxed">{{ recentLogs }}</pre>
                        <div v-else class="text-xs text-slate-400 py-4 text-center">
                            ไม่มีบันทึกข้อผิดพลาดในไฟล์ laravel.log (ระบบทำงานปกติ)
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
