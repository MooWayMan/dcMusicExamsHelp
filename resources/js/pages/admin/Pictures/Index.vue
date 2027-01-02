<!-- resources/js/pages/admin/Pictures/Index.vue -->
<script setup lang="ts">
import { Check, Copy, ExternalLink } from 'lucide-vue-next'
import { ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'

interface SitePicture {
  name: string
  url: string
  usedOn: string[]
}

// Read from the site's own code by App\Services\SitePictures.
defineProps<{ groups: { title: string; pictures: SitePicture[] }[] }>()

const { animClass } = usePageAnimation()

const copied = ref('')

async function copyName(picture: SitePicture) {
  await navigator.clipboard.writeText(picture.name)
  copied.value = picture.url
}
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Pictures" subtitle="Every picture the site uses, what it’s called and where it appears" eyebrow="Admin" size="compact" />

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <MyCardConstructor v-for="group in groups" :key="group.title" :title="`${group.title} (${group.pictures.length})`">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          <MyCardConstructor v-for="picture in group.pictures" :key="picture.url" padding="none" class="flex flex-col overflow-hidden">
            <div class="aspect-video bg-brand-surface-soft">
              <img :src="picture.url" :alt="picture.name" class="h-full w-full object-contain" loading="lazy" />
            </div>
            <div class="flex flex-1 flex-col gap-3 p-4">
              <div class="flex-1 text-sm">
                <div class="break-all font-semibold">
                  <MyTextConstructor bodyVariant="inherit" spacing="none">{{ picture.name }}</MyTextConstructor>
                </div>
                <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ picture.usedOn.join(', ') }}</MyTextConstructor>
              </div>
              <div class="flex flex-wrap gap-2">
                <MyButtonConstructor variant="outline" size="small" :icon="copied === picture.url ? Check : Copy" @click="copyName(picture)">
                  {{ copied === picture.url ? 'Copied' : 'Copy Name' }}
                </MyButtonConstructor>
                <a :href="picture.url" target="_blank" rel="noopener noreferrer">
                  <MyButtonConstructor variant="outline" size="small" :icon="ExternalLink">Open</MyButtonConstructor>
                </a>
              </div>
            </div>
          </MyCardConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor v-if="!groups.length">
        <div class="text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">No pictures found.</MyTextConstructor>
        </div>
      </MyCardConstructor>
    </div>
  </div>
</template>
