<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: Array });
</script>

<template>
    <div v-if="links.length > 3" class="flex flex-wrap gap-1 border-t border-gray-200 p-3 dark:border-gray-700">
        <template v-for="(link, i) in links" :key="i">
            <div v-if="link.url" class="px-2 py-1 text-xs">
                <Link class="text-brand hover:underline dark:text-brand" :href="link.url" v-html="link.label" />
            </div>
            <div v-else class="px-2 py-1 text-xs text-gray-400 dark:text-gray-500" v-html="link.label" />
        </template>
    </div>
</template>
