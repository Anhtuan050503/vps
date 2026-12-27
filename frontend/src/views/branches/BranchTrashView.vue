<script setup>
import { onMounted, ref } from 'vue'
import { branchService } from '@/services/branchService'

const branches = ref([])
const loading = ref(false)
const message = ref('')
const messageType = ref('success')

async function loadTrash() {
  loading.value = true
  message.value = ''

  try {
    const response = await branchService.getTrash()
    branches.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải thùng rác cơ sở.'
  } finally {
    loading.value = false
  }
}

async function restoreBranch(branch) {
  if (!window.confirm(`Khôi phục cơ sở "${branch.name}"?`)) return

  try {
    await branchService.restore(branch.id)
    messageType.value = 'success'
    message.value = 'Khôi phục cơ sở thành công.'
    await loadTrash()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể khôi phục cơ sở.'
  }
}

async function permanentlyDelete(branch) {
  if (!window.confirm(`Xóa vĩnh viễn cơ sở "${branch.name}"?`)) return

  try {
    await branchService.forceDelete(branch.id)
    messageType.value = 'success'
    message.value = 'Đã xóa vĩnh viễn cơ sở.'
    await loadTrash()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa cơ sở đã phát sinh giao dịch.'
  }
}

function formatDate(value) {
  if (!value) return '—'
  return new Date(value).toLocaleString('vi-VN', {
    hour12: false,
  })
}

onMounted(loadTrash)
</script>

<template>
  <main class="min-h-screen bg-slate-100">
    <header class="flex h-20 items-center justify-between bg-slate-950 px-10">
      <div class="flex items-center gap-4">
        <img
          src="/logo-tien-auto.png"
          alt="Tiến AUTO"
          class="h-14 w-28 object-contain"
        />

        <div>
          <h1 class="text-xl font-black text-white">TIẾN AUTO</h1>
          <p class="text-sm text-slate-400">Quản trị hệ thống</p>
        </div>
      </div>

      <RouterLink
        :to="{ name: 'branches' }"
        class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-400"
      >
        Quay lại danh sách
      </RouterLink>
    </header>

    <section class="mx-auto max-w-7xl p-10">
      <div class="mb-6">
        <h2 class="text-2xl font-bold">Thùng rác cơ sở</h2>
        <p class="mt-1 text-sm text-slate-500">
          Khôi phục hoặc xóa vĩnh viễn các cơ sở đã xóa.
        </p>
      </div>

      <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <p
          v-if="message"
          class="m-5 rounded-lg p-4"
          :class="
            messageType === 'error'
              ? 'bg-red-50 text-red-700'
              : 'bg-green-50 text-green-700'
          "
        >
          {{ message }}
        </p>

        <div v-if="loading" class="p-10 text-center text-slate-500">
          Đang tải dữ liệu...
        </div>

        <table v-else class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã</th>
              <th class="px-5 py-4">Tên cơ sở</th>
              <th class="px-5 py-4">Địa chỉ</th>
              <th class="px-5 py-4">Ngày xóa</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y">
            <tr v-for="branch in branches" :key="branch.id">
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ branch.code }}
              </td>
              <td class="px-5 py-4 font-semibold">{{ branch.name }}</td>
              <td class="px-5 py-4">{{ branch.address || '—' }}</td>
              <td class="px-5 py-4">{{ formatDate(branch.deleted_at) }}</td>
              <td class="px-5 py-4 text-right">
                <button
                  class="mr-4 font-semibold text-blue-600"
                  @click="restoreBranch(branch)"
                >
                  Khôi phục
                </button>

                <button
                  class="font-semibold text-red-600"
                  @click="permanentlyDelete(branch)"
                >
                  Xóa vĩnh viễn
                </button>
              </td>
            </tr>

            <tr v-if="!branches.length">
              <td colspan="5" class="p-12 text-center text-slate-500">
                Thùng rác cơ sở đang trống.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
