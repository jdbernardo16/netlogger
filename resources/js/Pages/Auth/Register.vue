<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { UserPlus } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    callsign: '',
    location: '',
    group_affiliation: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Register" />

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Name" />

                <Input
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="mt-4">
                <InputLabel for="callsign" value="Callsign" />

                <Input
                    id="callsign"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.callsign"
                    required
                    autofocus
                    autocomplete="callsign"
                />

                <InputError class="mt-2" :message="form.errors.callsign" />
            </div>

            <div class="mt-4">
                <InputLabel for="location" value="Location" />

                <Input
                    id="location"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.location"
                    required
                    autocomplete="location"
                />

                <InputError class="mt-2" :message="form.errors.location" />
            </div>

            <div class="mt-4">
                <InputLabel for="group_affiliation" value="Group Affiliation" />

                <Input
                    id="group_affiliation"
                    type="text"
                    class="mt-1 block w-full uppercase"
                    v-model="form.group_affiliation"
                    placeholder="DX3ARS"
                    autocomplete="group_affiliation"
                />

                <InputError class="mt-2" :message="form.errors.group_affiliation" />
            </div>

            <div class="mt-4">
                <InputLabel for="email" value="Email" />

                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4">
                <InputLabel for="password" value="Password" />

                <Input
                    id="password"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4">
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                />

                <Input
                    id="password_confirmation"
                    type="password"
                    class="mt-1 block w-full"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />

                <InputError
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <div class="mt-4 flex items-center justify-end">
                <Link
                    :href="route('login')"
                    class="rounded-md text-sm text-muted-foreground underline hover:text-foreground focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Already registered?
                </Link>
            </div>

            <div class="mt-4">
                <Button
                    type="submit"
                    class="w-full"
                    :disabled="form.processing"
                >
                    <UserPlus class="size-4" />
                    Register
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
