<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Button } from '@/Components/ui/button';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { LogIn } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <div v-if="status" class="mb-4 text-sm font-medium text-success">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />

                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autofocus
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
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="mt-4 block">
                <label class="flex items-center gap-2">
                    <Checkbox v-model="form.remember" />
                    <span class="text-sm text-muted-foreground">Remember me</span>
                </label>
            </div>

            <div class="mt-4 flex items-center justify-end">
                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="rounded-md text-sm text-muted-foreground underline hover:text-foreground focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                >
                    Forgot your password?
                </Link>
            </div>

            <div class="mt-4">
                <Button
                    type="submit"
                    class="w-full"
                    :disabled="form.processing"
                >
                    <LogIn class="size-4" />
                    Log in
                </Button>
            </div>
        </form>

        <p class="mt-6 border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Not a member yet?
            <Link
                :href="route('register')"
                class="rounded-md font-semibold text-brand underline hover:text-brand/80 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
            >
                Register your callsign
            </Link>
        </p>
    </GuestLayout>
</template>
