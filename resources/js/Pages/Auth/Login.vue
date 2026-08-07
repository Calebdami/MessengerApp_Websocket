<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-950 p-4">
    <div class="w-full max-w-md">
      <!-- Logo -->
      <div class="text-center mb-8">
        <div class="text-6xl mb-3">💬</div>
        <h1 class="text-3xl font-bold text-white">Messenger</h1>
        <p class="text-gray-400 mt-1">Connectez-vous à votre compte</p>
      </div>

      <!-- Card -->
      <div class="bg-gray-900 rounded-2xl p-8 border border-gray-800 shadow-2xl">
        <!-- Google -->
        <a href="/auth/google"
          class="w-full flex items-center justify-center gap-2 bg-gray-100 hover:bg-white text-gray-800 font-semibold py-3 rounded-xl transition mb-5">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
          </svg>
          Se connecter avec Google
        </a>

        <div class="flex items-center gap-3 mb-6">
          <div class="flex-1 h-px bg-gray-800"></div>
          <span class="text-xs text-gray-500">ou</span>
          <div class="flex-1 h-px bg-gray-800"></div>
        </div>

        <form @submit.prevent="submit">
          <!-- Email -->
          <div class="mb-5">
            <label class="block text-sm font-medium text-gray-300 mb-2">Email</label>
            <input
              v-model="form.email" type="email" required autocomplete="email"
              placeholder="votre@email.com"
              class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"
            />
            <p v-if="errors.email" class="text-red-400 text-xs mt-1">{{ errors.email }}</p>
          </div>

          <!-- Password -->
          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-300 mb-2">Mot de passe</label>
            <div class="relative">
              <input
                v-model="form.password" :type="showPassword ? 'text' : 'password'" required
                placeholder="••••••••"
                class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 pr-12 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"
              />
              <button type="button" @click="showPassword = !showPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-white flex items-center justify-center" :title="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'">
              <SvgIcon :name="showPassword ? 'eye-off' : 'eye'" className="w-5 h-5" />
            </button>
            </div>
            <p v-if="errors.password" class="text-red-400 text-xs mt-1">{{ errors.password }}</p>
          </div>

          <!-- Remember -->
          <div class="flex items-center justify-between mb-6">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.remember" type="checkbox" class="rounded border-gray-600 bg-gray-800 text-indigo-500" />
              <span class="text-sm text-gray-400">Se souvenir de moi</span>
            </label>
          </div>

          <!-- Submit -->
          <button type="submit" :disabled="loading"
            class="w-full bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-semibold py-3 rounded-xl transition flex items-center justify-center gap-2">
            <span v-if="loading" class="animate-spin">⟳</span>
            {{ loading ? 'Connexion…' : 'Se connecter' }}
          </button>
        </form>

        <div class="mt-6 text-center text-gray-400 text-sm">
          Pas encore de compte ?
          <a href="/register" class="text-indigo-400 hover:text-indigo-300 font-medium">S'inscrire</a>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import SvgIcon from '@/Components/UI/SvgIcon.vue';
import { router, usePage } from '@inertiajs/vue3';

const page = usePage();
const errors = ref(page.props.errors || {});
const loading = ref(false);
const showPassword = ref(false);

const form = ref({ email: '', password: '', remember: false });

function submit() {
  loading.value = true;
  router.post('/login', form.value, {
    onError: (e) => { errors.value = e; },
    onFinish: () => { loading.value = false; },
  });
}
</script>
