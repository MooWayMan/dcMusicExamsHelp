<!-- resources/js/pages/SuccessStories.vue -->
<script setup lang="ts">
import { Music, Piano, Drum, Medal, GraduationCap, Star, ExternalLink, Headphones, Play } from 'lucide-vue-next'
import { computed, ref  } from 'vue'
import type {Component} from 'vue';
import BookingModal from '@/components/BookingModal.vue'
import Breadcrumbs from '@/components/layouts/Breadcrumbs.vue'
import Head from '@/components/layouts/Head.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import ListenPopup from '@/components/ListenPopup.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyGlassCardConstructor from '@/components/reusables/MyGlassCardConstructor.vue'
import MyPhotoSection from '@/components/reusables/MyPhotoSection.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import VideoModal from '@/components/VideoModal.vue'
import { useBookingModal } from '@/composables/useBookingModal'
import { usePageAnimation } from '@/composables/usePageAnimation'
import { DIPLOMAS } from '@/data/diplomas'
import { SUCCESS_STORIES_PATH, TRINITY_STORIES_URL } from '@/data/successStories'
import { musicLinks } from '@/lib/musicServices'
import type { PublicStory, PublicStoryGroup } from '@/types/successStories'

// Who is listed, and what it says about them, is kept in admin: Success Stories.
const props = defineProps<{
  groups: PublicStoryGroup[]
  stories: PublicStory[]
  /** When the oldest card was last checked, e.g. "January 2027". */
  checked: string | null
}>()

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

const groupIcons: Record<string, Component> = {
  'orchestras': Music,
  'soloists': Piano,
  'rock-pop-jazz': Drum,
  'military-bands': Medal,
  'teachers-composers': GraduationCap,
}

const cardTitle = (musician: PublicStory) => `${musician.name} ${musician.letters}`

const musicianGroups = computed(() =>
  props.groups.map((group) => ({
    ...group,
    // Two or four cards sit better in pairs than as a row of three with gaps.
    columns: [1, 2, 4].includes(group.musicians.length) ? (2 as const) : (3 as const),
    // The ones who can be heard, and the card slot their button goes in.
    heard: group.musicians
      .filter((musician) => musician.youtube_id || musicLinks(musician).length)
      .map((musician) => ({ musician, slot: `body-${cardTitle(musician)}` })),
    cards: group.musicians.map((musician) => ({
      icon: groupIcons[group.id] ?? Music,
      title: cardTitle(musician),
      subtitle: musician.subtitle,
      detail: musician.detail,
      link: musician.link,
      linkText: musician.link_text || 'Visit their website',
    })),
  })),
)

const storyCards = computed(() =>
  props.stories.map((story) => ({
    icon: Star,
    title: story.name,
    subtitle: story.subtitle,
    detail: story.detail,
    link: story.link,
    linkText: story.link_text || `Read ${story.name}’s story`,
  })),
)

/* ── Stories with a video: a Watch button inside the card opens the popup ── */
const videoStories = computed(() =>
  props.stories.flatMap((story) =>
    story.youtube_id ? [{ story, youtubeId: story.youtube_id, slot: `body-${story.name}` }] : [],
  ),
)
const playing = ref<{ story: PublicStory; youtubeId: string } | null>(null)

/* ── Musicians: a button to hear them. It asks where first, unless YouTube is the only place ── */
const listening = ref<PublicStory | null>(null)

function hear(musician: PublicStory) {
  if (musicLinks(musician).length) {
    listening.value = musician
  } else {
    playVideo(musician)
  }
}

function playVideo(story: PublicStory) {
  listening.value = null

  if (story.youtube_id) {
    playing.value = { story, youtubeId: story.youtube_id }
  }
}

