<!-- resources/js/components/examfees/ExamDatesTab.vue -->
<script setup lang="ts">
// The Exam Dates tab on /exam-fees: next exam days per venue, Trinity's
// booking windows, and the jump back to the fees tab.
import { PoundSterling } from 'lucide-vue-next'
import { usePageAnimation } from '@/composables/usePageAnimation'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyPhotoSection from '@/components/reusables/MyPhotoSection.vue'
import TabCrossRef from '@/components/examfees/TabCrossRef.vue'
import { currentSchedule, lowestFee } from '@/data/examFees'
import { examDatesYears, upcomingVenues } from '@/data/examDates'

const props = defineProps<{ crossRefVisible: boolean }>()
const emit = defineEmits<{ showFees: [] }>()

const { animClass } = usePageAnimation()

/* ── "From £..." line: this year's fees ── */
const current = currentSchedule(new Date())
const fromDigital = lowestFee(current.digital)
const fromFaceToFace = lowestFee(current.faceToFace)
const fromTheory = lowestFee(current.theory)

/* ── Exam dates ──
   Grouped by VENUE (Paul, 28 Oct 2026: make the two venues clear), then one
   card per venue holding one table per session month (Paul, 5 Dec 2026: six rows in one table
   was too much to read), one row per exam day, because each venue and exam type is its own Trinity session
   with its own closing date. The days live in data/examDates.ts as real dates:
   past days drop off by themselves and the weekday is worked out. Kept to four
   short columns so the table fits a phone without stacking into cards. */
const dateColumns = [
  { key: 'exam', title: 'Exam', sortable: false },
  { key: 'day', title: 'Day', sortable: false },
  { key: 'bookBy', title: 'Book By', sortable: false },
  { key: 'closes', title: 'Trinity Closes', sortable: false },
]

const today = new Date()
const examVenues = upcomingVenues(today)
const datesYears = examDatesYears(today)

const bookingWindowColumns = [
  { key: 'session', title: 'Session Period', sortable: false },
  { key: 'opens', title: 'Booking Opens', sortable: false },
]

const bookingWindowData = [
  { session: 'November 2026 – February 2027', opens: 'Wed 2 September 2026 at 2pm' },
  { session: 'March 2027 – May 2027', opens: 'Wed 13 January 2027 at 2pm' },
]
</script>

<template>
  <div>
    <MyPhotoSection
      id="dates"
      image="blue_BG_7.jpg"
      :title="datesYears ? `Face-to-face exam dates ${datesYears}` : 'Face-to-face exam dates'"
      subtitle="Liverpool and Wirral — three sessions per year for both Classical & Jazz and Rock & Pop. Digital exams can be booked and submitted at any time."
      rule
    >
      <div :class="animClass('fade-up', 2)" class="mt-8">
        <div class="mb-3 text-lg font-semibold">
          <MyTextConstructor bodyVariant="inherit" textColor="text-white">Next exam days and closing dates</MyTextConstructor>
        </div>
        <div v-if="examVenues.length === 0" class="text-sm md:text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-white/80">The next exam dates will be published here soon.</MyTextConstructor>
        </div>
        <div v-for="(venue, v) in examVenues" :key="venue.name" :class="v === 0 ? 'mt-6' : 'mt-12'">
          <MyTextConstructor variant="button-lg" spacing="none" textColor="text-white">
            <template #myTitle>{{ venue.name }}</template>
          </MyTextConstructor>
          <div class="mt-1 text-sm md:text-base">
            <MyTextConstructor bodyVariant="inherit" textColor="text-white/60">{{ venue.area }}</MyTextConstructor>
          </div>
          <div class="mt-4">
            <MyCardConstructor padding="large">
              <div class="flex flex-col gap-8">
                <div v-if="venue.access" class="flex flex-col gap-2 rounded-xl border border-brand-border bg-brand-surface p-4">
                  <div class="text-base font-semibold md:text-lg">
                    <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text">Getting to the exam room</MyTextConstructor>
                  </div>
                  <div class="text-sm md:text-base">
                    <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft">{{ venue.access }}</MyTextConstructor>
                  </div>
                </div>
                <div v-for="session in venue.sessions" :key="session.label" class="flex flex-col gap-3">
                  <div class="text-base font-semibold md:text-lg">
                    <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text">{{ session.label }}</MyTextConstructor>
                  </div>
                  <MyTableConstructor
                    :data="session.days"
                    :columns="dateColumns"
                    rowKey="day"
                    :sortable="false"
                    :striped="true"
                    :bordered="true"
                    :bare="true"
                    size="medium"
                  />
                </div>
              </div>
            </MyCardConstructor>
          </div>
        </div>
        <div class="mt-6 text-sm md:text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-white/80">
            Book by is our recommended date, about a week before Trinity's own booking closes. Trinity can close sooner if the session fills.
          </MyTextConstructor>
        </div>
      </div>

      <div :class="animClass('fade-up', 3)" class="mt-10">
        <div class="mb-3 text-lg font-semibold">
          <MyTextConstructor bodyVariant="inherit" textColor="text-white">Online booking windows</MyTextConstructor>
        </div>
        <MyTableConstructor
          :data="bookingWindowData"
          :columns="bookingWindowColumns"
          rowKey="session"
          :sortable="false"
          :striped="true"
          :bordered="true"
          size="large"
        />
        <div class="mt-3 text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-white/60">
            These booking windows are for face-to-face Classical &amp; Jazz exams. Rock &amp; Pop face-to-face exams are booked on MyTrinity, where each session opens on its own — the Rock &amp; Pop days above are the ones we have booked.
          </MyTextConstructor>
        </div>
      </div>
    </MyPhotoSection>

    <TabCrossRef
      title="Looking for exam fees?"
      button-label="View all exam fees"
      :icon="PoundSterling"
      :visible="props.crossRefVisible"
      @go="emit('showFees')"
    >
      Graded exams from <span class="font-medium text-brand-text">£{{ fromDigital }}</span> (digital) or
      <span class="font-medium text-brand-text">£{{ fromFaceToFace }}</span> (face-to-face).
      Theory from <span class="font-medium text-brand-text">£{{ fromTheory }}</span>.
    </TabCrossRef>
  </div>
</template>
