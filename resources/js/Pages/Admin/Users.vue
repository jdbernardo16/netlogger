<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';
import { Check, X } from '@lucide/vue';
import { Head, router, usePage } from '@inertiajs/vue3';

defineProps({ users: Array });

const currentUserId = usePage().props.auth.user.id;

const approve = (id) => router.post(`/admin/users/${id}/approve`);
const reject = (id) => router.post(`/admin/users/${id}/reject`);
const toggleRole = (user) =>
    router.patch(`/admin/users/${user.id}/role`, { role: user.role === 'admin' ? 'user' : 'admin' });

const statusBadge = {
    pending: { variant: 'secondary', dot: 'bg-amber-500' },
    approved: { variant: 'secondary', dot: 'bg-success', className: 'bg-success/15 text-success' },
    rejected: { variant: 'destructive', dot: 'bg-destructive' },
};

const badgeFor = (status) => statusBadge[status] ?? statusBadge.pending;
</script>

<template>
    <Head title="User Management" />

    <AuthenticatedLayout>
        <div class="py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="font-display text-2xl font-bold uppercase tracking-widest text-ink dark:text-white">User Management</h2>
                <div class="mt-6 overflow-hidden rounded-xl border border-border bg-card shadow-sm">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Name</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Callsign</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Email</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Location</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Group</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Role</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Status</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Joined</TableHead>
                                <TableHead class="uppercase text-xs tracking-wide text-muted-foreground">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="users.length === 0" class="hover:bg-transparent">
                                <TableCell colspan="9" class="py-8 text-center text-muted-foreground">
                                    No users found.
                                </TableCell>
                            </TableRow>
                            <TableRow v-for="user in users" :key="user.id" class="hover:bg-muted">
                                <TableCell>{{ user.name }}</TableCell>
                                <TableCell class="font-mono font-semibold">{{ user.callsign }}</TableCell>
                                <TableCell>{{ user.email }}</TableCell>
                                <TableCell>{{ user.location }}</TableCell>
                                <TableCell>{{ user.group_affiliation }}</TableCell>
                                <TableCell>
                                    <Badge
                                        v-if="user.id !== currentUserId"
                                        as="button"
                                        type="button"
                                        variant="outline"
                                        class="hover:bg-muted"
                                        :title="`Toggle role (currently ${user.role})`"
                                        @click="toggleRole(user)"
                                    >
                                        {{ user.role }}
                                    </Badge>
                                    <span v-else>{{ user.role }}</span>
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="badgeFor(user.status).variant"
                                        :class="[
                                            'gap-1.5',
                                            badgeFor(user.status).className ?? '',
                                        ]"
                                    >
                                        <span class="size-1.5 rounded-full" :class="badgeFor(user.status).dot" />
                                        {{ user.status }}
                                    </Badge>
                                </TableCell>
                                <TableCell>{{ user.created_at }}</TableCell>
                                <TableCell>
                                    <div v-if="user.status === 'pending'" class="flex items-center gap-1">
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            class="text-online hover:text-online"
                                            title="Approve"
                                            aria-label="Approve"
                                            @click="approve(user.id)"
                                        >
                                            <Check class="size-4" />
                                        </Button>
                                        <Button
                                            size="icon-sm"
                                            variant="ghost"
                                            class="text-muted-foreground hover:text-destructive"
                                            title="Reject"
                                            aria-label="Reject"
                                            @click="reject(user.id)"
                                        >
                                            <X class="size-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
