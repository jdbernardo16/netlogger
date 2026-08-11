<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Button } from '@/Components/ui/button';
import { LogOut, MailCheck } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Email Verification" />

        <!-- Page heading -->
        <h1 class="mb-6 text-center font-display text-2xl font-semibold uppercase tracking-widest text-white">
            Verify Station
        </h1>

        <div class="mb-4 text-sm text-muted-foreground">
            Thanks for signing up! Before getting started, could you verify your
            email address by clicking on the link we just emailed to you? If you
            didn't receive the email, we will gladly send you another.
        </div>

        <div
            class="mb-4 text-sm font-medium text-success"
            v-if="verificationLinkSent"
        >
            A new verification link has been sent to the email address you
            provided during registration.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between gap-3">
                <Button
                    :disabled="form.processing"
                    class="ptt-button bg-signal font-display text-sm font-medium uppercase tracking-wide text-ink hover:bg-signal/80"
                    :class="[
                        form.processing
                            ? 'animate-pulse'
                            : '',
                    ]"
                >
                    <MailCheck class="size-4" />
                    {{ form.processing ? 'Transmitting...' : 'Resend Link' }}
                </Button>

                <Button variant="ghost" as-child>
                    <Link
                        :href="route('logout')"
                        method="post"
                        class="gap-1.5"
                    >
                        <LogOut class="size-4" />
                        Sign Off
                    </Link>
                </Button>
            </div>
        </form>
    </GuestLayout>
</template>
