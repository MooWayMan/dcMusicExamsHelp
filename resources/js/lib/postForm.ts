// resources/js/lib/postForm.ts

import { xsrfToken } from '@/lib/utils'

/** Post a form that carries a file, without leaving the page. The JSON version is lib/sendJson.ts. */
export async function postForm<T>(url: string, form: FormData): Promise<{ ok: boolean; body: T | null; message: string }> {
  try {
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
      body: form,
    })
    const body = await response.json().catch(() => null)
    const errors = Object.values((body?.errors ?? {}) as Record<string, string[]>).flat()

    return { ok: response.ok, body, message: errors.join(' ') || body?.message || 'That didn’t work. Please try again.' }
  } catch {
    return { ok: false, body: null, message: 'The site could not be reached.' }
  }
}
