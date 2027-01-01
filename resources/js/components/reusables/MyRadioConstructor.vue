<!-- resources/js/components/reusables/MyRadioConstructor.vue -->
<script lang="ts">
export interface RadioOption {
  value: string
  label: string
  description?: string
}
</script>

<script setup lang="ts">
import { useId } from 'vue'
import MyRequiredMark from '@/components/reusables/MyRequiredMark.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'

defineOptions({ inheritAttrs: false })

// A question with one answer to pick, each on its own card. `name` is what a
// plain form posts it as, and is needed for the answers to act as one group.
withDefaults(defineProps<{
  name: string
  label: string
  options: RadioOption[]
  hint?: string
  error?: string
  required?: boolean
  /** Side by side from a tablet up, for short answers. */
  inline?: boolean
}>(), {
  hint: '',
  error: '',
  required: false,
  inline: false,
})

const chosen = defineModel<string>({ required: true })

const id = useId()
</script>

<template>
  <div role="radiogroup" :aria-labelledby="`${id}-label`" :aria-describedby="hint ? `${id}-hint` : undefined" :aria-required="required">
    <div :id="`${id}-label`" class="text-lg font-semibold sm:text-xl">
      <MyTextConstructor bodyVariant="inherit" spacing="none">{{ label }}<MyRequiredMark v-if="required" /></MyTextConstructor>
    </div>
    <div v-if="hint" :id="`${id}-hint`" class="mt-1 text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ hint }}</MyTextConstructor>
    </div>
    <div class="mt-2 grid gap-2" :class="inline ? 'sm:grid-cols-2' : ''">
      <label
        v-for="option in options"
        :key="option.value"
        class="flex cursor-pointer items-start gap-3 rounded-lg border border-brand-border bg-brand-surface p-3 transition-colors hover:border-brand-accent has-[:checked]:border-brand-accent has-[:checked]:bg-brand-accent/5"
      >
        <input v-model="chosen" type="radio" :name="name" :value="option.value" :required="required" class="mt-1 h-4 w-4 shrink-0 accent-brand-accent">
        <span class="flex flex-col">
          <span class="text-base font-semibold"><MyTextConstructor bodyVariant="inherit" spacing="none">{{ option.label }}</MyTextConstructor></span>
          <span v-if="option.description" class="text-sm"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ option.description }}</MyTextConstructor></span>
        </span>
      </label>
    </div>
    <div v-if="error" class="mt-1 text-sm">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ error }}</MyTextConstructor>
    </div>
  </div>
</template>
