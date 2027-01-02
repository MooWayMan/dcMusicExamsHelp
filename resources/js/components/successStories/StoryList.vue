<!-- resources/js/components/successStories/StoryList.vue -->
<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ArrowDown, ArrowUp } from 'lucide-vue-next'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { musicLinks } from '@/lib/musicServices'
import { storyWarnings } from '@/lib/storyWarnings'
import type { AdminStory } from '@/types/successStories'

// One group's cards, in the order the public page shows them. The order is the
// point, so the columns don't sort.
defineProps<{ title: string; stories: AdminStory[]; today: string }>()
defineEmits<{ (e: 'edit', story: AdminStory): void }>()

const columns = [
  { key: 'name', title: 'Name', width: '20%' },
  { key: 'detail', title: 'What it says', width: '40%' },
  { key: 'checked', title: 'Last checked' },
  { key: 'order', title: 'Order' },
  { key: 'action', title: '' },
]

function act(story: AdminStory, action: 'up' | 'down' | 'hide' | 'show' | 'checked') {
  router.patch(`/admin/success-stories/${story.id}/${action}`, {}, { preserveScroll: true })
}
</script>

<template>
  <MyCardConstructor :title="`${title} (${stories.length})`">
    <MyTableConstructor :data="stories" :columns="columns" rowKey="id" size="medium" bare :sortable="false">
      <template #cell-name="{ row }">
        <div class="min-w-0">
          <MyTextConstructor bodyVariant="inherit" spacing="none"><strong>{{ row.name }} {{ row.letters }}</strong></MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ row.subtitle }}</MyTextConstructor>
          <MyTextConstructor v-if="row.is_hidden" bodyVariant="inherit" textColor="text-brand-danger" spacing="none"><strong>Hidden</strong></MyTextConstructor>
        </div>
      </template>
      <template #cell-detail="{ row }">
        <div class="min-w-0 space-y-1">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ row.detail }}</MyTextConstructor>
          <MyTextConstructor bodyVariant="inherit" spacing="none">
            <a :href="row.link" target="_blank" rel="noopener noreferrer" class="text-brand-accent-dark underline">Website</a>
            <template v-if="row.proof_url">
              · <a :href="row.proof_url" target="_blank" rel="noopener noreferrer" class="text-brand-accent-dark underline">Proof</a>
            </template>
            <template v-if="row.youtube">
              · <a :href="row.youtube" target="_blank" rel="noopener noreferrer" class="text-brand-accent-dark underline">Video</a>
            </template>
            <template v-for="link in musicLinks(row)" :key="link.name">
              · <a :href="link.url" target="_blank" rel="noopener noreferrer" class="text-brand-accent-dark underline">{{ link.name }}</a>
            </template>
          </MyTextConstructor>
          <MyTextConstructor v-for="warning in storyWarnings(row.detail, row.link)" :key="warning" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ warning }}</MyTextConstructor>
        </div>
      </template>
      <template #cell-checked="{ row }">
        <div class="space-y-2">
          <MyTextConstructor bodyVariant="inherit" spacing="none"><span class="whitespace-nowrap">{{ row.checked }}</span></MyTextConstructor>
          <MyButtonConstructor v-if="row.checked_on !== today" size="small" variant="outline" :aria-label="`Mark ${row.name} as checked today`" @click="act(row, 'checked')">Checked today</MyButtonConstructor>
        </div>
      </template>
      <template #cell-order="{ row }">
        <div class="flex gap-2">
          <MyButtonConstructor size="small" variant="outline" :icon="ArrowUp" :disabled="row.id === stories[0].id" :aria-label="`Move ${row.name} up`" @click="act(row, 'up')" />
          <MyButtonConstructor size="small" variant="outline" :icon="ArrowDown" :disabled="row.id === stories[stories.length - 1].id" :aria-label="`Move ${row.name} down`" @click="act(row, 'down')" />
        </div>
      </template>
      <template #cell-action="{ row }">
        <div class="flex flex-wrap gap-2">
          <MyButtonConstructor size="small" variant="outline" :aria-label="`Edit ${row.name}`" @click="$emit('edit', row)">Edit</MyButtonConstructor>
          <MyButtonConstructor v-if="row.is_hidden" size="small" :aria-label="`Show ${row.name} on the page`" @click="act(row, 'show')">Show</MyButtonConstructor>
          <MyButtonConstructor v-else size="small" variant="outline" :aria-label="`Hide ${row.name} from the page`" @click="act(row, 'hide')">Hide</MyButtonConstructor>
        </div>
      </template>
    </MyTableConstructor>
  </MyCardConstructor>
</template>
