<script setup>
import { onMounted } from 'vue';

defineProps({ session: Object, checkins: Array });

onMounted(() => {
    const printNow = () => window.print();
    if (document.fonts?.ready) {
        document.fonts.ready.then(printNow).catch(() => setTimeout(printNow, 300));
    } else {
        setTimeout(printNow, 300);
    }
});

window.addEventListener('afterprint', () => window.close());
</script>

<template>
    <div class="mx-auto max-w-4xl p-8">
        <div class="text-center">
            <h1 class="font-display text-2xl font-bold">{{ session.name }}</h1>
            <p class="text-sm text-gray-600">{{ session.frequency }} MHz · {{ session.started_at }}</p>
            <p v-if="session.ended_at" class="text-sm text-gray-600">Ended {{ session.ended_at }}</p>
            <p v-if="session.notes" class="mt-2 text-sm italic">{{ session.notes }}</p>
        </div>

        <table class="mt-8 w-full border-collapse text-sm">
            <thead>
                <tr class="border-b-2 border-black text-left">
                    <th scope="col" class="py-2 pr-2">✓</th>
                    <th scope="col" class="py-2 pr-2">CALLSIGN</th>
                    <th scope="col" class="py-2 pr-2">NAME</th>
                    <th scope="col" class="py-2 pr-2">LOCATION</th>
                    <th scope="col" class="py-2 pr-2">GROUP</th>
                    <th scope="col" class="py-2">TIME</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="checkin in checkins" :key="checkin.id" class="border-b border-gray-300">
                    <td class="py-2 pr-2">{{ checkin.acknowledged ? '✓' : '' }}</td>
                    <td class="py-2 pr-2 font-mono">{{ checkin.callsign }}</td>
                    <td class="py-2 pr-2">{{ checkin.name }}</td>
                    <td class="py-2 pr-2">{{ checkin.location }}</td>
                    <td class="py-2 pr-2">{{ checkin.group_affiliation }}</td>
                    <td class="py-2">{{ checkin.checked_in_at }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style>
@media print {
    body { margin: 0; background: #fff; }
    tr { break-inside: avoid; }
}
</style>
