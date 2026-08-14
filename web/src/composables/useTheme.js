import { ref } from 'vue'

// 'light' | 'dark' | null (null = follow system preference)
const stored = localStorage.getItem('theme')
const theme = ref(stored === 'light' || stored === 'dark' ? stored : null)

function systemPrefersDark() {
  return window.matchMedia('(prefers-color-scheme: dark)').matches
}

// The effective theme currently applied.
const isDark = ref(theme.value ? theme.value === 'dark' : systemPrefersDark())

function apply() {
  const root = document.documentElement
  if (theme.value) {
    root.setAttribute('data-theme', theme.value)
    isDark.value = theme.value === 'dark'
  } else {
    root.removeAttribute('data-theme')
    isDark.value = systemPrefersDark()
  }
}

export function useTheme() {
  function toggle() {
    theme.value = isDark.value ? 'light' : 'dark'
    localStorage.setItem('theme', theme.value)
    apply()
  }

  function init() {
    apply()
  }

  return { theme, isDark, toggle, init }
}
