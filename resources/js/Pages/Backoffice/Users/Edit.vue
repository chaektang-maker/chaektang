<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    user: Object,
    allPermissions: Array,
    sources: {
        type: Array,
        default: () => [],
    },
    platforms: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.user.role,
    source_id: props.user.source_id || '',
    platform_id: props.user.platform_id || '',
    new_source_name: '',
    permission_ids: props.user.permissions || [],
});

const submit = () => {
    form.put(route('backoffice.users.update', props.user.id));
};

const togglePermission = (permissionId) => {
    const index = form.permission_ids.indexOf(permissionId);
    if (index > -1) {
        form.permission_ids.splice(index, 1);
    } else {
        form.permission_ids.push(permissionId);
    }
};
</script>

<template>
    <Head title="แก้ไขผู้ใช้" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                แก้ไขผู้ใช้
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <form @submit.prevent="submit" class="p-6 space-y-6">
                        <!-- ชื่อ -->
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">
                                ชื่อ
                            </label>
                            <TextInput
                                id="name"
                                v-model="form.name"
                                type="text"
                                class="mt-1 block w-full"
                                required
                                autofocus
                            />
                            <InputError :message="form.errors.name" class="mt-2" />
                        </div>

                        <!-- เบอร์โทรมงคลศัพท์ หรือ อีเมล -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">
                                เบอร์โทรมงคล (10 หลัก) หรือ อีเมล (สำหรับล็อกอิน)
                            </label>
                            <TextInput
                                id="email"
                                v-model="form.email"
                                type="text"
                                placeholder="เช่น 0812345678 หรือ email@example.com"
                                class="mt-1 block w-full"
                                required
                            />
                            <InputError :message="form.errors.email" class="mt-2" />
                        </div>

                        <!-- รหัสผ่าน (ไม่บังคับ) -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">
                                รหัสผ่านใหม่ (เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยน)
                            </label>
                            <TextInput
                                id="password"
                                v-model="form.password"
                                type="password"
                                class="mt-1 block w-full"
                            />
                            <InputError :message="form.errors.password" class="mt-2" />
                        </div>

                        <!-- ยืนยันรหัสผ่าน -->
                        <div v-if="form.password">
                            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">
                                ยืนยันรหัสผ่านใหม่
                            </label>
                            <TextInput
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                class="mt-1 block w-full"
                            />
                            <InputError :message="form.errors.password_confirmation" class="mt-2" />
                        </div>

                        <!-- บทบาท -->
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700">
                                บทบาท
                            </label>
                            <select
                                id="role"
                                v-model="form.role"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                required
                            >
                                <option value="staff">Staff</option>
                                <option value="admin">Admin</option>
                            </select>
                            <InputError :message="form.errors.role" class="mt-2" />
                        </div>

                        <!-- ผูกกับสำนักหวย (สำหรับเจ้าสำนัก / พาร์ทเนอร์ที่ต้องการลงเลขเด็ดและสินค้าของตัวเอง) -->
                        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 space-y-3">
                            <div>
                                <label class="block text-sm font-bold text-amber-950">
                                    ผูกบัญชีนี้เป็น "เจ้าสำนัก / ร้านค้าพาร์ทเนอร์" (ไม่บังคับ)
                                </label>
                                <p class="text-xs text-amber-800 mt-0.5">
                                    เมื่อผูกกับสำนักแล้ว ผู้ใช้นี้จะสามารถล็อกอินเข้าเมนู <strong>"จัดการสำนัก & สินค้าของฉัน"</strong> เพื่อกรอกเลขเด็ดและลงสินค้าของสำนักตัวเองขึ้นหน้าเว็บได้ทันที
                                </p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">เลือกจากสำนักที่มีอยู่แล้ว</label>
                                    <select
                                        v-model="form.source_id"
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 text-sm"
                                    >
                                        <option value="">-- ไม่ได้ผูกกับสำนัก (พนักงานทั่วไป) --</option>
                                        <option v-for="s in sources" :key="s.id" :value="s.id">
                                            {{ s.name }}
                                        </option>
                                    </select>
                                </div>
                                <div v-if="!form.source_id">
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">หรือตั้งชื่อสร้างสำนักใหม่ให้ผู้ใช้นี้เลย</label>
                                    <TextInput
                                        v-model="form.new_source_name"
                                        type="text"
                                        placeholder="เช่น สำนักอาจารย์ดัง พารวย"
                                        class="block w-full text-sm"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- ผูกกับร้านค้าสปอนเซอร์ (สำหรับร้านเบอร์มงคล / ป้ายทะเบียน / ของเสริมฮวงจุ้ย) -->
                        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2.5">
                            <div>
                                <label class="block text-sm font-bold text-emerald-950">
                                    🏪 ผูกบัญชีนี้เป็น "เจ้าของร้านค้าสปอนเซอร์" (ไม่บังคับ)
                                </label>
                                <p class="text-xs text-emerald-800 mt-0.5">
                                    สำหรับร้านเบอร์มงคล ป้ายทะเบียน หรือของเสริมฮวงจุ้ย — เมื่อผูกแล้วลูกค้าล็อกอินเข้า <strong>/backportal/login</strong> เพื่อลงสินค้า อัปรูป ปิดขายรายการที่ขายแล้ว และดูยอดคลิกเองได้ทันที 24 ชม.
                                </p>
                            </div>
                            <select
                                v-model="form.platform_id"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                            >
                                <option value="">-- ไม่ได้ผูกกับร้านค้าสปอนเซอร์ --</option>
                                <option v-for="p in platforms" :key="p.id" :value="p.id">
                                    {{ p.name }} {{ p.is_active ? '' : '(ปิดอยู่)' }}
                                </option>
                            </select>
                            <InputError :message="form.errors.platform_id" class="mt-1" />
                        </div>

                        <!-- สิทธิ์ (เฉพาะ Staff) -->
                        <div v-if="form.role === 'staff'">
                            <label class="block text-sm font-medium text-gray-700 mb-3">
                                สิทธิ์การเข้าถึง
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <label
                                    v-for="permission in allPermissions"
                                    :key="permission.id"
                                    class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="form.permission_ids.includes(permission.id)"
                                        @change="togglePermission(permission.id)"
                                        class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"
                                    />
                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ permission.name }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ permission.description }}
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <InputError :message="form.errors.permission_ids" class="mt-2" />
                        </div>

                        <div v-else class="p-4 bg-purple-50 border border-purple-200 rounded-lg">
                            <p class="text-sm text-purple-800">
                                <strong>Admin</strong> จะมีสิทธิ์เข้าถึงทุกเมนูโดยอัตโนมัติ
                            </p>
                        </div>

                        <!-- ปุ่ม -->
                        <div class="flex items-center justify-end gap-4">
                            <Link :href="route('backoffice.users.index')">
                                <SecondaryButton type="button">ยกเลิก</SecondaryButton>
                            </Link>
                            <PrimaryButton :disabled="form.processing">
                                บันทึก
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
