<script setup>
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card, CardContent, CardHeader, CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/components/ui/table';

const props = defineProps({
    session: Object,
    checkins: Array,
    is_live: Boolean,
});

const searchQuery = ref('');
const searchResults = ref([]);
const selected = ref(null);
const focused = ref(false);
const error = ref('');
const showQuickAdd = ref(false);
const quickForm = ref({ callsign: '', name: '', location: '', group_affiliation: '' });
const quickBusy = ref(false);
const checkingIn = ref(false);

const checkins = ref([...props.checkins]);
watch(() => props.checkins, (value) => { checkins.value = value; });

let debounceTimer = null;
const onSearch = () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(async () => {
        const q = searchQuery.value.trim();
        if (q.length < 2) {
            searchResults.value = [];
            return;
        }
        try {
            const { data } = await axios.get('/api/stations/search', { params: { q } });
            searchResults.value = data;
        } catch {
            searchResults.value = [];
        }
    }, 300);
};

const selectStation = (station) => {
    selected.value = station;
    searchQuery.value = station.callsign;
    searchResults.value = [];
    focused.value = false;
    error.value = '';
};

const clearSelection = () => {
    selected.value = null;
    searchQuery.value = '';
    searchResults.value = [];
    showQuickAdd.value = false;
    quickForm.value = { callsign: '', name: '', location: '', group_affiliation: '' };
    error.value = '';
};

const logCheckin = async (force = false) => {
    error.value = '';
    const callsign = (selected.value?.callsign ?? searchQuery.value).trim().toUpperCase();
    if (!callsign) {
        error.value = 'Type a callsign or select a station first.';
        return;
    }

    checkingIn.value = true;
    try {
        const { data } = await axios.post(`/api/sessions/${props.session.id}/checkins`, { callsign, force });

        if (data.duplicate) {
            if (window.confirm(data.message)) {
                return logCheckin(true);
            }
            return;
        }

        clearSelection();
        router.reload({ only: ['checkins'] });
    } catch (e) {
        const response = e.response?.data;
        if (response?.not_found) {
            showQuickAdd.value = true;
            quickForm.value = { callsign, name: '', location: '', group_affiliation: '' };
            return;
        }
        error.value = response?.message ?? 'Failed to log check-in.';
        if (response?.session_ended) {
            router.reload({ only: ['checkins', 'is_live'] });
        }
    } finally {
        checkingIn.value = false;
    }
};

const submitQuickAdd = async (logToo) => {
    error.value = '';
    quickBusy.value = true;
    try {
        const url = logToo
            ? `/api/sessions/${props.session.id}/quick-checkins`
            : '/api/database/quick';
        await axios.post(url, quickForm.value);

        showQuickAdd.value = false;
        if (logToo) {
            clearSelection();
        } else {
            selected.value = null;
            searchQuery.value = quickForm.value.callsign;
            quickForm.value = { callsign: '', name: '', location: '', group_affiliation: '' };
        }
        router.reload({ only: ['checkins'] });
    } catch (e) {
        error.value = e.response?.data?.message
            ?? Object.values(e.response?.data?.errors ?? {}).flat().join(', ')
            ?? 'Failed to add station.';
    } finally {
        quickBusy.value = false;
    }
};

const toggleAck = async (checkin, value) => {
    const previous = checkin.acknowledged;
    checkin.acknowledged = value;
    try {
        const { data } = await axios.patch(`/api/checkins/${checkin.id}/acknowledge`, { acknowledged: value });
        checkin.acknowledged = data.acknowledged;
    } catch {
        checkin.acknowledged = previous;
        error.value = 'Failed to update acknowledgment.';
    }
};

const endSession = () => {
    if (window.confirm(`End netcall "${props.session.name}"?`)) {
        router.post(`/sessions/${props.session.id}/end`);
    }
};

let pollTimer = null;
const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};
const startPolling = () => {
    if (!props.is_live || pollTimer) return;
    pollTimer = setInterval(() => {
        router.reload({ only: ['checkins', 'is_live'], preserveScroll: true });
    }, 5000);
};

