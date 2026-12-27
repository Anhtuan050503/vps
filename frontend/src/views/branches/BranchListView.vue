<script setup>
import { onMounted, ref } from 'vue'
import { branchService } from '@/services/branchService'

const branches = ref([])
const search = ref('')
const loading = ref(false)
const message = ref('')
const messageType = ref('error')

async function loadBranches() {
  loading.value = true
  message.value = ''

  try {
    const response = await branchService.getAll({
      search: search.value || undefined,
      per_page: 100,
    })

    branches.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách cơ sở.'
  } finally {
    loading.value = false
  }
}

async function deleteBranch(branch) {
  const confirmed = window.confirm(
    `Chuyển cơ sở "${branch.name}" vào thùng rác?`,
  )

  if (!confirmed) return

  try {
    await branchService.remove(branch.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển cơ sở vào thùng rác.'
    await loadBranches()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa cơ sở đã phát sinh giao dịch.'
  }
}

function clearSearch() {
  search.value = ''
  loadBranches()
}

onMounted(loadBranches)
</script>

<template>
  <main class="min-h-screen bg-slate-100">
    <header
      class="flex h-20 items-center justify-between bg-slate-950 px-10"
    >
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
        :to="{ name: 'select-branch' }"
        class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-400 hover:bg-amber-500 hover:text-slate-950"
      >
        Quay lại chọn cơ sở
      </RouterLink>
    </header>

    <section class="mx-auto max-w-7xl p-10">
      <div class="mb-6 flex items-end justify-between">
        <div>
          <h2 class="text-2xl font-bold text-slate-900">
            Quản lý cơ sở
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Thêm, chỉnh sửa và quản lý trạng thái các cơ sở.
          </p>
        </div>

        <div class="flex gap-3">
          <RouterLink
            :to="{ name: 'branches.trash' }"
            class="rounded-lg border bg-white px-4 py-2.5 font-semibold"
          >
            Thùng rác
          </RouterLink>

          <RouterLink
            :to="{ name: 'branches.create' }"
            class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950"
          >
            + Thêm cơ sở
          </RouterLink>
        </div>
      </div>
      <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <form
          class="flex gap-3 border-b border-slate-200 p-5"
          @submit.prevent="loadBranches"
        >
          <input
            v-model.trim="search"
            placeholder="Tìm theo mã, tên, số điện thoại hoặc địa chỉ..."
            class="flex-1 rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-amber-500"
          />

          <button
            type="submit"
            class="rounded-lg bg-slate-900 px-6 font-semibold text-white"
          >
            Tìm kiếm
          </button>

          <button
            v-if="search"
            type="button"
            class="rounded-lg border px-5 font-semibold"
            @click="clearSearch"
          >
            Xóa lọc
          </button>
        </form>

        <p
          v-if="message"
          class="m-5 rounded-lg p-4"
          :class="
            messageType === 'success'
              ? 'bg-green-50 text-green-700'
              : 'bg-red-50 text-red-700'
          "
        >
          {{ message }}
        </p>

        <div
          v-if="loading"
          class="p-10 text-center text-slate-500"
        >
          Đang tải danh sách cơ sở...
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-50 text-sm text-slate-600">
              <tr>
                <th class="px-5 py-4">Mã</th>
                <th class="px-5 py-4">Tên cơ sở</th>
                <th class="px-5 py-4">Thông tin liên hệ</th>
                <th class="px-5 py-4">Địa chỉ</th>
                <th class="px-5 py-4">Trạng thái</th>
                <th class="px-5 py-4 text-right">Thao tác</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="branch in branches"
                :key="branch.id"
                class="hover:bg-slate-50"
              >
                <td class="px-5 py-4 font-semibold text-amber-700">
                  {{ branch.code }}
                </td>

                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">
                    {{ branch.name }}
                  </p>

                  <p
                    v-if="branch.notes"
                    class="mt-1 max-w-xs truncate text-sm text-slate-500"
                  >
                    {{ branch.notes }}
                  </p>
                </td>

                <td class="px-5 py-4">
                  <p>{{ branch.phone || '—' }}</p>

                  <p
                    v-if="branch.email"
                    class="mt-1 text-sm text-slate-500"
                  >
                    {{ branch.email }}
                  </p>
                </td>

                <td class="max-w-sm px-5 py-4 text-slate-600">
                  {{ branch.address || '—' }}
                </td>

                <td class="px-5 py-4">
                  <span
                    class="rounded-full px-3 py-1 text-xs font-semibold"
                    :class="
                      branch.is_active
                        ? 'bg-green-100 text-green-700'
                        : 'bg-slate-200 text-slate-600'
                    "
                  >
                    {{ branch.is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                  </span>
                </td>

                <td class="px-5 py-4 text-right">
                  <RouterLink
                    :to="{
                      name: 'branches.edit',
                      params: { id: branch.id },
                    }"
                    class="mr-4 font-medium text-blue-600 hover:underline"
                  >
                    Sửa
                  </RouterLink>

                  <button
                    type="button"
                    class="font-medium text-red-600 hover:underline"
                    @click="deleteBranch(branch)"
                  >
                    Xóa
                  </button>
                </td>
              </tr>

              <tr v-if="!branches.length">
                <td
                  colspan="6"
                  class="p-12 text-center text-slate-500"
                >
                  Chưa có cơ sở phù hợp.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</template>
