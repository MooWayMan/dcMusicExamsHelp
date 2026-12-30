<!-- resources/js/components/BookingModal.vue -->
<script setup lang="ts">
import { watch, onMounted, onUnmounted, type Component } from 'vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { Monitor, Users, Music, BookOpen, Mail, X } from 'lucide-vue-next'
import { useAnalytics } from '@/composables/useAnalytics'

const { trackEvent } = useAnalytics()

interface Props {
  show: boolean
}

const props = defineProps<Props>()
const emit = defineEmits<{
  (e: 'close'): void
}>()

interface BookingOption {
  id: string
  icon: Component
  title: string
  subtitle: string
  detail: string
  url: string
  mustDo?: string
  iconBg: string
  iconColor: string
  borderColor: string
  note: string
}

const bookingOptions: BookingOption[] = [
  {
    id: 'digital',
    icon: Monitor,
    title: 'Digital Exam',
    subtitle: 'Classical & Jazz or Rock & Pop',
    detail: 'Record anywhere on your own schedule — at home, school or studio. Submit online within 28 days of booking.',
    // Digital booking moved to MyTrinity in October 2026. Trinity's email of
    // 22 Sep 2026: links can no longer fill the referral code in, so the
    // booker has to type 120 every time. Without it the booking is not ours.
    url: 'https://my-trinity.trinitycollege.com/music/digital-grades-and-diplomas/teacher',
    mustDo: 'Type 120 in the referral code box',
    iconBg: 'bg-brand-accent/10',
    iconColor: 'text-brand-accent',
    borderColor: 'border-brand-accent',
    note: 'Opens MyTrinity. Parents and adult learners: choose Candidates at the top of the page.',
  },
  {
    id: 'f2f-classical',
    icon: Music,
    title: 'Face-to-Face — Classical & Jazz',
    subtitle: 'Three sessions per year: March / July / December',
    detail: 'Live with a Trinity examiner at our Liverpool or Wirral venue. Choose your day — exam time is emailed shortly after.',
    url: 'https://musicbooking.trinitycollege.co.uk/OEWeb/loadExamDtl.do',
    iconBg: 'bg-brand-success-soft',
    iconColor: 'text-brand-success',
    borderColor: 'border-brand-success',
    note: 'Opens the Trinity Music Online Booking system',
  },
  {
    id: 'f2f-rockpop',
    icon: Users,
    title: 'Face-to-Face — Rock & Pop',
    subtitle: 'Three sessions per year: March / July / December',
    detail: 'Live with a Trinity examiner at our Liverpool venue. Day is stated at booking — exam time emailed close to exam date.',
    url: 'https://my-trinity.trinitycollege.com/music/grades-and-diplomas/',
    iconBg: 'bg-brand-teal/10',
    iconColor: 'text-brand-teal',
    borderColor: 'border-brand-teal',
    note: 'Opens the MyTrinity booking system',
  },
  {
    id: 'theory',
    icon: BookOpen,
    title: 'Digital Theory Exam',
    subtitle: 'Grades 1–8 — available any time',
    detail: 'Take your theory exam online from home or school. All you need is an internet connection and Google Chrome.',
    url: 'https://trinity.musicgurus.com/?repcode=120',
    iconBg: 'bg-brand-accent/10',
    iconColor: 'text-brand-accent',
    borderColor: 'border-brand-accent',
    note: 'Centre 120 is applied automatically',
  },
  {
    id: 'through-rep',
    icon: Mail,
    title: 'Theory Diplomas & Other Exams',
    subtitle: 'Booked through Paul, not online',
    detail: 'AMusTCL and LMusTCL (written theory diplomas), organ, duet, group and teaching diploma exams are entered on a Trinity form sent to your local representative.',
    url: 'mailto:musicexams@musicexams.help?subject=Exam%20entry%20through%20centre%20120',
    iconBg: 'bg-brand-primary/10',
    iconColor: 'text-brand-primary',
    borderColor: 'border-brand-primary',
    note: 'Opens an email to Paul at musicexams@musicexams.help',
  },
]

const handleOptionClick = (option: BookingOption) => {
  // Fire GA4 conversion event BEFORE opening the new tab so the request
  // has time to flush. `option.id` lets us see in GA4 which option
  // attracted the click ('through-rep' is an email to Paul, not a Trinity system) — useful for ad optimisation
  // (digital practical vs theory vs F2F classical vs F2F rock-pop).
  // Imported into Google Ads as the `booking_click` conversion goal
  // (see google-ads-phase1-q2-2026.md).
  // The email-Paul card is an enquiry, not a booking: its own event with no
  // value, so it never counts as a Google Ads / Meta conversion.
  if (option.id === 'through-rep') {
    trackEvent('rep_email_click', { booking_title: option.title }, option.id)
  } else {
    trackEvent('booking_click', {
      value: 14,
      booking_system: option.id,
      booking_title: option.title,
    }, option.id)
  }

  window.open(option.url, '_blank', 'noopener,noreferrer')
  emit('close')
}

