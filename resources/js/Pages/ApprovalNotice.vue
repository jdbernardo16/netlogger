<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { Ban, Clock, LogOut } from '@lucide/vue';

const page = usePage();
const status = computed(() => page.props.auth.user.status);
const rejected = computed(() => status.value === 'rejected');
const logout = () => router.post(route('logout'));
</script>

<template>
    <GuestLayout>
        <Card class="w-full border-0 shadow-none dark:ring-0">
            <CardContent class="flex flex-col items-center py-6 text-center">
                <div
                    class="flex size-12 items-center justify-center rounded-lg"
                    :class="rejected ? 'bg-destructive/10 text-destructive' : 'bg-brand/10 text-brand'"
                >
                    <Clock v-if="!rejected" class="size-6" />
                    <Ban v-else class="size-6" />
                </div>

                <h2 class="mt-4 font-display text-xl font-semibold text-foreground">
                    {{ rejected ? 'Registration Rejected' : 'Awaiting Approval' }}
                </h2>

                <p class="mt-2 text-sm text-muted-foreground">
                    {{
                        rejected
                            ? 'Your registration was not approved. Contact the club administrator if you believe this is a mistake.'
                            : 'Your account is pending administrator approval. You will be able to use the app once approved.'
                    }}
                </p>

                <Button variant="outline" class="mt-6" @click="logout">
                    <LogOut class="size-4" />
                    Log Out
                </Button>
            </CardContent>
        </Card>
    </GuestLayout>
</template>
