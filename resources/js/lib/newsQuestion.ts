// resources/js/lib/newsQuestion.ts
//
// What people are told they'd get if they say yes to news. Their yes only
// covers what is listed here, so it is written once. The sign-up forms, the
// account settings and the "They said yes" popup all use it.

export const NEWS_INCLUDES = 'Exam dates, free tools, prize draws and ways to earn commission.'

export const NEWS_HOW_OFTEN = 'Usually once every few months'

export const NEWS_PROMISE = `${NEWS_HOW_OFTEN}, only from me, Paul. I never share your address.`

// Sent as 1 or 0, which the server reads as yes or no. Nothing is chosen for them.
export const NEWS_ANSWERS = [
  { value: '1', label: 'Yes please' },
  { value: '0', label: 'No, just the exam emails I need' },
]

export const NEWS_NOT_ANSWERED = 'Please choose yes or no to Trinity news.'
