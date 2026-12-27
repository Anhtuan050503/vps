<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const errorMessage = ref('')

async function handleLogout() {
  errorMessage.value = ''

  try {
    await authStore.logout()
    await router.replace({ name: 'login' })
  } catch {
    errorMessage.value = 'Không thể đăng xuất. Vui lòng thử lại.'
  }
}
</script>

<template>
  <div>
    <button
      type="button"
      class="rounded-lg bg-red-600 px-4 py-2 text-white disabled:opacity-60"
      :disabled="authStore.loading"
      @click="handleLogout"
    >
      {{ authStore.loading ? 'Đang xử lý...' : 'Đăng xuất' }}
    </button>

    <p v-if="errorMessage" class="mt-2 text-sm text-red-600">
      {{ errorMessage }}
    </p>
  </div>
</template>
