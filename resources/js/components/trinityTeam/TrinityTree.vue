<!-- resources/js/components/trinityTeam/TrinityTree.vue -->
<script setup lang="ts">
import { computed } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import TrinityTreeBranch from '@/components/trinityTeam/TrinityTreeBranch.vue'
import { trinityTree } from '@/lib/trinityTree'
import type { TrinityPerson } from '@/types/trinityTeam'

// The team as a family tree. Pressing anyone opens them, to change who they
// report to or anything else.
const props = defineProps<{ people: TrinityPerson[] }>()
defineEmits<{ (e: 'edit', person: TrinityPerson): void }>()

const tree = computed(() => trinityTree(props.people))
</script>

<template>
  <MyCardConstructor title="Who reports to whom">
    <div class="text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
        Press anyone to change them. A dashed box is someone still to check.
      </MyTextConstructor>
    </div>

    <div class="@container overflow-x-auto pb-2">
      <ul class="flex flex-col gap-10">
        <TrinityTreeBranch v-for="t in tree.trees" :key="t.person.id" :branch="t" @edit="$emit('edit', $event)" />
      </ul>
    </div>

    <div v-if="tree.unplaced.length" class="flex flex-wrap items-center gap-2 border-t border-brand-border pt-4 text-base">
      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">Not on the tree yet:</MyTextConstructor>
      <MyButtonConstructor v-for="p in tree.unplaced" :key="p.id" variant="outline" size="small" @click="$emit('edit', p)">{{ p.name }}</MyButtonConstructor>
    </div>
  </MyCardConstructor>
</template>
