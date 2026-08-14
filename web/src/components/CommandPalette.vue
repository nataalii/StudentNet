<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { useCommandPalette } from '../composables/useCommandPalette'
import { useComposer } from '../composables/useComposer'
import { useTheme } from '../composables/useTheme'
import { useAuthStore } from '../stores/auth'
import Icon from './Icon.vue'

const { isOpen, close } = useCommandPalette()
const composer = useComposer()
const { toggle: toggleTheme } = useTheme()
const auth = useAuthStore()
const router = useRouter()

const q = ref('')
const active = ref(0)
const inputEl = ref(null)

const commands = computed(() => [
  { id: 'feed', label: 'Go to Home feed', icon: 'home', run: () => router.push('/feed') },
  { id: 'profile', label: 'Go to my profile', icon: 'user', run: () => router.push(`/users/${auth.user?.id}`) },
  { id: 'compose', label: 'Create a new post', icon: 'plus', run: () => composer.open() },
  { id: 'theme', label: 'Toggle light / dark theme', icon: 'moon', run: () => toggleTheme() },
  { id: 'logout', label: 'Log out', icon: 'logout', run: async () => { await auth.logout(); router.push('/login') } },
])

const filtered = computed(() => {
  const term = q.value.trim().toLowerCase()
  if (!term) return commands.value
  return commands.value.filter((c) => c.label.toLowerCase().includes(term))
})

watch(isOpen, async (open) => {
  if (open) {
    q.value = ''
    active.value = 0
    await nextTick()
    inputEl.value?.focus()
  }
})
watch(filtered, () => { active.value = 0 })

function run(cmd) {
  close()
  cmd.run()
}

function onKeydown(e) {
  if (e.key === 'ArrowDown') { e.preventDefault(); active.value = (active.value + 1) % filtered.value.length }
  else if (e.key === 'ArrowUp') { e.preventDefault(); active.value = (active.value - 1 + filtered.value.length) % filtered.value.length }
  else if (e.key === 'Enter') { e.preventDefault(); const c = filtered.value[active.value]; if (c) run(c) }
  else if (e.key === 'Escape') close()
}
</script>

<template>
  <Transition name="cmd">
    <div v-if="isOpen" class="overlay" @mousedown.self="close">
      <div class="palette glass" role="dialog" aria-modal="true">
        <div class="search-row">
          <Icon name="search" :size="18" />
          <input
            ref="inputEl"
            v-model="q"
            placeholder="Type a command or search…"
            @keydown="onKeydown"
          />
          <kbd>esc</kbd>
        </div>
        <ul class="cmd-list">
          <li
            v-for="(c, i) in filtered"
            :key="c.id"
            :class="{ active: i === active }"
            @mouseenter="active = i"
            @click="run(c)"
          >
            <Icon :name="c.icon" :size="18" />
            <span>{{ c.label }}</span>
            <Icon v-if="i === active" name="plus" :size="14" class="enter-hint" style="transform: rotate(45deg)" />
          </li>
          <li v-if="filtered.length === 0" class="muted no-res">No matching commands</li>
        </ul>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  z-index: 95;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 14vh 16px 16px;
  background: rgba(10, 10, 18, 0.4);
  backdrop-filter: blur(3px);
}
.palette {
  width: 100%;
  max-width: 520px;
  border-radius: var(--r-lg);
  box-shadow: var(--shadow-lg);
  overflow: hidden;
}
.search-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 15px 16px;
  border-bottom: 1px solid var(--border);
  color: var(--muted);
}
.search-row input {
  flex: 1;
  border: none;
  background: transparent;
  padding: 0;
  font-size: 1rem;
  color: var(--text);
}
.search-row input:focus { box-shadow: none; }
kbd {
  font-family: var(--font-sans);
  font-size: 0.68rem;
  color: var(--muted);
  background: var(--surface-hover);
  border: 1px solid var(--border);
  border-radius: 6px;
  padding: 2px 6px;
}
.cmd-list { list-style: none; padding: 8px; margin: 0; max-height: 320px; overflow-y: auto; }
.cmd-list li {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 12px;
  border-radius: var(--r-md);
  color: var(--text-2);
  cursor: pointer;
}
.cmd-list li.active { background: var(--accent-soft); color: var(--accent-strong); }
.cmd-list li span { flex: 1; font-weight: 500; }
.enter-hint { opacity: 0.6; }
.no-res { justify-content: center; cursor: default; padding: 20px; }

.cmd-enter-active { transition: opacity 0.2s var(--ease); }
.cmd-leave-active { transition: opacity 0.15s var(--ease); }
.cmd-enter-from, .cmd-leave-to { opacity: 0; }
.cmd-enter-active .palette { animation: float-in 0.28s var(--ease-out); }
</style>
