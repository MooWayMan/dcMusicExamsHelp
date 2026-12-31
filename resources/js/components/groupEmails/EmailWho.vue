<!-- resources/js/components/groupEmails/EmailWho.vue -->
<script setup lang="ts">
import { computed } from 'vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyCheckboxConstructor from '@/components/reusables/MyCheckboxConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { EmailChoices, EmailContent } from '@/types/groupEmails'

const draft = defineModel<EmailContent>({ required: true })

defineProps<{ choices: EmailChoices; count: number }>()

const rule = computed(() =>
  draft.value.stream === 'news'
    ? 'Only people who said yes to news. Use this for anything that promotes something.'
    : 'Everyone with an account or in the commission scheme. Only dates, fees, results and how to book: nothing promotional.',
)

// "No list" is an empty choice on screen and null when saved.
const only = computed({
  get: () => draft.value.audience.list_id ?? '',
  set: (v: number | '') => (draft.value.audience.list_id = v || null),
})
const except = computed({
  get: () => draft.value.audience.except_list_id ?? '',
  set: (v: number | '') => (draft.value.audience.except_list_id = v || null),
})
</script>

<template>
  <MyCardConstructor title="Who gets it">
    <div class="mt-4 grid gap-4 sm:grid-cols-2">
      <div class="sm:col-span-2">
        <MySelectConstructor v-model="draft.stream" label="Kind of email" size="small" :options="choices.streams" />
        <div class="mt-1 text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ rule }}</MyTextConstructor>
        </div>
      </div>
      <MySelectConstructor v-model="draft.audience.group" label="Who on that list" size="small" :options="choices.groups" />
      <MySelectConstructor v-model="draft.audience.role" label="Teachers, parents or all" size="small" :options="choices.roles" />
      <template v-if="choices.lists.length">
        <MySelectConstructor v-model="only" label="Only people on your list" size="small" placeholder="Don't use a list" :options="choices.lists" />
        <MySelectConstructor v-model="except" label="Leave out people on your list" size="small" placeholder="Leave nobody out" :options="choices.lists" />
      </template>
    </div>
    <div v-if="draft.stream === 'updates'" class="mt-4">
      <MyCheckboxConstructor v-model="draft.audience.skip_news" label="Leave out anyone who also gets News and offers" />
      <div class="mt-1 text-sm">
        <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Tick this when they're getting the same information in a News email.</MyTextConstructor>
      </div>
    </div>
    <div class="mt-4 text-lg font-semibold">
      <MyTextConstructor bodyVariant="inherit" spacing="none">Goes to {{ count }} {{ count === 1 ? 'person' : 'people' }}</MyTextConstructor>
    </div>
  </MyCardConstructor>
</template>
