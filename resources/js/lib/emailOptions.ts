// resources/js/lib/emailOptions.ts

import type { SelectOption } from '@/components/reusables/MySelectConstructor.vue'
import type { BlockAlign, BlockSize, BlockTone, EmailDesign } from '@/types/groupEmails'

// The choices in the email designer. The server's own list is
// App\Services\GroupEmails\EmailContent; GroupEmailDesignTest keeps them the same.

export const TONES: SelectOption<BlockTone>[] = [
  { value: 'white', label: 'White' },
  { value: 'soft', label: 'Pale blue' },
  { value: 'blue', label: 'Blue' },
  { value: 'dark', label: 'Black' },
]

export const ALIGNS: SelectOption<BlockAlign>[] = [
  { value: 'left', label: 'Left' },
  { value: 'center', label: 'Centre' },
]

export const SIZES: SelectOption<BlockSize>[] = [
  { value: 'small', label: 'Small' },
  { value: 'medium', label: 'Medium' },
  { value: 'large', label: 'Large' },
]

export const HEADERS: SelectOption<EmailDesign['header']>[] = [
  { value: 'logo', label: 'Your logo' },
  { value: 'name', label: 'Just the name' },
  { value: 'none', label: 'Nothing' },
]

export const BUTTON_COLOURS: SelectOption<EmailDesign['button_colour']>[] = [
  { value: 'accent-dark', label: 'Blue' },
  { value: 'primary', label: 'Black' },
  { value: 'success', label: 'Burgundy' },
]

export const BUTTON_SHAPES: SelectOption<EmailDesign['button_shape']>[] = [
  { value: 'rounded', label: 'Rounded' },
  { value: 'square', label: 'Square' },
  { value: 'pill', label: 'Very round' },
]

export const FONTS: SelectOption<EmailDesign['font']>[] = [
  { value: 'sans', label: 'Modern (Arial)' },
  { value: 'serif', label: 'Classic (Georgia)' },
]
