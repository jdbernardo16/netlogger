<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Input } from '@/Components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import SignalMeter from '@/Components/SignalMeter.vue';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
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

const showDeleteConfirm = ref(false);
const pendingDelete = ref(null);
const deleting = ref(false);

const remove = (entry) => {
    pendingDelete.value = entry;
    showDeleteConfirm.value = true;
};

const deleteEntry = () => {
    deleting.value = true;
    router.delete(`/database/${pendingDelete.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteConfirm.value = false;
            pendingDelete.value = null;
            deleting.value = false;
        },
        onError: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between">
                        <h2 class="font-display text-2xl font-bold uppercase tracking-widest text-ink dark:text-white">Station Database</h2>
                    <Button v-if="isAdmin" class="bg-signal text-ink hover:bg-signal/80" @click="openCreate">
                        <Plus class="size-4" />
                        Add Entry
                    </Button>
                </div>

                <div class="relative mt-4">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="q"
                        type="search"
                        placeholder="Search callsign, name, location, group..."
                        class="pl-9"
                    />
                </div>

                <Card v-if="showForm" class="mt-4">
                    <CardContent>
                        <form @submit.prevent="submit" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <Input v-model="form.callsign" placeholder="Callsign *" required class="uppercase dark:bg-[oklch(0.14_0.01_264)]" />
                            <Input v-model="form.name" placeholder="Name" class="uppercase dark:bg-[oklch(0.14_0.01_264)]" />
                            <Input v-model="form.location" placeholder="Location" class="uppercase dark:bg-[oklch(0.14_0.01_264)]" />
                            <Input v-model="form.group_affiliation" placeholder="Group" class="uppercase dark:bg-[oklch(0.14_0.01_264)]" />
                            <div class="flex gap-2">
                                <Button type="submit" class="bg-signal text-ink hover:bg-signal/80" :disabled="form.processing">
                                    Save
                                </Button>
                                <Button type="button" variant="ghost" @click="showForm = false">
                                    Cancel
                                </Button>
                            </div>
                        </form>
                        <InputError :message="form.errors.callsign" class="mt-2" />
                    </CardContent>
                </Card>

                <Card class="mt-6">
                    <CardContent class="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Callsign</TableHead>
                                    <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Name</TableHead>
                                    <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Location</TableHead>
                                    <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Group</TableHead>
                                    <TableHead v-if="isAdmin" class="uppercase text-xs tracking-wide text-muted-foreground">Actions</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="entry in entries.data" :key="entry.id" class="hover:bg-muted">
                                    <TableCell class="py-2 font-mono font-semibold">{{ entry.callsign }}</TableCell>
                                    <TableCell class="py-2">{{ entry.name }}</TableCell>
                                    <TableCell class="py-2">{{ entry.location }}</TableCell>
                                    <TableCell class="py-2">{{ entry.group_affiliation }}</TableCell>
                                    <TableCell v-if="isAdmin" class="py-2">
                                        <div class="flex items-center gap-1">
                                            <Button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-primary" title="Edit entry" aria-label="Edit entry" @click="openEdit(entry)">
                                                <Pencil class="size-4" />
                                            </Button>
                                            <Button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-destructive" title="Delete entry" aria-label="Delete entry" @click="remove(entry)">
                                                <Trash2 class="size-4" />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                                <TableRow v-if="entries.data.length === 0" class="hover:bg-transparent">
                                    <TableCell :colspan="isAdmin ? 5 : 4" class="py-8 text-center text-muted-foreground">
                                        No entries found.
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                        <Pagination :links="entries.links" />
                    </CardContent>
                </Card>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="showDeleteConfirm"
            :title="`Delete ${pendingDelete?.callsign}?`"
            description="This entry will be permanently removed from the database."
            confirm-label="Delete"
            variant="danger"
            :loading="deleting"
            @confirm="deleteEntry"
        />
    </AuthenticatedLayout>
</template>
