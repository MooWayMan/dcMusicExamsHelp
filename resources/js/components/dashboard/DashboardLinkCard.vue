<!-- resources/js/components/dashboard/DashboardLinkCard.vue -->
<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ChevronRight } from 'lucide-vue-next'
import type { Component } from 'vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

// A whole-card link on the teacher dashboard (Top Ten, Piece tracker):
// icon, title, one line of what it is for, and a chevron. With no href it is
// a button instead, for a card that opens something over the page.
defineProps<{
  href?: string
  icon: Component
  title: string
  text: string
}>()

defineEmits<{ (e: 'press'): void }>()
</script>

<template>
  <component
    :is="href ? Link : 'button'"
    :href="href"
    :type="href ? undefined : 'button'"
    class="group flex w-full cursor-pointer items-center gap-4 rounded-xl border border-brand-accent/30 bg-brand-accent/5 p-5 text-left transition-all hover:border-brand-accent hover:shadow-md"
    @click="!href && $emit('press')"
  >
    <div class="rounded-lg bg-brand-accent/10 p-3 transition-colors group-hover:bg-brand-accent/20">
      <component :is="icon" class="h-6 w-6 text-brand-accent" />
    </div>
    <div class="flex-1 text-sm">
      <MyTextConstructor variant="button" spacing="none" textColor="text-brand-text">
        <template #myTitle>{{ title }}</template>
      </MyTextConstructor>
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        {{ text }}
      </MyTextConstructor>
    </div>
    <ChevronRight class="h-5 w-5 shrink-0 text-brand-accent" />
  </component>
</template>
