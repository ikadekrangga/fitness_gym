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
        title: 'Registrasi Akun Staf/Admin',
        description: 'Masukkan detail akun Anda di bawah ini untuk mendaftarkan akun baru',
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
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] transition"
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
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] transition"
                />
                <InputError :message="errors.email" />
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
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] transition"
                />
                <InputError :message="errors.password" />
            </div>

            <!-- Confirm Password -->
            <div class="grid gap-2">
                <Label for="password_confirmation" class="text-zinc-300">Konfirmasi Kata Sandi</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Ulangi kata sandi"
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] transition"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <!-- Submit button -->
            <Button
                type="submit"
                class="mt-3 w-full bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold py-5 rounded-xl shadow-[0_0_15px_rgba(163,230,53,0.15)] flex items-center justify-center gap-2 transition disabled:opacity-50"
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
                class="text-[#a3e635] hover:underline font-semibold ml-1"
                :tabindex="6"
            >
                Masuk ke Sistem
            </TextLink>
        </div>
    </Form>
</template>
