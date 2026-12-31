<!-- resources/js/components/reusables/MyInputConstructor.vue -->
<script setup lang="ts">
import { Eye, EyeOff } from 'lucide-vue-next'
import { computed, ref, type Component } from 'vue'
import MyRequiredMark from '@/components/reusables/MyRequiredMark.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { COMPACT_CONTROL } from '@/lib/formControlSize'

defineOptions({ inheritAttrs: false })

interface Props {
  modelValue?: string | number
  type?: 'text' | 'email' | 'password' | 'number' | 'tel' | 'url' | 'search' | 'date'
  /** 'compact' is the admin-form size: same height and text as MySelectConstructor size="small", with its small label. */
  size?: 'compact' | 'small' | 'medium' | 'large'
  variant?: 'solid' | 'outline' | 'ghost'
  placeholder?: string
  disabled?: boolean
  readonly?: boolean
  required?: boolean
  autofocus?: boolean
  name?: string
  autocomplete?: string
  label?: string
  /** 'small' matches MySelectConstructor's labels, for forms that mix the two. */
  labelSize?: 'large' | 'small'
  error?: string
  success?: string
  /** An icon drawn inside the box on the left, e.g. a magnifying glass. */
  icon?: Component
  /** Names the box for screen readers when there is no visible label. */
  ariaLabel?: string
}

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  type: 'text',
  size: 'medium',
  variant: 'outline',
  placeholder: '',
  disabled: false,
  readonly: false,
  required: false,
  autofocus: false,
  name: '',
  autocomplete: '',
  label: '',
  labelSize: 'large',
  error: '',
  success: '',
  icon: undefined,
  ariaLabel: '',
})

const emit = defineEmits<{
  'update:modelValue': [value: string | number]
  focus: [event: FocusEvent]
  blur: [event: FocusEvent]
  keyup: [event: KeyboardEvent]
  keydown: [event: KeyboardEvent]
  enter: [event: KeyboardEvent]
}>()

const smallLabel = computed(() => props.labelSize === 'small' || props.size === 'compact')

// A password box always has an eye to show what's been typed: browsers won't
// let anyone copy out of a hidden one, so a slip can't otherwise be seen.
const isPassword = computed(() => props.type === 'password')
const shown = ref(false)
const inputType = computed(() => (isPassword.value && shown.value ? 'text' : props.type))

const inputId = `input-${Math.random().toString(36).slice(2, 11)}`

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'compact':
      return COMPACT_CONTROL
    case 'small':
      return 'min-h-9 px-3 py-2 text-lg sm:text-xl'
    case 'large':
      return 'min-h-14 px-5 py-3.5 text-2xl sm:text-3xl md:text-4xl'
    default:
      return 'min-h-12 px-4 py-3 text-xl sm:text-2xl md:text-3xl'
  }
})

// Room for the icon, sized to match each box size.
const iconPad = computed(() => {
  if (!props.icon) return ''
  return { compact: '!pl-9', small: '!pl-10', medium: '!pl-12', large: '!pl-14' }[props.size]
})

const iconClasses = computed(() => {
  const size = { compact: 'left-3 h-4 w-4', small: 'left-3 h-5 w-5', medium: 'left-4 h-6 w-6', large: 'left-5 h-7 w-7' }[props.size]
  return `pointer-events-none absolute top-1/2 -translate-y-1/2 text-brand-accent ${size}`
})

