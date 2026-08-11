<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import {
    Card, CardContent, CardHeader, CardTitle,
} from '@/Components/ui/card';
import { Checkbox } from '@/Components/ui/checkbox';
import { Input } from '@/Components/ui/input';
import { Separator } from '@/Components/ui/separator';
import {
    Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
} from '@/Components/ui/table';
import {
    Check, Download, Eye, Pencil, Trash2, TriangleAlert, X,
} from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';

const demoOpen = ref(false);
const demoDeleting = ref(false);
let demoDeleteTimer = null;

const runDemoDelete = () => {
    demoDeleting.value = true;

    demoDeleteTimer = setTimeout(() => {
        demoDeleting.value = false;
        demoOpen.value = false;
    }, 1200);
};

watch(demoOpen, (open) => {
    if (!open) {
        clearTimeout(demoDeleteTimer);
        demoDeleting.value = false;
    }
});

onBeforeUnmount(() => clearTimeout(demoDeleteTimer));

const tokens = [
    { name: 'Brand', oklch: 'oklch(0.3768 0.2429 266.17)', hex: '#1012BF', class: 'bg-brand' },
    { name: 'Signal', oklch: 'oklch(0.8235 0.1700 79.32)', hex: '#FFB607', class: 'bg-signal' },
    { name: 'Danger', oklch: 'oklch(0.5868 0.2404 29.20)', hex: '#E90101', class: 'bg-danger' },
    { name: 'Online', oklch: 'oklch(0.6924 0.2146 142.75)', hex: '#2CBB2B', class: 'bg-online' },
    { name: 'Ink', oklch: 'oklch(0.2101 0.0318 264.66)', hex: '#111827', class: 'bg-ink' },
    { name: 'Surface', oklch: 'oklch(1 0 0)', hex: '#FFFFFF', class: 'bg-surface border border-border' },
    { name: 'Canvas', oklch: 'oklch(0.9759 0.0029 264.54)', hex: '#F6F7F9', class: 'bg-canvas border border-border' },
];

const checkins = [
    { callsign: 'DX3ARS', name: 'DX3ARS Repeater', time: '07:00 PM' },
    { callsign: 'DW1DX', name: 'Juan Dela Cruz', time: '07:01 PM' },
    { callsign: 'DV3ARS', name: 'Maria Santos', time: '07:02 PM' },
];
</script>

<template>
    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-10 px-4 sm:px-6 lg:px-8">
                <div>
                    <h1 class="font-display text-2xl font-bold text-ink dark:text-white sm:text-3xl">
                        Design System
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        DX3ARS brand tokens and UI components for visual QA.
                    </p>
                </div>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Color Tokens</h2>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-7">
                        <Card v-for="token in tokens" :key="token.name">
                            <CardContent class="p-0">
                                <div class="h-20 rounded-t-lg" :class="token.class" />
                                <div class="space-y-0.5 p-4">
                                    <p class="text-sm font-semibold">{{ token.name }}</p>
                                    <p class="font-mono text-xs text-muted-foreground">{{ token.oklch }}</p>
                                    <p class="font-mono text-xs text-muted-foreground">{{ token.hex }}</p>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Typography</h2>
                    <Card>
                        <CardContent class="space-y-4">
                            <div>
                                <p class="font-display text-4xl font-bold">Space Grotesk Display — Heading</p>
                                <p class="font-display text-2xl font-semibold">Space Grotesk Display — Subheading</p>
                            </div>
                            <div>
                                <p class="text-base">Inter body — The quick brown fox jumps over the lazy dog.</p>
                                <p class="text-sm text-muted-foreground">Inter muted — Secondary text, captions, and supporting copy.</p>
                            </div>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Buttons</h2>
                    <Card>
                        <CardContent class="flex flex-wrap items-center gap-3">
                            <Button>Default</Button>
                            <Button variant="destructive">Destructive</Button>
                            <Button variant="outline">Outline</Button>
                            <Button variant="secondary">Secondary</Button>
                            <Button variant="ghost">Ghost</Button>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Badges</h2>
                    <Card>
                        <CardContent class="flex flex-wrap items-center gap-3">
                            <Badge>Default</Badge>
                            <Badge variant="secondary">Secondary</Badge>
                            <Badge variant="destructive">Destructive</Badge>
                            <Badge variant="outline">Outline</Badge>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Form Inputs</h2>
                    <Card>
                        <CardContent class="flex flex-wrap items-center gap-6">
                            <Input placeholder="Callsign…" class="max-w-xs" />
                            <label class="flex items-center gap-2 text-sm">
                                <Checkbox />
                                Acknowledge station
                            </label>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Table</h2>
                    <Card>
                        <CardHeader>
                            <CardTitle>Sample Check-ins</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Callsign</TableHead>
                                        <TableHead>Name</TableHead>
                                        <TableHead class="text-right">Time</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    <TableRow v-for="checkin in checkins" :key="checkin.callsign">
                                        <TableCell class="font-mono text-sm font-semibold text-brand dark:text-brand">{{ checkin.callsign }}</TableCell>
                                        <TableCell>{{ checkin.name }}</TableCell>
                                        <TableCell class="text-right tabular-nums text-muted-foreground">{{ checkin.time }}</TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Icon Buttons</h2>
                    <Card>
                        <CardContent class="flex flex-wrap items-center gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="ghost" size="icon" title="Ghost icon">
                                    <Trash2 class="size-4" />
                                </Button>
                                <Button variant="ghost" size="icon-sm" title="Ghost icon-sm">
                                    <Download class="size-4" />
                                </Button>
                                <Button variant="ghost" size="icon-xs" title="Ghost icon-xs">
                                    <Check class="size-3" />
                                </Button>
                            </div>
                            <Separator orientation="vertical" class="h-8" />
                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="outline" size="icon" title="Outline icon">
                                    <Eye class="size-4" />
                                </Button>
                                <Button variant="outline" size="icon-sm" title="Outline icon-sm">
                                    <Pencil class="size-4" />
                                </Button>
                                <Button variant="outline" size="icon-xs" title="Outline icon-xs">
                                    <X class="size-3" />
                                </Button>
                            </div>
                            <Separator orientation="vertical" class="h-8" />
                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="destructive" size="icon" title="Destructive icon">
                                    <Trash2 class="size-4" />
                                </Button>
                                <Button variant="destructive" size="icon-sm" title="Destructive icon-sm">
                                    <X class="size-4" />
                                </Button>
                                <Button variant="destructive" size="icon-xs" title="Destructive icon-xs">
                                    <Trash2 class="size-3" />
                                </Button>
                            </div>
                            <Separator orientation="vertical" class="h-8" />
                            <Button>
                                <Download class="size-4" />
                                Export
                            </Button>
                        </CardContent>
                    </Card>
                </section>

                <section class="space-y-4">
                    <h2 class="font-display text-xl font-semibold text-ink dark:text-white">Confirm Dialog</h2>
                    <Card>
                        <CardContent class="flex flex-wrap items-center gap-3">
                            <Button variant="destructive" @click="demoOpen = true">
                                <TriangleAlert class="size-4" />
                                Open confirm dialog
                            </Button>
                            <p class="text-sm text-muted-foreground">
                                Danger variant with a 1.2s loading state demo. Dark mode toggles via the navbar toggle.
                            </p>
                        </CardContent>
                    </Card>
                    <ConfirmDialog
                        v-model:open="demoOpen"
                        title="Delete entry?"
                        description="This action cannot be undone. The entry will be permanently removed from the database."
                        confirm-label="Delete"
                        variant="danger"
                        :loading="demoDeleting"
                        @confirm="runDemoDelete"
                    />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
