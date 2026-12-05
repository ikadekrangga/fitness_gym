<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

type Props = {
    mustVerifyEmail: boolean;
    status?: string;
};

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan Profil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Pengaturan Profil" />

    <h1 class="sr-only">Pengaturan Profil</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Informasi Profil"
            description="Perbarui nama lengkap, alamat email, dan nomor telepon Anda di bawah ini"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <!-- Name -->
            <div class="grid gap-2">
                <Label for="name" class="text-zinc-300">Nama Lengkap</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Nama Lengkap"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <!-- Email Address -->
            <div class="grid gap-2">
                <Label for="email" class="text-zinc-300">Alamat Email</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="email@example.com"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <!-- Phone (No. Telepon) -->
            <div class="grid gap-2">
                <Label for="phone" class="text-zinc-300"
                    >No. Telepon (WhatsApp)</Label
                >
                <Input
                    id="phone"
                    class="mt-1 block w-full rounded-xl border-zinc-800 bg-zinc-950/80 text-zinc-100 transition placeholder:text-zinc-600 focus-visible:ring-[#a3e635]"
                    name="phone"
                    :default-value="user.phone ?? undefined"
                    required
                    placeholder="08xxxxxxxxxx"
                />
                <InputError class="mt-2" :message="errors.phone" />
            </div>

            <div v-if="mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Alamat email Anda belum diverifikasi.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Klik di sini untuk mengirim ulang email verifikasi.
                    </Link>
                </p>

                <div
                    v-if="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Link verifikasi baru telah dikirim ke alamat email Anda.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    class="flex items-center justify-center rounded-xl bg-[#a3e635] px-6 py-5 font-bold text-black transition hover:bg-[#8ecb2d] disabled:opacity-50"
                    data-test="update-profile-button"
                    >Simpan Perubahan</Button
                >
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
