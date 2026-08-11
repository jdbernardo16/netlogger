<script setup>
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import { Button } from "@/Components/ui/button";
import { Checkbox } from "@/Components/ui/checkbox";
import { Input } from "@/Components/ui/input";
import { LogIn, Radio, KeyRound } from "@lucide/vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const submit = () => {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <!-- Status message -->
        <div v-if="status" class="mb-4 text-sm font-medium text-success">
            {{ status }}
        </div>

        <!-- Page heading -->
        <h1
            class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white"
        >
            Net Control Access
        </h1>

        <form @submit.prevent="submit">
            <!-- Callsign / Email -->
            <div>
                <InputLabel
                    for="email"
                    value="Callsign / Email"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <Radio
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="email"
                        type="email"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Enter callsign or email"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <!-- Passcode -->
            <div class="mt-4">
                <InputLabel
                    for="password"
                    value="Passcode"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <KeyRound
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="password"
                        type="password"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter passcode"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Keep session active -->
            <div class="mt-4 block">
                <label class="flex items-center gap-2">
                    <Checkbox v-model="form.remember" />
                    <span class="text-sm text-muted-foreground"
                        >Keep session active</span
                    >
                </label>
            </div>

            <!-- Forgot passcode -->
            <div class="mt-4 flex items-center justify-end">
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-sm text-muted-foreground hover:text-white underline focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Forgot passcode?
                </Link>
            </div>

            <!-- PTT Login Button -->
            <div class="mt-4">
                <Button
                    type="submit"
                    class="w-full ptt-button bg-signal font-display text-sm font-medium uppercase tracking-wide text-ink hover:bg-signal/80"
                    :class="[form.processing ? 'animate-pulse' : '']"
                    :disabled="form.processing"
                >
                    <LogIn class="size-4" />
                    {{
                        form.processing
                            ? "Transmitting..."
                            : "Press to Transmit"
                    }}
                </Button>
            </div>
        </form>

        <!-- Register link -->
        <p
            class="mt-6 border-t border-border pt-4 text-center text-sm text-muted-foreground"
        >
            Not licensed?
            <Link
                :href="route('register')"
                class="rounded-md font-semibold text-signal underline hover:text-signal/80 focus:outline-none focus:ring-2 focus:ring-signal focus:ring-offset-2"
            >
                Register your callsign
            </Link>
        </p>
    </GuestLayout>
</template>
