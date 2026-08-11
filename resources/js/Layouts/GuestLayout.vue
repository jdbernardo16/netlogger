<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import SignalMeter from '@/Components/SignalMeter.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
  <div
    class="relative flex min-h-screen flex-col items-center overflow-hidden bg-background pt-6 sm:justify-center sm:pt-0 control-panel-bg"
  >
    <!-- Radial brand glow behind card -->
    <div
      aria-hidden="true"
      class="pointer-events-none absolute inset-x-0 top-1/3 h-96 -translate-y-1/2 bg-gradient-radial from-primary/5 via-transparent to-transparent"
    ></div>

    <ThemeToggle class="absolute right-4 top-4" />

    <!-- Logo and Signal Meter -->
    <div class="relative flex flex-col items-center gap-3">
      <Link href="/">
        <ApplicationLogo class="h-20 w-20 fill-current text-gray-500" />
      </Link>
      <SignalMeter />
    </div>

    <!-- Control Panel Card -->
    <div
      class="relative mt-6 w-full overflow-hidden px-8 py-6 sm:max-w-lg sm:rounded-xl"
      style="
        background-color: var(--panel-bg);
        border: 1px solid var(--panel-border);
        box-shadow: inset 0 1px 2px var(--panel-inset);
      "
    >
      <slot />
    </div>
  </div>
</template>
