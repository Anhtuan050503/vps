<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { stockReceiptService } from '@/services/stockReceiptService'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)

const receipts = ref([])
const loading = ref(false)
const message = ref('')

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatDate(value) {
  return new Date(value).toLocaleString('vi-VN')
}

async function loadReceipts() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockReceiptService.getAll({
      branch_id: branchContext.branchId,
    })

    receipts.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách phiếu nhập.'
  } finally {
    loading.value = false
  }
}

onMounted(loadReceipts)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Phiếu nhập kho
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Lịch sử nhập hàng tại {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{
          name: 'stock-receipts.create',
          params: { branchId },
        }"
        class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
      >
        + Tạo phiếu nhập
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
        Đang tải phiếu nhập...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã phiếu</th>
              <th class="px-5 py-4">Ngày nhập</th>
              <th class="px-5 py-4">Người tạo</th>
              <th class="px-5 py-4 text-center">Mặt hàng</th>
              <th class="px-5 py-4 text-right">Tổng tiền</th>
              <th class="px-5 py-4">Trạng thái</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="receipt in receipts"
              :key="receipt.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ receipt.code }}
              </td>

              <td class="px-5 py-4">
                {{ formatDate(receipt.receipt_date) }}
              </td>

              <td class="px-5 py-4">
                {{ receipt.creator?.name || '—' }}
              </td>

              <td class="px-5 py-4 text-center">
                {{ receipt.items_count }}
              </td>

              <td class="px-5 py-4 text-right font-bold">
                {{ formatMoney(receipt.total_amount) }}
              </td>

              <td class="px-5 py-4">
                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                  Hoàn thành
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'stock-receipts.show',
                    params: { branchId, id: receipt.id },
                  }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  Xem chi tiết
                </RouterLink>
              </td>
            </tr>

            <tr v-if="!receipts.length">
              <td colspan="7" class="p-12 text-center text-slate-500">
                Cơ sở này chưa có phiếu nhập kho.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