// A Trinity story's video is Trinity's; a musician's popup says what it is.
const videoWords = computed(() => {
  const story = playing.value?.story

  if (!story) {
    return null
  }

  return story.letters
    ? { title: cardTitle(story), subtitle: story.recording ?? story.subtitle, linkText: story.link_text || 'Visit their website' }
    : { title: `${story.name}’s story`, subtitle: `${story.subtitle}. Video by Trinity College London.`, linkText: 'Read the Full Story' }
})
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
              concert halls to rock, pop and jazz.
            </template>
          </MyTextConstructor>
        </div>

        <!-- The three diplomas, and what you can wear -->
        <div :class="animClass('fade-up', 4)" class="mx-auto mt-6 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center">
            <template #myPara>
              The letters after their names are the same ones
              <span class="rounded-full bg-brand-accent-dark px-3 py-0.5 font-semibold text-white">you</span>
              can work towards.
            </template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 5)" class="mt-6 grid gap-4 sm:grid-cols-3">
          <MyCardConstructor v-for="diploma in DIPLOMAS" :key="diploma.letters" padding="small">
            <img :src="diploma.photo" :alt="diploma.photoAlt" width="720" height="1021" class="mx-auto block h-auto w-full max-w-64 rounded-lg sm:max-w-none" />
            <div class="mt-4">
              <MyTextConstructor variant="button-lg" alignment="center" spacing="none" titleTag="h2">
                <template #myTitle>{{ diploma.letters }}</template>
              </MyTextConstructor>
            </div>
            <div class="mt-2 space-y-2 text-base">
              <MyTextConstructor bodyVariant="inherit" alignment="center" spacing="none"><strong>{{ diploma.fullName }}</strong></MyTextConstructor>
              <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-brand-text-soft" spacing="none">{{ diploma.level }}</MyTextConstructor>
              <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-brand-text-soft" spacing="none">You can wear: {{ diploma.dress.charAt(0).toLowerCase() + diploma.dress.slice(1) }}</MyTextConstructor>
            </div>
          </MyCardConstructor>
        </div>

        <div :class="animClass('fade-up', 5)" class="mt-4 text-sm">
          <MyTextConstructor bodyVariant="inherit" alignment="center" textColor="text-brand-text-soft" spacing="none">
            These are AI-generated pictures. Scroll down to meet the real diploma holders.
          </MyTextConstructor>
        </div>
      </div>
    </section>

    <!-- MUSICIANS -->
    <MyPhotoSection v-if="musicianGroups.length" image="blue_BG_7.jpg" width="5xl">
      <div class="space-y-12 lg:space-y-16">
        <div v-for="group in musicianGroups" :id="group.id" :key="group.id" class="scroll-mt-36">
          <div :class="animClass('fade-up', 1)">
            <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight" textColor="text-white">
              <template #myTitle>{{ group.title }}</template>
            </MyTextConstructor>
          </div>

          <div :class="animClass('fade-up', 2)" class="mt-8">
            <MyGlassCardConstructor :cards="group.cards" :columns="group.columns">
              <template v-for="{ musician, slot } in group.heard" :key="slot" #[slot]>
                <div class="mt-4">
                  <MyButtonConstructor variant="light" size="small" :icon="Headphones" :aria-label="`Hear ${musician.name}’s music`" @click="hear(musician)">
                    Hear Their Music
                  </MyButtonConstructor>
                </div>
              </template>
            </MyGlassCardConstructor>
          </div>
        </div>

        <div class="mx-auto max-w-3xl text-base">
          <MyTextConstructor alignment="center" bodyVariant="inherit" textColor="text-white/80">
            These musicians are not connected with musicExams.help and have not endorsed it. Everything here comes from
            public pages<template v-if="checked">, checked in {{ checked }}</template>. If you are listed and would like something changed
            or removed, or you are a musician with a Trinity diploma and would like to be added,
            <a href="/contact?from=success-stories" class="font-semibold text-white underline">let me know</a>.
          </MyTextConstructor>
        </div>
      </div>
    </MyPhotoSection>

    <!-- TRINITY'S SUCCESS STORIES -->
    <section v-if="storyCards.length" id="trinity-stories" class="scroll-mt-32 bg-black">
      <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <div :class="animClass('fade-up', 1)">
          <MyTextConstructor variant="subheading" fontFamily="display" alignment="center" spacing="tight" textColor="text-white">
            <template #myTitle>Stories from candidates and teachers</template>
          </MyTextConstructor>
        </div>

        <div :class="animClass('fade-up', 2)" class="mx-auto mt-4 max-w-2xl">
          <MyTextConstructor variant="muted" alignment="center" textColor="text-white/80">
            <template #myPara>
              From first grades to diplomas, and from children to teachers. Trinity has collected stories from people all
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

    <ListenPopup
      v-if="listening"
      :title="cardTitle(listening)"
      :subtitle="listening.recording ?? undefined"
      :links="musicLinks(listening)"
      :has-video="!!listening.youtube_id"
      @close="listening = null"
      @youtube="playVideo(listening)"
    />

    <VideoModal
      v-if="playing && videoWords"
      open
      :title="videoWords.title"
      :subtitle="videoWords.subtitle"
      :youtube-id="playing.youtubeId"
      :link="playing.story.link"
      :link-text="videoWords.linkText"
      @close="playing = null"
    />
  </div>
</template>
