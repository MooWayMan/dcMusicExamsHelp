<!-- resources/js/components/groupEmails/EmailPreview.vue -->
<script setup lang="ts">
import { Monitor, Smartphone } from 'lucide-vue-next'
import { ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import { previewHtml } from '@/lib/emailPreview'

// The email exactly as it is sent, in a frame of its own so the site's styles
// can't touch it. Sandboxed: nothing in it can run, and its links open a tab.
defineProps<{ html: string; title?: string }>()

const phone = ref(false)
</script>

<template>
  <MyCardConstructor :title="title ?? 'Preview'">
    <div class="my-3 flex gap-2">
      <MyButtonConstructor size="small" :variant="phone ? 'outline' : 'secondary'" :icon="Monitor" :aria-pressed="!phone" @click="phone = false">Computer</MyButtonConstructor>
      <MyButtonConstructor size="small" :variant="phone ? 'secondary' : 'outline'" :icon="Smartphone" :aria-pressed="phone" @click="phone = true">Phone</MyButtonConstructor>
    </div>
    <iframe
      :srcdoc="previewHtml(html)"
      title="Email preview"
      sandbox="allow-popups allow-popups-to-escape-sandbox"
      class="mx-auto block h-[75vh] w-full rounded-lg border border-brand-border"
      :class="phone ? 'max-w-[375px]' : ''"
    />
  </MyCardConstructor>
</template>
