// resources/js/composables/useEmailSending.ts

import { onBeforeUnmount, ref } from 'vue'
import { sendJson } from '@/lib/sendJson'
import type { SendProgress } from '@/types/groupEmails'

/** Asks the server for one batch after another until the email has gone, or it says to stop. */
export function useEmailSending(id: number, first: SendProgress, onStopped: () => void) {
  const progress = ref<SendProgress>(first)
  const running = ref(false)
  const message = ref('')

  async function run() {
    if (running.value) {
return
}

    running.value = true
    message.value = ''

    while (running.value && progress.value.status === 'sending') {
      const response = await sendJson(`/admin/emails/${id}/batch`, 'POST', {}).catch(() => null)
      const body = await response?.json().catch(() => null)

      if (!response?.ok || !body) {
        message.value = body?.message ?? 'The site stopped answering. Press Carry on to finish the rest.'
        break
      }

      const { message: stopped, ...rest } = body as SendProgress & { message: string | null }
      const moved = rest.waiting < progress.value.waiting
      progress.value = rest

      if (stopped) {
        message.value = stopped
        break
      }

      // Another open page may hold the last few: don't hammer the site while it finishes them.
      await new Promise((resolve) => setTimeout(resolve, moved ? 300 : 5000))
    }

    running.value = false
    onStopped()
  }

  function pause() {
    running.value = false
  }

  onBeforeUnmount(pause)

  return { progress, running, message, run, pause }
}
