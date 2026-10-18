<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Masuk Ke Akun Anda',
        description: 'Masukkan email dan kata sandi Anda untuk mengakses kasir/admin',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();
</script>

<template>
    <Head title="Masuk" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-[#a3e635] bg-[#a3e635]/10 border border-[#a3e635]/25 p-3 rounded-xl"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6 text-sm"
    >
        <div class="grid gap-6">
            <!-- Email address -->
            <div class="grid gap-2">
                <Label for="email" class="text-zinc-300">Alamat Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="email@example.com"
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] focus-visible:border-[#a3e635] transition"
                />
                <InputError :message="errors.email" />
            </div>

            <!-- Password -->
            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password" class="text-zinc-300">Kata Sandi</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-xs text-zinc-400 hover:text-[#a3e635] transition"
                        :tabindex="5"
                    >
                        Lupa password?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Password Anda"
                    class="rounded-xl bg-zinc-950/80 border-zinc-800 text-zinc-100 placeholder:text-zinc-600 focus-visible:ring-[#a3e635] transition"
                />
                <InputError :message="errors.password" />
            </div>

            <!-- Remember me -->
            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3 cursor-pointer select-none text-zinc-400 hover:text-zinc-300 transition">
                    <Checkbox 
                        id="remember" 
                        name="remember" 
                        :tabindex="3" 
                        class="border-zinc-700 data-[state=checked]:bg-[#a3e635] data-[state=checked]:text-black rounded"
                    />
                    <span class="text-xs">Ingat saya di perangkat ini</span>
                </Label>
            </div>

            <!-- Submit button -->
            <Button
                type="submit"
                class="mt-4 w-full bg-[#a3e635] text-black hover:bg-[#8ecb2d] font-bold py-5 rounded-xl shadow-[0_0_15px_rgba(163,230,53,0.15)] flex items-center justify-center gap-2 transition disabled:opacity-50"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Masuk Sekarang
            </Button>
        </div>

        <!-- Register redirect -->
        <div
            class="text-center text-xs text-zinc-400"
            v-if="canRegister"
        >
            Belum memiliki akun?
            <TextLink :href="register()" :tabindex="5" class="text-[#a3e635] hover:underline font-semibold ml-1">Daftar Akun Baru</TextLink>
        </div>
    </Form>
</template>
