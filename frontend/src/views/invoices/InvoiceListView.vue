<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { invoiceService } from '@/services/invoiceService'
import AppPagination from '@/components/AppPagination.vue'

const route = useRoute()
const branchContext = useBranchContextStore()
const branchId = computed(() => route.params.branchId)
const pagination = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
})

const invoices = ref([])
const loading = ref(false)
const message = ref('')

const filters = reactive({
  search: String(route.query.search || ''),
  date_from: String(route.query.date_from || ''),
  date_to: String(route.query.date_to || ''),
  status: String(route.query.status || ''),
  payment_status: String(route.query.payment_status || ''),
})

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatDate(value) {
  if (!value) return '—'

  return new Date(value).toLocaleString('vi-VN', {
    hour12: false,
  })
}

function invoiceStatus(status) {
  const statuses = {
    draft: {
      label: 'Bản nháp',
      className: 'bg-blue-100 text-blue-700',
    },
    completed: {
      label: 'Chính thức',
      className: 'bg-green-100 text-green-700',
    },
    cancelled: {
      label: 'Đã hủy',
      className: 'bg-slate-200 text-slate-700',
    },
  }

  return statuses[status] || {
    label: 'Không xác định',
    className: 'bg-slate-100 text-slate-600',
  }
}

function paymentStatus(status) {
  const statuses = {
    unpaid: {
      label: 'Chưa thanh toán',
      className: 'bg-red-100 text-red-700',
    },
    partial: {
      label: 'Thanh toán một phần',
      className: 'bg-amber-100 text-amber-700',
    },
    paid: {
      label: 'Đã thanh toán',
      className: 'bg-green-100 text-green-700',
    },
  }

  return statuses[status] || {
    label: 'Không xác định',
    className: 'bg-slate-100 text-slate-600',
  }
}

async function loadInvoices(page = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await invoiceService.getAll({
      branch_id: branchContext.branchId,
      search: filters.search || undefined,
      date_from: filters.date_from || undefined,
      date_to: filters.date_to || undefined,
      status: filters.status || undefined,
      payment_status: filters.payment_status || undefined,
      per_page: 15,
      page,
    })

    invoices.value = response.data.data

    Object.assign(pagination.value, {
      current_page: response.data.current_page,
      last_page: response.data.last_page,
      from: response.data.from || 0,
      to: response.data.to || 0,
      total: response.data.total,
    })
  } finally {
    loading.value = false
  }
}


function clearFilters() {
  filters.search = ''
  filters.date_from = ''
  filters.date_to = ''
  filters.status = ''
  filters.payment_status = ''
  loadInvoices(1)
}

onMounted(loadInvoices)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Hóa đơn</h1>
        <p class="mt-1 text-sm text-slate-500">
          Quản lý bản nháp, hóa đơn và công nợ tại
          {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'invoices.create', params: { branchId } }"
        class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950"
      >
        + Tạo hóa đơn
      </RouterLink>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="grid grid-cols-6 items-end gap-3 border-b p-5"
        @submit.prevent="loadInvoices(1)"
>
      >
        <label>
          <span class="mb-1 block text-xs text-slate-500">Tìm kiếm</span>
          <input
            v-model.trim="filters.search"
            placeholder="Mã, khách hàng, biển số..."
            class="w-full rounded-lg border px-3 py-2.5"
          />
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">Từ ngày</span>
          <input
            v-model="filters.date_from"
            type="date"
            class="w-full rounded-lg border px-3 py-2.5"
          />
        </label>
        <label>
          <span class="mb-1 block text-xs text-slate-500">Đến ngày</span>
          <input
            v-model="filters.date_to"
            type="date"
            :min="filters.date_from || undefined"
            class="w-full rounded-lg border px-3 py-2.5"
          />
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">Loại hóa đơn</span>
          <select
            v-model="filters.status"
            class="w-full rounded-lg border bg-white px-3 py-2.5"
          >
            <option value="">Tất cả trạng thái</option>
            <option value="debt">Còn công nợ</option>
            <option value="unpaid">Chưa thanh toán</option>
            <option value="partial">Thanh toán một phần</option>
            <option value="paid">Đã thanh toán</option>

          </select>
        </label>

        <label>
          <span class="mb-1 block text-xs text-slate-500">Thanh toán</span>
          <select
            v-model="filters.payment_status"
            class="w-full rounded-lg border bg-white px-3 py-2.5"
          >
            <option value="">Tất cả trạng thái</option>
            <option value="unpaid">Chưa thanh toán</option>
            <option value="partial">Thanh toán một phần</option>
            <option value="paid">Đã thanh toán</option>
          </select>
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

      <p v-if="message" class="m-5 rounded-lg bg-red-50 p-4 text-red-700">
        {{ message }}
      </p>

      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải danh sách hóa đơn...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã hóa đơn</th>
              <th class="px-5 py-4">Loại</th>
              <th class="px-5 py-4">Ngày lập</th>
              <th class="px-5 py-4">Khách hàng</th>
              <th class="px-5 py-4">Xe</th>
              <th class="px-5 py-4 text-right">Tổng tiền</th>
              <th class="px-5 py-4 text-right">Đã thu</th>
              <th class="px-5 py-4">Thanh toán</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="invoice in invoices"
              :key="invoice.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ invoice.code }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="invoiceStatus(invoice.status).className"
                >
                  {{ invoiceStatus(invoice.status).label }}
                </span>
              </td>

              <td class="px-5 py-4">{{ formatDate(invoice.invoice_date) }}</td>

              <td class="px-5 py-4">
                <p class="font-semibold">{{ invoice.customer?.name || 'Khách lẻ' }}</p>
                <p v-if="invoice.customer?.phone" class="text-sm text-slate-500">
                  {{ invoice.customer.phone }}
                </p>
              </td>

              <td class="px-5 py-4">
                {{ invoice.vehicle?.license_plate || '—' }}
              </td>

              <td class="px-5 py-4 text-right font-bold">
                {{ formatMoney(invoice.total_amount) }}
              </td>

              <td class="px-5 py-4 text-right font-semibold text-green-700">
                {{ formatMoney(invoice.paid_amount) }}
              </td>

              <td class="px-5 py-4">
                <span v-if="invoice.status === 'draft'" class="text-sm italic text-slate-400">
                  Chưa ghi nhận
                </span>
                <span
                  v-else
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="paymentStatus(invoice.payment_status).className"
                >
                  {{ paymentStatus(invoice.payment_status).label }}
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'invoices.show',
                    params: { branchId, id: invoice.id },
                  }"
                  class="font-medium text-blue-600 hover:underline"
                >
                  Xem chi tiết
                </RouterLink>
              </td>
            </tr>

            <tr v-if="!invoices.length">
              <td colspan="9" class="p-12 text-center text-slate-500">
                Không tìm thấy hóa đơn phù hợp.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
          <AppPagination
        v-if="!loading"
        :pagination="pagination"
        @change="loadInvoices"
      />
    </div>
  </section>
</template>
