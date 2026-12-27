<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { stockIssueService } from '@/services/stockIssueService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const issue = ref(null)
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

async function loadIssue() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockIssueService.getById(route.params.id)
    const data = response.data.data

    if (Number(data.branch_id) !== Number(branchId.value)) {
      message.value = 'Phiếu xuất không thuộc cơ sở đang làm việc.'
      return
    }

    issue.value = data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin phiếu xuất.'
  } finally {
    loading.value = false
  }
}

onMounted(loadIssue)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Chi tiết phiếu xuất
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Thông tin hàng hóa đã xuất dùng nội bộ.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'stock-issues', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div
      v-if="loading"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải phiếu xuất...
    </div>

    <div
      v-else-if="message"
      class="rounded-xl border border-red-200 bg-red-50 p-5 text-red-700"
    >
      {{ message }}
    </div>

    <template v-else-if="issue">
      <div class="mb-6 grid grid-cols-4 gap-4">
        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Mã phiếu</p>
          <p class="mt-2 font-bold text-amber-700">
            {{ issue.code }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Ngày xuất</p>
          <p class="mt-2 font-bold">
            {{ formatDate(issue.issue_date) }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Người tạo</p>
          <p class="mt-2 font-bold">
            {{ issue.creator?.name || '—' }}
          </p>
        </article>

        <article class="rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-sm text-slate-500">Trạng thái</p>
          <p
            class="mt-2 font-bold"
            :class="
              issue.status === 'completed'
                ? 'text-green-600'
                : 'text-red-600'
            "
          >
            {{
              issue.status === 'completed'
                ? 'Hoàn thành'
                : 'Đã hủy'
            }}
          </p>
        </article>
      </div>
      <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-900">
            Sản phẩm đã xuất
          </h2>

          <p class="mt-1 text-sm text-slate-500">
            Giá vốn được tính từ các lô nhập cũ nhất theo FIFO.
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
                v-for="(item, index) in issue.items"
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

                <td class="px-5 py-4 text-right font-bold text-orange-600">
                  {{ formatMoney(item.total_cost) }}
                </td>
              </tr>

              <tr v-if="!issue.items?.length">
                <td colspan="5" class="p-12 text-center text-slate-500">
                  Phiếu xuất không có sản phẩm.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="grid grid-cols-2 border-t border-slate-200">
          <div class="p-6">
            <p class="text-sm font-semibold text-slate-700">
              Lý do xuất kho
            </p>

            <p class="mt-2 whitespace-pre-line text-slate-600">
              {{ issue.notes || 'Không có ghi chú.' }}
            </p>

            <p class="mt-5 text-sm text-slate-500">
              Loại giao dịch
            </p>

            <p class="mt-1 font-semibold text-slate-800">
              Xuất sử dụng nội bộ
            </p>
          </div>

          <div class="border-l border-slate-200 bg-slate-950 p-6 text-right">
            <p class="text-sm text-slate-400">
              Tổng giá vốn xuất kho
            </p>

            <p class="mt-2 text-3xl font-bold text-amber-400">
              {{ formatMoney(issue.total_cost) }}
            </p>

            <p class="mt-3 text-sm text-slate-400">
              Khoản này được tính vào chi phí hoạt động,
              không được tính là doanh thu.
            </p>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>
