<!-- resources/js/pages/EmailPreferences.vue -->
<!-- Where Unsubscribe in a group email leads. Opening it changes nothing; the button does. -->
<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Head from '@/components/layouts/Head.vue'
import MyFooter from '@/components/layouts/MyFooter.vue'
import Navbar from '@/components/layouts/Navbar.vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyCardConstructor from '@/components/reusables/MyCardConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import type { EmailStream } from '@/types/groupEmails'

const props = defineProps<{
  email: string
  stream: EmailStream
  streams: { value: EmailStream; label: string }[]
  getting: Record<EmailStream, boolean>
  done: 'stop' | 'stop_everything' | 'start' | null
}>()

const busy = ref(false)

const what = (stream: EmailStream) => (stream === 'news' ? 'news and offers' : 'exam updates (dates, fees and how to book)')
const gettingAny = computed(() => props.streams.some((s) => props.getting[s.value]))

const heading = computed(() => {
  if (props.done === 'start') {
return 'You’re back on the list'
}

  if (!props.getting[props.stream]) {
return 'You’re unsubscribed'
}

  return `Stop getting ${props.stream === 'news' ? 'news and offers' : 'exam updates'}?`
})

function send(action: 'stop' | 'stop_everything' | 'start', which: EmailStream) {
  router.post(usePage().url, { action, which }, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) })
}
</script>

<template>
  <Head title="Your emails from us" description="Choose which emails you get from musicExams.help." robots="noindex,nofollow" />

  <div class="min-h-screen bg-brand-bg text-brand-text">
    <Navbar />

    <section class="mx-auto max-w-2xl px-4 pt-48 pb-16 sm:px-6 sm:pt-40">
      <MyCardConstructor padding="large">
        <MyTextConstructor variant="subheading" titleTag="h1" spacing="none"><template #myTitle>{{ heading }}</template></MyTextConstructor>
        <div class="mt-2 text-base"><MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">For {{ email }}</MyTextConstructor></div>

        <div v-if="getting[stream] && done !== 'start'" class="mt-6">
          <MyButtonConstructor :disabled="busy" @click="send('stop', stream)">Unsubscribe me</MyButtonConstructor>
        </div>

        <div v-for="s in streams" :key="s.value" class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-brand-border pt-4 text-lg">
          <MyTextConstructor bodyVariant="inherit" spacing="none">{{ getting[s.value] ? 'You get' : 'You don’t get' }} {{ what(s.value) }}</MyTextConstructor>
          <MyButtonConstructor v-if="getting[s.value]" size="small" variant="outline" :disabled="busy" :aria-label="`Stop ${what(s.value)}`" @click="send('stop', s.value)">Stop these</MyButtonConstructor>
          <MyButtonConstructor v-else size="small" variant="outline" :disabled="busy" :aria-label="`Send me ${what(s.value)}`" @click="send('start', s.value)">Send me these</MyButtonConstructor>
        </div>

        <div v-if="gettingAny" class="mt-6 border-t border-brand-border pt-4">
          <MyButtonConstructor size="small" variant="outline" :disabled="busy" @click="send('stop_everything', stream)">Stop all of these emails</MyButtonConstructor>
        </div>

        <div class="mt-6 text-base">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-text-soft" spacing="none">
            You’ll still get emails about something you’ve done yourself, such as booking an exam or resetting your password.
          </MyTextConstructor>
        </div>
      </MyCardConstructor>
    </section>

    <MyFooter variant="gradient" />
  </div>
</template>
