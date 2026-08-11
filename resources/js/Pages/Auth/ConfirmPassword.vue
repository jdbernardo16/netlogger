<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { ShieldCheck, KeyRound } from '@lucide/vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Confirm Password" />

        <!-- Page heading -->
        <h1 class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white">
            Secure Area
        </h1>

        <div class="mb-4 text-sm text-muted-foreground">
            This is a secure area of the net control system. Please confirm your
            passcode before continuing.
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel
                    for="password"
                    value="Passcode"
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
                        autocomplete="current-password"
                        autofocus
                        placeholder="Enter passcode"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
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
                    <ShieldCheck class="size-4" />
                    {{ form.processing ? 'Transmitting...' : 'Confirm' }}
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
