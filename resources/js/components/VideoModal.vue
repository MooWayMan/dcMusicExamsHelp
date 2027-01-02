<!-- resources/js/components/VideoModal.vue -->
<script setup lang="ts">
import { ExternalLink } from 'lucide-vue-next'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'

// A YouTube video in a popup, and the only place one is embedded
// (SuccessStoriesTest). Nothing is fetched from YouTube until the popup opens,
// and it uses YouTube's no-cookie address. Closing removes the player, which
// stops the sound.
defineProps<{
  open: boolean
  title: string
  subtitle?: string
  youtubeId: string
  link?: string
  linkText?: string
}>()

const emit = defineEmits<{ (e: 'close'): void }>()
</script>

<template>
  <MyModalConstructor :open="open" :title="title" :subtitle="subtitle" width="lg" @close="emit('close')">
    <iframe
      :src="`https://www.youtube-nocookie.com/embed/${youtubeId}?rel=0`"
      :title="title"
      class="aspect-video w-full rounded-xl"
      allow="encrypted-media; fullscreen; picture-in-picture"
      referrerpolicy="strict-origin-when-cross-origin"
      allowfullscreen
    />

    <template v-if="link" #footer>
      <a :href="link" target="_blank" rel="noopener noreferrer">
        <MyButtonConstructor variant="outline" size="medium" :icon="ExternalLink">
          {{ linkText }}
        </MyButtonConstructor>
      </a>
    </template>
  </MyModalConstructor>
</template>