const inputClasses = computed(() => {
  const base =
    `w-full rounded-xl border transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 ${iconPad.value} ${isPassword.value ? '!pr-14' : ''}`

  if (props.error) {
    return [
      base,
      sizeClasses.value,
      'border-brand-danger bg-brand-surface text-brand-text placeholder:text-brand-text-soft focus:border-brand-danger focus:ring-brand-danger',
      props.disabled ? 'cursor-not-allowed opacity-60' : '',
    ].join(' ')
  }

  if (props.success) {
    return [
      base,
      sizeClasses.value,
      'border-brand-success bg-brand-surface text-brand-text placeholder:text-brand-text-soft focus:border-brand-success focus:ring-brand-success',
      props.disabled ? 'cursor-not-allowed opacity-60' : '',
    ].join(' ')
  }

  if (props.disabled) {
    return [
      base,
      sizeClasses.value,
      'cursor-not-allowed border-brand-border bg-brand-surface-soft text-brand-text-soft placeholder:text-brand-text-soft opacity-60',
    ].join(' ')
  }

  switch (props.variant) {
    case 'solid':
      return [
        base,
        sizeClasses.value,
        'border-brand-border bg-brand-bg text-brand-text placeholder:text-brand-text-soft focus:border-brand-accent focus:ring-brand-accent',
      ].join(' ')
    case 'ghost':
      return [
        base,
        sizeClasses.value,
        'border-transparent bg-brand-bg text-brand-text placeholder:text-brand-text-soft hover:bg-brand-surface-soft focus:border-brand-accent focus:ring-brand-accent',
      ].join(' ')
    default:
      return [
        base,
        sizeClasses.value,
        'border-brand-border bg-brand-surface text-brand-text placeholder:text-brand-text-soft focus:border-brand-accent focus:ring-brand-accent',
      ].join(' ')
  }
})

const handleInput = (event: Event) => {
  emit('update:modelValue', (event.target as HTMLInputElement).value)
}

const handleFocus = (event: FocusEvent) => emit('focus', event)
const handleBlur = (event: FocusEvent) => emit('blur', event)
const handleKeyup = (event: KeyboardEvent) => {
  emit('keyup', event)
  if (event.key === 'Enter') emit('enter', event)
}
const handleKeydown = (event: KeyboardEvent) => emit('keydown', event)
</script>

<template>
  <div class="w-full">
    <label v-if="label" :for="inputId" :class="smallLabel ? 'mb-1 block' : 'mb-2 block'">
      <MyTextConstructor
        :variant="smallLabel ? 'button-sm' : 'button-lg'"
        alignment="left"
        :textColor="smallLabel ? 'text-brand-text-soft' : 'text-brand-text'"
        spacing="none"
      >
        <template #myTitle>
          {{ label }}
          <MyRequiredMark v-if="required" />
        </template>
      </MyTextConstructor>
    </label>

    <div :class="icon || isPassword ? 'relative' : ''">
    <component :is="icon" v-if="icon" :class="iconClasses" aria-hidden="true" />
    <input
      :id="inputId"
      :type="inputType"
      :name="name || undefined"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :readonly="readonly"
      :required="required"
      :autofocus="autofocus"
      :autocomplete="autocomplete || undefined"
      :class="inputClasses"
      :aria-label="ariaLabel || undefined"
      :aria-invalid="!!error"
      :aria-describedby="error || success ? `${inputId}-message` : undefined"
      @input="handleInput"
      @focus="handleFocus"
      @blur="handleBlur"
      @keyup="handleKeyup"
      @keydown="handleKeydown"
    />
    <button
      v-if="isPassword"
      type="button"
      class="absolute inset-y-0 right-0 flex w-12 cursor-pointer items-center justify-center rounded-r-xl text-brand-text-soft hover:text-brand-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-accent"
      :aria-label="shown ? 'Hide password' : 'Show password'"
      :aria-controls="inputId"
      @click="shown = !shown"
    >
      <component :is="shown ? EyeOff : Eye" class="h-5 w-5" aria-hidden="true" />
    </button>
    </div>

    <div v-if="error || success" :id="`${inputId}-message`" class="mt-2">
      <MyTextConstructor
        subTitleVariant="muted"
        alignment="left"
        :textColor="error ? 'text-brand-danger' : 'text-brand-success'"
        spacing="none"
      >
        <template #mySubTitle>
          {{ error || success }}
        </template>
      </MyTextConstructor>
    </div>
  </div>
</template>

<style scoped>
input {
  appearance: none;
}

/* Edge draws an eye of its own, which would sit beside ours. */
input::-ms-reveal {
  display: none;
}

input:-webkit-autofill,
input:-webkit-autofill:hover,
input:-webkit-autofill:focus {
  -webkit-box-shadow: 0 0 0 1000px transparent inset;
  -webkit-text-fill-color: inherit;
  transition: background-color 5000s ease-in-out 0s;
}
</style>