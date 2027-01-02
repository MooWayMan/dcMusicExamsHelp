<!-- resources/js/components/WhatsNew.vue -->
<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import MyGlassCardConstructor from '@/components/reusables/MyGlassCardConstructor.vue'
import MyPhotoSection from '@/components/reusables/MyPhotoSection.vue'
import { useAnalytics } from '@/composables/useAnalytics'
import { WHATS_NEW } from '@/data/whatsNew'

// A row of picture cards for people who have been to the site before. What is
// in it is kept in data/whatsNew.ts.
const page = usePage()
const { trackEvent } = useAnalytics()

const cards = computed(() =>
  WHATS_NEW.filter((card) => !card.needsCommissionScheme || page.props.commissionScheme).map((card) => ({ ...card })),
)
</script>

<template>
  <MyPhotoSection id="whats-new" image="blue_BG_7.jpg" width="5xl" title="What’s New">
    <div class="mt-8">
      <MyGlassCardConstructor :cards="cards" :columns="3" @cardClick="(card) => trackEvent('whats_new_click', {}, String(card.id))" />
    </div>
  </MyPhotoSection>
</template>
