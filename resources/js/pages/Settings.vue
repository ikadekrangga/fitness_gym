<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Lock,
    Mail,
    Pencil,
    Phone,
    Plus,
    ShieldCheck,
    UserRound,
    UserX,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import AdminTopbar from '@/components/admin/AdminTopbar.vue';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrConfirm from '@/components/nr/NrConfirm.vue';
import NrField from '@/components/nr/NrField.vue';
import NrModal from '@/components/nr/NrModal.vue';
import NrSelect from '@/components/nr/NrSelect.vue';
import { ApiError, useApi } from '@/composables/useApi';
import type { User } from '@/types';
import type { StaffUser } from '@/types/models';

const api = useApi();
const me = computed(() => usePage().props.auth.user as User);
const isAdmin = computed(() => me.value.role === 'admin');
const twoFactorOn = computed(() => Boolean(me.value.two_factor_confirmed_at));

/* ---- Profil (Fortify web route) ---- */
const profile = useForm({
    name: me.value.name,
    email: me.value.email,
    phone: me.value.phone ?? '',
});
const saveProfile = () =>
    profile.patch('/settings/profile', {
        preserveScroll: true,
        onSuccess: () => toast.success('Profil diperbarui.'),
    });

/* ---- Kata sandi ---- */
const password = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const savePassword = () =>
    password.put('/settings/password', {
        preserveScroll: true,
        onSuccess: () => {
            password.reset();
            toast.success('Kata sandi diperbarui.');
        },
    });

/* ---- Pengguna & peran (admin) ---- */
const users = ref<StaffUser[]>([]);
const loadUsers = async () => {
    if (isAdmin.value) {
        users.value = (
            await api.get<StaffUser[]>('users', { per_page: 100 })
        ).data;
    }
};

const userOpen = ref(false);
const editingUser = ref<StaffUser | null>(null);
const savingUser = ref(false);
const userForm = reactive({
    name: '',
    email: '',
    phone: '',
    role: 'staff',
    is_active: true,
    password: '',
    password_confirmation: '',
});
const userErrors = ref<Record<string, string | undefined>>({});

const openUser = (user: StaffUser | null = null) => {
    editingUser.value = user;
    Object.assign(userForm, {
        name: user?.name ?? '',
        email: user?.email ?? '',
        phone: user?.phone ?? '',
        role: user?.role ?? 'staff',
        is_active: user?.is_active ?? true,
        password: '',
        password_confirmation: '',
    });
    userErrors.value = {};
    userOpen.value = true;
};

const saveUser = async () => {
    savingUser.value = true;
    userErrors.value = {};
    const body = {
        ...userForm,
        phone: userForm.phone || null,
        password: userForm.password || null,
    };

    try {
        const result = editingUser.value
            ? await api.put(`users/${editingUser.value.id}`, body)
            : await api.post('users', body);
        toast.success(result.message);
        userOpen.value = false;
        await loadUsers();
    } catch (error) {
        if (error instanceof ApiError && error.errors) {
            userErrors.value = Object.fromEntries(
                Object.keys(error.errors).map((key) => [key, error.field(key)]),
            );
        } else {
            api.notifyError(error);
        }
    } finally {
        savingUser.value = false;
    }
};

const deactivating = ref<StaffUser | null>(null);
const deactivateOpen = ref(false);
const deactivate = async () => {
    try {
        const result = await api.del(`users/${deactivating.value!.id}`);
        toast.success(result.message);
        deactivateOpen.value = false;
        await loadUsers();
    } catch (error) {
        api.notifyError(error);
    }
};

onMounted(() => loadUsers().catch(api.notifyError));
</script>

