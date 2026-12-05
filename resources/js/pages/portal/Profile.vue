<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Lock,
    LogOut,
    Mail,
    Phone,
    UserRound,
} from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import NrAvatar from '@/components/nr/NrAvatar.vue';
import NrBadge from '@/components/nr/NrBadge.vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrConfirm from '@/components/nr/NrConfirm.vue';
import NrField from '@/components/nr/NrField.vue';
import NrModal from '@/components/nr/NrModal.vue';
import RenewModal from '@/components/portal/RenewModal.vue';
import { ApiError, useApi } from '@/composables/useApi';
import { formatDate } from '@/lib/format';
import { logout } from '@/routes';
import type { Customer, Membership } from '@/types/models';

const api = useApi();
const profile = ref<Customer | null>(null);
const current = ref<Membership | null>(null);
const form = reactive({ name: '', email: '', phone: '' });
const errors = ref<Record<string, string | undefined>>({});
const saving = ref(false);
const renewOpen = ref(false);
const passwordOpen = ref(false);
const logoutOpen = ref(false);

const load = async () => {
    const [p, m] = await Promise.all([
        api.get<Customer>('portal/profile'),
        api.get<{ current: Membership | null }>('portal/membership'),
    ]);
    profile.value = p.data;
    current.value = m.data.current;
    Object.assign(form, {
        name: p.data.name,
        email: p.data.email ?? '',
        phone: p.data.phone,
    });
};

const save = async () => {
    saving.value = true;
    errors.value = {};

    try {
        const result = await api.put('portal/profile', form);
        toast.success(result.message);
        router.reload({ only: ['auth'] });
        await load();
    } catch (error) {
        if (error instanceof ApiError && error.errors) {
            errors.value = {
                name: error.field('name'),
                email: error.field('email'),
                phone: error.field('phone'),
            };
        } else {
            api.notifyError(error);
        }
    } finally {
        saving.value = false;
    }
};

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
            passwordOpen.value = false;
            toast.success('Kata sandi diperbarui.');
        },
    });

onMounted(() => load().catch(api.notifyError));
</script>

<template>
    <Head title="Profil Saya" />

    <div class="flex flex-col gap-1.5">
        <h1 class="text-[32px] font-semibold tracking-tight">Profil Saya</h1>
        <p class="text-nr-muted">Kelola data diri dan keamanan akun member.</p>
    </div>

    <section class="grid grid-cols-[1fr_413px] items-start gap-6">
        <form class="nr-card flex flex-col gap-5 p-6" @submit.prevent="save">
            <div class="flex flex-col gap-1">
                <h2 class="nr-h2">Data Diri</h2>
                <span class="text-sm text-nr-muted"
                    >Data ini dipakai petugas saat check-in dan transaksi.</span
                >
            </div>
            <div class="flex items-center gap-4">
                <NrAvatar :name="profile?.name" :size="64" tone="pastel" />
                <div class="flex flex-col">
                    <span class="nr-h3">{{ profile?.name }}</span>
                    <span class="text-sm text-nr-muted">
                        Member sejak
                        {{ formatDate(profile?.created_at, 'short') }} · NRG-{{
                            String(profile?.id ?? 0).padStart(6, '0')
                        }}
                    </span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <NrField
                    v-model="form.name"
                    label="Nama lengkap"
                    :icon="UserRound"
                    :error="errors.name"
                    required
                />
                <NrField
                    v-model="form.phone"
                    label="Nomor telepon"
                    :icon="Phone"
                    :error="errors.phone"
                    required
                />
            </div>
            <NrField
                v-model="form.email"
                label="Email"
                type="email"
                :icon="Mail"
                :error="errors.email"
                required
            />
            <div class="flex justify-end">
                <NrButton type="submit" :loading="saving"
                    >Simpan Perubahan</NrButton
                >
            </div>
        </form>

        <div class="flex flex-col gap-6">
            <div class="nr-card flex flex-col gap-4 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="nr-h3">Keanggotaan</h2>
                    <NrBadge :tone="current ? 'success' : 'danger'">{{
                        current ? 'Aktif' : 'Tidak aktif'
                    }}</NrBadge>
                </div>
                <template v-if="current">
                    <div class="flex justify-between text-sm">
                        <span class="text-nr-muted">Paket</span
                        ><span class="font-medium">{{
                            current.product?.name
                        }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-nr-muted">Berlaku</span
                        ><span class="font-medium"
                            >{{ formatDate(current.start_date) }} –
                            {{ formatDate(current.end_date) }}</span
                        >
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-nr-muted">Sisa masa aktif</span
                        ><span class="font-medium"
                            >{{ current.days_remaining }} hari</span
                        >
                    </div>
                </template>
                <NrButton variant="secondary" block @click="renewOpen = true"
                    ><CalendarDays class="h-4 w-4" /> Perpanjang
                    Keanggotaan</NrButton
                >
            </div>

            <div class="nr-card flex flex-col gap-4 p-6">
                <h2 class="nr-h3">Keamanan</h2>
                <p class="text-sm text-nr-muted">
                    Ganti kata sandi secara berkala untuk menjaga akun tetap
                    aman.
                </p>
                <NrButton variant="outline" block @click="passwordOpen = true"
                    ><Lock class="h-4 w-4" /> Ubah Kata Sandi</NrButton
                >
                <NrButton
                    variant="outline"
                    block
                    class="text-nr-danger"
                    @click="logoutOpen = true"
                    ><LogOut class="h-4 w-4" /> Keluar dari Akun</NrButton
                >
            </div>
        </div>
    </section>

    <RenewModal v-model:open="renewOpen" />

    <NrModal v-model:open="passwordOpen">
        <div class="flex flex-col gap-1">
            <h2 class="nr-h2">Ubah Kata Sandi</h2>
            <p class="text-sm text-nr-muted">
                Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
            </p>
        </div>
        <form class="flex flex-col gap-4" @submit.prevent="savePassword">
            <NrField
                v-model="password.current_password"
                label="Kata sandi saat ini"
                type="password"
                :icon="Lock"
                :error="password.errors.current_password"
                required
            />
            <NrField
                v-model="password.password"
                label="Kata sandi baru"
                type="password"
                :icon="Lock"
                :error="password.errors.password"
                required
            />
            <NrField
                v-model="password.password_confirmation"
                label="Konfirmasi"
                type="password"
                :icon="Lock"
                required
            />
            <div class="flex justify-end gap-3">
                <NrButton variant="outline" @click="passwordOpen = false"
                    >Batal</NrButton
                >
                <NrButton type="submit" :loading="password.processing"
                    >Simpan Kata Sandi</NrButton
                >
            </div>
        </form>
    </NrModal>

    <NrConfirm
        v-model:open="logoutOpen"
        :icon="LogOut"
        title="Keluar dari akun?"
        message="Anda perlu masuk kembali untuk melihat keanggotaan dan voucher."
        confirm-label="Keluar"
        @confirm="router.post(logout.url())"
    />
</template>
