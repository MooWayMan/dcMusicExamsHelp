<!-- resources/js/pages/TeacherCommission.vue -->
<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { CheckCircle } from 'lucide-vue-next'
import Head from '@/components/layouts/Head.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import Breadcrumbs from '@/components/layouts/Breadcrumbs.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import CommissionCalculator from '@/components/commission/CommissionCalculator.vue'
import CommissionJoinForm from '@/components/commission/CommissionJoinForm.vue'
import MyAccordionConstructor from '@/components/reusables/MyAccordionConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { useAccordionHashOpen } from '@/composables/useAccordionHashOpen'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { scheduleForYear } from '@/data/examFees'
import faqPage from '@/data/faqs/teacherCommission'
import { faqAccordionItems } from '@/lib/faqs'
import { PERFORMANCE_DIPLOMAS_ID, TEACHING_DIPLOMAS_ID } from '@/data/diplomas'
import { perPupilRange, separateSessionsExample } from '@/lib/commission'
import type { CommissionRules, FaceToFaceRate } from '@/types/commission'

const props = defineProps<{
  year: number
  digitalPercent: number
  faceToFace: FaceToFaceRate[]
  minimumPayment: number
  rules: CommissionRules
  pupilBands: SelectOption<string>[]
  joinedAs: string | null
}>()

useAccordionHashOpen()
const { animClass } = usePageAnimation()

const pageMeta = {
  title: 'Earn Commission on Music Exams',
  description:
    'Music teachers and schools: earn commission when your pupils take Trinity digital music exams through centre 120. Join once, book as normal, get paid.',
  canonicalUrl: 'https://musicexams.help/teacher-commission',
}

const breadcrumbPages = [
  { name: 'For Teachers', href: '/for-teachers', current: false },
  { name: 'Earn Commission', href: '/teacher-commission', current: true },
]

const S3 = 'https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp'
const paulsPhoto = `${S3}/paulsprofilepic.png`
const siteLogo = `${S3}/musicexamshelp_logo2.png`
const trinityLogo = `${S3}/Trinity_Centre_120_logo_purple.png`

const digitalFees = computed(() => scheduleForYear(props.year, new Date()).digital)
const perPupil = computed(() => perPupilRange(digitalFees.value, props.digitalPercent))

const steps = computed(() => [
  { title: 'Join once', text: "Fill in the short form and agree to the rules. You can leave whenever you like." },
  { title: 'Book as normal', text: "Book on Trinity's own site, the way you do now, and use centre 120 as your referral code. If a parent books, send me the pupil's name so I know they're yours." },
  { title: 'Get paid', text: 'I add up your commission and pay you by bank transfer every month. No claim forms.' },
])

const extras = [
  { title: 'Your own dashboard', text: "with every pupil's bookings and results" },
  { title: 'A certificate for every pupil', text: 'whatever their result' },
  { title: '£50 prize draws', text: 'every three months, for teachers and for pupils' },
  { title: 'A real person to ask', text: 'when a booking gets confusing' },
]

const bandLabel = (rate: FaceToFaceRate) =>
  rate.to ? `for ${rate.from} to ${rate.to} pupils in a session` : `for ${rate.from} or more pupils in a session`

function scrollToSection(id: string) {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' })
}

const examDatesLink = '/exam-fees?from=teacher-commission#dates'
const linkClass = 'font-semibold text-brand-accent-dark underline hover:opacity-80'
</script>

