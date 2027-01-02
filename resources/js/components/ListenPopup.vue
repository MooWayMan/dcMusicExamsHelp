<!-- resources/js/components/ListenPopup.vue -->
<script setup lang="ts">
import { ExternalLink, Play } from 'lucide-vue-next'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { MusicLink } from '@/lib/musicServices'

// "Where would you like to hear it?": a button for each music service there is
// a link for, and YouTube last. YouTube plays on this page, in VideoModal, so
// the page is asked to open that instead (`youtube`).
defineProps<{
  title: string
  /** What you will hear. */
  subtitle?: string
  links: MusicLink[]
  hasVideo?: boolean
}>()

const emit = defineEmits<{ (e: 'close'): void; (e: 'youtube'): void }>()
</script>

<template>
  <MyModalConstructor open :title="title" :subtitle="subtitle" width="sm" @close="emit('close')">
    <div class="flex flex-col gap-3">
      <a v-for="link in links" :key="link.name" :href="link.url" target="_blank" rel="noopener noreferrer" class="flex flex-col">
        <MyButtonConstructor variant="outline" size="large" :icon="ExternalLink">{{ link.name }}</MyButtonConstructor>
      </a>
      <MyButtonConstructor v-if="hasVideo" variant="outline" size="large" :icon="Play" @click="emit('youtube')">YouTube</MyButtonConstructor>
      <div v-if="links.length" class="text-sm">
        <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-brand-text-soft" spacing="none">
          You may need an account to hear it all on a music service.
        </MyTextConstructor>
      </div>
    </div>
  </MyModalConstructor>
</template>
