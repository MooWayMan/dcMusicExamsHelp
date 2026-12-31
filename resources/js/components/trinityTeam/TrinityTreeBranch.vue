<!-- resources/js/components/trinityTeam/TrinityTreeBranch.vue -->
<!-- One person and everyone under them. It draws itself again for each of those. -->
<script setup lang="ts">
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { TrinityBranch } from '@/lib/trinityTree'
import type { TrinityPerson } from '@/types/trinityTeam'

withDefaults(defineProps<{ branch: TrinityBranch; level?: number }>(), { level: 0 })
defineEmits<{ (e: 'edit', person: TrinityPerson): void }>()

// Darkest at the top, lighter each step down.
const looks = [
  { card: 'border-brand-primary bg-brand-primary', name: 'text-brand-text-inverse', job: 'text-white/80' },
  { card: 'border-brand-accent bg-brand-accent/15', name: 'text-brand-text', job: 'text-brand-text-soft' },
  { card: 'border-brand-border bg-brand-surface', name: 'text-brand-text', job: 'text-brand-text-soft' },
]
const look = (level: number) => looks[Math.min(level, looks.length - 1)]
</script>

<template>
  <li class="branch">
    <button
      type="button"
      class="card cursor-pointer rounded-xl border-2 p-3 text-sm transition-shadow hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-accent focus-visible:ring-offset-2"
      :class="[look(level).card, branch.person.status === 'check' ? 'border-dashed' : '']"
      :aria-label="`Edit ${branch.person.name}`"
      @click="$emit('edit', branch.person)"
    >
      <MyTextConstructor bodyVariant="inherit" :textColor="look(level).name" alignment="center" spacing="none">
        <strong>{{ branch.person.name }}</strong>
      </MyTextConstructor>
      <MyTextConstructor v-if="branch.person.job_title" bodyVariant="inherit" :textColor="look(level).job" alignment="center" spacing="none">
        {{ branch.person.job_title }}
      </MyTextConstructor>
    </button>
    <ul v-if="branch.under.length" class="under">
      <TrinityTreeBranch v-for="b in branch.under" :key="b.person.id" :branch="b" :level="level + 1" @edit="$emit('edit', $event)" />
    </ul>
  </li>
</template>

<style scoped>
/* Narrow: each level steps in to the right, joined by a line down the side. */
.branch {
  --line: 2px solid var(--color-brand-text-soft);
  position: relative;
}
.card {
  width: 100%;
  max-width: 20rem;
}
.under {
  margin-left: 1rem;
}
.under > .branch {
  padding: 0.75rem 0 0 1.25rem;
}
.under > .branch::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  width: 1.25rem;
  height: 2.25rem;
  border-left: var(--line);
  border-bottom: var(--line);
}
.under > .branch:not(:last-child)::after {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  border-left: var(--line);
}

/* Wide enough for a family tree: the levels go across, joined from above. */
@container (min-width: 58rem) {
  .branch {
    display: flex;
    flex-direction: column;
    align-items: center;
  }
  .card {
    width: 10.5rem;
  }
  .under {
    position: relative;
    display: flex;
    margin-left: 0;
    padding-top: 1.25rem;
  }
  .under::before {
    content: '';
    position: absolute;
    top: 0;
    left: calc(50% - 1px);
    height: 1.25rem;
    border-left: var(--line);
  }
  .under > .branch {
    padding: 1.25rem 0.375rem 0;
  }
  .under > .branch::before,
  .under > .branch:not(:last-child)::after {
    top: 0;
    bottom: auto;
    width: 50%;
    height: 1.25rem;
    border: 0;
  }
  /* The line down into this card, and across to the one before it. */
  .under > .branch::before {
    left: 0;
    width: calc(50% + 1px);
    border-right: var(--line);
    border-top: var(--line);
  }
  /* And across to the one after it. */
  .under > .branch:not(:last-child)::after {
    left: 50%;
    border-top: var(--line);
  }
  .under > .branch:first-child::before {
    border-top: 0;
  }
}
</style>
