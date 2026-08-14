import { createApp } from 'vue'
import { createPinia } from 'pinia'
import './style.css'
import App from './App.vue'
import router from './router'
import { useAuthStore } from './stores/auth'
import { useTheme } from './composables/useTheme'

// Apply the saved / system theme as early as possible.
useTheme().init()

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)

// v-reveal: fade/slide elements in as they scroll into view.
app.directive('reveal', {
  mounted(el, binding) {
    el.classList.add('reveal')
    const delay = Number(binding.value?.delay ?? binding.value ?? 0)
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            setTimeout(() => el.classList.add('in'), delay)
            io.unobserve(el)
          }
        })
      },
      { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    )
    io.observe(el)
    el._revealObserver = io
  },
  unmounted(el) {
    el._revealObserver?.disconnect()
  },
})

// Restore the session (fetch the user) before mounting, so route guards
// can see whether we are authenticated on first load / hard refresh.
const auth = useAuthStore()
auth.fetchUser().finally(() => {
  app.use(router)
  app.mount('#app')
})
