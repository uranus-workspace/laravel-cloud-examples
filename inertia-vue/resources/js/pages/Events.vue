<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

type Event = {
    id: number;
    title: string;
    city: string;
    startsAt: string;
    startsAtLocal: string;
};

const props = defineProps<{ events: Event[]; formatInRuntime: boolean }>();

// toLocaleString() uses the time zone and language of whatever runs it: UTC
// and English in Node on the server, the visitor's own in the browser. The
// two renders then disagree. startsAtLocal is formatted once, in PHP.
function when(event: Event): string {
    return props.formatInRuntime
        ? new Date(event.startsAt).toLocaleString()
        : event.startsAtLocal;
}
</script>

<template>
    <Head title="Events" />
    <main class="mx-auto max-w-2xl p-8">
        <h1 class="mb-6 text-2xl font-semibold">Upcoming events</h1>
        <ul class="space-y-4">
            <li
                v-for="event in events"
                :key="event.id"
                class="rounded-lg border p-4"
            >
                <h2 class="font-medium">{{ event.title }}</h2>
                <p class="text-sm text-neutral-600 dark:text-neutral-400">
                    <time :datetime="event.startsAt">{{ when(event) }}</time>
                </p>
            </li>
        </ul>
    </main>
</template>
