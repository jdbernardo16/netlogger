<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({ entries: Object });
const { auth } = usePage().props;
const isAdmin = auth.user.role === 'admin';

const q = ref(new URLSearchParams(window.location.search).get('q') ?? '');
let debounceTimer;
watch(q, (value) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/database', { q: value }, { preserveState: true, replace: true });
    }, 300);
});

const showForm = ref(false);
const form = useForm({ callsign: '', name: '', location: '', group_affiliation: '' });
const editing = ref(null);

const openCreate = () => {
    editing.value = null;
    form.reset();
    showForm.value = true;
};

const openEdit = (entry) => {
    editing.value = entry.id;
    form.callsign = entry.callsign;
    form.name = entry.name;
    form.location = entry.location;
    form.group_affiliation = entry.group_affiliation;
    showForm.value = true;
};

const submit = () => {
    if (editing.value) {
        form.patch(`/database/${editing.value}`, {
            onSuccess: () => { showForm.value = false; },
        });
    } else {
        form.post('/database', {
            onSuccess: () => { showForm.value = false; },
        });
    }
};

const remove = (entry) => {
    if (confirm(`Delete ${entry.callsign}?`)) {
        router.delete(`/database/${entry.id}`);
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Station Database</h2>
                    <button v-if="isAdmin" @click="openCreate"
                        class="rounded-md bg-brand px-4 py-2 text-sm text-white hover:bg-brand/90">
                        Add Entry
                    </button>
                </div>

                <div class="mt-4">
                    <input v-model="q" type="search" placeholder="Search callsign, name, location, group..."
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                </div>

                <div v-if="showForm" class="mt-4 rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                    <form @submit.prevent="submit" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <input v-model="form.callsign" placeholder="Callsign *" required
                            class="rounded-md border-gray-300 uppercase shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <input v-model="form.name" placeholder="Name"
                            class="rounded-md border-gray-300 uppercase shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <input v-model="form.location" placeholder="Location"
                            class="rounded-md border-gray-300 uppercase shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <input v-model="form.group_affiliation" placeholder="Group"
                            class="rounded-md border-gray-300 uppercase shadow-sm focus:border-brand focus:ring-brand dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" />
                        <div class="flex gap-2">
                            <button type="submit" :disabled="form.processing" class="rounded-md bg-brand px-4 py-2 text-sm text-white hover:bg-brand/90 disabled:opacity-50">
                                Save
                            </button>
                            <button type="button" @click="showForm = false"
                                class="rounded-md bg-gray-500 px-4 py-2 text-sm text-white hover:bg-gray-400">
                                Cancel
                            </button>
                        </div>
                    </form>
                    <p v-if="form.errors.callsign" class="mt-2 text-sm text-red-600">{{ form.errors.callsign }}</p>
                </div>

                <div class="mt-6 overflow-hidden bg-white shadow-sm dark:bg-gray-800 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left">Callsign</th>
                                <th scope="col" class="px-4 py-3 text-left">Name</th>
                                <th scope="col" class="px-4 py-3 text-left">Location</th>
                                <th scope="col" class="px-4 py-3 text-left">Group</th>
                                <th v-if="isAdmin" scope="col" class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="entry in entries.data" :key="entry.id">
                                <td class="px-4 py-2 font-mono font-semibold">{{ entry.callsign }}</td>
                                <td class="px-4 py-2">{{ entry.name }}</td>
                                <td class="px-4 py-2">{{ entry.location }}</td>
                                <td class="px-4 py-2">{{ entry.group_affiliation }}</td>
                                <td v-if="isAdmin" class="px-4 py-2">
                                    <button type="button" @click="openEdit(entry)" class="mr-2 text-brand hover:underline">Edit</button>
                                    <button type="button" @click="remove(entry)" class="text-danger hover:underline">Delete</button>
                                </td>
                            </tr>
                            <tr v-if="entries.data.length === 0">
                                <td :colspan="isAdmin ? 5 : 4" class="px-4 py-8 text-center text-gray-500">No entries found.</td>
                            </tr>
                        </tbody>
                    </table>
                    <Pagination :links="entries.links" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
