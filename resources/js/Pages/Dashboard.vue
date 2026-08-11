<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card } from '@/Components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/Components/ui/dialog';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import SignalMeter from '@/Components/SignalMeter.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ChevronRight, Radio } from '@lucide/vue';
import { ref } from 'vue';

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

const submit = () => {
    form.post(route('sessions.store'), {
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
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <h2 class="font-display text-2xl font-bold uppercase tracking-widest text-ink dark:text-white">
                                Netcall Sessions
                            </h2>
                            <SignalMeter v-if="sessions.some(s => s.is_live)" />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Live and past netcall sessions.
                        </p>
                    </div>
                    <Button size="lg" class="bg-signal text-ink hover:bg-signal/80" @click="showModal = true">
                        <Radio class="size-4" />
                        Start Netcall
                    </Button>
                </div>

                <Card class="mt-6 overflow-hidden">
                    <Table>
                        <TableHeader>
                            <TableRow class="bg-muted/50 hover:bg-muted/50">
                                <TableHead>Session</TableHead>
                                <TableHead>Frequency</TableHead>
                                <TableHead>Controller</TableHead>
                                <TableHead>Started</TableHead>
                                <TableHead>Ended</TableHead>
                                <TableHead>Stations</TableHead>
                                <TableHead class="w-10"></TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="session in sessions"
                                :key="session.id"
                                class="relative cursor-pointer hover:bg-muted"
                            >
                                <TableCell class="py-3 font-semibold text-foreground">
                                    {{ session.name }}
                                    <Badge
                                        v-if="session.is_live"
                                        class="ml-2 bg-online text-white dark:bg-online"
                                    >
                                        <span class="relative flex size-2">
                                            <span
                                                class="absolute inline-flex size-full animate-ping rounded-full bg-white opacity-75"
                                            ></span>
                                            <span
                                                class="relative inline-flex size-2 rounded-full bg-white"
                                            ></span>
                                        </span>
                                        LIVE
                                    </Badge>
                                </TableCell>
                                <TableCell class="font-mono text-muted-foreground">
                                    {{ session.frequency }}
                                </TableCell>
                                <TableCell>
                                    <template v-if="session.controller_callsign">
                                        <span class="font-mono font-medium text-foreground">
                                            {{ session.controller_callsign }}
                                        </span>
                                        <span
                                            v-if="session.controller_name"
                                            class="text-muted-foreground"
                                            > / {{ session.controller_name }}</span
                                        >
                                    </template>
                                    <span v-else class="text-muted-foreground/60">—</span>
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ session.started_at }}
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ session.ended_at ?? '—' }}
                                </TableCell>
                                <TableCell class="text-muted-foreground">
                                    {{ session.checkins_count }}
                                </TableCell>
                                <TableCell class="p-0">
                                    <Link
                                        :href="route('sessions.show', session.id)"
                                        class="absolute inset-0"
                                        :aria-label="`Open session ${session.name}`"
                                    >
                                        <span class="sr-only">{{
                                            session.is_live
                                                ? 'Open Console'
                                                : 'View'
                                        }}</span>
                                    </Link>
                                    <ChevronRight
                                        class="size-4 text-muted-foreground"
                                    />
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="sessions.length === 0">
                                <TableCell
                                    colspan="7"
                                    class="h-24 text-center text-muted-foreground"
                                >
                                    No sessions yet. Start your first netcall!
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </Card>
            </div>
        </div>

        <!-- Start Netcall modal -->
        <Dialog v-model:open="showModal">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Start Netcall</DialogTitle>
                    <DialogDescription>
                        Open a new netcall session on the air.
                    </DialogDescription>
                </DialogHeader>
                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-1.5">
                        <Label for="session-name" class="font-mono text-xs uppercase tracking-wider" style="color: var(--readout-text);">Session Name</Label>
                        <Input
                            id="session-name"
                            v-model="form.name"
                            type="text"
                            required
                            class="dark:bg-[oklch(0.14_0.01_264)]"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="session-frequency" class="font-mono text-xs uppercase tracking-wider" style="color: var(--readout-text);">Frequency (MHz)</Label>
                        <Input
                            id="session-frequency"
                            v-model="form.frequency"
                            type="text"
                            class="dark:bg-[oklch(0.14_0.01_264)]"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <Label for="session-callsign" class="font-mono text-xs uppercase tracking-wider" style="color: var(--readout-text);"
                                >Controller Callsign</Label
                            >
                            <Input
                                id="session-callsign"
                                v-model="form.controller_callsign"
                                type="text"
                                required
                                class="font-mono uppercase dark:bg-[oklch(0.14_0.01_264)]"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="session-controller-name" class="font-mono text-xs uppercase tracking-wider" style="color: var(--readout-text);"
                                >Controller Name</Label
                            >
                            <Input
                                id="session-controller-name"
                                v-model="form.controller_name"
                                type="text"
                                required
                                class="dark:bg-[oklch(0.14_0.01_264)]"
                            />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="session-notes" class="font-mono text-xs uppercase tracking-wider" style="color: var(--readout-text);">Notes</Label>
                        <textarea
                            id="session-notes"
                            v-model="form.notes"
                            rows="3"
                            class="border-input focus-visible:border-ring focus-visible:ring-ring/50 min-h-20 w-full rounded-lg border dark:bg-[oklch(0.14_0.01_264)] px-2.5 py-2 text-sm outline-none transition-colors placeholder:text-muted-foreground focus-visible:ring-3"
                        ></textarea>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showModal = false"
                            >Cancel</Button
                        >
                        <Button type="submit" class="bg-signal text-ink hover:bg-signal/80" :disabled="form.processing">
                            <Radio class="size-4" />
                            Start Session
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AuthenticatedLayout>
</template>
