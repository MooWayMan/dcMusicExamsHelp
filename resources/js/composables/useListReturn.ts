// resources/js/composables/useListReturn.ts
import { usePage } from '@inertiajs/vue3'
import { onMounted, ref, watch, type Ref } from 'vue'

/**
 * A link back to an admin list (Students, Orders, Schools) returns to the
 * list as it was left: same search, filter, sort and page. The list page
 * calls useRememberListUrl() with its path; any page linking back to it uses
 * useListReturnHref() for the href. The address is kept per browser tab
 * (sessionStorage), so the sidebar link still opens a clean list.
 */

const STORAGE_PREFIX = 'list-return:'

function readStored(path: string): string | null {
    try {
        return window.sessionStorage.getItem(STORAGE_PREFIX + path)
    } catch {
        return null
    }
}

function writeStored(path: string, query: string): void {
    try {
        window.sessionStorage.setItem(STORAGE_PREFIX + path, query)
    } catch {
        // Storage can be unavailable (private mode, blocked); the link then opens the plain list.
    }
}

export function useRememberListUrl(path: string): void {
    const page = usePage()

    watch(
        () => page.url,
        (url) => {
            if (typeof window === 'undefined') return
            const [urlPath, query = ''] = url.split('?')
            if (urlPath !== path) return
            writeStored(path, query ? `?${query}` : '')
        },
        { immediate: true },
    )
}

export function useListReturnHref(path: string): Ref<string> {
    const href = ref(path)

    onMounted(() => {
        const query = readStored(path)
        if (query) href.value = path + query
    })

    return href
}
