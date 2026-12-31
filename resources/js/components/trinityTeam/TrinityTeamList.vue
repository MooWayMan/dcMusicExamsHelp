<!-- resources/js/components/trinityTeam/TrinityTeamList.vue -->
<script setup lang="ts">
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { TrinityPerson } from '@/types/trinityTeam'

// One status's people. Each cell is one block, so on a phone, where the table
// stacks, its second line stays beside the label. An email only breaks at the @.
defineProps<{ title: string; people: TrinityPerson[] }>()
defineEmits<{ (e: 'edit', person: TrinityPerson): void }>()

const columns = [
  { key: 'name', title: 'Name', width: '20%' },
  { key: 'ask_about', title: 'Ask them about', width: '32%' },
  { key: 'email', title: 'Contact' },
  { key: 'last_heard', title: 'Last heard' },
  { key: 'action', title: '', sortable: false },
]
</script>

<template>
  <MyCardConstructor :title="`${title} (${people.length})`">
    <MyTableConstructor :data="people" :columns="columns" rowKey="id" size="medium" bare>
      <template #cell-name="{ row }">
        <div class="min-w-0">
          <MyTextConstructor bodyVariant="inherit" spacing="none"><strong>{{ row.name }}</strong></MyTextConstructor>
          <MyTextConstructor v-if="row.job_title" bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ row.job_title }}</MyTextConstructor>
        </div>
      </template>
      <template #cell-ask_about="{ row }">
        <div class="min-w-0">
          <MyTextConstructor v-if="row.ask_about" bodyVariant="inherit" spacing="none">{{ row.ask_about }}</MyTextConstructor>
          <MyTextConstructor v-if="row.notes" bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ row.notes }}</MyTextConstructor>
        </div>
      </template>
      <template #cell-email="{ row }">
        <div class="min-w-0">
          <MyTextConstructor v-if="row.email" bodyVariant="inherit" spacing="none">
            <a :href="`mailto:${row.email}`" class="break-words text-brand-accent-dark underline">{{ row.email.split('@')[0] }}<wbr />@{{ row.email.split('@')[1] }}</a>
          </MyTextConstructor>
          <MyTextConstructor v-if="row.phone" bodyVariant="inherit" spacing="none">
            <a :href="`tel:${row.phone.replace(/\s/g, '')}`" class="whitespace-nowrap text-brand-accent-dark underline">{{ row.phone }}</a>
          </MyTextConstructor>
        </div>
      </template>
      <template #cell-last_heard="{ row }">
        <MyTextConstructor bodyVariant="inherit" spacing="none"><span class="whitespace-nowrap">{{ row.last_heard ?? '–' }}</span></MyTextConstructor>
      </template>
      <template #cell-action="{ row }">
        <MyButtonConstructor size="small" variant="outline" :aria-label="`Edit ${row.name}`" @click="$emit('edit', row)">Edit</MyButtonConstructor>
      </template>
    </MyTableConstructor>
  </MyCardConstructor>
</template>
