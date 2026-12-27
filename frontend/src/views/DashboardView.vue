<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useBranchContextStore } from '@/stores/branchContext'
import { dashboardService } from '@/services/dashboardService'

const branchContext = useBranchContextStore()
const loading = ref(false)
const message = ref('')

const filters = reactive({
  date_from: new Date(
    new Date().getFullYear(),
    new Date().getMonth(),
    1,
  ).toISOString().slice(0, 10),
  date_to: new Date().toISOString().slice(0, 10),
})

const summary = ref({
  revenue: 0,
  collected_amount: 0,
  cost_of_goods: 0,
  other_costs: 0,
  profit: 0,
  profit_margin: 0,
  receivable: 0,
  invoice_count: 0,
  unpaid_invoice_count: 0,
  low_stock_count: 0,
  unpaid_invoices: [],
  low_stocks: [],
  gross_profit: 0,

})

const statistics = computed(() => [
  {
    label: 'Doanh thu',
    value: summary.value.revenue,
    color: 'text-blue-600',
  },
  {
    label: 'Đã thu',
    value: summary.value.collected_amount,
    color: 'text-cyan-600',
  },
  {
    label: 'Công nợ',
    value: summary.value.receivable,
    color: 'text-red-600',
  },
  {
    label: 'Giá vốn hàng bán',
    value: summary.value.cost_of_goods,
    color: 'text-orange-600',
  },
  {
    label: 'Lãi gộp',
    value: summary.value.gross_profit,
    color: 'text-violet-600',
  },
  {
    label: 'Chi phí khác',
    value: summary.value.other_costs,
    color: 'text-rose-600',
  },
  {
    label: 'Lợi nhuận ròng',
    value: summary.value.profit,
    color:
      summary.value.profit >= 0
        ? 'text-emerald-600'
        : 'text-red-600',
  },
])

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}
function formatDate(value) {
  if (!value) return '—'

  return new Date(value).toLocaleDateString('vi-VN')
}

async function loadDashboard() {
  loading.value = true
  message.value = ''

  try {
    const response = await dashboardService.getSummary({
      branch_id: branchContext.branchId,
      date_from: filters.date_from,
      date_to: filters.date_to,
    })

    summary.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message || 'Không thể tải báo cáo.'
  } finally {
    loading.value = false
  }
}

onMounted(loadDashboard)
</script>

