<script setup>
import { Button } from '@/Components/ui/button';
import { Moon, Sun } from '@lucide/vue';
import { useTheme } from '@/composables/useTheme';

const { theme, toggle } = useTheme();
</script>

<template>
    <Button
        variant="ghost"
        size="icon"
        title="Toggle theme"
        aria-label="Toggle theme"
        @click="toggle"
    >
        <Sun v-if="theme === 'dark'" />
        <Moon v-else />
    </Button>
</template>
