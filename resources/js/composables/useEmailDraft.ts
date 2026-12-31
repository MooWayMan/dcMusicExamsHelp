// resources/js/composables/useEmailDraft.ts

import { onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { sendJson } from '@/lib/sendJson'
import type { EmailContent, EmailDraft, EmailState } from '@/types/groupEmails'

const WAIT = 700

/**
 * A group email being written. It saves itself shortly after each change, and
 * every save comes back with the email as it now looks, who it would reach
 * and what still needs putting right.
 */
export function useEmailDraft(email: EmailDraft, first: EmailState) {
  const { id, subject, preview_text, stream, audience, design, blocks } = email
  const draft = reactive<EmailContent>(JSON.parse(JSON.stringify({ subject, preview_text, stream, audience, design, blocks })))
  const state = ref<EmailState>(first)
  const saving = ref(false)
  const error = ref('')

  let changed = false
  let timer: ReturnType<typeof setTimeout> | undefined
  let running: Promise<void> | null = null

  async function post(keepalive = false) {
    changed = false
    saving.value = true

    try {
      const response = await sendJson(`/admin/emails/${id}`, 'PUT', draft, keepalive)
      const body = await response.json()

      if (response.ok) {
        state.value = body
        error.value = ''
      } else {
        const messages = Object.values((body.errors ?? {}) as Record<string, string[]>).flat()
        error.value = messages.length ? [...new Set(messages)].join(' ') : (body.message ?? 'That could not be saved.')
      }
    } catch {
      changed = true
      error.value = 'Not saved: the site could not be reached. Your next change will try again.'
    } finally {
      saving.value = false
    }
  }

  /** Save anything not yet saved. False when it couldn't be, so nothing is sent from an old copy. */
  async function saveNow(): Promise<boolean> {
    clearTimeout(timer)

    do {
      running ??= post().finally(() => {
        running = null
      })
      await running
    } while (changed && !error.value)

    return !error.value
  }

  watch(
    draft,
    () => {
      changed = true
      clearTimeout(timer)
      timer = setTimeout(saveNow, WAIT)
    },
    { deep: true },
  )

  function saveOnTheWayOut() {
    clearTimeout(timer)

    if (changed) {
void post(true)
}
  }

  onMounted(() => window.addEventListener('pagehide', saveOnTheWayOut))
  onBeforeUnmount(() => {
    window.removeEventListener('pagehide', saveOnTheWayOut)
    saveOnTheWayOut()
  })

  return { draft, state, saving, error, saveNow }
}
