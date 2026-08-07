<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-950 p-4">
    <div class="w-full max-w-md">
      <div class="text-center mb-8">
        <div class="text-6xl mb-3">💬</div>
        <h1 class="text-3xl font-bold text-white">Créer un compte</h1>
        <p class="text-gray-400 mt-1">Rejoignez Messenger</p>
      </div>

      <div class="bg-gray-900 rounded-2xl p-8 border border-gray-800 shadow-2xl">
        <a href="/auth/google"
          class="w-full flex items-center justify-center gap-2 bg-gray-100 hover:bg-white text-gray-800 font-semibold py-3 rounded-xl transition mb-5">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
          </svg>
          S'inscrire avec Google
        </a>

        <div class="flex items-center gap-3 mb-6">
          <div class="flex-1 h-px bg-gray-800"></div>
          <span class="text-xs text-gray-500">ou</span>
          <div class="flex-1 h-px bg-gray-800"></div>
        </div>

        <form @submit.prevent="submit">
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label class="block text-sm font-medium text-gray-300 mb-2">Nom complet</label>
              <input v-model="form.name" type="text" required placeholder="Jean Dupont"
                class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 transition" />
              <p v-if="errors.name" class="text-red-400 text-xs mt-1">{{ errors.name }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-300 mb-2">Nom d'utilisateur</label>
              <input v-model="form.username" type="text" required placeholder="jean_dupont"
                class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 transition" />
              <p v-if="errors.username" class="text-red-400 text-xs mt-1">{{ errors.username }}</p>
            </div>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-300 mb-2">Email</label>
            <input v-model="form.email" type="email" required placeholder="votre@email.com"
              class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 transition" />
            <p v-if="errors.email" class="text-red-400 text-xs mt-1">{{ errors.email }}</p>
          </div>

          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-300 mb-2">Mot de passe</label>
            <input v-model="form.password" type="password" required placeholder="8 caractères minimum"
              class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 transition" />
            <p v-if="errors.password" class="text-red-400 text-xs mt-1">{{ errors.password }}</p>
          </div>

          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-300 mb-2">Confirmer le mot de passe</label>
            <input v-model="form.password_confirmation" type="password" required placeholder="Répéter le mot de passe"
              class="w-full bg-gray-800 border border-gray-700 rounded-xl px-4 py-3 text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 transition" />
          </div>

          <button type="submit" :disabled="loading"
            class="w-full bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-semibold py-3 rounded-xl transition">
            {{ loading ? 'Création…' : 'Créer mon compte' }}
          </button>
        </form>

        <div class="mt-6 text-center text-gray-400 text-sm">
          Déjà un compte ?
          <a href="/login" class="text-indigo-400 hover:text-indigo-300 font-medium">Se connecter</a>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const errors = ref(usePage().props.errors || {});
const loading = ref(false);
const form = ref({ name:'', username:'', email:'', password:'', password_confirmation:'' });

function submit() {
  loading.value = true;
  router.post('/register', form.value, {
    onError: (e) => { errors.value = e; },
    onFinish: () => { loading.value = false; },
  });
}
</script>
