<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="relative flex min-h-screen flex-col items-center overflow-hidden bg-background pt-6 sm:justify-center sm:pt-0"
    >
        <!-- Subtle radial brand glow (works in both themes) -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-primary/10 to-transparent blur-3xl"
        ></div>

        <ThemeToggle class="absolute right-4 top-4" />

        <div class="relative">
            <Link href="/">
                <ApplicationLogo class="h-20 w-20 fill-current text-gray-500" />
            </Link>
        </div>

        <div
            class="relative mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg dark:bg-card dark:shadow-none dark:ring-1 dark:ring-border"
        >
            <slot />
        </div>
    </div>
</template>
