<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineOptions({
    layout: {
        title: 'Daftar sebagai Member',
        description:
            'Buat akun untuk melihat masa aktif, riwayat kunjungan, dan klaim voucher promo. Akun staf dibuat oleh admin.',
    },
});
</script>

<template>
    <Head title="Daftar Akun" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5 text-sm"
    >
        <div class="grid gap-5">
            <!-- Full Name -->
            <div class="grid gap-2">
                <Label for="name" class="text-zinc-300">Nama Lengkap</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    autofocus
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="Nama Lengkap Staf/Admin"
                    class="rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                />
                <InputError :message="errors.name" />
            </div>

            <!-- Email Address -->
            <div class="grid gap-2">
                <Label for="email" class="text-zinc-300">Alamat Email</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                    class="rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                />
                <InputError :message="errors.email" />
            </div>

            <!-- Phone -->
            <div class="grid gap-2">
                <Label for="phone" class="text-zinc-300">Nomor Telepon</Label>
                <Input
                    id="phone"
                    type="tel"
                    required
                    :tabindex="2"
                    autocomplete="tel"
                    name="phone"
                    placeholder="08xx-xxxx-xxxx"
                    class="rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                />
                <InputError :message="errors.phone" />
            </div>

            <!-- Password -->
            <div class="grid gap-2">
                <Label for="password" class="text-zinc-300">Kata Sandi</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    class="rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                />
                <InputError :message="errors.password" />
            </div>

            <!-- Confirm Password -->
            <div class="grid gap-2">
                <Label for="password_confirmation" class="text-zinc-300"
                    >Konfirmasi Kata Sandi</Label
                >
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Ulangi kata sandi"
                    class="rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <!-- Submit button -->
            <Button
                type="submit"
                class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-[#a3e635] py-5 font-bold text-black shadow-[0_0_15px_rgba(163,230,53,0.15)] transition hover:bg-[#8ecb2d] disabled:opacity-50"
                tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Buat Akun Baru
            </Button>
        </div>

        <!-- Redirect to Login -->
        <div class="text-center text-xs text-zinc-400">
            Sudah memiliki akun?
            <TextLink
                :href="login()"
                class="ml-1 font-semibold text-[#a3e635] hover:underline"
                :tabindex="6"
            >
                Masuk ke Sistem
            </TextLink>
        </div>
    </Form>
</template>
