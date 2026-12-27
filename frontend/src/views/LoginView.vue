<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const form = reactive({
  email: 'owner@garage.local',
  password: '',
  remember: false,
})

const errorMessage = ref('')
const showPassword = ref(false)

async function submitLogin() {
  errorMessage.value = ''

  try {
    await authStore.login(form)
    await router.replace({ name: 'select-branch' })
  } catch (error) {
    errorMessage.value =
      error.response?.data?.errors?.email?.[0] ||
      error.response?.data?.message ||
      'Không thể đăng nhập. Vui lòng thử lại.'
  }
}
</script>

<template>
  <main class="grid min-h-screen grid-cols-2 bg-slate-950">
    <section
      class="relative flex flex-col justify-between overflow-hidden p-12"
    >
      <div
        class="absolute inset-0 bg-gradient-to-br from-slate-950 via-slate-900 to-amber-950"
      ></div>

      <div
        class="absolute -bottom-32 -left-32 h-96 w-96 rounded-full bg-amber-500/10 blur-3xl"
      ></div>

      <div class="relative z-10">
        <img
          src="/logo-tien-auto.png"
          alt="Tiến AUTO"
          class="h-28 w-56 object-contain object-left"
        />

        <h1 class="mt-12 text-5xl font-black leading-tight text-white">
          Quản lý gara
          <span class="block text-amber-400">nhanh và chính xác.</span>
        </h1>

        <p class="mt-6 max-w-xl text-lg leading-8 text-slate-300">
          Quản lý tồn kho, hóa đơn, khách hàng, chi phí và hiệu quả
          kinh doanh của từng cơ sở trên một hệ thống tập trung.
        </p>
      </div>

      <div class="relative z-10 text-sm text-slate-400">
        <p class="font-semibold text-white">TIẾN AUTO</p>
        <p class="mt-1">57 đường 2 Tháng 9, Đà Nẵng</p>
        <p class="mt-1">Điện thoại: 0777751968</p>
      </div>
    </section>

    <section class="flex items-center justify-center bg-slate-100 p-12">
      <form
        class="w-full max-w-md rounded-2xl border bg-white p-8 shadow-xl"
        @submit.prevent="submitLogin"
      >
        <p class="text-sm font-bold uppercase tracking-widest text-amber-600">
          Hệ thống quản lý
        </p>

        <h2 class="mt-3 text-3xl font-bold text-slate-900">
          Đăng nhập
        </h2>

        <p class="mt-2 text-slate-500">
          Sử dụng tài khoản chủ gara để tiếp tục.
        </p>

        <p
          v-if="errorMessage"
          class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {{ errorMessage }}
        </p>

        <label class="mt-7 block">
          <span class="mb-2 block text-sm font-semibold text-slate-700">
            Email
          </span>

          <input
            v-model.trim="form.email"
            type="email"
            required
            autocomplete="username"
            class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
          />
        </label>

        <label class="mt-5 block">
          <span class="mb-2 block text-sm font-semibold text-slate-700">
            Mật khẩu
          </span>

          <div class="relative">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 pr-20 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <button
              type="button"
              class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-500"
              @click="showPassword = !showPassword"
            >
              {{ showPassword ? 'Ẩn' : 'Hiện' }}
            </button>
          </div>
        </label>

        <label class="mt-5 flex cursor-pointer items-center gap-3">
          <input
            v-model="form.remember"
            type="checkbox"
            class="h-4 w-4 accent-amber-500"
          />
          <span class="text-sm text-slate-600">Ghi nhớ đăng nhập</span>
        </label>

        <button
          type="submit"
          :disabled="authStore.loading"
          class="mt-7 w-full rounded-lg bg-amber-500 px-5 py-3.5 font-bold text-slate-950 hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{ authStore.loading ? 'Đang đăng nhập...' : 'Đăng nhập hệ thống' }}
        </button>
      </form>
    </section>
  </main>
</template>
