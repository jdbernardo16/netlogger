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
        <div class="text-center">
            <div class="text-4xl" aria-hidden="true">{{ rejected ? '🚫' : '⏳' }}</div>
            <h2 class="mt-4 text-xl font-semibold text-gray-900">
                {{ rejected ? 'Registration Rejected' : 'Awaiting Approval' }}
            </h2>
            <p class="mt-2 text-sm text-gray-600">
                {{
                    rejected
                        ? 'Your registration was not approved. Contact the club administrator if you believe this is a mistake.'
                        : 'Your account is pending administrator approval. You will be able to use the app once approved.'
                }}
            </p>
        </div>
    </GuestLayout>
</template>
