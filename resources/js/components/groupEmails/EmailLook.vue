<!-- resources/js/components/groupEmails/EmailLook.vue -->
<script setup lang="ts">
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import { BUTTON_COLOURS, BUTTON_SHAPES, FONTS, HEADERS, TONES } from '@/lib/emailOptions'
import type { EmailDesign } from '@/types/groupEmails'

const design = defineModel<EmailDesign>({ required: true })
</script>

<template>
  <MyCardConstructor title="Look">
    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
      <MySelectConstructor v-model="design.header" label="At the top" size="small" :options="HEADERS" />
      <MySelectConstructor v-model="design.header_tone" label="Top background" size="small" :options="TONES" :disabled="design.header === 'none'" />
      <MySelectConstructor v-model="design.font" label="Lettering" size="small" :options="FONTS" />
      <MySelectConstructor v-model="design.button_colour" label="Buttons" size="small" :options="BUTTON_COLOURS" />
      <MySelectConstructor v-model="design.button_shape" label="Button shape" size="small" :options="BUTTON_SHAPES" />
    </div>
  </MyCardConstructor>
</template>
