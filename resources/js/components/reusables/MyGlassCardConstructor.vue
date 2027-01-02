<!-- resources/js/components/reusables/MyGlassCardConstructor.vue -->
<!--
  Glass card with branded gradient header, glass body and optional gradient footer.
  Designed for use on dark/image background sections.

  Usage:
  <MyGlassCardConstructor
    :cards="[{ icon: Award, title: 'Recognition', detail: 'Teachers who...', link: '/page', linkText: 'Find out more' }]"
    :columns="2"
  />

  `image` puts a picture under the header, and pressing it does what the footer
  does. `imageFrom` is which part shows when it is cropped; `imageNote` is small
  print on the picture, e.g. that it was made by AI. `cardClick` is for counting.
-->
<script setup lang="ts">
import { type Component } from 'vue'
import { ArrowRight } from 'lucide-vue-next'

interface GlassCard {
  icon?: Component
  title: string
  subtitle?: string
  detail: string
  link?: string
  linkText?: string
  image?: string
  imageAlt?: string
  imageFrom?: 'top' | 'center'
  imageNote?: string
  [key: string]: unknown
}

interface Props {
  cards: GlassCard[]
  columns?: 1 | 2 | 3 | 4
  showFooter?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  columns: 2,
  showFooter: true,
})

const emit = defineEmits<{ (e: 'cardClick', card: GlassCard): void }>()

const gridClass = {
  1: 'grid-cols-1',
  2: 'grid-cols-1 sm:grid-cols-2',
  3: 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
  4: 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4',
}

const isExternal = (url?: string) => {
  if (!url) return false
  return url.startsWith('http') || url.startsWith('mailto:')
}
</script>

<template>
  <div :class="['grid gap-6', gridClass[columns]]">
    <div
      v-for="card in cards"
      :key="card.title"
      class="flex h-full flex-col overflow-hidden rounded-2xl border-4 border-brand-accent bg-white/10 shadow-2xl backdrop-blur-sm transition-all duration-200 hover:-translate-y-1 hover:bg-white/15 hover:shadow-[0_25px_60px_-12px_rgba(0,0,0,0.5)]"
    >
      <!-- Header — black bar with icon + title -->
      <div class="flex w-full items-center gap-3 bg-black px-5 py-3 sm:px-6">
        <component v-if="card.icon" :is="card.icon" class="h-5 w-5 shrink-0 text-brand-accent sm:h-6 sm:w-6" />
        <div>
          <p class="text-base font-semibold text-white sm:text-lg">{{ card.title }}</p>
          <p v-if="card.subtitle" class="text-xs font-medium uppercase tracking-wide text-white/60">{{ card.subtitle }}</p>
        </div>
      </div>

      <!-- Picture — the footer says the same in words, so it is skipped by the keyboard -->
      <component
        :is="card.link ? 'a' : 'div'"
        v-if="card.image"
        :href="card.link"
        :target="isExternal(card.link) ? '_blank' : undefined"
        :rel="isExternal(card.link) ? 'noopener noreferrer' : undefined"
        :tabindex="card.link ? -1 : undefined"
        class="relative block aspect-video overflow-hidden"
        @click="emit('cardClick', card)"
      >
        <img
          :src="card.image"
          :alt="card.imageAlt ?? ''"
          class="h-full w-full object-cover"
          :class="card.imageFrom === 'top' ? 'object-top' : 'object-center'"
          loading="lazy"
        />
        <span v-if="card.imageNote" class="absolute bottom-0 right-0 rounded-tl-lg bg-black/70 px-2 py-1 text-xs text-white">{{ card.imageNote }}</span>
      </component>

      <!-- Body — glass area with description -->
      <div class="flex-1 p-5 sm:p-6">
        <p class="text-base leading-snug text-white sm:text-base md:text-lg" v-html="card.detail"></p>
        <slot :name="`body-${card.title}`" />
      </div>

      <!-- Footer — gradient bar with CTA link -->
      <a
        v-if="showFooter && card.link"
        :href="card.link"
        :target="isExternal(card.link) ? '_blank' : undefined"
        :rel="isExternal(card.link) ? 'noopener noreferrer' : undefined"
        class="flex items-center justify-center gap-2 bg-black px-5 py-3 text-sm font-semibold text-white transition hover:opacity-90"
        @click="emit('cardClick', card)"
      >
        {{ card.linkText || 'Find out more' }}
        <ArrowRight class="h-4 w-4" />
      </a>
    </div>
  </div>
</template>
