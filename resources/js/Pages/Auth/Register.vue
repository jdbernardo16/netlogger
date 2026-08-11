<script setup>
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import { Button } from "@/Components/ui/button";
import { Input } from "@/Components/ui/input";
import {
    UserPlus,
    User,
    Radio,
    MapPin,
    Users,
    Mail,
    KeyRound,
    Lock,
} from "@lucide/vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const form = useForm({
    name: "",
    callsign: "",
    location: "",
    group_affiliation: "",
    email: "",
    password: "",
    password_confirmation: "",
});

const submit = () => {
    form.post(route("register"), {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Register" />

        <!-- Page heading -->
        <h1
            class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white"
        >
            New Station Registration
        </h1>

        <form @submit.prevent="submit">
            <!-- Name -->
            <div>
                <InputLabel
                    for="name"
                    value="Operator Name"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <User
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="name"
                        type="text"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.name"
                        required
                        autocomplete="name"
                        placeholder="Enter operator name"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <!-- Callsign -->
            <div class="mt-4">
                <InputLabel
                    for="callsign"
                    value="Callsign"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <Radio
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="callsign"
                        type="text"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9 uppercase"
                        v-model="form.callsign"
                        required
                        autofocus
                        autocomplete="callsign"
                        placeholder="e.g. DW3JUB"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.callsign" />
            </div>

            <!-- Location -->
            <div class="mt-4">
                <InputLabel
                    for="location"
                    value="QTH / Location"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <MapPin
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="location"
                        type="text"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9 uppercase"
                        v-model="form.location"
                        required
                        autocomplete="location"
                        placeholder="Enter QTH"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.location" />
            </div>

            <!-- Group Affiliation -->
            <div class="mt-4">
                <InputLabel
                    for="group_affiliation"
                    value="Net / Group"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <Users
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="group_affiliation"
                        type="text"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9 uppercase"
                        v-model="form.group_affiliation"
                        placeholder="DX3ARS"
                        autocomplete="group_affiliation"
                    />
                </div>

                <InputError
                    class="mt-2"
                    :message="form.errors.group_affiliation"
                />
            </div>

            <!-- Email -->
            <div class="mt-4">
                <InputLabel
                    for="email"
                    value="Email"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <Mail
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="email"
                        type="email"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.email"
                        required
                        autocomplete="username"
                        placeholder="Enter email address"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <!-- Password -->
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
                        autocomplete="new-password"
                        placeholder="Create passcode"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Confirm Password -->
            <div class="mt-4">
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Passcode"
                    class="font-mono text-xs uppercase tracking-wider"
                    style="color: var(--readout-text)"
                />

                <div class="relative mt-1">
                    <Lock
                        class="absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="password_confirmation"
                        type="password"
                        class="block w-full text-white dark:bg-[oklch(0.14_0.01_264)] pl-9"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Confirm passcode"
                    />
                </div>

                <InputError
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <!-- Already registered link -->
            <div class="mt-4 flex items-center justify-end">
                <Link
                    :href="route('login')"
                    class="rounded-md text-sm text-muted-foreground underline hover:text-white focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Already licensed?
                </Link>
            </div>

            <!-- Register Button -->
            <div class="mt-4">
                <Button
                    type="submit"
                    class="w-full ptt-button bg-signal font-display text-sm font-medium uppercase tracking-wide text-ink hover:bg-signal/80"
                    :class="[form.processing ? 'animate-pulse' : '']"
                    :disabled="form.processing"
                >
                    <UserPlus class="size-4" />
                    {{
                        form.processing ? "Transmitting..." : "Request License"
                    }}
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
