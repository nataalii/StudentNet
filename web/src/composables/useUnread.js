import { ref } from 'vue'
import api from '../lib/api'

// Global unread-message count, shown as a nav badge.
const count = ref(0)

export function useUnread() {
  async function refresh() {
    try {
      const { data } = await api.get('/messages/unread')
      count.value = data.count
    } catch (e) {
      // ignore (e.g. logged out)
    }
  }

  function set(n) {
    count.value = Math.max(0, n)
  }

  return { count, refresh, set }
}
