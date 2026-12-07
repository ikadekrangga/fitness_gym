<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { ArrowRight, Lock, Mail, Phone, UserRound } from 'lucide-vue-next';
import NrButton from '@/components/nr/NrButton.vue';
import NrField from '@/components/nr/NrField.vue';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineOptions({
    layout: {
        title: 'Daftar sebagai member',
        description:
            'Buat akun untuk melihat masa aktif, riwayat kunjungan, dan klaim voucher promo.',
    },
});
</script>

<template>
    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-4"
    >
        <NrField
            id="name"
            label="Nama lengkap"
            name="name"
            required
            autofocus
            autocomplete="name"
            placeholder="Contoh: Andi Setiawan"
            :icon="UserRound"
            :error="errors.name"
        />
        <NrField
            id="phone"
            label="Nomor telepon"
            type="tel"
            name="phone"
            required
            autocomplete="tel"
            placeholder="08xx-xxxx-xxxx"
            :icon="Phone"
            :error="errors.phone"
        />
        <NrField
            id="email"
            label="Email"
            type="email"
            name="email"
            required
            autocomplete="email"
            placeholder="nama@email.com"
            :icon="Mail"
            :error="errors.email"
        />
        <div class="grid grid-cols-2 gap-3">
            <NrField
                id="password"
                label="Kata sandi"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                :icon="Lock"
                :error="errors.password"
            />
            <NrField
                id="password_confirmation"
                label="Ulangi kata sandi"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                :icon="Lock"
                :error="errors.password_confirmation"
            />
        </div>
        <label class="flex items-center gap-2 text-sm text-nr-ink">
            <input
                type="checkbox"
                required
                class="h-4 w-4 rounded accent-nr-ink"
            />
            Saya menyetujui syarat &amp; ketentuan NR Gym
        </label>

        <NrButton
            type="submit"
            block
            :loading="processing"
            data-test="register-user-button"
        >
            <ArrowRight class="h-4 w-4" /> Buat Akun
        </NrButton>
    </Form>

    <div class="flex items-center gap-3 text-xs text-nr-subtle">
        <span class="h-px flex-1 bg-nr-border" /> atau
        <span class="h-px flex-1 bg-nr-border" />
    </div>
    <Link :href="login()">
        <NrButton variant="outline" block
            ><UserRound class="h-4 w-4" /> Sudah punya akun? Masuk</NrButton
        >
    </Link>
</template>
