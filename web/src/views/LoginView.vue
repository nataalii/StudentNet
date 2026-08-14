<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useToast } from '../composables/useToast'
import Icon from '../components/Icon.vue'

const auth = useAuthStore()
const router = useRouter()
const { success } = useToast()

const form = ref({ email: 'demo@student.net', password: 'password' })
const error = ref('')
const loading = ref(false)

async function submit() {
  error.value = ''
  loading.value = true
  try {
    const user = await auth.login(form.value)
    success(`Welcome back, ${user.name.split(' ')[0]}`)
    router.push({ name: 'feed' })
  } catch (e) {
    error.value = e.response?.data?.message || 'Login failed. Check your credentials.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth">
    <!-- Brand panel -->
    <aside class="auth-aside grain">
      <div class="aside-mesh" aria-hidden="true"></div>
      <RouterLink to="/" class="brand"><span class="brand-mark"><Icon name="graduation" :size="18" /></span> StudentNet</RouterLink>
      <div class="aside-body">
        <h2>Welcome back to your campus community.</h2>
        <p>Pick up right where you left off — your feed, your people, your ideas.</p>
      </div>
      <blockquote class="aside-quote glass">
        “The cleanest way I've found to stay connected with classmates.”
        <cite>— Mariam, GTU</cite>
      </blockquote>
    </aside>

    <!-- Form panel -->
    <main class="auth-main">
      <div class="auth-card animate-in">
        <RouterLink to="/" class="brand mobile-brand"><span class="brand-mark"><Icon name="graduation" :size="17" /></span> StudentNet</RouterLink>
        <h1>Sign in</h1>
        <p class="muted sub">Enter your details to continue</p>

        <form @submit.prevent="submit">
          <div v-if="error" class="alert"><Icon name="info" :size="16" /> {{ error }}</div>

          <div class="field">
            <label>Email</label>
            <input v-model="form.email" type="email" required autocomplete="email" placeholder="you@university.edu" />
          </div>
          <div class="field">
            <label>Password</label>
            <input v-model="form.password" type="password" required autocomplete="current-password" placeholder="••••••••" />
          </div>

          <button class="btn btn-primary btn-lg btn-block" :disabled="loading">
            <span v-if="loading" class="spinner"></span>
            {{ loading ? 'Signing in…' : 'Sign in' }}
          </button>
        </form>

        <div class="demo-hint">
          <Icon name="sparkle" :size="15" />
          <span>Demo account is pre-filled — just hit <strong>Sign in</strong>.</span>
        </div>

        <p class="switch muted">
          New here? <RouterLink to="/register">Create an account</RouterLink>
        </p>
      </div>
    </main>
  </div>
</template>

<style scoped>
.auth { display: grid; grid-template-columns: 1.05fr 1fr; min-height: 100vh; }

/* Brand panel */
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
.aside-mesh {
  position: absolute;
  inset: 0;
  background: var(--aurora), var(--grad-cover);
}
.auth-aside > * { position: relative; z-index: 1; }
.auth-aside .brand { color: #fff; font-family: var(--font-display); font-weight: 750; font-size: 1.25rem; letter-spacing: -0.02em; display: flex; align-items: center; gap: 11px; }
.auth-aside .brand-mark { background: rgba(255, 255, 255, 0.16); box-shadow: none; }
.aside-body { max-width: 420px; }
.aside-body h2 { color: #fff; font-size: 2rem; line-height: 1.15; margin-bottom: 14px; }
.aside-body p { color: rgba(255, 255, 255, 0.85); font-size: 1.05rem; }
.aside-quote {
  color: #fff;
  padding: 18px 20px;
  border-radius: var(--r-lg);
  font-size: 0.98rem;
  line-height: 1.5;
  border: 1px solid rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.1);
}
.aside-quote cite { display: block; margin-top: 8px; font-style: normal; font-size: 0.85rem; color: rgba(255, 255, 255, 0.75); }

/* Form panel */
.auth-main { display: grid; place-items: center; padding: 40px 24px; background: var(--bg); }
.auth-card { width: 100%; max-width: 380px; }
.mobile-brand { display: none; margin-bottom: 24px; font-family: var(--font-display); font-weight: 750; font-size: 1.2rem; align-items: center; gap: 10px; color: var(--text); }
.auth-card h1 { font-size: 1.9rem; margin-bottom: 4px; }
.sub { margin-bottom: 26px; }
.btn-block { margin-top: 6px; }
.demo-hint {
  display: flex;
  align-items: center;
  gap: 9px;
  margin-top: 18px;
  padding: 11px 14px;
  border-radius: var(--r-md);
  background: var(--accent-soft);
  color: var(--accent-strong);
  font-size: 0.83rem;
}
.switch { text-align: center; margin-top: 22px; font-size: 0.92rem; }

@media (max-width: 860px) {
  .auth { grid-template-columns: 1fr; }
  .auth-aside { display: none; }
  .mobile-brand { display: flex; }
}
</style>
