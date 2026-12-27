<script setup>
import { useRoute } from 'vue-router'
import BranchLayout from '@/layouts/BranchLayout.vue'
const route = useRoute()
</script>
<template>
  <BranchLayout v-if="route.meta.requiresBranch">
    <RouterView />
  </BranchLayout>
  <RouterView v-else />
</template>