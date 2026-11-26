<script setup lang="ts">
import { SessionEvents } from '@demo-base/auth';
import { UiToasts } from '@demo-base/ui';
</script>

<template>
  <RouterView />
  <UiToasts />
  <SessionEvents />
</template>