<template>
  <Head :title="pageMeta.title" :description="pageMeta.description" :canonical-url="pageMeta.canonicalUrl" />

  <div class="min-h-screen bg-brand-surface text-brand-text">
    <Navbar />

    <!-- HERO -->
    <section class="bg-brand-surface pt-48 pb-14 sm:pt-40">
      <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="mb-8">
          <Breadcrumbs :pages="breadcrumbPages" home-href="/" />
        </div>
        <div class="grid gap-12 lg:grid-cols-[1fr_18rem] lg:items-end">
          <div :class="animClass('fade-up', 0)">
            <div class="w-fit rounded-xl bg-brand-primary px-4 py-2.5 sm:px-5 sm:py-3">
              <MyTextConstructor variant="button-lg" fontFamily="display" textColor="text-white" spacing="none">
                <template #myTitle>New for {{ year }}</template>
              </MyTextConstructor>
            </div>
            <MyTextConstructor variant="subheading" fontFamily="display" textColor="!text-brand-accent-dark" spacing="none" class="mt-5">
              <template #myTitle>Commission on music exams</template>
            </MyTextConstructor>
            <MyTextConstructor variant="display" fontFamily="display" titleTag="h1" spacing="none" class="mt-3">
              <template #myTitle>You do the teaching. You should get something back.</template>
            </MyTextConstructor>
            <div class="mt-6 max-w-2xl text-lg sm:text-xl">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
                Music teachers and schools across the UK can now earn {{ digitalPercent }}% commission when their pupils
                take Trinity digital music exams through centre 120. That's {{ perPupil }} a pupil for the grades,
                starting with your first.
              </MyTextConstructor>
            </div>
            <div class="mt-8 flex flex-wrap gap-3">
              <MyButtonConstructor variant="secondary" size="large" @click="scrollToSection('join')">Join now</MyButtonConstructor>
              <MyButtonConstructor variant="outline" size="large" @click="scrollToSection('earn')">Work out what you'd earn</MyButtonConstructor>
            </div>
          </div>
          <div :class="animClass('fade-up', 2)" class="border-t-4 border-brand-accent-dark pt-5">
            <MyTextConstructor variant="subheading" fontFamily="display" spacing="none">
              <template #myTitle>Join once.<br>Book as normal.<br><span class="text-brand-accent-dark">Get paid.</span></template>
            </MyTextConstructor>
          </div>
        </div>
      </div>
    </section>

    <!-- WHO RUNS IT. Trinity's brand rules: their logo at least 65px high and smaller than the site's own. -->
    <section class="bg-brand-surface-soft">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-8 px-4 py-10 sm:px-6">
        <div class="flex flex-1 basis-96 items-center gap-5">
          <img :src="paulsPhoto" alt="Paul Sheridan" class="h-24 w-24 shrink-0 rounded-full object-cover object-[center_20%] sm:h-28 sm:w-28" />
          <div>
            <div class="text-lg sm:text-xl">
              <MyTextConstructor bodyVariant="inherit" spacing="none">
                Run by a local music teacher in partnership with <strong>Trinity Registered Exam Centre 120</strong>
              </MyTextConstructor>
            </div>
            <div class="mt-2 text-base">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
                Paul Sheridan, music teacher and Trinity Exam Centre Representative
              </MyTextConstructor>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-8">
          <!-- The logo file has a wide clear border; this shows just the artwork, 72px high. -->
          <div class="relative h-[4.5rem] w-[20.75rem] max-w-full overflow-hidden">
            <img :src="siteLogo" alt="musicExams.help" class="absolute -left-[5.05rem] -top-[1.9rem] w-[29.5rem] max-w-none" />
          </div>
          <img :src="trinityLogo" alt="Trinity College London Registered Exam Centre 120" class="h-[4.25rem] w-auto" />
        </div>
      </div>
    </section>

    <!-- CALCULATOR -->
    <section id="earn" class="scroll-mt-28 bg-brand-primary">
      <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <CommissionCalculator :rows="digitalFees" :percent="digitalPercent" :year="year" />
      </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="bg-brand-surface">
      <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <MyTextConstructor variant="subheading" fontFamily="display" titleTag="h2" spacing="none">
          <template #myTitle>Nothing extra to do when you book</template>
        </MyTextConstructor>
        <div class="mt-8 grid gap-10 md:grid-cols-3">
          <div v-for="(step, i) in steps" :key="step.title">
            <MyTextConstructor variant="heading" fontFamily="display" textColor="!text-brand-accent-dark" spacing="none">
              <template #myTitle>{{ i + 1 }}</template>
            </MyTextConstructor>
            <MyTextConstructor variant="button-lg" titleTag="h3" spacing="none" class="mt-3">
              <template #myTitle>{{ step.title }}</template>
            </MyTextConstructor>
            <div class="mt-3 text-lg">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ step.text }}</MyTextConstructor>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FACE-TO-FACE. Kept small on purpose: the scheme and its adverts lead on digital. -->
    <section class="bg-brand-surface-soft">
      <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:py-12">
        <MyTextConstructor variant="button-lg" fontFamily="display" titleTag="h2" spacing="none">
          <template #myTitle>Face-to-face exams earn commission too</template>
        </MyTextConstructor>
        <div class="mt-3 max-w-3xl text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            Exams in Liverpool and Wirral, three times a year. The rate you reach is paid on all your pupils in that
            session.
          </MyTextConstructor>
        </div>
        <div class="mt-3 max-w-3xl text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            <strong>You count too.</strong> If you take an exam or diploma in the same session as your pupils, you’re one
            of your own {{ faceToFace[0].from }}. It could be a great year to add to your own professional qualifications.
            See the <Link :href="`/exam-guide/grades-explained?from=teacher-commission#${PERFORMANCE_DIPLOMAS_ID}`" :class="linkClass">performance diplomas</Link>
            and the <Link :href="`/exam-guide/grades-explained?from=teacher-commission#${TEACHING_DIPLOMAS_ID}`" :class="linkClass">teaching diplomas</Link>.
          </MyTextConstructor>
        </div>
        <div class="mt-3 max-w-3xl text-base">
          <MyTextConstructor bodyVariant="inherit" spacing="none">
            <strong>Classical &amp; Jazz and Rock &amp; Pop are separate sessions, so they're counted separately.</strong>
            {{ separateSessionsExample(faceToFace) }}
          </MyTextConstructor>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
          <MyCardConstructor
            v-for="rate in faceToFace"
            :key="rate.from"
            padding="small"
          >
            <MyTextConstructor variant="button-lg" fontFamily="display" textColor="!text-brand-accent-dark" spacing="none">
              <template #myTitle>{{ rate.percent }}%</template>
            </MyTextConstructor>
            <div class="mt-2 text-base">
              <MyTextConstructor bodyVariant="inherit" spacing="none">{{ bandLabel(rate) }}</MyTextConstructor>
            </div>
          </MyCardConstructor>
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-2 md:gap-12">
          <div>
            <MyTextConstructor variant="button" titleTag="h3" spacing="none">
              <template #myTitle>Bringing 5 or more?</template>
            </MyTextConstructor>
            <div class="mt-2 text-base">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
                <Link href="/contact?from=teacher-commission" :class="linkClass">Talk to me before you book</Link>. I may
                be able to arrange a time slot just for your pupils, morning or afternoon. I'll tell you when it opens, then you
                book them in as normal.
              </MyTextConstructor>
            </div>
          </div>
          <div>
            <MyTextConstructor variant="button" titleTag="h3" spacing="none">
              <template #myTitle>Got your own venue in Liverpool or Wirral?</template>
            </MyTextConstructor>
            <div class="mt-2 text-base">
              <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
                A private visit from Trinity needs £867 in exam fees. A day through me can start from £500.
                <Link href="/contact?from=teacher-commission" :class="linkClass">Get in touch</Link> and we'll see if it works.
                It has to be local, because travel comes out of the examiner's day.
              </MyTextConstructor>
            </div>
          </div>
        </div>

        <div class="mt-5 text-base">
          <MyTextConstructor bodyVariant="inherit" spacing="none">
            <Link :href="examDatesLink" :class="linkClass">See dates, venues and access</Link>
          </MyTextConstructor>
        </div>
      </div>
    </section>

    <!-- EXTRAS -->
    <section class="bg-brand-surface">
      <div class="mx-auto grid max-w-6xl gap-8 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:py-20">
        <MyTextConstructor variant="subheading" fontFamily="display" titleTag="h2" spacing="none">
          <template #myTitle>And everything centre 120 already gives you</template>
        </MyTextConstructor>
        <div>
          <div v-for="extra in extras" :key="extra.title" class="flex items-start gap-3 border-t border-brand-border py-4 text-lg">
            <CheckCircle class="mt-0.5 h-5 w-5 shrink-0 text-brand-accent" />
            <MyTextConstructor bodyVariant="inherit" spacing="none"><strong>{{ extra.title }}</strong> {{ extra.text }}</MyTextConstructor>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="bg-brand-surface-soft">
      <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:py-20">
        <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" titleTag="h2" spacing="none">
          <template #myTitle>Fair questions</template>
        </MyTextConstructor>
        <div class="mt-8">
          <MyAccordionConstructor
            :items="faqAccordionItems(faqPage)"
            size="small"
            header-bg-color="bg-gradient-to-r from-brand-primary via-brand-accent to-brand-primary"
            header-text-color="text-brand-text-inverse"
            header-hover-bg-color="hover:opacity-90"
            border-color="border-brand-primary"
            content-bg-color="bg-brand-surface"
          />
        </div>
      </div>
    </section>

    <!-- JOIN. No Trinity logo here: their brand rules keep it off forms. -->
    <section id="join" class="scroll-mt-28 bg-brand-primary">
      <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[2fr_3fr] lg:py-20">
        <div>
          <MyTextConstructor variant="heading" fontFamily="display" textColor="text-white" titleTag="h2" spacing="none">
            <template #myTitle>Join now. Start with your next pupil.</template>
          </MyTextConstructor>
          <div class="mt-5 text-lg">
            <MyTextConstructor bodyVariant="inherit" textColor="text-white/80" spacing="none">
              Fill in the form once. I'll email you a copy of the rules, and then you just use centre 120 every time you book.
            </MyTextConstructor>
          </div>
        </div>
        <div>
          <CommissionJoinForm :terms="{ year, digitalPercent, faceToFace, minimumPayment }" :rules="rules" :pupilBands="pupilBands" :joinedAs="joinedAs" />
          <div class="mt-5 text-base">
            <MyTextConstructor bodyVariant="inherit" textColor="text-white/80" alignment="center" spacing="none">
              Not sure yet, or aged 16 or 17? Email me at
              <a href="mailto:musicexams@musicexams.help" class="font-semibold text-white underline">musicexams@musicexams.help</a>
            </MyTextConstructor>
          </div>
        </div>
      </div>
    </section>

    <section class="bg-brand-surface">
      <div class="mx-auto max-w-6xl px-4 py-6 text-base sm:px-6">
        <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" alignment="center" spacing="none">
          The commission scheme is run and paid by Paul Sheridan, a sole trader, at musicExams.help. The exams are run by
          Trinity College London.
        </MyTextConstructor>
      </div>
    </section>

    <MyFooter variant="gradient" />
  </div>
</template>
