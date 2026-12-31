// resources/js/composables/useWholeListSort.ts

import { computed, ref  } from 'vue'
import type {ComputedRef} from 'vue';

type Sort = { key: string | null; dir: 'asc' | 'desc' }

function comparable(value: unknown): string | number {
  return typeof value === 'number' || typeof value === 'boolean' ? Number(value) : String(value).toLowerCase()
}

/**
 * For a table shown a page at a time: sorts the whole list before it is split
 * into pages. MyTableConstructor only holds the page on screen, so left to
 * itself it would sort those rows and no others. Give its `sort` event to
 * onSort and page through `sorted`. Blanks go last either way, as in the table.
 */
export function useWholeListSort<T extends object>(rows: () => T[]): { sorted: ComputedRef<T[]>; onSort: (sort: Sort) => void } {
  const by = ref<Sort>({ key: null, dir: 'asc' })

  const sorted = computed(() => {
    const { key, dir } = by.value

    if (!key) {
      return rows()
    }

    const value = (row: T) => (row as Record<string, unknown>)[key]
    const way = dir === 'asc' ? 1 : -1

    return [...rows()].sort((a, b) => {
      const [x, y] = [value(a), value(b)]

      if (x == null || y == null) {
        return Number(x == null) - Number(y == null)
      }

      const [p, q] = [comparable(x), comparable(y)]

      return p === q ? 0 : (p < q ? -1 : 1) * way
    })
  })

  return { sorted, onSort: (sort) => (by.value = sort) }
}