<template>
  <section>
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-slate-900">
        Tổng quan cơ sở
      </h1>
      <p class="mt-1 text-slate-500">
        Theo dõi hoạt động kinh doanh của
        {{ branchContext.branch?.name }}
      </p>
    </div>

    <form
      class="mb-6 flex items-end gap-4 rounded-xl border bg-white p-5 shadow-sm"
      @submit.prevent="loadDashboard"
    >
      <label class="flex-1">
        <span class="mb-1 block text-sm font-medium">Từ ngày</span>
        <input
          v-model="filters.date_from"
          type="date"
          class="w-full rounded-lg border border-slate-300 p-3"
        />
      </label>

      <label class="flex-1">
        <span class="mb-1 block text-sm font-medium">Đến ngày</span>
        <input
          v-model="filters.date_to"
          type="date"
          class="w-full rounded-lg border border-slate-300 p-3"
        />
      </label>

      <button
        class="rounded-lg bg-amber-500 px-6 py-3 font-semibold text-slate-950 hover:bg-amber-400"
      >
        Xem báo cáo
      </button>
    </form>
    <div class="mt-6 grid grid-cols-2 gap-6">
  <!-- Hóa đơn còn công nợ -->
  <section class="overflow-hidden rounded-xl border bg-white shadow-sm">
    <div class="flex items-center justify-between border-b px-5 py-4">
      <div>
        <h2 class="font-bold text-slate-900">
          Hóa đơn còn công nợ
        </h2>
        <p class="mt-1 text-sm text-slate-500">
          {{ summary.unpaid_invoice_count }} hóa đơn chưa thu đủ
        </p>
      </div>

      <RouterLink
        :to="{
          name: 'invoices',
          params: { branchId: branchContext.branchId },
          query: { payment_status: 'debt' },

        }"
        class="text-sm font-semibold text-blue-600"
      >
        Xem tất cả
      </RouterLink>
    </div>

    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-slate-600">
        <tr>
          <th class="px-4 py-3">Hóa đơn</th>
          <th class="px-4 py-3">Khách hàng</th>
          <th class="px-4 py-3 text-right">Còn nợ</th>
        </tr>
      </thead>

      <tbody class="divide-y">
        <tr
          v-for="invoice in summary.unpaid_invoices"
          :key="invoice.id"
        >
          <td class="px-4 py-3">
            <RouterLink
              :to="{
                name: 'invoices.show',
                params: {
                  branchId: branchContext.branchId,
                  id: invoice.id,
                },
              }"
              class="font-semibold text-amber-700"
            >
              {{ invoice.code }}
            </RouterLink>

            <p class="text-xs text-slate-500">
              {{ formatDate(invoice.invoice_date) }}
            </p>
          </td>

          <td class="px-4 py-3">
            {{ invoice.customer?.name || 'Khách lẻ' }}
          </td>

          <td class="px-4 py-3 text-right font-bold text-red-600">
            {{
              formatMoney(
                Number(invoice.total_amount) -
                Number(invoice.paid_amount),
              )
            }}
          </td>
        </tr>

        <tr v-if="!summary.unpaid_invoices?.length">
          <td colspan="3" class="p-8 text-center text-slate-500">
            Không có hóa đơn còn công nợ.
          </td>
        </tr>
      </tbody>
    </table>
  </section>

  <!-- Tồn kho thấp -->
  <section class="overflow-hidden rounded-xl border bg-white shadow-sm">
    <div class="flex items-center justify-between border-b px-5 py-4">
      <div>
        <h2 class="font-bold text-slate-900">
          Sản phẩm sắp hết hàng
        </h2>
        <p class="mt-1 text-sm text-slate-500">
          {{ summary.low_stock_count }} sản phẩm cần nhập thêm
        </p>
      </div>

      <RouterLink
        :to="{
          name: 'stocks',
          params: { branchId: branchContext.branchId },
        }"
        class="text-sm font-semibold text-blue-600"
      >
        Xem tồn kho
      </RouterLink>
    </div>

    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-slate-600">
        <tr>
          <th class="px-4 py-3">Sản phẩm</th>
          <th class="px-4 py-3 text-right">Hiện có</th>
          <th class="px-4 py-3 text-right">Tối thiểu</th>
        </tr>
      </thead>

      <tbody class="divide-y">
        <tr v-for="stock in summary.low_stocks" :key="stock.id">
          <td class="px-4 py-3">
            <p class="font-semibold">{{ stock.product?.name }}</p>
            <p class="text-xs text-slate-500">
              {{ stock.product?.sku }}
            </p>
          </td>

          <td class="px-4 py-3 text-right font-bold text-red-600">
            {{ Number(stock.quantity) }}
          </td>

          <td class="px-4 py-3 text-right">
            {{ Number(stock.product?.minimum_stock || 0) }}
          </td>
        </tr>

        <tr v-if="!summary.low_stocks?.length">
          <td colspan="3" class="p-8 text-center text-slate-500">
            Không có sản phẩm tồn kho thấp.
          </td>
        </tr>
      </tbody>
    </table>
  </section>
</div>

    <p
      v-if="message"
      class="mb-5 rounded-lg bg-red-50 p-4 text-red-700"
    >
      {{ message }}
    </p>

    <p v-if="loading" class="text-slate-500">
      Đang tải báo cáo...
    </p>

    <div v-else class="grid grid-cols-3 gap-5">
      <article
        v-for="item in statistics"
        :key="item.label"
        class="rounded-xl border bg-white p-6 shadow-sm"
      >
        <p class="text-sm font-medium text-slate-500">
          {{ item.label }}
        </p>

        <p class="mt-3 text-2xl font-bold" :class="item.color">
          {{ formatMoney(item.value) }}
        </p>
      </article>

      <article class="rounded-xl border bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-slate-500">
          Số hóa đơn
        </p>
        <p class="mt-3 text-2xl font-bold text-slate-900">
          {{ summary.invoice_count }}
        </p>
      </article>
      <article class="rounded-xl border bg-white p-6 shadow-sm">
  <p class="text-sm font-medium text-slate-500">
    Biên lợi nhuận
  </p>

  <p
    class="mt-3 text-2xl font-bold"
    :class="
      Number(summary.profit_margin || 0) >= 0
        ? 'text-emerald-600'
        : 'text-red-600'
    "
  >
    {{
      Number(summary.profit_margin || 0).toLocaleString(
        'vi-VN',
        {
          maximumFractionDigits: 2,
        },
      )
    }}%
  </p>
</article>

    </div>
  </section>
</template>
