<script setup>
import axios from "axios";
import { router, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ConfirmDialog from "@/Components/ConfirmDialog.vue";
import { Badge } from "@/Components/ui/badge";
import { Button } from "@/Components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card";
import { Checkbox } from "@/Components/ui/checkbox";
import { Input } from "@/Components/ui/input";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/Components/ui/table";
import SignalMeter from "@/Components/SignalMeter.vue";
import { CheckCheck, Download, Printer, RadioTower, Square } from "@lucide/vue";

const props = defineProps({
    session: Object,
    checkins: Array,
    is_live: Boolean,
});

const searchQuery = ref("");
const searchResults = ref([]);
const selected = ref(null);
const focused = ref(false);
const highlightIndex = ref(-1);
const error = ref("");
const showQuickAdd = ref(false);
const quickForm = ref({
    callsign: "",
    name: "",
    location: "",
    group_affiliation: "",
});
const quickBusy = ref(false);
const checkingIn = ref(false);
const ending = ref(false);
const showEndConfirm = ref(false);
const showDupConfirm = ref(false);
const pendingDup = ref(null);

const openPrint = () => {
    window.open(route("sessions.print", props.session.id), "_blank");
};

const endConfirmDescription = computed(
    () => `Close session "${props.session.name}" and stop accepting check-ins?`,
);

const checkins = ref([...props.checkins]);
const acknowledgedCount = computed(
    () => checkins.value.filter((checkin) => checkin.acknowledged).length,
);
watch(
    () => props.checkins,
    (value) => {
        checkins.value = value;
    },
);

// ---------- Live clock ----------
const { app_timezone: appTimezone } = usePage().props;
const timezone = appTimezone ?? "Asia/Manila";
const now = ref(new Date());
const clockText = computed(() =>
    new Intl.DateTimeFormat("en-GB", {
        timeZone: timezone,
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hour12: false,
    }).format(now.value),
);
const clockDate = computed(() =>
    new Intl.DateTimeFormat("en-GB", {
        timeZone: timezone,
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(now.value),
);
let clockTimer = null;
const startClock = () => {
    stopClock();
    clockTimer = setInterval(() => {
        now.value = new Date();
    }, 1000);
};
const stopClock = () => {
    if (clockTimer) {
        clearInterval(clockTimer);
        clockTimer = null;
    }
};

let debounceTimer = null;
let searchSeq = 0;
const onSearch = () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(async () => {
        const q = searchQuery.value.trim();
        if (q.length < 2) {
            searchResults.value = [];
            highlightIndex.value = -1;
            return;
        }
        const seq = ++searchSeq;
        try {
            const { data } = await axios.get("/api/stations/search", {
                params: { q },
            });
            if (seq !== searchSeq) return;
            searchResults.value = data;
            highlightIndex.value = -1;
        } catch {
            if (seq === searchSeq) searchResults.value = [];
        }
    }, 300);
};

let blurTimer = null;
const onFocus = () => {
    clearTimeout(blurTimer);
    focused.value = true;
};
const onBlur = () => {
    blurTimer = setTimeout(() => {
        focused.value = false;
        highlightIndex.value = -1;
    }, 150);
};

const onKeydown = (e) => {
    if (e.key === "ArrowDown") {
        e.preventDefault();
        if (searchResults.value.length > 0) {
            highlightIndex.value =
                (highlightIndex.value + 1) % searchResults.value.length;
        }
    } else if (e.key === "ArrowUp") {
        e.preventDefault();
        if (searchResults.value.length > 0) {
            highlightIndex.value =
                (highlightIndex.value - 1 + searchResults.value.length) %
                searchResults.value.length;
        }
    } else if (e.key === "Enter") {
        e.preventDefault();
        const station =
            highlightIndex.value >= 0
                ? searchResults.value[highlightIndex.value]
                : searchResults.value[0];
        if (station) selectStation(station);
        else logCheckin();
    } else if (e.key === "Escape") {
        searchResults.value = [];
        highlightIndex.value = -1;
        focused.value = false;
    }
};

const selectStation = (station) => {
    selected.value = station;
    searchQuery.value = station.callsign;
    searchResults.value = [];
    highlightIndex.value = -1;
    focused.value = false;
    error.value = "";
};

const clearSelection = () => {
    selected.value = null;
    searchQuery.value = "";
    searchResults.value = [];
    highlightIndex.value = -1;
    showQuickAdd.value = false;
    quickForm.value = {
        callsign: "",
        name: "",
        location: "",
        group_affiliation: "",
    };
    error.value = "";
};

const submitCheckin = async (callsign, force) => {
    try {
        const { data } = await axios.post(
            `/api/sessions/${props.session.id}/checkins`,
            { callsign, force },
        );

        if (data.duplicate) {
            pendingDup.value = { callsign, message: data.message };
            showDupConfirm.value = true;
            return;
        }

        clearSelection();
        router.reload({ only: ["checkins"] });
    } catch (e) {
        const response = e.response?.data;
        if (response?.not_found) {
            showQuickAdd.value = true;
            quickForm.value = {
                callsign,
                name: "",
                location: "",
                group_affiliation: "",
            };
            error.value = response.message;
            return;
        }
        error.value = response?.message ?? "Failed to log check-in.";
        if (response?.session_ended) {
            router.reload({ only: ["checkins", "is_live"] });
        }
    }
};

const logCheckin = async () => {
    error.value = "";
    const callsign = (selected.value?.callsign ?? searchQuery.value)
        .trim()
        .toUpperCase();
    if (!callsign) {
        error.value = "Type a callsign or select a station first.";
        return;
    }

    checkingIn.value = true;
    try {
        await submitCheckin(callsign, false);
    } finally {
        checkingIn.value = false;
    }
};

const confirmDuplicateCheckin = () => {
    const pending = pendingDup.value;
    pendingDup.value = null;
    showDupConfirm.value = false;
    if (pending) {
        submitCheckin(pending.callsign, true);
    }
};

const cancelDuplicateCheckin = () => {
    pendingDup.value = null;
    clearSelection();
    router.reload({ only: ["checkins"] });
};

// If the duplicate dialog is dismissed without confirm/cancel (overlay click,
// Escape), reset the pending check-in exactly like the old window.confirm
// fall-through did.
watch(showDupConfirm, (open) => {
    if (!open && pendingDup.value) {
        pendingDup.value = null;
        clearSelection();
        router.reload({ only: ["checkins"] });
    }
});

const submitQuickAdd = async (logToo) => {
    error.value = "";
    quickBusy.value = true;
    try {
        const url = logToo
            ? `/api/sessions/${props.session.id}/quick-checkins`
            : "/api/database/quick";
        await axios.post(url, quickForm.value);

        showQuickAdd.value = false;
        if (logToo) {
            clearSelection();
        } else {
            selected.value = null;
            searchQuery.value = quickForm.value.callsign;
            quickForm.value = {
                callsign: "",
                name: "",
                location: "",
                group_affiliation: "",
            };
        }
        router.reload({ only: ["checkins"] });
    } catch (e) {
        const data = e.response?.data;
        error.value =
            Object.values(data?.errors ?? {})
                .flat()
                .join(", ") ||
            data?.message ||
            "Failed to add station.";
    } finally {
        quickBusy.value = false;
    }
};

const toggleAck = async (checkin, value) => {
    const previous = checkin.acknowledged;
    checkin.acknowledged = value;
    try {
        const { data } = await axios.patch(
            `/api/checkins/${checkin.id}/acknowledge`,
            { acknowledged: value },
        );
        checkin.acknowledged = data.acknowledged;
    } catch {
        checkin.acknowledged = previous;
        error.value = "Failed to update acknowledgment.";
    }
};

const endSession = () => {
    if (ending.value) return;
    ending.value = true;
    router.post(
        `/sessions/${props.session.id}/end`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                showEndConfirm.value = false;
            },
            onFinish: () => {
                ending.value = false;
            },
        },
    );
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
        router.reload({ only: ["checkins", "is_live"], preserveScroll: true });
    }, 5000);
};

