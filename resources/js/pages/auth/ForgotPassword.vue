<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { ArrowRight, Mail, UserRound } from 'lucide-vue-next';
import { ref, watch } from 'vue';
import NrButton from '@/components/nr/NrButton.vue';
import NrField from '@/components/nr/NrField.vue';
import NrIconChip from '@/components/nr/NrIconChip.vue';
import NrModal from '@/components/nr/NrModal.vue';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Lupa kata sandi?',
        description:
            'Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.',
    },
});

const props = defineProps<{ status?: string }>();

// Fortify returns a status message after the link is sent: show it as the "Cek email" dialog.
const sent = ref(Boolean(props.status));
watch(
    () => props.status,
    (value) => (sent.value = Boolean(value)),
);
</script>

<template>
    <Form
        v-bind="email.form()"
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
            autocomplete="off"
            placeholder="nama@email.com"
            :icon="Mail"
            :error="errors.email"
        />
        <NrButton
            type="submit"
            block
            :loading="processing"
            data-test="email-password-reset-link-button"
        >
            <ArrowRight class="h-4 w-4" /> Kirim Tautan Reset
        </NrButton>
    </Form>

    <Link :href="login()">
        <NrButton variant="outline" block
            ><UserRound class="h-4 w-4" /> Kembali ke Masuk</NrButton
        >
    </Link>

    <NrModal v-model:open="sent" :width="420" center>
        <NrIconChip :icon="Mail" />
        <div class="flex flex-col gap-1.5">
            <h2 class="nr-h2">Cek email Anda</h2>
            <p class="text-sm text-nr-muted">
                {{ status }} Tautan berlaku 60 menit.
            </p>
        </div>
        <Link :href="login()" class="w-full"
            ><NrButton block>Kembali ke Masuk</NrButton></Link
        >
    </NrModal>
</template>
