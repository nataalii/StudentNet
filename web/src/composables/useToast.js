import { ref } from 'vue'

let seq = 0
export const toasts = ref([])

export function useToast() {
  function push(message, type = 'default', timeout = 3200) {
    const id = ++seq
    toasts.value.push({ id, message, type })
    if (timeout) {
      setTimeout(() => dismiss(id), timeout)
    }
    return id
  }

  function dismiss(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return {
    toasts,
    dismiss,
    toast: (m, t) => push(m, t),
    success: (m) => push(m, 'success'),
    error: (m) => push(m, 'error'),
    info: (m) => push(m, 'info'),
  }
}
