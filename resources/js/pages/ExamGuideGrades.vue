<!-- resources/js/pages/ExamGuideGrades.vue -->
<script setup lang="ts">
import { usePageAnimation } from '@/composables/usePageAnimation'
import { useBookingModal } from '@/composables/useBookingModal'
import Head from '@/components/layouts/Head.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import Breadcrumbs from '@/components/layouts/Breadcrumbs.vue'
import BookingModal from '@/components/BookingModal.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTableConstructor from '@/components/reusables/MyTableConstructor.vue'
import MyAccordionConstructor from '@/components/reusables/MyAccordionConstructor.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import { Award, CheckCircle, GraduationCap, ArrowRight, Music } from 'lucide-vue-next'
import { useAccordionHashOpen } from '@/composables/useAccordionHashOpen'
import faqPage from '@/data/faqs/examGuideGrades'
import { DIPLOMAS, PERFORMANCE_DIPLOMAS_ID, TEACHING_DIPLOMAS, TEACHING_DIPLOMAS_ID } from '@/data/diplomas'
import { currentSchedule, diplomaTotal, formatFee } from '@/data/examFees'
import { SUCCESS_STORIES_PATH } from '@/data/successStories'
import { faqAccordionItems } from '@/lib/faqs'

useAccordionHashOpen()

const { animClass } = usePageAnimation()
const { showBookingModal } = useBookingModal()

const fees = currentSchedule(new Date())

const pageMeta = {
  title: 'Trinity Music Grades Explained',
  description:
    'What each Trinity music grade means, from Initial to Grade 8. How Pass, Merit and Distinction are scored, plus ATCL, LTCL and FTCL diplomas explained.',
  canonicalUrl: 'https://musicexams.help/exam-guide/grades-explained',
}

const breadcrumbPages = [
  { name: 'Exam Guide', href: '/exam-guide' },
  { name: 'Grades Explained', href: '/exam-guide/grades-explained', current: true },
]

/* ── Grade levels ── */
const gradeLevels = [
  {
    grade: 'Initial',
    description: 'The very first step. Perfect for beginners who\'ve been learning for a few months. A confidence-building introduction to exams with simple, short pieces. Especially popular with younger students taking their first exam.',
    typical: 'A few months of lessons (age and regular practice are big factors)',
  },
  {
    grade: 'Grade 1',
    description: 'The traditional starting point. You\'ll play simple pieces and demonstrate basic technique. Technical work is straightforward and supporting tests are gentle.',
    typical: 'Around 6–12 months of lessons (age and regular practice are big factors)',
  },
  {
    grade: 'Grade 2',
    description: 'Building on the basics. Pieces are a little longer, technique becomes more varied, and you start developing musical expression beyond just playing the right notes.',
    typical: 'Around 1–2 years of lessons',
  },
  {
    grade: 'Grade 3',
    description: 'The first real step up. Pieces have more detail, rhythms get more complex, and you\'re expected to show more independence and musical understanding.',
    typical: 'Around 2–3 years of lessons',
  },
  {
    grade: 'Grade 4',
    description: 'A solid intermediate level. You\'re now playing music that requires real control, expression and technical ability. Many students find this grade a satisfying milestone.',
    typical: 'Around 3–4 years of lessons',
  },
  {
    grade: 'Grade 5',
    description: 'Upper intermediate. The jump from Grade 4 to 5 is often the biggest step. Pieces are more demanding and you\'re expected to show genuine musical maturity.',
    typical: 'Around 4–5 years of lessons',
  },
  {
    grade: 'Grade 6',
    description: 'The first grade to earn UCAS points. Technically demanding with a need for consistent tone, control and expression. This is where serious musicianship begins to show.',
    typical: 'Around 5–7 years of lessons',
  },
  {
    grade: 'Grade 7',
    description: 'Advanced level. Repertoire is challenging and requires strong technique, deep musical understanding and confident stage presence. A real achievement.',
    typical: 'Around 7–9 years of lessons',
  },
  {
    grade: 'Grade 8',
    description: 'The highest graded exam. Concert-level repertoire requiring professional-standard technique, interpretation and artistry. A Grade 8 Distinction is worth 30 UCAS points.',
    typical: 'Around 8–10+ years of lessons',
  },
]

/* ── Result bands ── */
const resultBands = [
  { result: 'Distinction', marks: '87–100', description: 'Outstanding. An exceptional performance demonstrating advanced musicianship and artistry.' },
  { result: 'Merit', marks: '75–86', description: 'Very good. A strong performance showing confident technique and musical understanding.' },
  { result: 'Pass', marks: '60–74', description: 'Good. A solid performance meeting the standard required at that grade level.' },
  { result: 'Below Pass', marks: '0–59', description: 'Not yet at the required standard. Detailed feedback helps identify what to work on.' },
]

