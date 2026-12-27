<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { stockTransferService } from '@/services/stockTransferService'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)

const transfer = ref(null)
const loading = ref(false)
const message = ref('')

const isOutgoing = computed(() =>
  Number(transfer.value?.source_branch_id) ===
  Number(branchContext.branchId),
)

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatQuantity(value) {
  return Number(value || 0).toLocaleString('vi-VN', {
    maximumFractionDigits: 3,
  })
}

function formatDate(value) {
  if (!value) return '—'

  return new Date(value).toLocaleString('vi-VN', {
    hour12: false,
  })
}

async function loadTransfer() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockTransferService.getById(route.params.id)
    const data = response.data.data

    const belongsToBranch =
      Number(data.source_branch_id) === Number(branchContext.branchId) ||
      Number(data.destination_branch_id) === Number(branchContext.branchId)

    if (!belongsToBranch) {
      message.value = 'Phiếu chuyển không thuộc cơ sở đang làm việc.'
      return
    }

    transfer.value = data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin phiếu chuyển kho.'
  } finally {
    loading.value = false
  }
}

onMounted(loadTransfer)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Chi tiết chuyển kho
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Thông tin hàng hóa được chuyển giữa các cơ sở.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'stock-transfers', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div
      v-if="loading"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải phiếu chuyển kho...
    </div>

    <div
      v-else-if="message"
      class="rounded-xl border border-red-200 bg-red-50 p-5 text-red-700"
    >
      {{ message }}
    </div>

    <template v-else-if="transfer">
      <div class="mb-6 grid grid-cols-4 gap-4">
        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Mã phiếu</p>
          <p class="mt-2 font-bold text-amber-700">
            {{ transfer.code }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Loại giao dịch</p>
          <span
            class="mt-2 inline-block rounded-full px-3 py-1 text-sm font-semibold"
            :class="
              isOutgoing
                ? 'bg-orange-100 text-orange-700'
                : 'bg-blue-100 text-blue-700'
            "
          >
            {{ isOutgoing ? 'Chuyển đi' : 'Chuyển đến' }}
          </span>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Ngày chuyển</p>
          <p class="mt-2 font-bold">
            {{ formatDate(transfer.transfer_date) }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Người tạo</p>
          <p class="mt-2 font-bold">
            {{ transfer.creator?.name || '—' }}
          </p>
        </article>
      </div>
      <div class="mb-6 grid grid-cols-2 gap-5">
        <article class="rounded-xl border-l-4 border-orange-500 bg-white p-5 shadow-sm">
          <p class="text-sm font-medium text-slate-500">
            Cơ sở xuất
          </p>

          <p class="mt-2 text-lg font-bold text-slate-900">
            {{ transfer.source_branch?.name || '—' }}
          </p>

          <p class="mt-1 text-sm text-slate-500">
            {{ transfer.source_branch?.code || '' }}
          </p>
        </article>

        <article class="rounded-xl border-l-4 border-blue-500 bg-white p-5 shadow-sm">
          <p class="text-sm font-medium text-slate-500">
            Cơ sở nhận
          </p>

          <p class="mt-2 text-lg font-bold text-slate-900">
            {{ transfer.destination_branch?.name || '—' }}
          </p>

          <p class="mt-1 text-sm text-slate-500">
            {{ transfer.destination_branch?.code || '' }}
          </p>
        </article>
      </div>

      <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-900">
            Sản phẩm chuyển kho
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Giá vốn của sản phẩm được giữ nguyên khi chuyển sang cơ sở nhận.
          </p>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left">
            <thead class="bg-slate-50 text-sm text-slate-600">
              <tr>
                <th class="px-5 py-4">STT</th>
                <th class="px-5 py-4">Mã sản phẩm</th>
                <th class="px-5 py-4">Tên sản phẩm</th>
                <th class="px-5 py-4 text-right">Số lượng</th>
                <th class="px-5 py-4 text-right">Giá vốn FIFO</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="(item, index) in transfer.items"
                :key="item.id"
                class="hover:bg-slate-50"
              >
                <td class="px-5 py-4 text-slate-500">
                  {{ index + 1 }}
                </td>

                <td class="px-5 py-4 font-semibold text-amber-700">
                  {{ item.product?.sku || '—' }}
                </td>

                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-900">
                    {{ item.product?.name || 'Sản phẩm không còn tồn tại' }}
                  </p>

                  <p class="mt-1 text-sm text-slate-500">
                    Đơn vị: {{ item.product?.unit || '—' }}
                  </p>
                </td>

                <td class="px-5 py-4 text-right font-semibold">
                  {{ formatQuantity(item.quantity) }}
                  {{ item.product?.unit || '' }}
                </td>

                <td class="px-5 py-4 text-right font-bold">
                  {{ formatMoney(item.total_cost) }}
                </td>
              </tr>

              <tr v-if="!transfer.items?.length">
                <td colspan="5" class="p-12 text-center text-slate-500">
                  Phiếu chuyển không có sản phẩm.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="grid grid-cols-2 border-t border-slate-200">
          <div class="p-6">
            <p class="text-sm font-semibold text-slate-700">
              Ghi chú
            </p>

            <p class="mt-2 whitespace-pre-line text-slate-600">
              {{ transfer.notes || 'Không có ghi chú.' }}
            </p>
          </div>

          <div class="border-l border-slate-200 bg-slate-950 p-6 text-right">
            <p class="text-sm text-slate-400">
              Tổng giá vốn chuyển kho
            </p>

            <p class="mt-2 text-3xl font-bold text-amber-400">
              {{ formatMoney(transfer.total_cost) }}
            </p>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>
