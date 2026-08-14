<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useToast } from '../composables/useToast'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const router = useRouter()
const { success } = useToast()

const form = ref({
  name: '',
  email: '',
  university: '',
  password: '',
  password_confirmation: '',
})
const errors = ref({})
const generalError = ref('')
const loading = ref(false)

async function submit() {
  errors.value = {}
  generalError.value = ''
  loading.value = true
  try {
    const user = await auth.register(form.value)
    success(`Welcome to StudentNet, ${user.name.split(' ')[0]}`)
    router.push({ name: 'feed' })
  } catch (e) {
    if (e.response?.status === 422) errors.value = e.response.data.errors || {}
    else generalError.value = 'Registration failed. Please try again.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth">
    <aside class="auth-aside grain">
      <div class="aside-mesh" aria-hidden="true"></div>
      <RouterLink to="/" class="brand"><span class="brand-mark"><Icon name="graduation" :size="18" /></span> StudentNet</RouterLink>
      <div class="aside-body">
        <h2>Join thousands of students already connecting.</h2>
        <ul class="perks">
          <li><Icon name="heart" :size="18" /> Share ideas and get real feedback</li>
          <li><Icon name="compass" :size="18" /> Discover peers from your campus</li>
          <li><Icon name="sparkle" :size="18" /> A space designed to feel premium</li>
        </ul>
      </div>
      <span></span>
    </aside>

    <main class="auth-main">
      <div class="auth-card animate-in">
        <RouterLink to="/" class="brand mobile-brand"><span class="brand-mark"><Icon name="graduation" :size="17" /></span> StudentNet</RouterLink>
        <h1>Create account</h1>
        <p class="muted sub">Join your campus community in seconds</p>

        <form @submit.prevent="submit">
          <div v-if="generalError" class="alert"><Icon name="info" :size="16" /> {{ generalError }}</div>

          <div class="field">
            <label>Full name</label>
            <input v-model="form.name" type="text" required placeholder="Nino Beridze" />
            <small v-if="errors.name" class="field-error">{{ errors.name[0] }}</small>
          </div>
          <div class="field">
            <label>Email</label>
            <input v-model="form.email" type="email" required placeholder="you@university.edu" />
            <small v-if="errors.email" class="field-error">{{ errors.email[0] }}</small>
          </div>
          <div class="field">
            <label>University <span class="muted">(optional)</span></label>
            <input v-model="form.university" type="text" placeholder="BTU" />
          </div>
          <div class="grid-2">
            <div class="field">
              <label>Password</label>
              <input v-model="form.password" type="password" required placeholder="••••••••" />
              <small v-if="errors.password" class="field-error">{{ errors.password[0] }}</small>
            </div>
            <div class="field">
              <label>Confirm</label>
              <input v-model="form.password_confirmation" type="password" required placeholder="••••••••" />
            </div>
          </div>

          <button class="btn btn-primary btn-lg btn-block" :disabled="loading">
            <span v-if="loading" class="spinner"></span>
            {{ loading ? 'Creating…' : 'Create account' }}
          </button>
        </form>

        <p class="switch muted">
          Already have an account? <RouterLink to="/login">Sign in</RouterLink>
        </p>
      </div>
    </main>
  </div>
</template>

<style scoped>
.auth { display: grid; grid-template-columns: 1fr 1.05fr; min-height: 100vh; }
.auth-aside {
  position: relative;
  overflow: hidden;
  padding: 40px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  color: #fff;
  background: #1a1440;
}
.aside-mesh { position: absolute; inset: 0; background: var(--aurora), var(--grad-cover); }
.auth-aside > * { position: relative; z-index: 1; }
.auth-aside .brand { color: #fff; font-family: var(--font-display); font-weight: 750; font-size: 1.25rem; letter-spacing: -0.02em; display: flex; align-items: center; gap: 11px; }
.auth-aside .brand-mark { background: rgba(255, 255, 255, 0.16); box-shadow: none; }
.aside-body { max-width: 440px; }
.aside-body h2 { color: #fff; font-size: 2rem; line-height: 1.15; margin-bottom: 26px; }
.perks { list-style: none; padding: 0; display: flex; flex-direction: column; gap: 15px; }
.perks li { display: flex; align-items: center; gap: 12px; color: rgba(255, 255, 255, 0.92); font-size: 1.02rem; }

.auth-main { display: grid; place-items: center; padding: 40px 24px; background: var(--bg); }
.auth-card { width: 100%; max-width: 400px; }
.mobile-brand { display: none; margin-bottom: 24px; font-family: var(--font-display); font-weight: 750; font-size: 1.2rem; align-items: center; gap: 10px; color: var(--text); }
.auth-card h1 { font-size: 1.9rem; margin-bottom: 4px; }
.sub { margin-bottom: 24px; }
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.switch { text-align: center; margin-top: 22px; font-size: 0.92rem; }

@media (max-width: 860px) {
  .auth { grid-template-columns: 1fr; }
  .auth-aside { display: none; }
  .mobile-brand { display: flex; }
}
</style>
