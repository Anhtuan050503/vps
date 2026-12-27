<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { stockTransferService } from '@/services/stockTransferService'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)

const transfers = ref([])
const loading = ref(false)
const message = ref('')

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatDate(value) {
  if (!value) return '—'

  return new Date(value).toLocaleString('vi-VN', {
    hour12: false,
  })
}

function isOutgoing(transfer) {
  return (
    Number(transfer.source_branch_id) ===
    Number(branchContext.branchId)
  )
}

async function loadTransfers() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockTransferService.getAll({
      branch_id: branchContext.branchId,
    })

    transfers.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách chuyển kho.'
  } finally {
    loading.value = false
  }
}

onMounted(loadTransfers)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Chuyển kho
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Theo dõi hàng chuyển đi và chuyển đến
          {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{
          name: 'stock-transfers.create',
          params: { branchId },
        }"
        class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
      >
        + Tạo phiếu chuyển
      </RouterLink>
    </div>

    <p
      v-if="message"
      class="mb-5 rounded-lg bg-red-50 p-4 text-red-700"
    >
      {{ message }}
    </p>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải giao dịch chuyển kho...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã phiếu</th>
              <th class="px-5 py-4">Loại</th>
              <th class="px-5 py-4">Kho xuất</th>
              <th class="px-5 py-4">Kho nhận</th>
              <th class="px-5 py-4">Ngày chuyển</th>
              <th class="px-5 py-4 text-center">Mặt hàng</th>
              <th class="px-5 py-4 text-right">Giá vốn</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="transfer in transfers"
              :key="transfer.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ transfer.code }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    isOutgoing(transfer)
                      ? 'bg-orange-100 text-orange-700'
                      : 'bg-blue-100 text-blue-700'
                  "
                >
                  {{ isOutgoing(transfer) ? 'Chuyển đi' : 'Chuyển đến' }}
                </span>
              </td>

              <td class="px-5 py-4">
                {{ transfer.source_branch?.name || '—' }}
              </td>

              <td class="px-5 py-4">
                {{ transfer.destination_branch?.name || '—' }}
              </td>

              <td class="px-5 py-4">
                {{ formatDate(transfer.transfer_date) }}
              </td>

              <td class="px-5 py-4 text-center">
                {{ transfer.items_count }}
              </td>

              <td class="px-5 py-4 text-right font-bold">
                {{ formatMoney(transfer.total_cost) }}
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'stock-transfers.show',
                    params: {
                      branchId,
                      id: transfer.id,
                    },
                  }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  Xem chi tiết
                </RouterLink>
              </td>
            </tr>

            <tr v-if="!transfers.length">
              <td
                colspan="8"
                class="p-12 text-center text-slate-500"
              >
                Cơ sở này chưa có giao dịch chuyển kho.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
