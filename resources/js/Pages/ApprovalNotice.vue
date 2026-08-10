<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const page = usePage();
const status = computed(() => page.props.auth.user.status);
const rejected = computed(() => status.value === 'rejected');
</script>

<template>
    <GuestLayout>
        <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
            <div class="text-4xl">{{ rejected ? '🚫' : '⏳' }}</div>
            <h2 class="mt-4 text-xl font-semibold text-gray-900 dark:text-gray-100">
                {{ rejected ? 'Registration Rejected' : 'Awaiting Approval' }}
            </h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{
                    rejected
                        ? 'Your registration was not approved. Contact the club administrator if you believe this is a mistake.'
                        : 'Your account is pending administrator approval. You will be able to use the app once approved.'
                }}
            </p>
        </div>
    </GuestLayout>
</template>
