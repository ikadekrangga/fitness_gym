<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { ArrowRight, Lock, Mail, UserRound } from 'lucide-vue-next';
import NrButton from '@/components/nr/NrButton.vue';
import NrField from '@/components/nr/NrField.vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Masuk ke akun Anda',
        description:
            'Masukkan email dan kata sandi untuk melanjutkan ke NR Gym.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();
</script>

<template>
    <p
        v-if="status"
        class="rounded-xl bg-nr-green-50 p-3 text-sm text-nr-green-700"
    >
        {{ status }}
    </p>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <NrField
            id="email"
            label="Email"
            type="email"
            name="email"
            required
            autofocus
            autocomplete="email"
            placeholder="nama@email.com"
            :icon="Mail"
            :error="errors.email"
        />
        <NrField
            id="password"
            label="Kata sandi"
            type="password"
            name="password"
            required
            autocomplete="current-password"
            placeholder="••••••••"
            :icon="Lock"
            :error="errors.password"
        />

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-nr-ink">
                <input
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded accent-nr-ink"
                />
                Ingat saya
            </label>
            <Link
                v-if="canResetPassword"
                :href="request()"
                class="font-medium text-nr-green-700"
                >Lupa kata sandi?</Link
            >
        </div>

        <NrButton
            type="submit"
            block
            :loading="processing"
            data-test="login-button"
        >
            <ArrowRight class="h-4 w-4" /> Masuk
        </NrButton>
    </Form>

    <template v-if="canRegister">
        <div class="flex items-center gap-3 text-xs text-nr-subtle">
            <span class="h-px flex-1 bg-nr-border" /> atau
            <span class="h-px flex-1 bg-nr-border" />
        </div>
        <Link :href="register()">
            <NrButton variant="outline" block
                ><UserRound class="h-4 w-4" /> Daftar sebagai member</NrButton
            >
        </Link>
    </template>
</template>
