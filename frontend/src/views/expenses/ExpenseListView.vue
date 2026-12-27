<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { expenseService } from '@/services/expenseService'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)

const expenses = ref([])
const loading = ref(false)
const message = ref('')
const messageType = ref('error')

const filters = reactive({
  search: '',
  category: '',
  date_from: '',
  date_to: '',
})

const categories = [
  'Lương nhân viên',
  'Thuê mặt bằng',
  'Điện nước',
  'Vận chuyển',
  'Sửa chữa thiết bị',
  'Chi phí khác',
]

const totalAmount = computed(() =>
  expenses.value.reduce(
    (total, expense) => total + Number(expense.amount || 0),
    0,
  ),
)

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatDate(value) {
  if (!value) return '—'

  return new Date(`${value}T00:00:00`).toLocaleDateString('vi-VN')
}

async function loadExpenses() {
  loading.value = true
  message.value = ''

  try {
    const response = await expenseService.getAll({
      branch_id: branchContext.branchId,
      search: filters.search || undefined,
      category: filters.category || undefined,
      date_from: filters.date_from || undefined,
      date_to: filters.date_to || undefined,
      per_page: 100,
    })

    expenses.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách chi phí.'
  } finally {
    loading.value = false
  }
}

async function deleteExpense(expense) {
  if (!window.confirm(`Xóa khoản chi "${expense.name}"?`)) return

  try {
    await expenseService.remove(expense.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển khoản chi vào thùng rác.'
    await loadExpenses()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa khoản chi.'
  }
}

function clearFilters() {
  filters.search = ''
  filters.category = ''
  filters.date_from = ''
  filters.date_to = ''
  loadExpenses()
}

onMounted(loadExpenses)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Quản lý chi phí
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Theo dõi chi phí phát sinh tại
          {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'expenses.create', params: { branchId } }"
        class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
      >
        + Thêm khoản chi
      </RouterLink>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-5">
      <article class="rounded-xl border bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">
          Số khoản chi đang hiển thị
        </p>

        <p class="mt-2 text-2xl font-bold text-slate-900">
          {{ expenses.length }}
        </p>
      </article>

      <article class="rounded-xl border bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">
          Tổng chi phí đang hiển thị
        </p>

        <p class="mt-2 text-2xl font-bold text-red-600">
          {{ formatMoney(totalAmount) }}
        </p>
      </article>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="grid grid-cols-5 items-end gap-3 border-b border-slate-200 p-5"
        @submit.prevent="loadExpenses"
      >
        <label>
          <span class="mb-1 block text-xs text-slate-500">
            Tìm kiếm
          </span>

          <input
            v-model.trim="filters.search"
            placeholder="Mã hoặc tên khoản chi..."
            class="w-full rounded-lg border px-3 py-2.5 outline-none focus:border-amber-500"
          />
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">
            Danh mục
          </span>

          <select
            v-model="filters.category"
            class="w-full rounded-lg border bg-white px-3 py-2.5"
          >
            <option value="">Tất cả danh mục</option>

            <option
              v-for="category in categories"
              :key="category"
              :value="category"
            >
              {{ category }}
            </option>
          </select>
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">
            Từ ngày
          </span>

          <input
            v-model="filters.date_from"
            type="date"
            class="w-full rounded-lg border px-3 py-2.5"
          />
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">
            Đến ngày
          </span>

          <input
            v-model="filters.date_to"
            type="date"
            :min="filters.date_from || undefined"
            class="w-full rounded-lg border px-3 py-2.5"
          />
        </label>

        <div class="flex gap-2">
          <button
            type="submit"
            class="flex-1 rounded-lg bg-slate-900 font-semibold text-white"
          >
            Lọc
          </button>

          <button
            type="button"
            class="rounded-lg border px-4 font-semibold"
            @click="clearFilters"
          >
            Xóa
          </button>
        </div>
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
        Đang tải danh sách chi phí...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã</th>
              <th class="px-5 py-4">Ngày phát sinh</th>
              <th class="px-5 py-4">Khoản chi</th>
              <th class="px-5 py-4">Danh mục</th>
              <th class="px-5 py-4">Người tạo</th>
              <th class="px-5 py-4 text-right">Số tiền</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="expense in expenses"
              :key="expense.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ expense.code }}
              </td>

              <td class="px-5 py-4">
                {{ formatDate(expense.expense_date) }}
              </td>

              <td class="px-5 py-4">
                <p class="font-semibold text-slate-900">
                  {{ expense.name }}
                </p>

                <p
                  v-if="expense.notes"
                  class="mt-1 max-w-xs truncate text-sm text-slate-500"
                >
                  {{ expense.notes }}
                </p>
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                >
                  {{ expense.category }}
                </span>
              </td>

              <td class="px-5 py-4">
                {{ expense.creator?.name || '—' }}
              </td>

              <td class="px-5 py-4 text-right font-bold text-red-600">
                {{ formatMoney(expense.amount) }}
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'expenses.edit',
                    params: {
                      branchId,
                      id: expense.id,
                    },
                  }"
                  class="mr-4 font-medium text-blue-600 hover:underline"
                >
                  Sửa
                </RouterLink>

                <button
                  type="button"
                  class="font-medium text-red-600 hover:underline"
                  @click="deleteExpense(expense)"
                >
                  Xóa
                </button>
              </td>
            </tr>

            <tr v-if="!expenses.length">
              <td
                colspan="7"
                class="p-12 text-center text-slate-500"
              >
                Không tìm thấy khoản chi phù hợp.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
