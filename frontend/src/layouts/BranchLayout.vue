<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import LogoutButton from '@/components/LogoutButton.vue'

const router = useRouter()
const branchContext = useBranchContextStore()

const branchId = computed(() => branchContext.branchId)

const menuGroups = computed(() => [
  {
    title: 'Tổng quan',
    items: [
      ['Dashboard', 'branch.dashboard'],
      ['Hóa đơn', 'invoices'],
    ],
  },
  {
    title: 'Kho hàng',
    items: [
      ['Sản phẩm', 'products'],
      ['Danh mục sản phẩm', 'product-categories'],
      ['Tồn kho', 'stocks'],
      ['Nhập kho', 'stock-receipts'],
      ['Xuất kho', 'stock-issues'],
      ['Chuyển kho', 'stock-transfers'],
    ],
  },
  {
    title: 'Khách hàng',
    items: [
      ['Khách hàng', 'customers'],
      ['Xe ô tô', 'vehicles'],
    ],
  },
  {
    title: 'Tài chính',
    items: [
      ['Chi phí', 'expenses'],
    ],
  },
])

function routeTo(name) {
  return {
    name,
    params: {
      branchId: branchId.value,
    },
  }
}

async function changeBranch() {
  branchContext.clearBranch()
  await router.push({ name: 'select-branch' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-100 print:min-h-0 print:bg-white">
    <aside
      class="app-sidebar fixed inset-y-0 left-0 z-30 w-64 overflow-y-auto bg-slate-950 text-white print:hidden"
    >
      <div class="border-b border-slate-800 p-5 text-center">
        <img
          src="/logo-tien-auto.png"
          alt="Tiến AUTO"
          class="mx-auto h-20 max-w-full object-contain"
        />

        <p class="mt-3 text-sm font-semibold text-amber-400">
          {{ branchContext.branch?.name }}
        </p>

        <p class="mt-1 text-xs text-slate-500">
          {{ branchContext.branch?.address || 'Chưa cập nhật địa chỉ' }}
        </p>
      </div>

      <nav class="p-4">
        <section
          v-for="group in menuGroups"
          :key="group.title"
          class="mb-6"
        >
          <p
            class="mb-2 px-3 text-xs font-bold uppercase tracking-wider text-slate-500"
          >
            {{ group.title }}
          </p>

          <RouterLink
            v-for="item in group.items"
            :key="item[1]"
            :to="routeTo(item[1])"
            class="mb-1 block rounded-lg px-3 py-2.5 text-sm text-slate-300 transition hover:bg-slate-800 hover:text-white"
            active-class="bg-amber-500 font-semibold text-slate-950"
          >
            {{ item[0] }}
          </RouterLink>
        </section>
      </nav>
    </aside>

    <div class="app-shell ml-64 min-h-screen print:ml-0 print:min-h-0">
      <header
        class="app-header flex h-20 items-center justify-between border-b bg-white px-8 print:hidden"
      >
        <div>
          <p class="text-sm text-slate-500">
            Cơ sở đang làm việc
          </p>

          <h2 class="font-bold text-slate-900">
            {{ branchContext.branch?.name }}
          </h2>
        </div>

        <div class="flex items-center gap-3">
          <button
            type="button"
            class="rounded-lg border border-amber-500 px-4 py-2 font-medium text-amber-700 hover:bg-amber-50"
            @click="changeBranch"
          >
            Đổi cơ sở
          </button>

          <LogoutButton />
        </div>
      </header>

      <main class="app-content p-8 print:p-0">
        <slot />
      </main>
    </div>
  </div>
</template>
