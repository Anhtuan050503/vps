<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { stockReceiptService } from '@/services/stockReceiptService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const receipt = ref(null)
const loading = ref(false)
const message = ref('')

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

async function loadReceipt() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockReceiptService.getById(route.params.id)
    const data = response.data.data

    if (Number(data.branch_id) !== Number(branchId.value)) {
      message.value = 'Phiếu nhập không thuộc cơ sở đang làm việc.'
      return
    }

    receipt.value = data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin phiếu nhập.'
  } finally {
    loading.value = false
  }
}

onMounted(loadReceipt)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Chi tiết phiếu nhập
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Thông tin hàng hóa đã nhập vào kho.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'stock-receipts', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div
      v-if="loading"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải phiếu nhập...
    </div>

    <div
      v-else-if="message"
      class="rounded-xl border border-red-200 bg-red-50 p-5 text-red-700"
    >
      {{ message }}
    </div>

    <template v-else-if="receipt">
      <div class="mb-6 grid grid-cols-4 gap-4">
        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Mã phiếu</p>
          <p class="mt-2 font-bold text-amber-700">
            {{ receipt.code }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Ngày nhập</p>
          <p class="mt-2 font-bold">
            {{ formatDate(receipt.receipt_date) }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Người tạo</p>
          <p class="mt-2 font-bold">
            {{ receipt.creator?.name || '—' }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Trạng thái</p>
          <p class="mt-2 font-bold text-green-600">Hoàn thành</p>
        </article>
      </div>
      <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-900">
            Sản phẩm nhập kho
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Danh sách sản phẩm và giá nhập thực tế của từng lô hàng.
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
                <th class="px-5 py-4 text-right">Giá nhập</th>
                <th class="px-5 py-4 text-right">Thành tiền</th>
              </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="(item, index) in receipt.items"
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
                </td>

                <td class="px-5 py-4 text-right">
                  {{ formatMoney(item.unit_cost) }}
                </td>

                <td class="px-5 py-4 text-right font-bold">
                  {{ formatMoney(item.subtotal) }}
                </td>
              </tr>

              <tr v-if="!receipt.items?.length">
                <td colspan="6" class="p-10 text-center text-slate-500">
                  Phiếu nhập không có sản phẩm.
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
              {{ receipt.notes || 'Không có ghi chú.' }}
            </p>
          </div>

          <div class="border-l border-slate-200 bg-slate-950 p-6 text-right">
            <p class="text-sm text-slate-400">
              Tổng giá trị phiếu nhập
            </p>

            <p class="mt-2 text-3xl font-bold text-amber-400">
              {{ formatMoney(receipt.total_amount) }}
            </p>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>
