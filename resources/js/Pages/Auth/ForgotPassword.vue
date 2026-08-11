<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Mail, Radio } from '@lucide/vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Forgot Password" />

        <!-- Page heading -->
        <h1 class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white">
            Passcode Recovery
        </h1>

        <div class="mb-4 text-sm text-muted-foreground">
            Forgot your passcode? No problem. Just let us know your callsign or
            email address and we will send you a passcode reset link that will allow
            you to choose a new one.
        </div>

        <div
            v-if="status"
            class="mb-4 text-sm font-medium text-success"
        >
            {{ status }}
        </div>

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
                    <Mail class="size-4" />
                    {{ form.processing ? 'Transmitting...' : 'Send Reset Link' }}
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
