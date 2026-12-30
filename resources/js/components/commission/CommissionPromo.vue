<!-- resources/js/components/commission/CommissionPromo.vue -->
<!-- Tells teachers already on the site about the commission scheme. A banner on
     public pages, a link card on the teacher dashboard. Not for the parent or
     student pages. Someone signed in who has joined sees no banner, and the card
     says they're in. Shows nothing once the scheme's year is over. -->
<script setup lang="ts">
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { PoundSterling } from 'lucide-vue-next'
import DashboardLinkCard from '@/components/dashboard/DashboardLinkCard.vue'
import MyBanner from '@/components/reusables/MyBanner.vue'
import { scheduleForYear } from '@/data/examFees'
import { perPupilRange } from '@/lib/commission'

withDefaults(defineProps<{ look?: 'banner' | 'card' }>(), { look: 'banner' })

const PAGE = '/teacher-commission'

const page = usePage()
const scheme = computed(() => page.props.commissionScheme)

const range = computed(() =>
  scheme.value ? perPupilRange(scheduleForYear(scheme.value.year, new Date()).digital, scheme.value.percent) : '',
)
const detail = computed(
  () => `New for ${scheme.value?.year}: ${range.value} for each digital practical grade your pupils take through centre 120.`,
)
</script>

<template>
  <div v-if="scheme && (look === 'card' || !scheme.joined)">
    <DashboardLinkCard
      v-if="scheme.joined"
      :href="`${PAGE}/rules`"
      :icon="PoundSterling"
      title="You're in the commission scheme"
      :text="`You earn ${scheme.percent}% on every digital practical grade your pupils take through centre 120 in ${scheme.year}. See the rules and face-to-face rates.`"
    />
    <DashboardLinkCard
      v-else-if="look === 'card'"
      :href="PAGE"
      :icon="PoundSterling"
      :title="`Earn ${scheme.percent}% commission`"
      :text="detail"
    />
    <MyBanner
      v-else
      :text="`Music teachers: earn ${scheme.percent}% commission`"
      :detail="detail"
      button-text="See how it works"
      variant="dark"
      rounded
      @action="router.visit(PAGE)"
    />
  </div>
</template>