<template>
    <AdminTopbar
        title="Pengaturan"
        subtitle="Kelola akun, keamanan, dan hak akses pengguna sistem"
    />

    <section class="grid grid-cols-2 items-start gap-6">
        <div class="flex flex-col gap-6">
            <form
                class="nr-card flex flex-col gap-5 p-6"
                @submit.prevent="saveProfile"
            >
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Profil Akun</h2>
                    <span class="text-sm text-nr-muted"
                        >Informasi akun yang sedang masuk</span
                    >
                </div>
                <div class="flex items-center gap-4">
                    <NrAvatar :name="me.name" :size="56" tone="pastel" />
                    <div class="flex flex-col">
                        <span class="nr-h3">{{ me.name }}</span>
                        <span class="text-sm text-nr-muted"
                            >{{ me.email }} ·
                            {{ isAdmin ? 'Admin' : 'Staf' }}</span
                        >
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <NrField
                        v-model="profile.name"
                        label="Nama lengkap"
                        :icon="UserRound"
                        :error="profile.errors.name"
                        required
                    />
                    <NrField
                        v-model="profile.email"
                        label="Email"
                        type="email"
                        :icon="Mail"
                        :error="profile.errors.email"
                        required
                    />
                </div>
                <NrField
                    v-model="profile.phone"
                    label="Nomor telepon"
                    :icon="Phone"
                    :error="profile.errors.phone"
                />
                <div class="flex justify-end gap-3">
                    <NrButton
                        variant="outline"
                        :disabled="!profile.isDirty"
                        @click="profile.reset()"
                        >Batal</NrButton
                    >
                    <NrButton type="submit" :loading="profile.processing"
                        >Simpan Perubahan</NrButton
                    >
                </div>
            </form>

            <form
                class="nr-card flex flex-col gap-5 p-6"
                @submit.prevent="savePassword"
            >
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Keamanan</h2>
                    <span class="text-sm text-nr-muted"
                        >Ubah kata sandi dan aktifkan verifikasi dua
                        langkah</span
                    >
                </div>
                <NrField
                    v-model="password.current_password"
                    label="Kata sandi saat ini"
                    type="password"
                    autocomplete="current-password"
                    :icon="Lock"
                    :error="password.errors.current_password"
                    required
                />
                <div class="grid grid-cols-2 gap-4">
                    <NrField
                        v-model="password.password"
                        label="Kata sandi baru"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :icon="Lock"
                        :error="password.errors.password"
                        required
                    />
                    <NrField
                        v-model="password.password_confirmation"
                        label="Konfirmasi kata sandi"
                        type="password"
                        autocomplete="new-password"
                        :icon="Lock"
                        required
                    />
                </div>
                <div
                    class="flex items-center gap-4 rounded-xl bg-nr-green-50 px-4 py-3.5"
                >
                    <ShieldCheck class="h-5 w-5 text-nr-green-700" />
                    <div class="flex flex-1 flex-col">
                        <span class="text-sm font-medium"
                            >Verifikasi dua langkah (2FA)</span
                        >
                        <span class="text-xs text-nr-muted"
                            >Kode dari aplikasi autentikator diminta saat
                            masuk</span
                        >
                    </div>
                    <Link href="/settings/security">
                        <NrBadge :tone="twoFactorOn ? 'success' : 'neutral'">{{
                            twoFactorOn ? 'Aktif' : 'Atur'
                        }}</NrBadge>
                    </Link>
                </div>
                <div class="flex justify-end">
                    <NrButton type="submit" :loading="password.processing"
                        >Perbarui Kata Sandi</NrButton
                    >
                </div>
            </form>
        </div>

        <div class="nr-card flex flex-col gap-5 p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="nr-h2">Pengguna &amp; Peran</h2>
                    <span class="text-sm text-nr-muted"
                        >Akun yang dapat mengakses sistem</span
                    >
                </div>
                <NrButton v-if="isAdmin" @click="openUser()"
                    ><Plus class="h-4 w-4" /> Tambah Staf</NrButton
                >
            </div>

            <div v-if="isAdmin" class="flex flex-col">
                <div
                    v-for="(user, index) in users"
                    :key="user.id"
                    :class="[
                        'flex items-center gap-3 py-3',
                        index > 0 && 'border-t border-nr-border',
                    ]"
                >
                    <NrAvatar :name="user.name" />
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span
                            :class="[
                                'text-sm font-medium',
                                !user.is_active &&
                                    'text-nr-subtle line-through',
                            ]"
                            >{{ user.name }}</span
                        >
                        <span class="text-xs text-nr-muted">{{
                            user.email
                        }}</span>
                    </div>
                    <NrBadge
                        :tone="user.role === 'admin' ? 'success' : 'neutral'"
                        >{{ user.role === 'admin' ? 'Admin' : 'Staf' }}</NrBadge
                    >
                    <NrBadge v-if="!user.is_active" tone="danger"
                        >Nonaktif</NrBadge
                    >
                    <div v-if="user.id !== me.id" class="flex gap-2">
                        <button
                            type="button"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border hover:bg-nr-bg"
                            :aria-label="`Edit ${user.name}`"
                            @click="openUser(user)"
                        >
                            <Pencil class="h-4 w-4" />
                        </button>
                        <button
                            v-if="user.is_active"
                            type="button"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-nr-border text-nr-danger hover:bg-nr-danger-soft"
                            :aria-label="`Nonaktifkan ${user.name}`"
                            @click="
                                ((deactivating = user), (deactivateOpen = true))
                            "
                        >
                            <UserX class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-1.5 rounded-xl bg-nr-green-50 p-4">
                <span class="text-sm font-medium">Hak akses</span>
                <span class="text-xs text-nr-muted"
                    >Admin: semua fitur, termasuk produk, edit/hapus pelanggan,
                    voucher, dan pembatalan transaksi.</span
                >
                <span class="text-xs text-nr-muted"
                    >Staf: presensi, kasir, tambah pelanggan, dan melihat
                    riwayat transaksi.</span
                >
            </div>
        </div>
    </section>

    <NrModal v-model:open="userOpen">
        <div class="flex flex-col gap-1">
            <h2 class="nr-h2">
                {{ editingUser ? 'Edit Akun' : 'Tambah Staf' }}
            </h2>
            <p class="text-sm text-nr-muted">
                {{
                    editingUser
                        ? 'Kosongkan kata sandi bila tidak ingin mengubahnya.'
                        : 'Buat akun untuk petugas. Staf dapat mencatat presensi dan transaksi.'
                }}
            </p>
        </div>
        <form class="flex flex-col gap-4" @submit.prevent="saveUser">
            <NrField
                v-model="userForm.name"
                label="Nama lengkap"
                :icon="UserRound"
                :error="userErrors.name"
                required
            />
            <NrField
                v-model="userForm.email"
                label="Email"
                type="email"
                placeholder="nama@nrgym.com"
                :icon="Mail"
                :error="userErrors.email"
                required
            />
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model="userForm.password"
                    :label="
                        editingUser ? 'Kata sandi baru' : 'Kata sandi sementara'
                    "
                    type="password"
                    placeholder="Minimal 8 karakter"
                    :icon="Lock"
                    :error="userErrors.password"
                    :required="!editingUser"
                />
                <NrField
                    v-model="userForm.password_confirmation"
                    label="Ulangi kata sandi"
                    type="password"
                    :icon="Lock"
                    :required="!editingUser"
                />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <NrSelect
                    v-model="userForm.role"
                    label="Peran"
                    :error="userErrors.role"
                    :options="[
                        { value: 'staff', label: 'Staf' },
                        { value: 'admin', label: 'Admin' },
                    ]"
                />
                <NrField
                    v-model="userForm.phone"
                    label="Telepon (opsional)"
                    :icon="Phone"
                    :error="userErrors.phone"
                />
            </div>
            <label v-if="editingUser" class="flex items-center gap-2 text-sm">
                <input
                    v-model="userForm.is_active"
                    type="checkbox"
                    class="h-4 w-4 accent-nr-ink"
                />
                Akun aktif
            </label>
            <div class="flex justify-end gap-3">
                <NrButton variant="outline" @click="userOpen = false"
                    >Batal</NrButton
                >
                <NrButton type="submit" :loading="savingUser">{{
                    editingUser ? 'Simpan Perubahan' : 'Buat Akun'
                }}</NrButton>
            </div>
        </form>
    </NrModal>

    <NrConfirm
        v-model:open="deactivateOpen"
        :icon="UserX"
        title="Nonaktifkan akun?"
        :message="`${deactivating?.name ?? ''} tidak bisa masuk lagi dan semua sesi API-nya dicabut. Riwayat transaksinya tetap tersimpan.`"
        confirm-label="Nonaktifkan"
        @confirm="deactivate"
    />
</template>
