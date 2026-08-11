<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const page = usePage();
const status = computed(() => page.props.auth.user.status);
const rejected = computed(() => status.value === 'rejected');
const logout = () => router.post(route('logout'));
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
            <PrimaryButton class="mt-6" @click="logout">Log Out</PrimaryButton>
        </div>
    </GuestLayout>
</template>
