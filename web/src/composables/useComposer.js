import { ref } from 'vue'

const isOpen = ref(false)
const listeners = new Set()

export function useComposer() {
  return {
    isOpen,
    open: () => {
      isOpen.value = true
    },
    close: () => {
      isOpen.value = false
    },
    // Views (e.g. the feed) subscribe to newly created posts.
    onCreated: (fn) => {
      listeners.add(fn)
      return () => listeners.delete(fn)
    },
    emitCreated: (post) => {
      listeners.forEach((fn) => fn(post))
    },
  }
}