const handleBackdropClick = (event: MouseEvent) => {
  if (event.target === event.currentTarget) {
    emit('close')
  }
}

const handleEscape = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    emit('close')
  }
}

// Lock scroll when modal opens — position:fixed needed for iOS/iPad
let scrollY = 0

watch(() => props.show, (newVal) => {
  if (newVal) {
    scrollY = window.scrollY
    document.body.style.overflow = 'hidden'
    document.body.style.position = 'fixed'
    document.body.style.top = `-${scrollY}px`
    document.body.style.left = '0'
    document.body.style.right = '0'
    document.documentElement.style.overflow = 'hidden'
  } else {
    document.body.style.overflow = ''
    document.body.style.position = ''
    document.body.style.top = ''
    document.body.style.left = ''
    document.body.style.right = ''
    document.documentElement.style.overflow = ''
    window.scrollTo(0, scrollY)
  }
})

onMounted(() => {
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleEscape)
  document.body.style.overflow = ''
  document.body.style.position = ''
  document.body.style.top = ''
  document.body.style.left = ''
  document.body.style.right = ''
  document.documentElement.style.overflow = ''
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4 backdrop-blur-sm"
        @click="handleBackdropClick"
      >
        <Transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="scale-95 opacity-0"
          enter-to-class="scale-100 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="scale-100 opacity-100"
          leave-to-class="scale-95 opacity-0"
        >
          <div
            v-if="show"
            class="relative w-full max-w-2xl overflow-hidden rounded-2xl bg-brand-surface shadow-2xl ring-1 ring-brand-border"
          >
            <!-- Header -->
            <div class="bg-gradient-to-r from-brand-primary via-brand-accent to-brand-primary px-4 py-3 sm:px-6 sm:py-5">
              <div class="flex items-center justify-between">
                <div>
                  <MyTextConstructor
                    variant="button-lg"
                    spacing="none"
                    textColor="text-brand-text-inverse"
                  >
                    <template #myTitle>Book Your Exam</template>
                  </MyTextConstructor>
                  <p class="mt-1 text-sm text-white/80 sm:text-base">
                    Choose how you'd like to take your exam
                  </p>
                </div>
                <button
                  @click="emit('close')"
                  class="flex h-8 w-8 items-center justify-center rounded-full text-white/70 transition hover:bg-white/20 hover:text-white"
                  aria-label="Close booking modal"
                >
                  <X class="h-5 w-5" />
                </button>
              </div>
            </div>

            <!-- Options -->
            <div class="max-h-[70vh] overflow-y-auto p-3 sm:p-6">
              <div class="space-y-2 sm:space-y-4">
                <button
                  v-for="option in bookingOptions"
                  :key="option.id"
                  @click="handleOptionClick(option)"
                  class="group flex w-full items-center gap-3 rounded-xl border-2 border-brand-border bg-brand-bg p-3 text-left transition-all duration-200 hover:border-brand-accent hover:shadow-lg sm:items-start sm:gap-4 sm:p-5"
                >
                  <div
                    :class="[option.iconBg, 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:h-12 sm:w-12']"
                  >
                    <component
                      :is="option.icon"
                      :class="[option.iconColor, 'h-5 w-5 sm:h-6 sm:w-6']"
                    />
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="text-base font-semibold text-brand-text group-hover:text-brand-accent sm:text-lg">
                      {{ option.title }}
                    </p>
                    <p class="mt-0.5 text-xs font-medium text-brand-accent sm:text-sm">
                      {{ option.subtitle }}
                    </p>
                    <!-- Shown on phones too: a booking without it is lost to centre 120. -->
                    <div v-if="option.mustDo" class="mt-1.5 text-sm font-semibold sm:text-base">
                      <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text" spacing="none">{{ option.mustDo }}</MyTextConstructor>
                    </div>
                    <!-- Detail & note hidden on mobile, shown on sm+ -->
                    <p class="mt-1.5 hidden text-sm leading-snug text-brand-text-soft sm:block sm:text-base">
                      {{ option.detail }}
                    </p>
                    <p class="mt-2 hidden text-xs text-brand-text-soft/70 sm:block sm:text-sm">
                      {{ option.note }}
                    </p>
                  </div>
                  <div class="shrink-0 text-brand-text-soft transition group-hover:text-brand-accent sm:mt-1">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                  </div>
                </button>
              </div>

              <p class="mt-4 text-center text-xs text-brand-text-soft sm:mt-5 sm:text-sm">
                The first four options take you directly to official Trinity College London booking systems; the last one emails Paul.
                Booking through centre 120 unlocks access to our incentives and recognition — at no extra cost.
              </p>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
