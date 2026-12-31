<!-- resources/js/components/commission/CommissionRulesText.vue -->
<!-- The scheme rules themselves, from config/commission_rules.php. The rules page and the join form's popup both draw them with this. -->
<script setup lang="ts">
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { CommissionRules, CommissionRulesBlock } from '@/types/commission'

withDefaults(defineProps<{
  rules: CommissionRules
  /** 'h3' inside a popup, whose own title is the h2. */
  titleTag?: 'h2' | 'h3'
  /** Links open in a new tab, so following one never leaves a half-filled form. */
  linksInNewTab?: boolean
}>(), {
  titleTag: 'h2',
  linksInNewTab: false,
})

// The text either side of its link.
const around = (block: CommissionRulesBlock) => (block.text ?? '').split(block.link?.words ?? '')
</script>

<template>
  <div v-for="section in rules.sections" :key="section.title" class="flex flex-col gap-3">
    <MyTextConstructor variant="button-lg" :titleTag="titleTag" spacing="none">
      <template #myTitle>{{ section.title }}</template>
    </MyTextConstructor>
    <template v-for="(block, i) in section.blocks" :key="i">
      <ul v-if="block.list" class="flex list-disc flex-col gap-2 pl-6">
        <li v-for="line in block.list" :key="line">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ line }}</MyTextConstructor>
        </li>
      </ul>
      <MyTextConstructor v-else bodyVariant="inherit" spacing="none">
        <template v-if="block.lead"><strong>{{ block.lead }}</strong>{{ ' ' }}</template>
        <template v-if="block.link">{{ around(block)[0] }}<a :href="block.link.href" :target="linksInNewTab ? '_blank' : undefined" class="font-semibold text-brand-accent-dark underline hover:opacity-80">{{ block.link.words }}</a>{{ around(block)[1] }}</template>
        <template v-else>{{ block.text }}</template>
      </MyTextConstructor>
    </template>
  </div>
</template>
