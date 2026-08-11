<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { KeyRound, Lock, Radio } from '@lucide/vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Reset Password" />

        <!-- Page heading -->
        <h1 class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white">
            Reset Passcode
        </h1>

        <form @submit.prevent="submit">
            <div>
                <InputLabel
                    for="email"
                    value="Callsign / Email"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text);"
                />

                <div class="relative mt-1">
                    <Radio
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="email"
                        type="email"
                        class="block w-full dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Enter callsign or email"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel
                    for="password"
                    value="New Passcode"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text);"
                />

                <div class="relative mt-1">
                    <KeyRound
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="password"
                        type="password"
                        class="block w-full dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="Enter new passcode"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4">
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Passcode"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text);"
                />

                <div class="relative mt-1">
                    <Lock
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="password_confirmation"
                        type="password"
                        class="block w-full dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Confirm new passcode"
                    />
                </div>

                <InputError
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <div class="mt-6">
                <Button
                    type="submit"
                    class="w-full ptt-button bg-signal font-display text-sm font-medium uppercase tracking-wide text-ink hover:bg-signal/80"
                    :class="[
                        form.processing
                            ? 'animate-pulse'
                            : '',
                    ]"
                    :disabled="form.processing"
                >
                    <KeyRound class="size-4" />
                    {{ form.processing ? 'Transmitting...' : 'Reset Passcode' }}
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