const resultColumns = [
  { key: 'result', title: 'Result', sortable: false },
  { key: 'marks', title: 'Marks', sortable: false, align: 'center' as const },
  { key: 'description', title: 'What it means', sortable: false },
]

/* ── FAQ ── */

</script>

<template>
  <Head :title="pageMeta.title" :description="pageMeta.description" :canonical-url="pageMeta.canonicalUrl" />

  <div class="min-h-screen bg-black text-brand-text">
    <Navbar />

    <!-- HEADER -->
    <section class="bg-brand-surface pt-36 pb-10 md:pt-40 lg:pt-40">
      <div class="mx-auto max-w-4xl px-4 sm:px-6">
        <div class="mb-6">
          <Breadcrumbs :pages="breadcrumbPages" home-href="/" />
        </div>

        <div :class="animClass('fade-up', 1)" class="text-center">
          <MyTextConstructor variant="eyebrow" alignment="center" spacing="tight">
            <template #myTitle>Exam Guide</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)">
          <MyTextConstructor
            variant="heading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            titleTag="h1"
            class="mt-3 md:!text-3xl lg:!text-4xl"
          >
            <template #myTitle>Grades Explained</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 3)">
          <p class="mx-auto mt-4 max-w-2xl text-center text-base text-brand-text-soft sm:text-base md:text-lg lg:text-xl">
            Trinity graded music exams run from Initial (complete beginner) through to Grade 8 (advanced),
            with diplomas beyond for those who want to keep going. Here's what each level means.
          </p>
        </div>
      </div>
    </section>

    <!-- GRADE LEVELS -->
    <section
      class="relative"
      style="background-image: url('https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/blue_BG_6.jpg'); background-size: cover; background-position: center;"
    >
      <div class="absolute inset-0 bg-brand-primary/60" />
      <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            textColor="text-white"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>The grade journey</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-8 space-y-6">
          <div
            v-for="level in gradeLevels"
            :key="level.grade"
            class="rounded-2xl border-4 border-brand-accent bg-white/10 p-5 shadow-2xl backdrop-blur-sm"
          >
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-base font-bold text-white sm:text-base md:text-lg">{{ level.grade }}</p>
                <p class="mt-1 text-base text-white/80 sm:text-base md:text-lg">{{ level.description }}</p>
              </div>
            </div>
            <p class="mt-2 text-sm text-white/60 italic sm:text-sm md:text-base">
              Typical: {{ level.typical }}
            </p>
          </div>
        </div>

        <!-- UCAS callout -->
        <div :class="animClass('fade-up', 3)" class="mt-6 rounded-2xl border-4 border-brand-accent bg-white/10 p-6 backdrop-blur-sm">
          <div class="flex items-start gap-3">
            <GraduationCap class="mt-0.5 h-6 w-6 shrink-0 text-brand-accent" />
            <div>
              <p class="text-base font-semibold text-white sm:text-base md:text-lg">Grades 6, 7 and 8 earn UCAS points</p>
              <p class="mt-1 text-base text-white/80 sm:text-base md:text-lg">
                These count towards university applications, just like A-levels and BTECs.
                A Grade 8 Distinction is worth 30 UCAS points.
              </p>
              <a href="/exam-guide/ucas-points?from=grades-explained" class="mt-2 inline-flex items-center gap-1 text-base font-semibold text-brand-accent hover:underline sm:text-base md:text-lg">
                See full UCAS points table
                <ArrowRight class="h-4 w-4" />
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- REPERTOIRE LIST -->
    <section
      class="relative bg-cover bg-center bg-no-repeat"
      style="background-image: url('https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/blue_BG_8.jpg')"
    >
      <div class="absolute inset-0 bg-black/50"></div>
      <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            textColor="text-white"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>A growing repertoire list</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-6 overflow-hidden rounded-2xl border-4 border-brand-accent bg-white/10 shadow-2xl backdrop-blur-sm">
          <div class="p-6 space-y-4">
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              One of the biggest advantages of Trinity exams is that the repertoire lists have no end date — this applies to both Classical &amp; Jazz and Rock &amp; Pop. Pieces stay on the list until Trinity decides to remove them, and new ones are added regularly — so the list keeps growing. Occasionally a piece may be removed due to licensing or permissions, so always check the <a href="/exam-guide/syllabuses" class="font-semibold text-brand-accent underline hover:text-white">current syllabus</a> before choosing your pieces.
            </p>
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              For example, a Grade 3 Piano exam currently has around 56 pieces to choose from. Compare that to some other boards where you might only have 10 or 12 options, and those change every two to three years — meaning teachers have to buy new books and learn new pieces all over again.
            </p>
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              With Trinity, you can keep playing a piece you love for as long as it's on the list. No rushing to take an exam before the syllabus changes. No wasted books. Just more choice, with new pieces added over time.
            </p>
          </div>
        </div>

        <div :class="animClass('fade-up', 3)" class="mt-6 overflow-hidden rounded-2xl border-4 border-brand-accent bg-white/10 shadow-2xl backdrop-blur-sm">
          <div class="flex items-center gap-3 bg-black px-5 py-3 sm:px-6">
            <Music class="h-5 w-5 shrink-0 text-brand-accent sm:h-6 sm:w-6" />
            <p class="text-base font-semibold text-white sm:text-lg">Own composition welcome</p>
          </div>
          <div class="p-6">
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              In Classical &amp; Jazz exams, one of your pieces can be your own composition. It's assessed the same way as listed repertoire — marks are based on your performance, not the quality of the composition itself. It must be comparable in technical and musical demand to the pieces listed for your grade. Trinity says it should be the candidate's own work, although teachers may offer guidance as necessary.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- RESULT BANDS -->
    <section
      class="relative bg-cover bg-center bg-no-repeat"
      style="background-image: url('https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/blue_BG_9.jpg')"
    >
      <div class="absolute inset-0 bg-black/50"></div>
      <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            textColor="text-white"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>How results work</template>
          </MyTextConstructor>
          <p class="mx-auto mt-3 max-w-2xl text-center text-base text-white/80 sm:text-base md:text-lg">
            All Trinity graded exams are marked out of 100. Your score determines your result.
          </p>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-8">
          <MyTableConstructor
            :data="resultBands"
            :columns="resultColumns"
            rowKey="result"
            :sortable="false"
            :striped="true"
            :bordered="true"
            size="large"
          />
        </div>

        <!-- Certificate highlight -->
        <div :class="animClass('fade-up', 3)" class="mt-6 overflow-hidden rounded-2xl border-4 border-brand-accent bg-white/10 shadow-2xl backdrop-blur-sm">
          <div class="flex items-center gap-3 bg-black px-5 py-3 sm:px-6">
            <Award class="h-5 w-5 shrink-0 text-brand-accent sm:h-6 sm:w-6" />
            <p class="text-base font-semibold text-white sm:text-lg">Celebrating your achievement</p>
          </div>
          <div class="p-6">
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              Book through centre 120 and every entry earns at least a <strong>Bravo Certificate</strong>. Score a Merit and you'll receive a Take a Bow Certificate. Score a Distinction and you'll receive a Standing Ovation Certificate — plus your name on our <a href="/recognition?from=grades-explained" class="font-semibold text-white underline hover:text-white/70">Hall of Fame</a>.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- DIPLOMAS -->
    <section
      :id="PERFORMANCE_DIPLOMAS_ID"
      class="relative scroll-mt-32 bg-cover bg-center bg-no-repeat"
      style="background-image: url('https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/blue_BG_10.jpg')"
    >
      <div class="absolute inset-0 bg-black/50"></div>
      <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            textColor="text-white"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>Beyond Grade 8 — Diplomas</template>
          </MyTextConstructor>
          <p class="mx-auto mt-3 max-w-2xl text-center text-base text-white/80 sm:text-base md:text-lg">
            For those who want to keep going after Grade 8, Trinity offers three levels of performance diploma.
          </p>
          <div class="mx-auto mt-4 max-w-2xl text-base md:text-lg">
            <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-white" spacing="none">
              <strong>Are you a teacher? These are for you too.</strong> Your diploma doesn’t have to be in teaching. You
              perform a recital, so there are no pupils involved.
            </MyTextConstructor>
          </div>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-8 space-y-6">
          <div
            v-for="diploma in DIPLOMAS"
            :key="diploma.letters"
            class="rounded-2xl border-4 border-brand-accent bg-white/10 p-6 shadow-2xl backdrop-blur-sm"
          >
            <p class="text-base font-bold text-white sm:text-base md:text-lg">{{ diploma.letters }} — {{ diploma.name }}</p>
            <p class="mt-1 text-sm font-medium text-white sm:text-sm md:text-base">{{ diploma.level }}</p>
            <p class="mt-2 text-base text-white/80 sm:text-base md:text-lg">{{ diploma.description }}</p>
          </div>
        </div>

        <div class="mt-8 flex justify-center">
          <a :href="`${SUCCESS_STORIES_PATH}?from=grades-explained`">
            <MyButtonConstructor variant="light" size="medium">
              Musicians Who Hold Them
            </MyButtonConstructor>
          </a>
        </div>
      </div>
    </section>

    <!-- TEACHING DIPLOMAS -->
    <section :id="TEACHING_DIPLOMAS_ID" class="scroll-mt-32 bg-brand-surface">
      <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight">
            <template #myTitle>You can take a diploma in teaching too</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mx-auto mt-4 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center">
            <template #myPara>
              Add to your professional qualifications with a Trinity teaching diploma, taken face-to-face in Liverpool
              or Wirral. You need Grade 8 in the instrument or voice you teach, and it can be from another exam board.
            </template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 3)" class="mt-8 grid gap-4 md:grid-cols-2">
          <MyCardConstructor v-for="diploma in TEACHING_DIPLOMAS" :key="diploma.title">
            <MyTextConstructor variant="button-lg" spacing="none" titleTag="h3">
              <template #myTitle>{{ diploma.title }}</template>
            </MyTextConstructor>
            <div class="mt-2 space-y-3 text-base">
              <MyTextConstructor bodyVariant="inherit" spacing="none">{{ diploma.summary }}</MyTextConstructor>
              <ul class="list-disc space-y-2 pl-5">
                <li v-for="point in diploma.points" :key="point">
                  <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">{{ point }}</MyTextConstructor>
                </li>
              </ul>
              <MyTextConstructor bodyVariant="inherit" spacing="none">
                <strong>{{ fees.year }} fee: {{ formatFee(diplomaTotal(fees.diplomasFaceToFace, diploma.feeName)) }}</strong>, for both parts
              </MyTextConstructor>
            </div>
          </MyCardConstructor>
        </div>

        <div :class="animClass('fade-up', 4)" class="mx-auto mt-6 max-w-2xl text-base">
          <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-brand-text-soft" spacing="none">
            These are booked through me, not online. Talk to me first, and I’ll send you the forms and help you choose a date.
          </MyTextConstructor>
        </div>

        <div class="mt-6 flex justify-center">
          <a href="/contact?from=grades-explained">
            <MyButtonConstructor variant="primary" size="large">
              Ask About a Teaching Diploma
            </MyButtonConstructor>
          </a>
        </div>
      </div>
    </section>

    <!-- NO THEORY REQUIREMENT -->
    <section
      class="relative bg-cover bg-center bg-no-repeat"
      style="background-image: url('https://moowaymusicbucket.s3.eu-west-2.amazonaws.com/musicexamshelp/blue_BG_5.jpg')"
    >
      <div class="absolute inset-0 bg-black/50"></div>
      <div class="relative mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            textColor="text-white"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>No theory requirement</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-6 overflow-hidden rounded-2xl border-4 border-brand-accent bg-white/10 shadow-2xl backdrop-blur-sm">
          <div class="flex items-center gap-3 bg-black px-5 py-3 sm:px-6">
            <Music class="h-5 w-5 shrink-0 text-brand-accent sm:h-6 sm:w-6" />
            <p class="text-base font-semibold text-white sm:text-lg">Go straight to any grade</p>
          </div>
          <div class="p-6">
            <p class="text-base text-white/80 sm:text-base md:text-lg">
              Unlike some other exam boards, Trinity does not require you to pass a music theory exam before taking higher grades on your instrument. You can go straight to Grade 8 without any theory exams at all. Music Theory is available as a separate qualification if you want it, and it earns UCAS points at Grades 6–8 too.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="bg-black">
      <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>Grade questions</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-8">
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

    <!-- CTA -->
    <section class="bg-brand-surface">
      <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)" class="text-center">
          <MyTextConstructor
            variant="subheading"
            fontFamily="display"
            alignment="center"
            spacing="tight"
            class="md:!text-2xl lg:!text-3xl"
          >
            <template #myTitle>Start your grade journey</template>
          </MyTextConstructor>
          <p class="mx-auto mt-3 max-w-xl text-base text-brand-text-soft sm:text-base md:text-lg lg:text-xl">
            Book through centre 120 and every entry earns at least a <strong>Bravo Certificate</strong> — plus the <strong>Hall of Fame</strong> and more for Merit and Distinction.
          </p>
          <a href="/recognition?from=grades-explained" class="mt-4 inline-block text-base font-semibold text-brand-accent underline hover:text-brand-primary sm:text-base md:text-lg">
            See the Hall of Fame →
          </a>
          <div class="mt-6 flex flex-wrap items-center justify-center gap-4">
            <MyButtonConstructor variant="primary" size="large" @click="showBookingModal = true">
              Book Your Exam
            </MyButtonConstructor>
            <a href="/exam-guide?from=grades-explained">
              <MyButtonConstructor variant="outline" size="large">
                Back to Exam Guide
              </MyButtonConstructor>
            </a>
          </div>
        </div>
      </div>
    </section>

    <MyFooter variant="gradient" />

    <BookingModal :show="showBookingModal" @close="showBookingModal = false" />
  </div>
</template>
