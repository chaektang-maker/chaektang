<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/BrandLogo.vue';

const page = usePage();
const contact = computed(() => page.props.contactInfo || {
    line_id: '@jittang',
    line_url: 'https://line.me/ti/p/~@jittang',
    phone: '083-487-1695',
    email: 'jittang@gmail.com',
    facebook_url: '',
    tiktok_url: '',
    footer_description: '',
    footer_disclaimer: '',
});
</script>

<template>
    <footer class="bg-stone-950 text-stone-300 py-12 border-t border-amber-600/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="mb-4">
                        <BrandLogo dark size="md" />
                    </div>
                    <p class="text-sm text-stone-400 leading-relaxed">
                        {{ contact.footer_description || 'จิตตัง (Jittang) — นานาจิตตัง รวมศาสตร์มงคล ตรวจหวย เลขชนหลายสำนัก สมุดจดหวยส่วนตัว วิเคราะห์เบอร์โทร ป้ายทะเบียน และบ้านเลขที่มงคลฟรี' }}
                    </p>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4">หวย & สถิติ</h3>
                    <ul class="space-y-2 text-sm">
                        <li><Link :href="route('lucky-numbers.index')" class="hover:text-amber-300 transition-colors">เลขเด็ด & เลขชนหลายสำนัก</Link></li>
                        <li><Link :href="route('my-numbers.index')" class="hover:text-amber-300 transition-colors">สมุดจดหวยส่วนตัว (ตรวจอัตโนมัติ)</Link></li>
                        <li><Link :href="route('results.index')" class="hover:text-amber-300 transition-colors">ตรวจหวยย้อนหลัง</Link></li>
                        <li><Link :href="route('statistics.index')" class="hover:text-amber-300 transition-colors">สถิติหวยย้อนหลัง</Link></li>
                        <li><Link :href="route('accuracy.index')" class="hover:text-amber-300 transition-colors">ตารางจัดอันดับความแม่น</Link></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4">ศาสตร์มงคล & บริการ</h3>
                    <ul class="space-y-2 text-sm">
                        <li><Link :href="route('phone-analyzer.index')" class="hover:text-amber-300 transition-colors">วิเคราะห์เบอร์โทรมงคล</Link></li>
                        <li><Link :href="route('license-plate-analyzer.index')" class="hover:text-amber-300 transition-colors">วิเคราะห์ป้ายทะเบียนมงคล</Link></li>
                        <li><Link :href="route('house-number-analyzer.index')" class="hover:text-amber-300 transition-colors">วิเคราะห์บ้านเลขที่มงคล</Link></li>
                        <li><Link :href="route('dream-interpretation.index')" class="hover:text-amber-300 transition-colors">ตำราทำนายฝัน & เลขมงคล</Link></li>
                        <li><Link :href="route('advertise.index')" class="text-amber-400 hover:text-amber-300 font-bold transition-colors">ลงโฆษณา / สปอนเซอร์</Link></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-4">ติดต่อเรา</h3>
                    <ul class="space-y-2 text-sm">
                        <li v-if="contact.line_url">
                            <a :href="contact.line_url" target="_blank" rel="noopener noreferrer" class="text-emerald-400 hover:text-emerald-300 font-bold transition-colors">
                                LINE Official: {{ contact.line_id || 'แอดไลน์' }}
                            </a>
                        </li>
                        <li v-if="contact.phone">โทรศัพท์: {{ contact.phone }}</li>
                        <li v-if="contact.email">อีเมล: {{ contact.email }}</li>
                        <li v-if="contact.facebook_url">
                            <a :href="contact.facebook_url" target="_blank" rel="noopener noreferrer" class="text-sky-400 hover:text-sky-300 font-semibold transition-colors">
                                Facebook Page ↗
                            </a>
                        </li>
                        <li v-if="contact.tiktok_url">
                            <a :href="contact.tiktok_url" target="_blank" rel="noopener noreferrer" class="text-pink-400 hover:text-pink-300 font-semibold transition-colors">
                                TikTok Official ↗
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-stone-800 mt-8 pt-8 text-xs text-stone-400 space-y-3">
                <div class="bg-stone-900/80 rounded-xl p-4 border border-stone-800 text-stone-300 leading-relaxed">
                    <strong class="text-amber-400">ข้อตกลงและคำเตือน (Disclaimer):</strong>
                    {{ contact.footer_disclaimer || 'เว็บไซต์ jittang.com (จิตตัง) จัดทำขึ้นเพื่อให้บริการตรวจผลสลากกินแบ่งรัฐบาล ประมวลผลสถิติย้อนหลัง และนำเสนอศาสตร์เลขมงคลเพื่อความบันเทิงและเป็นแนวทางประกอบการตัดสินใจเท่านั้น ทางเว็บไซต์ไม่มีระบบรับแทงหวย และไม่สนับสนุนการพนันหรือสิ่งผิดกฎหมายทุกชนิด ข้อมูลตัวเลขและคำทำนายทั้งหมดเป็นความเชื่อส่วนบุคคล (นานาจิตตัง) โปรดใช้วิจารณญาณในการรับชม' }}
                </div>
                <p class="text-center text-sm">&copy; {{ new Date().getFullYear() }} จิตตัง (jittang.com) สงวนลิขสิทธิ์</p>
            </div>
        </div>
    </footer>
</template>