onMounted(() => {
    startPolling();
    startClock();
});
watch(
    () => props.is_live,
    (live) => (live ? startPolling() : stopPolling()),
);
onBeforeUnmount(() => {
    stopPolling();
    stopClock();
    clearTimeout(debounceTimer);
    clearTimeout(blurTimer);
});
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <header
                    class="flex flex-wrap items-start justify-between gap-4"
                >
                    <div>
                        <div class="flex items-center gap-3">
                            <h1
                                class="font-display text-2xl font-bold uppercase tracking-widest text-ink dark:text-white sm:text-3xl"
                            >
                                {{ session.name }}
                            </h1>
                            <SignalMeter
                                v-if="is_live"
                                class="hidden sm:flex"
                            />
                            <Badge
                                v-if="is_live"
                                class="bg-online text-white dark:bg-online"
                            >
                                <span
                                    class="mr-1 inline-block size-2 animate-pulse rounded-full bg-white"
                                />
                                LIVE
                            </Badge>
                            <Badge v-else variant="secondary">ENDED</Badge>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            <span
                                v-if="session.frequency"
                                class="font-mono font-semibold text-brand dark:text-brand"
                                >{{ session.frequency }}</span
                            >
                            <span v-if="session.frequency" class="mx-2">·</span>
                            <template v-if="session.controller_callsign">
                                <span
                                    class="font-mono font-semibold text-ink dark:text-white"
                                    >{{ session.controller_callsign }}</span
                                >
                                <span
                                    v-if="session.controller_name"
                                    class="mx-1"
                                    >/</span
                                >
                                <span v-if="session.controller_name">{{
                                    session.controller_name
                                }}</span>
                                <span class="mx-2">·</span>
                            </template>
                            Started {{ session.started_at }}
                            <template v-if="!is_live && session.ended_at">
                                <span class="mx-2">·</span>
                                Ended {{ session.ended_at }}
                            </template>
                        </p>
                        <p
                            v-if="session.notes"
                            class="mt-2 max-w-2xl text-sm text-muted-foreground"
                        >
                            {{ session.notes }}
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-3">
                        <div class="flex items-center space-x-2 w-full">
                            <div
                                class="flex flex-col items-center rounded-lg border border-brand/30 bg-brand/5 px-3 py-1.5 dark:bg-brand/10 w-full"
                            >
                                <span
                                    class="font-display text-3xl font-bold leading-none tabular-nums text-ink dark:text-white"
                                >
                                    {{ clockText }}
                                </span>
                                <span
                                    class="mt-0.5 text-[10px] font-medium uppercase tracking-wide text-muted-foreground"
                                >
                                    {{ clockDate }}
                                </span>
                            </div>
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-end gap-2"
                        >
                            <Button variant="outline" size="sm" as-child>
                                <a :href="route('sessions.export', session.id)">
                                    <Download class="size-4" />
                                    CSV
                                </a>
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                @click="openPrint"
                            >
                                <Printer class="size-4" />
                                Print
                            </Button>
                            <Button
                                v-if="is_live"
                                variant="destructive"
                                size="sm"
                                :disabled="ending"
                                @click="showEndConfirm = true"
                            >
                                <Square class="size-4" />
                                End Netcall
                            </Button>
                        </div>
                    </div>
                </header>

                <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="space-y-6">
                        <div class="grid grid-cols-2 gap-4 w-full">
                            <Card class="control-panel-card">
                                <CardHeader
                                    class="flex-row items-start justify-between space-y-0 pb-1"
                                >
                                    <CardTitle
                                        class="font-mono text-xs font-medium uppercase tracking-wider"
                                        style="color: var(--readout-text)"
                                        >Check-ins</CardTitle
                                    >
                                    <div
                                        class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary dark:bg-signal/10 dark:text-signal"
                                    >
                                        <RadioTower class="size-4" />
                                    </div>
                                </CardHeader>
                                <CardContent class="pt-1">
                                    <div
                                        class="font-display text-3xl font-bold tabular-nums text-ink dark:text-white"
                                    >
                                        {{ checkins.length }}
                                    </div>
                                </CardContent>
                            </Card>
                            <Card class="control-panel-card">
                                <CardHeader
                                    class="flex-row items-start justify-between space-y-0 pb-1"
                                >
                                    <CardTitle
                                        class="font-mono text-xs font-medium uppercase tracking-wider"
                                        style="color: var(--readout-text)"
                                        >Acknowledged</CardTitle
                                    >
                                    <div
                                        class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary dark:bg-signal/10 dark:text-signal"
                                    >
                                        <CheckCheck class="size-4" />
                                    </div>
                                </CardHeader>
                                <CardContent class="pt-1">
                                    <div
                                        class="font-display text-3xl font-bold tabular-nums text-ink dark:text-white"
                                    >
                                        {{ acknowledgedCount }}
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                        <Card class="h-fit control-panel-card">
                            <CardHeader>
                                <CardTitle
                                    class="font-display font-semibold uppercase tracking-wide"
                                    >Log Check-In</CardTitle
                                >
                            </CardHeader>
                            <CardContent class="space-y-4">
                                <div class="relative">
                                    <label
                                        for="callsign-search"
                                        class="mb-1 block font-mono text-xs uppercase tracking-wider"
                                        style="color: var(--readout-text)"
                                        >Callsign</label
                                    >
                                    <Input
                                        id="callsign-search"
                                        v-model="searchQuery"
                                        placeholder="Search callsign or name…"
                                        autocomplete="off"
                                        class="h-10 font-mono text-base uppercase dark:bg-[oklch(0.14_0.01_264)]"
                                        @input="onSearch"
                                        @focus="onFocus"
                                        @blur="onBlur"
                                        @keydown="onKeydown"
                                    />
                                    <div
                                        v-if="
                                            focused && searchResults.length > 0
                                        "
                                        class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-border bg-card shadow-lg"
                                    >
                                        <button
                                            v-for="(
                                                station, index
                                            ) in searchResults"
                                            :key="station.id"
                                            type="button"
                                            :class="[
                                                'flex w-full items-center justify-between gap-2 border-b border-border px-3 py-2 text-left last:border-b-0 hover:bg-muted',
                                                index === highlightIndex
                                                    ? 'bg-muted'
                                                    : '',
                                            ]"
                                            @mousedown.prevent="
                                                selectStation(station)
                                            "
                                        >
                                            <span
                                                class="font-mono text-sm font-semibold text-brand"
                                                >{{ station.callsign }}</span
                                            >
                                            <span
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                {{ station.name
                                                }}{{
                                                    station.location
                                                        ? ` · ${station.location}`
                                                        : ""
                                                }}
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <div
                                    v-if="selected"
                                    class="rounded-lg border border-brand/30 bg-brand/5 p-4 dark:bg-brand/10"
                                >
                                    <p
                                        class="font-display text-xl font-bold text-ink dark:text-white"
                                    >
                                        {{ selected.callsign }}
                                    </p>
                                    <dl
                                        class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 text-sm sm:grid-cols-2"
                                    >
                                        <div>
                                            <dt
                                                class="font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                            >
                                                Name
                                            </dt>
                                            <dd
                                                class="font-medium text-ink dark:text-white"
                                            >
                                                {{ selected.name || "—" }}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt
                                                class="font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                            >
                                                Group
                                            </dt>
                                            <dd
                                                class="font-medium text-ink dark:text-white"
                                            >
                                                {{
                                                    selected.group_affiliation ||
                                                    "—"
                                                }}
                                            </dd>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <dt
                                                class="font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                            >
                                                Location
                                            </dt>
                                            <dd
                                                class="font-medium text-ink dark:text-white"
                                            >
                                                {{ selected.location || "—" }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div
                                    v-if="showQuickAdd"
                                    class="rounded-lg border border-danger/30 bg-danger/5 p-4 dark:bg-danger/10"
                                >
                                    <p
                                        class="text-sm font-semibold text-ink dark:text-white"
                                    >
                                        Not in database — add details
                                    </p>
                                    <div class="mt-3 space-y-3">
                                        <div>
                                            <label
                                                for="quick-callsign"
                                                class="mb-1 block font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                                >Callsign</label
                                            >
                                            <Input
                                                id="quick-callsign"
                                                v-model="quickForm.callsign"
                                                disabled
                                                class="h-9 font-mono uppercase dark:bg-[oklch(0.14_0.01_264)]"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="quick-name"
                                                class="mb-1 block font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                                >Name</label
                                            >
                                            <Input
                                                id="quick-name"
                                                v-model="quickForm.name"
                                                class="h-9 dark:bg-[oklch(0.14_0.01_264)]"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="quick-location"
                                                class="mb-1 block font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                                >Location</label
                                            >
                                            <Input
                                                id="quick-location"
                                                v-model="quickForm.location"
                                                class="h-9 dark:bg-[oklch(0.14_0.01_264)]"
                                            />
                                        </div>
                                        <div>
                                            <label
                                                for="quick-group"
                                                class="mb-1 block font-mono text-xs uppercase tracking-wider"
                                                style="
                                                    color: var(--readout-text);
                                                "
                                                >Group Affiliation</label
                                            >
                                            <Input
                                                id="quick-group"
                                                v-model="
                                                    quickForm.group_affiliation
                                                "
                                                class="h-9 dark:bg-[oklch(0.14_0.01_264)]"
                                            />
                                        </div>
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            <Button
                                                :disabled="
                                                    quickBusy || !is_live
                                                "
                                                @click="submitQuickAdd(true)"
                                                >Add to DB + Log</Button
                                            >
                                            <Button
                                                variant="secondary"
                                                :disabled="
                                                    quickBusy || !is_live
                                                "
                                                @click="submitQuickAdd(false)"
                                                >Add to DB only</Button
                                            >
                                        </div>
                                    </div>
                                </div>

                                <p
                                    v-if="error"
                                    class="rounded-md bg-danger/10 px-3 py-2 text-sm font-medium text-danger"
                                    role="alert"
                                >
                                    {{ error }}
                                </p>

                                <div class="flex gap-2 pt-1">
                                    <Button
                                        class="h-11 flex-1 bg-signal text-ink hover:bg-signal/80"
                                        size="lg"
                                        :disabled="checkingIn || !is_live"
                                        @click="logCheckin()"
                                    >
                                        <RadioTower class="size-4" />
                                        Check In
                                    </Button>
                                    <Button
                                        variant="secondary"
                                        size="lg"
                                        @click="clearSelection"
                                        >Clear</Button
                                    >
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <Card class="control-panel-card">
                        <CardHeader
                            class="flex-row items-center justify-between space-y-0"
                        >
                            <CardTitle
                                class="font-display font-semibold uppercase tracking-wide"
                            >
                                Session Log
                                <span
                                    class="ml-2 text-sm font-normal text-muted-foreground"
                                    >{{ checkins.length }} station{{
                                        checkins.length === 1 ? "" : "s"
                                    }}</span
                                >
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="p-0">
                            <div class="max-h-[28rem] overflow-y-auto">
                                <Table>
                                    <TableHeader>
                                        <TableRow class="hover:bg-transparent">
                                            <TableHead
                                                class="sticky top-0 z-10 w-12 bg-card"
                                                >✓</TableHead
                                            >
                                            <TableHead
                                                class="sticky top-0 z-10 bg-card"
                                                >Callsign</TableHead
                                            >
                                            <TableHead
                                                class="sticky top-0 z-10 bg-card"
                                                >Name</TableHead
                                            >
                                            <TableHead
                                                class="sticky top-0 z-10 bg-card"
                                                >Location</TableHead
                                            >
                                            <TableHead
                                                class="sticky top-0 z-10 bg-card"
                                                >Group</TableHead
                                            >
                                            <TableHead
                                                class="sticky top-0 z-10 bg-card text-right"
                                                >Time</TableHead
                                            >
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        <TableRow
                                            v-for="checkin in checkins"
                                            :key="checkin.id"
                                        >
                                            <TableCell>
                                                <Checkbox
                                                    :model-value="
                                                        checkin.acknowledged
                                                    "
                                                    :aria-label="`Acknowledge ${checkin.callsign}`"
                                                    @update:model-value="
                                                        toggleAck(
                                                            checkin,
                                                            $event,
                                                        )
                                                    "
                                                />
                                            </TableCell>
                                            <TableCell
                                                class="font-mono text-sm font-semibold text-brand dark:text-brand"
                                                >{{
                                                    checkin.callsign
                                                }}</TableCell
                                            >
                                            <TableCell>{{
                                                checkin.name || "—"
                                            }}</TableCell>
                                            <TableCell>{{
                                                checkin.location || "—"
                                            }}</TableCell>
                                            <TableCell>{{
                                                checkin.group_affiliation || "—"
                                            }}</TableCell>
                                            <TableCell
                                                class="text-right tabular-nums text-muted-foreground"
                                                >{{
                                                    checkin.checked_in_at
                                                }}</TableCell
                                            >
                                        </TableRow>
                                        <TableRow v-if="checkins.length === 0">
                                            <TableCell
                                                colspan="6"
                                                class="h-24 text-center text-muted-foreground"
                                            >
                                                No check-ins yet. Stations will
                                                appear here as they log in.
                                            </TableCell>
                                        </TableRow>
                                    </TableBody>
                                </Table>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>

        <ConfirmDialog
            v-model:open="showEndConfirm"
            title="End netcall?"
            :description="endConfirmDescription"
            confirm-label="End Netcall"
            variant="danger"
            :loading="ending"
            @confirm="endSession"
        />
        <ConfirmDialog
            v-model:open="showDupConfirm"
            title="Duplicate check-in?"
            :description="pendingDup?.message"
            confirm-label="Check in anyway"
            @confirm="confirmDuplicateCheckin"
            @cancel="cancelDuplicateCheckin"
        />
    </AuthenticatedLayout>
</template>
