<!-- resources/js/components/commission/CommissionPromo.vue -->
<!-- Tells teachers already on the site about the commission scheme, with a
     banner. Not for the parent or student pages. Someone signed in who has
     joined sees no banner; on their dashboard a card says they're in instead.
     Shows nothing once the scheme's year is over. -->
<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { PoundSterling } from 'lucide-vue-next'
import CommissionRulesPopup from '@/components/commission/CommissionRulesPopup.vue'
import DashboardLinkCard from '@/components/dashboard/DashboardLinkCard.vue'
import MyBanner from '@/components/reusables/MyBanner.vue'
import { scheduleForYear } from '@/data/examFees'
import { perPupilRange } from '@/lib/commission'
import type { CommissionRules } from '@/types/commission'

const props = withDefaults(defineProps<{
  look?: 'banner' | 'dashboard'
  /** Given, the card opens the rules over the dashboard; without them it links to the rules page. */
  rules?: CommissionRules | null
}>(), { look: 'banner', rules: null })

const PAGE = '/teacher-commission'

const readingRules = ref(false)

const page = usePage()
const scheme = computed(() => page.props.commissionScheme)

const range = computed(() =>
  scheme.value ? perPupilRange(scheduleForYear(scheme.value.year, new Date()).digital, scheme.value.percent) : '',
)
// Teachers with a dashboard already use centre 120, often face-to-face, so
// theirs mentions both. The public banner leads on digital and stays short.
const detail = computed(() => {
  if (!scheme.value) return ''
  const { year, faceToFace } = scheme.value
  const digital = `New for ${year}: ${range.value} for each digital practical grade your pupils take through centre 120`

  return props.look === 'dashboard'
    ? `${digital}, and ${faceToFace.percent}% or more on face-to-face exams when you bring ${faceToFace.from} or more pupils to a session.`
    : `${digital}.`
})
</script>

<template>
  <div v-if="scheme && (look === 'dashboard' || !scheme.joined)">
    <DashboardLinkCard
      v-if="scheme.joined"
      :href="rules ? undefined : `${PAGE}/rules`"
      :icon="PoundSterling"
      title="You're in the commission scheme"
      :text="`You earn ${scheme.percent}% on every digital practical grade your pupils take through centre 120 in ${scheme.year}. See the rules and face-to-face rates.`"
      @press="readingRules = true"
    />
    <MyBanner
      v-else
      :text="look === 'dashboard' ? `Did you know you can earn ${scheme.percent}% commission?` : `Music teachers: earn ${scheme.percent}% commission`"
      :detail="detail"
      button-text="See how it works"
      variant="dark"
      rounded
      @action="router.visit(PAGE)"
    />
    <CommissionRulesPopup v-if="rules" :open="readingRules" :rules="rules" back="Back to my dashboard" @close="readingRules = false" />
  </div>
</template>