onMounted(startPolling);
watch(() => props.is_live, (live) => (live ? startPolling() : stopPolling()));
onBeforeUnmount(stopPolling);
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 class="font-display text-2xl font-bold text-ink dark:text-white sm:text-3xl">
                            {{ session.name }}
                        </h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            <span v-if="session.frequency" class="font-mono font-semibold text-brand dark:text-brand">{{ session.frequency }}</span>
                            <span v-if="session.frequency" class="mx-2">·</span>
                            Started {{ session.started_at }}
                            <template v-if="!is_live && session.ended_at">
                                <span class="mx-2">·</span>
                                Ended {{ session.ended_at }}
                            </template>
                        </p>
                        <p v-if="session.notes" class="mt-2 max-w-2xl text-sm text-muted-foreground">{{ session.notes }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge v-if="is_live" class="bg-online text-white dark:bg-online">
                            <span class="mr-1 inline-block size-2 animate-pulse rounded-full bg-white" />
                            LIVE
                        </Badge>
                        <Badge v-else variant="secondary">ENDED</Badge>
                        <Button v-if="is_live" variant="destructive" @click="endSession">END NETCALL</Button>
                    </div>
                </header>

                <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <Card class="h-fit">
                        <CardHeader>
                            <CardTitle class="font-display">Log Check-In</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="relative">
                                <label for="callsign-search" class="mb-1 block text-sm font-medium text-muted-foreground">Callsign</label>
                                <Input
                                    id="callsign-search"
                                    v-model="searchQuery"
                                    placeholder="Search callsign or name…"
                                    autocomplete="off"
                                    class="h-10 font-mono text-base uppercase"
                                    @input="onSearch"
                                    @focus="focused = true"
                                    @blur="setTimeout(() => { focused = false; }, 150)"
                                />
                                <div
                                    v-if="focused && searchResults.length > 0"
                                    class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-border bg-card shadow-lg"
                                >
                                    <button
                                        v-for="station in searchResults"
                                        :key="station.id"
                                        type="button"
                                        class="flex w-full items-center justify-between gap-2 border-b border-border px-3 py-2 text-left last:border-b-0 hover:bg-muted"
                                        @mousedown.prevent="selectStation(station)"
                                    >
                                        <span class="font-mono text-sm font-semibold text-brand">{{ station.callsign }}</span>
                                        <span class="truncate text-xs text-muted-foreground">
                                            {{ station.name }}{{ station.location ? ` · ${station.location}` : '' }}
                                        </span>
                                    </button>
                                </div>
                            </div>

                            <div v-if="selected" class="rounded-lg border border-brand/30 bg-brand/5 p-4 dark:bg-brand/10">
                                <p class="font-display text-xl font-bold text-ink dark:text-white">{{ selected.callsign }}</p>
                                <dl class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 text-sm sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs uppercase tracking-wide text-muted-foreground">Name</dt>
                                        <dd class="font-medium text-ink dark:text-white">{{ selected.name || '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs uppercase tracking-wide text-muted-foreground">Group</dt>
                                        <dd class="font-medium text-ink dark:text-white">{{ selected.group_affiliation || '—' }}</dd>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <dt class="text-xs uppercase tracking-wide text-muted-foreground">Location</dt>
                                        <dd class="font-medium text-ink dark:text-white">{{ selected.location || '—' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div v-if="showQuickAdd" class="rounded-lg border border-danger/30 bg-danger/5 p-4 dark:bg-danger/10">
                                <p class="text-sm font-semibold text-ink dark:text-white">Not in database — add details</p>
                                <div class="mt-3 space-y-3">
                                    <div>
                                        <label for="quick-callsign" class="mb-1 block text-sm font-medium text-muted-foreground">Callsign</label>
                                        <Input id="quick-callsign" v-model="quickForm.callsign" disabled class="h-9 font-mono uppercase" />
                                    </div>
                                    <div>
                                        <label for="quick-name" class="mb-1 block text-sm font-medium text-muted-foreground">Name</label>
                                        <Input id="quick-name" v-model="quickForm.name" class="h-9" />
                                    </div>
                                    <div>
                                        <label for="quick-location" class="mb-1 block text-sm font-medium text-muted-foreground">Location</label>
                                        <Input id="quick-location" v-model="quickForm.location" class="h-9" />
                                    </div>
                                    <div>
                                        <label for="quick-group" class="mb-1 block text-sm font-medium text-muted-foreground">Group Affiliation</label>
                                        <Input id="quick-group" v-model="quickForm.group_affiliation" class="h-9" />
                                    </div>
                                    <div class="flex flex-wrap gap-2 pt-1">
                                        <Button :disabled="quickBusy" @click="submitQuickAdd(true)">Add to DB + Log</Button>
                                        <Button variant="secondary" :disabled="quickBusy" @click="submitQuickAdd(false)">Add to DB only</Button>
                                    </div>
                                </div>
                            </div>

                            <p v-if="error" class="rounded-md bg-danger/10 px-3 py-2 text-sm font-medium text-danger" role="alert">{{ error }}</p>

                            <div class="flex gap-2 pt-1">
                                <Button
                                    class="h-11 flex-1 bg-brand text-white hover:bg-brand/90 dark:bg-brand dark:text-white dark:hover:bg-brand/90"
                                    size="lg"
                                    :disabled="checkingIn || !is_live"
                                    @click="logCheckin()"
                                >
                                    LOG CHECK-IN
                                </Button>
                                <Button variant="secondary" size="lg" @click="clearSelection">Clear</Button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="flex-row items-center justify-between space-y-0">
                            <CardTitle class="font-display">
                                Session Log
                                <span class="ml-2 text-sm font-normal text-muted-foreground">{{ checkins.length }} station{{ checkins.length === 1 ? '' : 's' }}</span>
                            </CardTitle>
                            <div class="flex items-center gap-3 text-sm">
                                <a :href="`/sessions/${session.id}/print`" target="_blank" class="text-brand hover:underline dark:text-brand">Print</a>
                                <a :href="`/sessions/${session.id}/export`" class="text-brand hover:underline dark:text-brand">CSV</a>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead class="w-12">✓</TableHead>
                                        <TableHead>Callsign</TableHead>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Location</TableHead>
                                        <TableHead>Group</TableHead>
                                        <TableHead class="text-right">Time</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="checkin in checkins" :key="checkin.id">
                                        <TableCell>
                                            <Checkbox
                                                :model-value="checkin.acknowledged"
                                                :disabled="!is_live"
                                                @update:model-value="toggleAck(checkin, $event)"
                                            />
                                        </TableCell>
                                        <TableCell class="font-mono text-sm font-semibold text-brand dark:text-brand">{{ checkin.callsign }}</TableCell>
                                        <TableCell>{{ checkin.name || '—' }}</TableCell>
                                        <TableCell>{{ checkin.location || '—' }}</TableCell>
                                        <TableCell>{{ checkin.group_affiliation || '—' }}</TableCell>
                                        <TableCell class="text-right tabular-nums text-muted-foreground">{{ checkin.checked_in_at }}</TableCell>
                                    </TableRow>
                                    <TableRow v-if="checkins.length === 0">
                                        <TableCell colspan="6" class="h-24 text-center text-muted-foreground">
                                            No check-ins yet. Stations will appear here as they log in.
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
