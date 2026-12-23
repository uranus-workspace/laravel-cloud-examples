<script setup lang="ts">
const { public: config } = useRuntimeConfig();
const { data: notes } = await useFetch("/api/notes");
const { data: stats } = await useFetch("/api/stats");
</script>

<template>
  <main style="font-family: system-ui, sans-serif; max-width: 640px; margin: 2rem auto">
    <p v-if="config.banner" id="banner">{{ config.banner }}</p>
    <h1>Notes</h1>
    <p id="stats">
      {{ stats?.notes }} notes, counted at {{ stats?.computedAt }} by {{ stats?.computedBy }}.
    </p>
    <ul>
      <li v-for="note in notes" :key="note.id">{{ note.body }}</li>
    </ul>
  </main>
</template>
