<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  value: { type: Number, default: 0 },
  duration: { type: Number, default: 900 },
})

const display = ref(0)
let raf

function animate(to) {
  cancelAnimationFrame(raf)
  const from = display.value
  const start = performance.now()
  const tick = (now) => {
    const t = Math.min(1, (now - start) / props.duration)
    const eased = 1 - Math.pow(1 - t, 3) // easeOutCubic
    display.value = Math.round(from + (to - from) * eased)
    if (t < 1) raf = requestAnimationFrame(tick)
  }
  raf = requestAnimationFrame(tick)
}

onMounted(() => animate(props.value))
watch(() => props.value, (v) => animate(v))
onUnmounted(() => cancelAnimationFrame(raf))
</script>

<template>
  <span>{{ display }}</span>
</template>
