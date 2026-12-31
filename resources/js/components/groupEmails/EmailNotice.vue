<!-- resources/js/components/groupEmails/EmailNotice.vue -->
<script setup lang="ts">
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

// One line of news about an email: saved, stopped, or something to put right.
defineProps<{ problem?: boolean }>()
</script>

<template>
  <MyCardConstructor padding="small" role="status">
    <div class="text-base font-semibold">
      <MyTextConstructor bodyVariant="inherit" spacing="none" :textColor="problem ? 'text-brand-danger' : 'text-brand-text'"><slot /></MyTextConstructor>
    </div>
  </MyCardConstructor>
</template>
