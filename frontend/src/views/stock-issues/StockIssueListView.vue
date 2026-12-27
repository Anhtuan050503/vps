<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { stockIssueService } from '@/services/stockIssueService'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)

const issues = ref([])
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

async function loadIssues() {
  loading.value = true
  message.value = ''

  try {
    const response = await stockIssueService.getAll({
      branch_id: branchContext.branchId,
    })

    issues.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách phiếu xuất.'
  } finally {
    loading.value = false
  }
}

onMounted(loadIssues)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Phiếu xuất kho
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Theo dõi hàng hóa sử dụng nội bộ tại
          {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{
          name: 'stock-issues.create',
          params: { branchId },
        }"
        class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
      >
        + Tạo phiếu xuất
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
        Đang tải phiếu xuất...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã phiếu</th>
              <th class="px-5 py-4">Ngày xuất</th>
              <th class="px-5 py-4">Người tạo</th>
              <th class="px-5 py-4 text-center">Mặt hàng</th>
              <th class="px-5 py-4 text-right">Giá vốn FIFO</th>
              <th class="px-5 py-4">Trạng thái</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="issue in issues"
              :key="issue.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ issue.code }}
              </td>

              <td class="px-5 py-4">
                {{ formatDate(issue.issue_date) }}
              </td>

              <td class="px-5 py-4">
                {{ issue.creator?.name || '—' }}
              </td>

              <td class="px-5 py-4 text-center">
                {{ issue.items_count }}
              </td>

              <td class="px-5 py-4 text-right font-bold text-orange-600">
                {{ formatMoney(issue.total_cost) }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    issue.status === 'completed'
                      ? 'bg-green-100 text-green-700'
                      : 'bg-red-100 text-red-700'
                  "
                >
                  {{
                    issue.status === 'completed'
                      ? 'Hoàn thành'
                      : 'Đã hủy'
                  }}
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'stock-issues.show',
                    params: {
                      branchId,
                      id: issue.id,
                    },
                  }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  Xem chi tiết
                </RouterLink>
              </td>
            </tr>

            <tr v-if="!issues.length">
              <td
                colspan="7"
                class="p-12 text-center text-slate-500"
              >
                Cơ sở này chưa có phiếu xuất kho.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
