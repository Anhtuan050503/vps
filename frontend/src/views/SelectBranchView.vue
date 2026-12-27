<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { branchService } from '@/services/branchService'
import { useBranchContextStore } from '@/stores/branchContext'
import LogoutButton from '@/components/LogoutButton.vue'

const router = useRouter()
const branchContext = useBranchContextStore()

const branches = ref([])
const loading = ref(false)
const message = ref('')

async function loadBranches() {
  loading.value = true
  message.value = ''

  try {
    const response = await branchService.getAll({
      is_active: 1,
      per_page: 100,
    })

    branches.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách cơ sở.'
  } finally {
    loading.value = false
  }
}

async function enterBranch(branch) {
  branchContext.selectBranch(branch)

  await router.push({
    name: 'branch.dashboard',
    params: { branchId: branch.id },
  })
}

onMounted(loadBranches)
</script>

<template>
  <main class="min-h-screen bg-slate-950">
    <header
      class="flex h-20 items-center justify-between border-b border-slate-800 px-10"
    >
      <div class="flex items-center gap-4">
        <img
          src="/logo-tien-auto.png"
          alt="Tiến AUTO"
          class="h-14 w-28 object-contain"
        />

        <div>
          <h1 class="text-xl font-black text-white">TIẾN AUTO</h1>
          <p class="text-sm text-slate-400">
            Hệ thống quản lý gara
          </p>
        </div>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{ name: 'branches' }"
          class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-400 hover:bg-amber-500 hover:text-slate-950"
        >
          Quản lý cơ sở
        </RouterLink>

        <LogoutButton />
      </div>
    </header>

    <section class="mx-auto max-w-7xl px-10 py-12">
      <div class="mb-10">
        <p class="font-semibold uppercase tracking-widest text-amber-400">
          Không gian làm việc
        </p>

        <h2 class="mt-3 text-3xl font-bold text-white">
          Chọn cơ sở muốn truy cập
        </h2>

        <p class="mt-2 text-slate-400">
          Mọi hóa đơn, tồn kho và chi phí sẽ được ghi nhận cho cơ sở
          bạn chọn.
        </p>
      </div>

      <p
        v-if="message"
        class="mb-6 rounded-lg border border-red-800 bg-red-950 p-4 text-red-300"
      >
        {{ message }}
      </p>

      <div
        v-if="loading"
        class="rounded-xl border border-slate-800 p-12 text-center text-slate-400"
      >
        Đang tải danh sách cơ sở...
      </div>

      <div
        v-else
        class="grid grid-cols-3 gap-6"
      >
        <article
          v-for="branch in branches"
          :key="branch.id"
          class="group overflow-hidden rounded-xl border border-slate-800 bg-slate-900 transition hover:-translate-y-1 hover:border-amber-500"
        >
          <div class="border-b border-slate-800 p-6">
            <span
              class="rounded-full bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-400"
            >
              {{ branch.code }}
            </span>

            <h3 class="mt-4 text-xl font-bold text-white">
              {{ branch.name }}
            </h3>

            <p class="mt-3 min-h-12 text-sm text-slate-400">
              {{ branch.address || 'Chưa cập nhật địa chỉ' }}
            </p>

            <p class="mt-2 text-sm text-slate-400">
              {{ branch.phone || 'Chưa cập nhật điện thoại' }}
            </p>
          </div>

          <div class="p-5">
            <button
              type="button"
              class="w-full rounded-lg bg-amber-500 px-4 py-3 font-bold text-slate-950 hover:bg-amber-400"
              @click="enterBranch(branch)"
            >
              Truy cập cơ sở
            </button>
          </div>
        </article>

        <div
          v-if="!branches.length"
          class="col-span-3 rounded-xl border border-dashed border-slate-700 p-12 text-center"
        >
          <p class="text-slate-400">Chưa có cơ sở đang hoạt động.</p>

          <RouterLink
            :to="{ name: 'branches.create' }"
            class="mt-5 inline-block rounded-lg bg-amber-500 px-5 py-3 font-bold text-slate-950"
          >
            Tạo cơ sở đầu tiên
          </RouterLink>
        </div>
      </div>
    </section>
  </main>
</template>
