<script setup>
import { useToast } from '../composables/useToast'
import Icon from './Icon.vue'
const { toasts, dismiss } = useToast()

const iconFor = { success: 'check', error: 'close', info: 'info', default: 'info' }
</script>

<template>
  <div class="toast-host" aria-live="polite">
    <TransitionGroup name="toast">
      <div
        v-for="t in toasts"
        :key="t.id"
        class="toast glass"
        :class="`toast-${t.type}`"
        role="status"
        @click="dismiss(t.id)"
      >
        <span class="toast-icon"><Icon :name="iconFor[t.type] || iconFor.default" :size="14" /></span>
        <span class="toast-msg">{{ t.message }}</span>
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
.toast-host {
  position: fixed;
  z-index: 100;
  bottom: 22px;
  right: 22px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  pointer-events: none;
}
.toast {
  pointer-events: auto;
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 240px;
  max-width: 360px;
  padding: 12px 15px;
  border-radius: var(--r-md);
  box-shadow: var(--shadow-lg);
  color: var(--text);
  font-size: 0.88rem;
  font-weight: 500;
  cursor: pointer;
}
.toast-msg { flex: 1; }
.toast-icon {
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  border-radius: var(--r-full);
  color: #fff;
  background: var(--accent);
  flex: none;
}
.toast-success .toast-icon { background: var(--emerald); }
.toast-error .toast-icon { background: var(--rose); }
.toast-info .toast-icon { background: var(--accent); }

.toast-enter-active { transition: all 0.35s var(--ease-out); }
.toast-leave-active { transition: all 0.25s var(--ease); }
.toast-enter-from { opacity: 0; transform: translateX(32px) scale(0.94); }
.toast-leave-to { opacity: 0; transform: translateX(32px); }

@media (max-width: 640px) {
  .toast-host { left: 14px; right: 14px; bottom: 84px; }
  .toast { min-width: 0; max-width: none; }
}
</style>
