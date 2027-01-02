<!-- resources/js/pages/admin/SuccessStories/Index.vue -->
<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { ExternalLink, Plus } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import StoryList from '@/components/successStories/StoryList.vue'
import StoryPopup from '@/components/successStories/StoryPopup.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { SUCCESS_STORIES_PATH } from '@/data/successStories'
import type { AdminStory } from '@/types/successStories'

const props = defineProps<{
  stories: AdminStory[]
  sections: SelectOption<string>[]
  trinitySection: string
  letters: SelectOption<string>[]
  today: string
}>()

const { animClass } = usePageAnimation()

const groups = computed(() =>
  props.sections
    .map((s) => ({ ...s, stories: props.stories.filter((story) => story.section === s.value) }))
    .filter((g) => g.stories.length),
)

const wordingsUsed = computed(() => props.stories.map((story) => story.link_text))

const popupOpen = ref(false)
const editing = ref<AdminStory | null>(null)

function open(story: AdminStory | null) {
  editing.value = story
  popupOpen.value = true
}

const saved = computed(() => (usePage().props.flash as { success?: string } | undefined)?.success)
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Success Stories" subtitle="Who is on the public page, and what it says about them" eyebrow="Admin" size="compact">
      <template #actions>
        <div class="flex flex-wrap gap-3">
          <a :href="SUCCESS_STORIES_PATH" target="_blank" rel="noopener noreferrer">
            <MyButtonConstructor variant="light" size="small" :icon="ExternalLink">See the page</MyButtonConstructor>
          </a>
          <MyButtonConstructor variant="light" size="small" :icon="Plus" @click="open(null)">Add someone</MyButtonConstructor>
        </div>
      </template>
    </PageHeader>

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <MyCardConstructor v-if="saved" padding="small" role="status">
        <div class="text-base font-semibold">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ saved }}</MyTextConstructor>
        </div>
      </MyCardConstructor>

      <MyCardConstructor title="Before you add someone">
        <div class="text-base">
          <MyTextConstructor bodyVariant="inherit" spacing="none">
            Only list people whose letters are already public: on their own site, or from an employer, agent or concert. Wikipedia alone isn’t enough.
            Write things that stay true, like “has played with” or a year. No quotes without asking, and first names only for anyone under 18.
            If someone asks to come off, press Hide.
          </MyTextConstructor>
        </div>
      </MyCardConstructor>

      <StoryList v-for="group in groups" :key="group.value" :title="group.label" :stories="group.stories" :today="today" @edit="open" />

      <MyCardConstructor v-if="!groups.length">
        <div class="text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Nobody on the page yet.</MyTextConstructor>
        </div>
      </MyCardConstructor>
    </div>

    <StoryPopup
      v-if="popupOpen"
      :story="editing"
      :wordings-used="wordingsUsed"
      :sections="sections"
      :trinity-section="trinitySection"
      :letters="letters"
      :today="today"
      @close="popupOpen = false"
    />
  </div>
</template>
