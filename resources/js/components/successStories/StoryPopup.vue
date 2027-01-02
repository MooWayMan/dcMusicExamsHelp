<!-- resources/js/components/successStories/StoryPopup.vue -->
<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import MyModalConstructor from '@/components/reusables/MyModalConstructor.vue'
import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import MySelectConstructor from '@/components/reusables/MySelectConstructor.vue'
import MyTextareaConstructor from '@/components/reusables/MyTextareaConstructor.vue'
import MyTextConstructor from '@/components/reusables/MyTextConstructor.vue'
import { WRITE_MY_OWN, buttonWordings } from '@/lib/storyForm'
import { storyWarnings } from '@/lib/storyWarnings'
import type { AdminStory } from '@/types/successStories'

// Add a card (no story passed), or change or delete one. Drawn fresh each time
// it opens, so it always starts from what is saved.
const props = defineProps<{
  story: AdminStory | null
  /** Every wording already on a button, so it can be picked again. */
  wordingsUsed: (string | null)[]
  sections: SelectOption<string>[]
  trinitySection: string
  letters: SelectOption<string>[]
  today: string
}>()

const emit = defineEmits<{ (e: 'close'): void }>()

const form = useForm({
  section: props.story?.section ?? props.sections[0].value,
  name: props.story?.name ?? '',
  letters: props.story?.letters ?? '',
  subtitle: props.story?.subtitle ?? '',
  detail: props.story?.detail ?? '',
  link: props.story?.link ?? '',
  link_text: props.story?.link_text ?? 'Visit their website',
  proof_url: props.story?.proof_url ?? '',
  youtube: props.story?.youtube ?? '',
  recording: props.story?.recording ?? '',
  spotify_url: props.story?.spotify_url ?? '',
  apple_url: props.story?.apple_url ?? '',
  amazon_url: props.story?.amazon_url ?? '',
  is_hidden: props.story?.is_hidden ?? false,
  checked_on: props.story?.checked_on ?? props.today,
})

const isMusician = computed(() => form.section !== props.trinitySection)
const warnings = computed(() => storyWarnings(form.detail, form.link))

// The button's wording is picked from a list, with a box for anything else.
const wordings = buttonWordings(props.wordingsUsed)
const ownWording = ref(false)
const wording = computed({
  get: () => (ownWording.value ? WRITE_MY_OWN : form.link_text),
  set: (picked: string) => {
    ownWording.value = picked === WRITE_MY_OWN
    form.link_text = ownWording.value ? '' : picked
  },
})

const removing = ref(false)
const formId = 'success-story'
const whenDone = { preserveScroll: true, onSuccess: () => emit('close') }

function save() {
  if (props.story) {
    form.put(`/admin/success-stories/${props.story.id}`, whenDone)
  } else {
    form.post('/admin/success-stories', whenDone)
  }
}

function remove() {
  if (props.story) {
    form.delete(`/admin/success-stories/${props.story.id}`, whenDone)
  }
}
</script>

<template>
  <MyModalConstructor
    open
    :title="removing ? `Delete ${story?.name}?` : story ? story.name : 'Add someone'"
    width="lg"
    @close="emit('close')"
  >
    <div v-if="removing" class="text-base">
      <MyTextConstructor bodyVariant="inherit" spacing="none">
        This deletes them for good. To take them off the page but keep what you wrote, use Hide instead.
      </MyTextConstructor>
    </div>

    <form v-else :id="formId" class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
      <MySelectConstructor v-model="form.section" label="Group" size="small" :options="sections" required />
      <MyInputConstructor v-model="form.name" :label="isMusician ? 'Name' : 'First name only'" size="compact" required :error="form.errors.name" />
      <div v-if="isMusician">
        <MySelectConstructor v-model="form.letters" label="Letters" size="small" :options="letters" placeholder="Choose" required />
        <div v-if="form.errors.letters" class="mt-1 text-sm">
          <MyTextConstructor bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ form.errors.letters }}</MyTextConstructor>
        </div>
      </div>
      <MyInputConstructor v-model="form.subtitle" :label="isMusician ? 'Instrument' : 'Exam, e.g. Grade 8 Rock & Pop Guitar'" size="compact" required :error="form.errors.subtitle" />
      <div class="sm:col-span-2">
        <MyTextareaConstructor v-model="form.detail" label="What it says about them" size="compact" :rows="4" :error="form.errors.detail" />
      </div>
      <div class="sm:col-span-2">
        <MyInputConstructor v-model="form.link" :label="isMusician ? 'Their website' : 'The story on Trinity’s site'" placeholder="example.com" size="compact" required :error="form.errors.link" />
      </div>
      <div v-if="warnings.length" class="text-sm sm:col-span-2" role="status">
        <MyTextConstructor v-for="warning in warnings" :key="warning" bodyVariant="inherit" textColor="text-brand-danger" spacing="none">{{ warning }}</MyTextConstructor>
      </div>
      <div v-if="isMusician" class="sm:col-span-2">
        <MyInputConstructor v-model="form.proof_url" label="Web page where you saw their letters (never shown on the site)" placeholder="example.com/biography" size="compact" required :error="form.errors.proof_url" />
      </div>
      <div :class="{ 'sm:col-span-2': !isMusician }">
        <MyInputConstructor v-model="form.youtube" :label="isMusician ? 'YouTube video, if there is one' : 'Trinity’s YouTube video, if there is one'" placeholder="https://youtu.be/" size="compact" :error="form.errors.youtube" />
      </div>
      <template v-if="isMusician">
        <MyInputConstructor v-model="form.spotify_url" label="Spotify link" placeholder="https://open.spotify.com/" size="compact" :error="form.errors.spotify_url" />
        <MyInputConstructor v-model="form.apple_url" label="Apple Music link" placeholder="https://music.apple.com/" size="compact" :error="form.errors.apple_url" />
        <MyInputConstructor v-model="form.amazon_url" label="Amazon Music link" placeholder="https://music.amazon.co.uk/" size="compact" :error="form.errors.amazon_url" />
        <div class="sm:col-span-2">
          <MyInputConstructor v-model="form.recording" label="What people will hear, e.g. Piano music by Hubert Parry" size="compact" :error="form.errors.recording" />
        </div>
      </template>
      <MySelectConstructor v-if="isMusician" v-model="wording" label="Button wording" size="small" :options="wordings" required />
      <MyInputConstructor v-model="form.checked_on" type="date" label="Last checked" size="compact" required :error="form.errors.checked_on" />
      <div v-if="isMusician && ownWording" class="sm:col-span-2">
        <MyInputConstructor v-model="form.link_text" label="Your own button wording" size="compact" required :error="form.errors.link_text" />
      </div>
    </form>

    <template #footer>
      <template v-if="removing">
        <MyButtonConstructor variant="outline" size="small" @click="removing = false">Keep them</MyButtonConstructor>
        <MyButtonConstructor variant="danger" size="small" :disabled="form.processing" @click="remove">Delete</MyButtonConstructor>
      </template>
      <template v-else>
        <div v-if="story" class="mr-auto">
          <MyButtonConstructor variant="ghost" size="small" @click="removing = true">Delete</MyButtonConstructor>
        </div>
        <MyButtonConstructor variant="outline" size="small" @click="emit('close')">Cancel</MyButtonConstructor>
        <MyButtonConstructor type="submit" :form="formId" size="small" :disabled="form.processing">Save</MyButtonConstructor>
      </template>
    </template>
  </MyModalConstructor>
</template>
