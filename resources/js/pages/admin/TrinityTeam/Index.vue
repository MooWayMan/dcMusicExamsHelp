<!-- resources/js/pages/admin/TrinityTeam/Index.vue -->
<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import PageHeader from '@/components/reusables/PageHeader.vue'
import TrinityPersonPopup from '@/components/trinityTeam/TrinityPersonPopup.vue'
import TrinityTeamList from '@/components/trinityTeam/TrinityTeamList.vue'
import TrinityTree from '@/components/trinityTeam/TrinityTree.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import type { TrinityPerson, TrinityStatus } from '@/types/trinityTeam'

const props = defineProps<{ people: TrinityPerson[]; statuses: TrinityStatus[] }>()

const { animClass } = usePageAnimation()

const groups = computed(() =>
  props.statuses
    .map((s) => ({ ...s, people: props.people.filter((p) => p.status === s.value) }))
    .filter((g) => g.people.length),
)

const popupOpen = ref(false)
const editing = ref<TrinityPerson | null>(null)

function open(person: TrinityPerson | null) {
  editing.value = person
  popupOpen.value = true
}

const saved = computed(() => (usePage().props.flash as { success?: string } | undefined)?.success)
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <PageHeader title="Trinity Team" subtitle="Who does what at Trinity, and when you last heard from them" eyebrow="Admin" size="compact">
      <template #actions>
        <MyButtonConstructor variant="light" size="small" :icon="Plus" @click="open(null)">Add someone</MyButtonConstructor>
      </template>
    </PageHeader>

    <div :class="['mt-6 flex flex-col gap-6', animClass('fade-up', 1)]">
      <MyCardConstructor v-if="saved" padding="small" role="status">
        <div class="text-base font-semibold">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ saved }}</MyTextConstructor>
        </div>
      </MyCardConstructor>

      <TrinityTree v-if="people.length" :people="people" @edit="open" />

      <TrinityTeamList v-for="group in groups" :key="group.value" :title="group.label" :people="group.people" @edit="open" />

      <MyCardConstructor v-if="!groups.length">
        <div class="text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Nobody on the list yet.</MyTextConstructor>
        </div>
      </MyCardConstructor>
    </div>

    <TrinityPersonPopup v-if="popupOpen" :person="editing" :people="people" :statuses="statuses" @close="popupOpen = false" />
  </div>
</template>
