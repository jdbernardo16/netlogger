<script setup>
// Decorative signal strength meter (S-meter style)
// Purely visual — no functional purpose
</script>

<template>
  <div
    aria-hidden="true"
    class="flex items-end justify-center gap-[2px] h-5"
  >
    <!-- 7 bars: 3 green, 2 yellow, 2 red -->
    <div
      v-for="i in 7"
      :key="i"
      class="signal-bar w-1 rounded-sm"
      :class="[
        i <= 3 ? 'bg-online' : i <= 5 ? 'bg-signal' : 'bg-danger',
      ]"
      :style="{ animationDelay: `${i * 100}ms`, height: `${8 + i * 2}px` }"
    />
  </div>
</template>
