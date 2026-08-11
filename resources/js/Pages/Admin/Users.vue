<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, router, usePage } from '@inertiajs/vue3';

defineProps({ users: Array });

const currentUserId = usePage().props.auth.user.id;

const badge = (status) =>
    ({
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
        approved: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    })[status];

const approve = (id) => router.post(`/admin/users/${id}/approve`);
const reject = (id) => router.post(`/admin/users/${id}/reject`);
const toggleRole = (user) =>
    router.patch(`/admin/users/${user.id}/role`, { role: user.role === 'admin' ? 'user' : 'admin' });
</script>

<template>
    <Head title="User Management" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">User Management</h2>
                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left">Name</th>
                                <th scope="col" class="px-4 py-3 text-left">Callsign</th>
                                <th scope="col" class="px-4 py-3 text-left">Email</th>
                                <th scope="col" class="px-4 py-3 text-left">Location</th>
                                <th scope="col" class="px-4 py-3 text-left">Group</th>
                                <th scope="col" class="px-4 py-3 text-left">Role</th>
                                <th scope="col" class="px-4 py-3 text-left">Status</th>
                                <th scope="col" class="px-4 py-3 text-left">Joined</th>
                                <th scope="col" class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="users.length === 0">
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">No users found.</td>
                            </tr>
                            <tr v-for="user in users" :key="user.id">
                                <td class="px-4 py-3">{{ user.name }}</td>
                                <td class="px-4 py-3 font-mono font-semibold">{{ user.callsign }}</td>
                                <td class="px-4 py-3">{{ user.email }}</td>
                                <td class="px-4 py-3">{{ user.location }}</td>
                                <td class="px-4 py-3">{{ user.group_affiliation }}</td>
                                <td class="px-4 py-3">
                                    <button
                                        v-if="user.id !== currentUserId"
                                        type="button"
                                        @click="toggleRole(user)"
                                        class="rounded bg-gray-100 px-2 py-1 text-xs hover:bg-gray-200 dark:bg-gray-600 dark:hover:bg-gray-500"
                                    >
                                        {{ user.role }}
                                    </button>
                                    <span v-else>{{ user.role }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-medium" :class="badge(user.status)">
                                        {{ user.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ user.created_at }}</td>
                                <td class="px-4 py-3">
                                    <template v-if="user.status === 'pending'">
                                        <PrimaryButton class="mr-2 !bg-green-600" @click="approve(user.id)">Approve</PrimaryButton>
                                        <button type="button" @click="reject(user.id)" class="rounded bg-danger px-3 py-2 text-xs text-white hover:bg-danger/90">Reject</button>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
