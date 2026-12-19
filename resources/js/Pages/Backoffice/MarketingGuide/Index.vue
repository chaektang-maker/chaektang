<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="คู่มือการตลาด & สปอนเซอร์ (แยกประเภทสินค้า 1 SKU)" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold leading-tight text-gray-900">
                        📘 คู่มือการตลาด & การลงสินค้าสปอนเซอร์ (เตือนความจำแอดมิน)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        แนวทางแยกวิธีลงสินค้าแบบ 1 SKU หลายชิ้น (Affiliate ทั่วไป) กับ 1 SKU 1 ชิ้น (เบอร์มงคล / ป้ายทะเบียน) เพื่อไม่ให้เจอปัญหาสินค้าหมด
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('backoffice.platforms.create')"
                        class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition"
                    >
                        + เพิ่มแพลตฟอร์ม/ร้านสปอนเซอร์
                    </Link>
                    <Link
                        :href="route('backoffice.affiliate-products.create')"
                        class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-yellow-300 text-xs font-bold shadow-xs transition"
                    >
                        + เพิ่มการ์ดสินค้า
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- 1. เปรียบเทียบ 2 ประเภทสินค้า -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- ประเภทที่ 1: 1 SKU หลายชิ้น -->
                    <div class="bg-white rounded-2xl shadow-sm border-2 border-emerald-200 overflow-hidden flex flex-col">
                        <div class="bg-emerald-50 px-6 py-4 border-b border-emerald-200">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-xs font-bold mb-1.5">
                                ประเภทที่ 1 • Mass / Affiliate ทั่วไป
                            </span>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                สินค้าแบบ "1 SKU มีหลายชิ้น" (เติมสต็อกได้)
                            </h3>
                            <p class="text-xs text-emerald-800 mt-0.5">
                                ตัวอย่าง: วัตถุมงคล, กำไลหิน, แผ่นทองติดรถ, กรอบป้ายทะเบียน, พระตั้งหน้ารถ (Shopee / Lazada)
                            </p>
                        </div>
                        <div class="p-6 space-y-4 text-sm text-gray-700 flex-1">
                            <div>
                                <div class="font-bold text-gray-900 mb-1">✅ วิธีลงในหลังบ้านที่ถูกต้อง:</div>
                                <ul class="list-disc pl-5 space-y-1.5 leading-relaxed">
                                    <li>ลงเป็น <strong>รายสินค้าทีละชิ้น</strong> ได้เลย เช่น "แผ่นทองท้าวเวสสุวรรณ", "กรอบป้ายทะเบียนกันน้ำ"</li>
                                    <li>นำ <strong>Affiliate Link ตรงตัวสินค้า</strong> จาก Shopee / Lazada มาวางในช่องลิงก์สินค้าได้ทันที</li>
                                    <li>เหมาะสำหรับติ๊กแสดงในหน้า <strong>หน้าแรก (/), ทำนายฝัน, บทความ</strong> หรือทุกหน้า</li>
                                </ul>
                            </div>
                            <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-3.5 text-xs text-emerald-900 leading-relaxed">
                                <strong>ข้อดี:</strong> ร้านมีสต็อกหลายร้อยชิ้น ลิงก์ใช้งานได้ยาวๆ ไม่ต้องกังวลเรื่องของหมดทันที และได้ค่าคอมมิชชันอัตโนมัติทุกคำสั่งซื้อ
                            </div>
                        </div>
                    </div>

                    <!-- ประเภทที่ 2: 1 SKU 1 ชิ้น -->
                    <div class="bg-white rounded-2xl shadow-sm border-2 border-amber-300 overflow-hidden flex flex-col">
                        <div class="bg-amber-50 px-6 py-4 border-b border-amber-200">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-600 text-white text-xs font-bold mb-1.5">
                                ประเภทที่ 2 • Unique Item (ขายแล้วหมดเลย)
                            </span>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                สินค้าแบบ "1 SKU มีแค่ 1 ชิ้น" (เบอร์มงคล / ป้ายทะเบียน)
                            </h3>
                            <p class="text-xs text-amber-900 mt-0.5">
                                ตัวอย่าง: ซิมเบอร์โทรมงคลเจาะจงเบอร์, ป้ายทะเบียนประมูล / ป้ายเลขสวย
                            </p>
                        </div>
                        <div class="p-6 space-y-4 text-sm text-gray-700 flex-1">
                            <div class="rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs text-red-900 leading-relaxed">
                                <strong>⚠️ ข้อควรระวังสำคัญ:</strong> <strong>ห้ามลงเป็นเลขเจาะจงทีละเบอร์/ทีละป้าย</strong> (เช่น ขายเบอร์ 089-456-2456) เพราะถ้าทางร้านขายออกไปแล้วเราไม่รู้ ลูกค้าทักไปแล้วของหมดจะเสียความน่าเชื่อถือ และแอดมินจะเหนื่อยตามลบไม่ไหว
                            </div>
                            <div>
                                <div class="font-bold text-gray-900 mb-1">✅ 3 วิธีลงที่ถูกต้อง (ไม่ต้องเช็กสต็อกแทนร้าน):</div>
                                <ul class="list-disc pl-5 space-y-1.5 leading-relaxed">
                                    <li><strong>กรณีสปอนเซอร์ตรง (LINE OA / เว็บร้าน):</strong> ลงการ์ดเป็น <strong>"หมวดหมู่ / แค็ตตาล็อก"</strong> แทน เช่น <em>"รวมเบอร์มงคลเกรด A+ ผลรวม 45/56/65"</em> หรือ <em>"ป้ายเลขตอง/เลขโฟร์ กทม. อัปเดตสดทุกวัน"</em> แล้วลิงก์ไปที่ LINE OA หรือหน้ารวมของร้าน</li>
                                    <li><strong>กรณี Shopee / Lazada:</strong> แชร์ลิงก์ <strong>หน้าร้านซิม (Shop Link)</strong> หรือลิงก์สินค้าแบบ <strong>มีหลายตัวเลือก (20–50 เบอร์ในหน้าเดียว)</strong> — ระบบนับค่าคอมให้ทั้งร้านแม้ลูกค้าไปเลือกเบอร์อื่น!</li>
                                    <li><strong>กรณีร้านอยากโชว์ป้ายเด่นเจาะจงเลขจริงๆ:</strong> ให้ใส่หมายเหตุไว้ใต้คำอธิบายว่า <em>"ป้ายตัวอย่าง • สอบถามสถานะป้ายว่างล่าสุดกับทางร้านโดยตรง"</em></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. ช่องทางทำเงินเฉพาะหน้า "วิเคราะห์บ้านเลขที่มงคล" (4 สายรายได้) -->
                <div class="bg-white rounded-2xl shadow-sm border-2 border-indigo-200 p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-xs font-extrabold mb-1">
                                จุดเด่น: สินค้าส่วนใหญ่เป็น 1 SKU หลายชิ้น • กำลังซื้อสูงมาก (กลุ่มเจ้าของบ้าน)
                            </span>
                            <h3 class="text-lg font-extrabold text-gray-900">
                                🏠 ช่องทางหาเงินจากหน้า "วิเคราะห์บ้านเลขที่มงคล (/house-number-analyzer)"
                            </h3>
                        </div>
                        <a
                            :href="route('house-number-analyzer.index')"
                            target="_blank"
                            class="px-3.5 py-1.5 rounded-lg bg-gray-900 text-yellow-300 text-xs font-bold hover:bg-gray-800 transition"
                        >
                            เปิดดูหน้าบ้านเลขที่ ↗
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-4 space-y-1.5">
                            <div class="font-extrabold text-emerald-900">1. Affiliate สินค้าแก้เคล็ด & แต่งบ้านสายมู (ทำเงินได้ทันที)</div>
                            <p class="text-xs text-gray-700 leading-relaxed">
                                เอาลิงก์ Shopee / Lazada มาลงในหลังบ้านแล้วติ๊ก Checkbox หน้า <strong>วิเคราะห์บ้านเลขที่มงคล</strong> เช่น
                                <strong>ป้ายบ้านเลขที่ไม้สัก/สแตนเลส, น้ำพุตั้งโต๊ะ, กระดิ่งลม, ต้นไม้มงคล, เรือสำเภาทอง, ปี่เซียะ, หิ้งพระโมเดิร์น</strong> (สต็อกไม่หมด ได้ค่าคอมทั้งตะกร้า)
                            </p>
                        </div>

                        <div class="rounded-xl bg-amber-50/70 border border-amber-200 p-4 space-y-1.5">
                            <div class="font-extrabold text-amber-900">2. สปอนเซอร์ B2B เฉพาะกลุ่ม (เก็บรายเดือน 990 – 2,500+ บ.)</div>
                            <p class="text-xs text-gray-700 leading-relaxed">
                                ทักขายพื้นที่โฆษณาให้ 3 กลุ่มที่มีกำลังจ่ายสูง:
                                <strong>ร้านรับทำป้ายบ้านเลขที่ Custom</strong>, <strong>ซินแสฮวงจุ้ย / รับจัดพิธีทำบุญขึ้นบ้านใหม่ / ตั้งศาลพระภูมิ</strong>, และ <strong>บริษัทตรวจรับบ้าน / ตกแต่งภายใน / นายหน้าอสังหาฯ</strong>
                            </p>
                        </div>

                        <div class="rounded-xl bg-blue-50/70 border border-blue-200 p-4 space-y-1.5">
                            <div class="font-extrabold text-blue-900">3. Affiliate สายการเงิน & ประกันบ้าน (ค่าคอมสูงหลักร้อย–หลักพัน)</div>
                            <p class="text-xs text-gray-700 leading-relaxed">
                                สมัครผ่าน AccessTrade / Involve Asia เพื่อนำลิงก์ <strong>รีไฟแนนซ์บ้าน, สินเชื่อบ้านแลกเงิน, ประกันอัคคีภัย/ประกันบ้าน</strong> มาวางในหน้านี้ เพราะคนเช็กบ้านเลขที่คือเจ้าของบ้านตัวจริง
                            </p>
                        </div>

                        <div class="rounded-xl bg-rose-50/70 border border-rose-200 p-4 space-y-1.5">
                            <div class="font-extrabold text-rose-900">4. ปั้น Traffic 365 วัน + เชื่อมระบบหวย & นับยอดคลิก</div>
                            <p class="text-xs text-gray-700 leading-relaxed">
                                ทำคลิปสั้น TikTok/Reels แนว <em>"เช็กบ้านเลขที่ฟรี บ้านไหนอยู่แล้วรวย"</em> ดึงคนเข้าได้ทุกวันตลอดปี พร้อมส่งต่อไปหน้าเลขชนสำนัก/สมุดจดหวย และเก็บสถิติ <strong>ยอดคลิกรวม</strong> ไปปิดต่ออายุสปอนเซอร์ทุกสิ้นเดือน
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 3. สูตรแบ่งแพ็กเกจขายพื้นที่โฆษณาด้วย Checkbox หน้าแสดงผล -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-4">
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-900">
                            💰 สูตรตั้งราคาขายพื้นที่สปอนเซอร์ด้วย Checkbox "เลือกหน้าแสดงผล"
                        </h3>
                        <p class="text-sm text-gray-600 mt-0.5">
                            ในหน้า <strong>จัดการแพลตฟอร์ม (`/backoffice/platforms`)</strong> คุณสามารถติ๊กเลือกได้อิสระว่าสปอนเซอร์รายนี้ให้ขึ้นหน้าไหนบ้าง เพื่อแยกแพ็กเกจราคาได้ชัดเจน:
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-1.5">
                            <div class="text-xs font-bold text-indigo-700 uppercase">แพ็กเกจเฉพาะจุด (1 หน้า)</div>
                            <div class="text-base font-extrabold text-gray-900">990 – 1,490 บาท / เดือน</div>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ติ๊กเฉพาะหน้าตรงกลุ่ม เช่น ร้านซิมติ๊ก <strong>เบอร์โทรมงคล</strong> / ร้านป้ายรถติ๊ก <strong>ป้ายทะเบียนมงคล</strong> / ร้านป้ายบ้านและฮวงจุ้ยติ๊ก <strong>บ้านเลขที่มงคล</strong>
                            </p>
                        </div>
                        <div class="rounded-xl border border-amber-300 bg-amber-50/70 p-4 space-y-1.5">
                            <div class="text-xs font-bold text-amber-800 uppercase">แพ็กเกจกลาง (2–3 หน้า)</div>
                            <div class="text-base font-extrabold text-gray-900">1,990 – 2,990 บาท / เดือน</div>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ติ๊กหน้าวิเคราะห์ที่ตรงกลุ่ม + เพิ่ม <strong>หน้าแรก (/)</strong> เพื่อรับทราฟฟิกจากคนตรวจหวยทั้งหมดด้วย
                            </p>
                        </div>
                        <div class="rounded-xl border border-gray-900 bg-gray-900 text-white p-4 space-y-1.5">
                            <div class="text-xs font-bold text-amber-400 uppercase">แพ็กเกจเหมาทุกหน้า (VIP Sponsor)</div>
                            <div class="text-base font-extrabold text-yellow-300">3,500 – 5,000+ บาท / เดือน</div>
                            <p class="text-xs text-gray-300 leading-relaxed">
                                กดปุ่ม <strong>"เลือกทุกหน้า"</strong> แสดงครบทั้ง 6 หน้าหลัก พร้อมหน้าร้านรวมสินค้าของตัวเองที่ <code>/shops/{id}</code>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- 3. เช็กลิสต์เปิดรับสปอนเซอร์ 3 ขั้นตอน -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-4">
                    <h3 class="text-lg font-extrabold text-gray-900">
                        📋 เช็กลิสต์เวลาได้สปอนเซอร์ร้านซิม / ร้านป้ายทะเบียนใหม่
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-1">
                            <div class="font-extrabold text-indigo-700">ขั้นที่ 1: สร้างแพลตฟอร์มร้าน</div>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ไปที่ <strong>จัดการแพลตฟอร์ม</strong> → ใส่ชื่อร้าน, อัปโหลดโลโก้, และติ๊ก <strong>Checkbox หน้าแสดงผล</strong> ตามแพ็กเกจที่ร้านซื้อ
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-1">
                            <div class="font-extrabold text-indigo-700">ขั้นที่ 2: เพิ่มการ์ดหมวดหมู่/โปรโมชัน</div>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ไปที่ <strong>สินค้าวัตถุมงคล (Affiliate)</strong> → เพิ่ม 2–4 การ์ดแบบหมวดหมู่ (ไม่เจาะจงเลขเดี่ยว) แล้วใส่ลิงก์ LINE OA หรือเว็บร้าน
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 space-y-1">
                            <div class="font-extrabold text-indigo-700">ขั้นที่ 3: ตรวจหน้าเว็บจริง & ส่งลิงก์ให้ร้าน</div>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                ตรวจผลในหน้าวิเคราะห์จริง และส่งลิงก์หน้าร้าน <code>/shops/{id}</code> ให้สปอนเซอร์ดูความเรียบร้อย
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
