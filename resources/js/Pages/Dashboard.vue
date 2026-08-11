<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({ sessions: Array });

const { auth } = usePage().props;

const showModal = ref(false);
const form = useForm({
    // keep in sync with NetcallSession::DEFAULT_*
    name: 'DX3ARS NET',
    frequency: '145.620',
    controller_callsign: auth.user?.callsign ?? '',
    controller_name: auth.user?.name ?? '',
    notes: '',
});

const onKeydown = (e) => {
    if (e.key === 'Escape' && showModal.value) showModal.value = false;
};

onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));

const submit = () => {
    form.post('/sessions', {
        onSuccess: () => {
            form.reset();
            showModal.value = false;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Netcall Sessions</h2>
                    <PrimaryButton @click="showModal = true">START NETCALL</PrimaryButton>
                </div>

                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left">Session</th>
                                <th scope="col" class="px-4 py-3 text-left">Frequency</th>
                                <th scope="col" class="px-4 py-3 text-left">Controller</th>
                                <th scope="col" class="px-4 py-3 text-left">Started</th>
                                <th scope="col" class="px-4 py-3 text-left">Ended</th>
                                <th scope="col" class="px-4 py-3 text-left">Stations</th>
                                <th scope="col" class="px-4 py-3 text-left"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="session in sessions" :key="session.id">
                                <td class="px-4 py-3 font-semibold">
                                    {{ session.name }}
                                    <span v-if="session.is_live" class="ml-2 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-200">
                                        ● LIVE
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ session.frequency }}</td>
                                <td class="px-4 py-3">
                                    <template v-if="session.controller_callsign">
                                        <span class="font-mono">{{ session.controller_callsign }}</span>
                                        <span v-if="session.controller_name" class="ml-1 text-gray-500 dark:text-gray-400">/ {{ session.controller_name }}</span>
                                    </template>
                                    <span v-else class="text-gray-400">—</span>
                                </td>
                                <td class="px-4 py-3">{{ session.started_at }}</td>
                                <td class="px-4 py-3">{{ session.ended_at ?? '—' }}</td>
                                <td class="px-4 py-3">{{ session.checkins_count }}</td>
                                <td class="px-4 py-3">
                                    <Link :href="`/sessions/${session.id}`"
                                        class="text-brand hover:underline dark:text-brand">
                                        {{ session.is_live ? 'Open Console' : 'View' }}
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="sessions.length === 0">
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                    No sessions yet. Start your first netcall!
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Start Netcall modal -->
        <div v-if="showModal" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showModal = false">
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Start Netcall</h3>
                <form @submit.prevent="submit" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Session Name</label>
                        <input v-model="form.name" type="text" required
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Frequency (MHz)</label>
                        <input v-model="form.frequency" type="text"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Controller Callsign</label>
                            <input v-model="form.controller_callsign" type="text" required
                                class="mt-1 w-full rounded-md border-gray-300 font-mono uppercase shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Controller Name</label>
                            <input v-model="form.controller_name" type="text" required
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes</label>
                        <textarea v-model="form.notes" rows="3"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showModal = false"
                            class="rounded-md bg-gray-500 px-4 py-2 text-sm text-white hover:bg-gray-400">Cancel</button>
                        <button type="submit" :disabled="form.processing"
                            class="rounded-md bg-brand px-4 py-2 text-sm text-white hover:bg-brand/90 disabled:opacity-50">
                            Start Session
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
