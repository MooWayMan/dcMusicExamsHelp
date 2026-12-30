<!-- resources/js/pages/CommissionRules.vue -->
<!-- The commission scheme rules, drawn from config/commission_rules.php. -->
<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import Head from '@/components/layouts/Head.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import Breadcrumbs from '@/components/layouts/Breadcrumbs.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { formatDay } from '@/data/examFees'

interface RulesBlock {
  lead?: string
  text?: string
  list?: string[]
  /** Words inside `text` that are a link on this page; the email keeps them as plain text. */
  link?: { words: string; href: string }
}

defineProps<{
  rules: {
    version: number
    date: string
    sections: { title: string; blocks: RulesBlock[] }[]
  }
}>()

const { animClass } = usePageAnimation()

// The text either side of its link.
const around = (block: RulesBlock) => (block.text ?? '').split(block.link?.words ?? '')

const joinLink = '/teacher-commission#join'

const pageMeta = {
  title: 'Commission Scheme Rules',
  description:
    'The rules of the musicExams.help teacher commission scheme: what you earn, which Trinity exams count, who gets it and when you are paid.',
  canonicalUrl: 'https://musicexams.help/teacher-commission/rules',
}

const breadcrumbPages = [
  { name: 'Earn Commission', href: '/teacher-commission', current: false },
  { name: 'Rules', href: '/teacher-commission/rules', current: true },
]
</script>

<template>
  <Head :title="pageMeta.title" :description="pageMeta.description" :canonical-url="pageMeta.canonicalUrl" />

  <div class="min-h-screen bg-brand-surface text-brand-text">
    <Navbar />

    <section class="bg-brand-surface pt-48 pb-10 sm:pt-40">
      <div class="mx-auto max-w-3xl px-4 sm:px-6">
        <div class="mb-6">
          <Breadcrumbs :pages="breadcrumbPages" home-href="/" />
        </div>
        <div :class="animClass('fade-up', 0)">
          <MyTextConstructor variant="heading" fontFamily="display" titleTag="h1" spacing="none">
            <template #myTitle>Teacher commission scheme rules</template>
          </MyTextConstructor>
          <div class="mt-4 text-lg">
            <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
              Version {{ rules.version }}, {{ formatDay(rules.date) }}
            </MyTextConstructor>
          </div>
        </div>
      </div>
    </section>

    <section class="border-t border-brand-border bg-brand-bg">
      <div class="mx-auto flex max-w-3xl flex-col gap-10 px-4 py-12 text-lg sm:px-6">
        <div v-for="section in rules.sections" :key="section.title" class="flex flex-col gap-3">
          <MyTextConstructor variant="button-lg" titleTag="h2" spacing="none">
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
              <template v-if="block.link">{{ around(block)[0] }}<a :href="block.link.href" class="font-semibold text-brand-accent-dark underline hover:opacity-80">{{ block.link.words }}</a>{{ around(block)[1] }}</template>
              <template v-else>{{ block.text }}</template>
            </MyTextConstructor>
          </template>
        </div>

        <MyTextConstructor bodyVariant="inherit" spacing="none">
          <Link :href="joinLink" class="font-semibold text-brand-accent-dark underline hover:opacity-80">Join the scheme</Link>
        </MyTextConstructor>
      </div>
    </section>

    <MyFooter variant="gradient" />
  </div>
</template>
