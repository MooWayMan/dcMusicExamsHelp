<!-- resources/js/components/auth/PasswordFields.vue -->
<!-- Choosing a new password: the box, what it needs, and the box again. Used by every page outside settings that sets one. -->
<script setup lang="ts">
import { ref } from 'vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { PASSWORD_RULES } from '@/lib/passwordRules'

withDefaults(defineProps<{
  errors: Partial<Record<string, string>>
  label?: string
  autofocus?: boolean
}>(), {
  label: 'Password',
  autofocus: false,
})

const password = ref('')
const again = ref('')
</script>

<template>
  <div class="flex flex-col gap-2">
    <MyInputConstructor
      v-model="password"
      type="password"
      name="password"
      :label="label"
      size="small"
      required
      :autofocus="autofocus"
      autocomplete="new-password"
      :error="errors.password"
    />
    <div class="text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ PASSWORD_RULES }}</MyTextConstructor>
    </div>
  </div>
  <MyInputConstructor
    v-model="again"
    type="password"
    name="password_confirmation"
    label="Type it again"
    size="small"
    required
    autocomplete="new-password"
    :error="errors.password_confirmation"
  />
</template>
