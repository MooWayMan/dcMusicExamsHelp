<!-- resources/js/components/groupEmails/EmailPictureInput.vue -->
<script setup lang="ts">
import { Upload } from 'lucide-vue-next'
import { ref } from 'vue'
import MyButtonConstructor from '@/components/reusables/MyButtonConstructor.vue'
import MyInputConstructor from '@/components/reusables/MyInputConstructor.vue'
import { postForm } from '@/lib/postForm'

// Choose a picture from the computer, or paste the address of one online.
const address = defineModel<string>({ required: true })

const chooser = ref<HTMLInputElement | null>(null)
const busy = ref(false)
const error = ref('')

async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]

  if (!file) {
return
}

  busy.value = true
  error.value = ''

  const form = new FormData()
  form.append('image', file)
  const { ok, body, message } = await postForm<{ url: string }>('/admin/emails/image', form)

  if (ok && body) {
address.value = body.url
} else {
error.value = message
}

  busy.value = false
  input.value = ''
}
</script>

<template>
  <div class="flex items-end gap-2">
    <div class="grow">
      <MyInputConstructor v-model="address" label="Picture address" size="compact" placeholder="https://" :error="error" />
    </div>
    <MyButtonConstructor size="small" variant="outline" :icon="Upload" :disabled="busy" @click="chooser?.click()">Choose a picture</MyButtonConstructor>
    <input ref="chooser" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" aria-label="Choose a picture" @change="upload" />
  </div>
</template>
