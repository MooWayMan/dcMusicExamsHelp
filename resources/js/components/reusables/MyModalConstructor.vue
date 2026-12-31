<!-- resources/js/components/reusables/MyModalConstructor.vue -->
<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { X } from 'lucide-vue-next'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

// A popup over the page, and the only place one is drawn (ModalGuardTest).
// Escape, a click outside the card and the X all emit `close` and nothing
// else: the caller decides when it really goes, so a popup that is still
// saving can finish first. A long popup scrolls inside itself, so its title,
// X and footer buttons are always on screen.
const props = withDefaults(defineProps<{
  open: boolean
  title: string
  subtitle?: string
  width?: 'sm' | 'md' | 'lg'
}>(), {
  subtitle: '',
  width: 'md',
})

const emit = defineEmits<{ (e: 'close'): void }>()

defineSlots<{
  default?: () => unknown
  footer?: () => unknown
}>()

const panel = ref<HTMLElement | null>(null)

const widthClass = computed(() => ({
  sm: 'max-w-sm',
  md: 'max-w-lg',
  lg: 'max-w-2xl',
}[props.width]))

function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    event.preventDefault()
    emit('close')
  }
}

async function follow(isOpen: boolean) {
  if (isOpen) {
    document.addEventListener('keydown', onKeydown)
    await nextTick()
    panel.value?.focus()
  } else {
    document.removeEventListener('keydown', onKeydown)
  }
}

// Not `immediate`: that also runs while the page is drawn on the server, where
// there is no `document`, and it took the whole Vite server down (30 Dec 2026).
onMounted(() => follow(props.open))
watch(() => props.open, follow)

onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 z-50 flex items-start justify-center bg-brand-text/40 p-4 sm:items-center"
      @click.self="emit('close')"
    >
      <div
        ref="panel"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
        tabindex="-1"
        class="flex max-h-full w-full flex-col rounded-2xl border border-brand-border bg-brand-surface shadow-xl outline-none"
        :class="widthClass"
      >
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-brand-border px-5 py-4">
          <div class="flex min-w-0 flex-col gap-1">
            <MyTextConstructor variant="button-lg" spacing="none" titleTag="h2">
              <template #myTitle>{{ title }}</template>
            </MyTextConstructor>
            <div v-if="subtitle" class="text-sm">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ subtitle }}</MyTextConstructor>
            </div>
          </div>
          <MyButtonConstructor size="small" variant="outline" :icon="X" aria-label="Close" @click="emit('close')" />
        </div>

        <div class="min-h-0 overflow-y-auto overscroll-contain px-5 py-4">
          <slot />
        </div>

        <div v-if="$slots.footer" class="flex shrink-0 justify-end gap-3 border-t border-brand-border px-5 py-4">
          <slot name="footer" />
        </div>
      </div>
    </div>
  </Teleport>
</template>
