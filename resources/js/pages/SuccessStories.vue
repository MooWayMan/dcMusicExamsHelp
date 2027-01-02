<!-- resources/js/pages/SuccessStories.vue -->
<script setup lang="ts">
import { Music, Piano, Drum, Medal, GraduationCap, Star, ExternalLink, Play } from 'lucide-vue-next'
import { ref } from 'vue'
import BookingModal from '@/components/BookingModal.vue'
import Breadcrumbs from '@/components/layouts/Breadcrumbs.vue'
import Head from '@/components/layouts/Head.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyGlassCardConstructor from '@/components/reusables/MyGlassCardConstructor.vue'
import MyPhotoSection from '@/components/reusables/MyPhotoSection.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import VideoModal from '@/components/VideoModal.vue'
import { useBookingModal } from '@/composables/useBookingModal'
import { usePageAnimation } from '@/composables/usePageAnimation'
import {
  MUSICIAN_GROUPS,
  SUCCESS_STORIES_CHECKED,
  SUCCESS_STORIES_PATH,
  TRINITY_STORIES,
  TRINITY_STORIES_URL
  
} from '@/data/successStories'
import type {TrinityStory} from '@/data/successStories';

const { animClass } = usePageAnimation()
const { showBookingModal } = useBookingModal()

const pageMeta = {
  title: 'Musicians with Trinity Diplomas',
  description:
    'You can go a long way in music. Meet professional musicians who hold a Trinity ATCL, LTCL or FTCL diploma, from orchestras to rock, pop and jazz, and read Trinity’s success stories.',
  canonicalUrl: `https://musicexams.help${SUCCESS_STORIES_PATH}`,
}

const breadcrumbPages = [
  { name: 'Success Stories', href: SUCCESS_STORIES_PATH, current: true },
]

const groupIcons = [Music, Piano, Drum, Medal, GraduationCap]
const groups = MUSICIAN_GROUPS.map((group, index) => ({
  ...group,
  cards: group.musicians.map((musician) => ({
    icon: groupIcons[index],
    title: `${musician.name} ${musician.letters}`,
    subtitle: musician.instrument,
    detail: musician.detail,
    link: musician.link,
    linkText: musician.linkText,
  })),
}))

const storyCards = TRINITY_STORIES.map((story) => ({
  icon: Star,
  title: story.name,
  subtitle: story.exam,
  detail: story.detail,
  link: story.link,
  linkText: `Read ${story.name}’s story`,
}))

/* ── Stories with a video: a Watch button inside the card opens the popup ── */
const videoStories = TRINITY_STORIES.flatMap((story) =>
  story.youtubeId ? [{ story, youtubeId: story.youtubeId, slot: `body-${story.name}` }] : [],
)
const playing = ref<{ story: TrinityStory; youtubeId: string } | null>(null)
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

        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor variant="eyebrow" alignment="center" spacing="tight">
            <template #myTitle>Success Stories</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mt-3">
          <MyTextConstructor variant="heading" fontFamily="display" alignment="center" spacing="tight" titleTag="h1">
            <template #myTitle>You can go a long way in music</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 3)" class="mx-auto mt-4 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center">
            <template #myPara>
              Here are a few of the professional musicians who hold a Trinity diploma, from orchestras and
              concert halls to rock, pop and jazz. The letters after their names are the same ones you can work towards.
            </template>
          </MyTextConstructor>
        </div>
      </div>
    </section>

    <!-- MUSICIANS -->
    <MyPhotoSection image="blue_BG_7.jpg" width="5xl">
      <div class="space-y-12 lg:space-y-16">
        <div v-for="group in groups" :id="group.id" :key="group.id" class="scroll-mt-36">
          <div :class="animClass('fade-up', 1)">
            <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight" textColor="text-white">
              <template #myTitle>{{ group.title }}</template>
            </MyTextConstructor>
          </div>

          <div :class="animClass('fade-up', 2)" class="mt-8">
            <MyGlassCardConstructor :cards="group.cards" :columns="group.columns" />
          </div>
        </div>

        <div class="mx-auto max-w-3xl text-base">
          <MyTextConstructor alignment="center" bodyVariant="inherit" textColor="text-white/80">
            These musicians are not connected with musicExams.help and have not endorsed it. Everything here comes from
            public pages, checked in {{ SUCCESS_STORIES_CHECKED }}. If you are listed and would like something changed
            or removed, <a href="/contact?from=success-stories" class="font-semibold text-white underline">let me know</a>.
          </MyTextConstructor>
        </div>
      </div>
    </MyPhotoSection>

    <!-- TRINITY'S SUCCESS STORIES -->
    <section id="trinity-stories" class="scroll-mt-32 bg-black">
      <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight" textColor="text-white">
            <template #myTitle>Stories from Trinity candidates</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mx-auto mt-4 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center" textColor="text-white/80">
            <template #myPara>
              You don’t have to want a career in music. Trinity has collected stories from candidates and teachers all
              over the world, and here are a few of them.
            </template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 3)" class="mt-8">
          <MyGlassCardConstructor :cards="storyCards" :columns="3">
            <template v-for="video in videoStories" :key="video.slot" #[video.slot]>
              <div class="mt-4">
                <MyButtonConstructor
                  variant="light"
                  size="small"
                  :icon="Play"
                  :aria-label="`Watch ${video.story.name}’s video`"
                  @click="playing = video"
                >
                  Watch the Video
                </MyButtonConstructor>
              </div>
            </template>
          </MyGlassCardConstructor>
        </div>

        <div class="mt-8 flex justify-center">
          <a :href="TRINITY_STORIES_URL" target="_blank" rel="noopener noreferrer">
            <MyButtonConstructor variant="light" size="medium" :icon="ExternalLink">
              All of Trinity’s Stories
            </MyButtonConstructor>
          </a>
        </div>
      </div>
    </section>

    <!-- YOUR TURN -->
    <section class="bg-brand-surface">
      <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight">
            <template #myTitle>Your turn</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mx-auto mt-4 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center">
            <template #myPara>
              After Grade 8 come Trinity’s three performance diplomas: ATCL, LTCL and FTCL. You can record one at home
              or play it face-to-face, and you don’t have to travel to London: centre 120 can host an FTCL in
              Liverpool.
            </template>
          </MyTextConstructor>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-4">
          <a href="/exam-guide/grades-explained?from=success-stories">
            <MyButtonConstructor variant="primary" size="large">
              Diplomas Explained
            </MyButtonConstructor>
          </a>
          <a href="/exam-fees?from=success-stories">
            <MyButtonConstructor variant="outline" size="large">
              Fees &amp; Dates
            </MyButtonConstructor>
          </a>
          <MyButtonConstructor variant="outline" size="large" @click="showBookingModal = true">
            Book Your Exam
          </MyButtonConstructor>
        </div>
      </div>
    </section>

    <MyFooter variant="gradient" />

    <BookingModal :show="showBookingModal" @close="showBookingModal = false" />

    <VideoModal
      v-if="playing"
      open
      :title="`${playing.story.name}’s story`"
      :subtitle="`${playing.story.exam}. Video by Trinity College London.`"
      :youtube-id="playing.youtubeId"
      :link="playing.story.link"
      link-text="Read the Full Story"
      @close="playing = null"
    />
  </div>
</template>
