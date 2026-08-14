<script setup>
import { ref, watch, nextTick, computed } from 'vue'
import api from '../lib/api'
import { useAuthStore } from '../stores/auth'
import { useComposer } from '../composables/useComposer'
import { useToast } from '../composables/useToast'
import { initials } from '../lib/format'
import Icon from './Icon.vue'

const auth = useAuthStore()
const { isOpen, close, emitCreated } = useComposer()
const { success, error } = useToast()

const body = ref('')
const busy = ref(false)
const textarea = ref(null)
const audience = ref('Everyone')

const MAX = 2000
const remaining = computed(() => MAX - body.value.length)
const over = computed(() => remaining.value < 0)

watch(isOpen, async (open) => {
  if (open) {
    body.value = ''
    await nextTick()
    textarea.value?.focus()
  }
})

async function submit() {
  if (!body.value.trim() || over.value) return
  busy.value = true
  try {
    const { data } = await api.post('/posts', { body: body.value })
    emitCreated(data)
    success('Post published')
    close()
  } catch (e) {
    error('Could not publish. Try again.')
  } finally {
    busy.value = false
  }
}

function onKeydown(e) {
  if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') submit()
  if (e.key === 'Escape') close()
}
</script>

<template>
  <Transition name="modal">
    <div v-if="isOpen" class="overlay" @mousedown.self="close">
      <div class="composer card" role="dialog" aria-modal="true" @keydown="onKeydown">
        <header class="row between" style="margin-bottom: 16px">
          <h3>Create post</h3>
          <button class="icon-btn" aria-label="Close" @click="close"><Icon name="close" :size="18" /></button>
        </header>

        <div class="row" style="align-items: flex-start; gap: 12px">
          <div class="avatar sm">
            <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" alt="" />
            <template v-else>{{ initials(auth.user?.name) }}</template>
          </div>
          <div style="flex: 1">
            <span class="chip chip-accent" style="margin-bottom: 10px">
              <Icon name="globe" :size="13" /> {{ audience }}
            </span>
            <textarea
              ref="textarea"
              v-model="body"
              placeholder="Share something with your fellow students…"
              rows="4"
              style="border: none; background: transparent; padding: 0; min-height: 120px; font-size: 1.05rem"
            ></textarea>
          </div>
        </div>

        <hr class="divider" />

        <div class="row between">
          <span
            class="count"
            :class="{ over }"
            :style="over ? 'color: var(--rose)' : ''"
          >
            {{ remaining }}
          </span>
          <div class="row" style="gap: 10px">
            <span class="muted kbd-hint">⌘↵ to post</span>
            <button
              class="btn btn-primary"
              :disabled="busy || !body.trim() || over"
              @click="submit"
            >
              <span v-if="busy" class="spinner"></span>
              {{ busy ? 'Publishing…' : 'Post' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
.overlay {
  position: fixed;
  inset: 0;
  z-index: 90;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 12vh 16px 16px;
  background: rgba(10, 10, 18, 0.5);
  backdrop-filter: blur(4px);
}
.composer {
  width: 100%;
  max-width: 540px;
  box-shadow: var(--shadow-lg);
  border-radius: var(--r-xl);
}
.count { font-variant-numeric: tabular-nums; font-weight: 600; color: var(--muted); }
.kbd-hint { font-size: 0.75rem; }

.modal-enter-active { transition: opacity 0.25s var(--ease); }
.modal-leave-active { transition: opacity 0.2s var(--ease); }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-active .composer { animation: float-in 0.35s var(--ease-out); }

@media (max-width: 640px) {
  .overlay { padding: 8px; align-items: flex-end; }
  .composer { max-width: none; }
  .kbd-hint { display: none; }
}
</style>
