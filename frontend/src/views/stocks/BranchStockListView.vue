<script setup>
import { computed, onMounted, ref } from 'vue'
import { useBranchContextStore } from '@/stores/branchContext'
import { branchStockService } from '@/services/branchStockService'

const branchContext = useBranchContextStore()

const stocks = ref([])
const search = ref('')
const loading = ref(false)
const message = ref('')

const totalProducts = computed(() => stocks.value.length)

const lowStockCount = computed(() =>
  stocks.value.filter(isLowStock).length,
)

const totalQuantity = computed(() =>
  stocks.value.reduce(
    (total, stock) => total + Number(stock.quantity || 0),
    0,
  ),
)

function isLowStock(stock) {
  return (
    Number(stock.quantity || 0) <=
    Number(stock.product?.minimum_stock || 0)
  )
}

function formatQuantity(value) {
  return Number(value || 0).toLocaleString('vi-VN', {
    maximumFractionDigits: 3,
  })
}

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

async function loadStocks() {
  if (!branchContext.branchId) return

  loading.value = true
  message.value = ''

  try {
    const response = await branchStockService.getAll({
      branch_id: branchContext.branchId,
      search: search.value || undefined,
      per_page: 100,
    })

    stocks.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải dữ liệu tồn kho.'
  } finally {
    loading.value = false
  }
}

function clearSearch() {
  search.value = ''
  loadStocks()
}

onMounted(loadStocks)
</script>
<template>
  <section>
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-slate-900">Tồn kho</h1>
      <p class="mt-1 text-sm text-slate-500">
        Theo dõi hàng hóa tại {{ branchContext.branch?.name }}.
      </p>
    </div>

    <div class="mb-6 grid grid-cols-3 gap-5">
      <article class="rounded-xl border bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Số mặt hàng</p>
        <p class="mt-2 text-2xl font-bold">{{ totalProducts }}</p>
      </article>

      <article class="rounded-xl border bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Tổng số lượng</p>
        <p class="mt-2 text-2xl font-bold text-blue-600">
          {{ formatQuantity(totalQuantity) }}
        </p>
      </article>

      <article class="rounded-xl border bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Sắp hết hàng</p>
        <p class="mt-2 text-2xl font-bold text-red-600">
          {{ lowStockCount }}
        </p>
      </article>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="flex gap-3 border-b p-5"
        @submit.prevent="loadStocks"
      >
        <input
          v-model.trim="search"
          placeholder="Tìm theo mã hoặc tên sản phẩm..."
          class="flex-1 rounded-lg border px-4 py-2.5 outline-none focus:border-amber-500"
        />

        <button class="rounded-lg bg-slate-900 px-6 font-semibold text-white">
          Tìm kiếm
        </button>

        <button
          v-if="search"
          type="button"
          class="rounded-lg border px-5 font-semibold"
          @click="clearSearch"
        >
          Xóa lọc
        </button>
      </form>

      <p
        v-if="message"
        class="m-5 rounded-lg bg-red-50 p-3 text-red-700"
      >
        {{ message }}
      </p>

      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải tồn kho...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã</th>
              <th class="px-5 py-4">Sản phẩm</th>
              <th class="px-5 py-4">Đơn vị</th>
              <th class="px-5 py-4 text-right">Tồn hiện tại</th>
              <th class="px-5 py-4 text-right">Tồn tối thiểu</th>
              <th class="px-5 py-4 text-right">Giá bán</th>
              <th class="px-5 py-4">Trạng thái</th>
            </tr>
          </thead>

          <tbody class="divide-y">
            <tr
              v-for="stock in stocks"
              :key="stock.id"
              :class="isLowStock(stock) ? 'bg-red-50/50' : 'hover:bg-slate-50'"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ stock.product?.sku }}
              </td>

              <td class="px-5 py-4 font-semibold">
                {{ stock.product?.name }}
              </td>

              <td class="px-5 py-4">{{ stock.product?.unit }}</td>

              <td class="px-5 py-4 text-right text-lg font-bold">
                {{ formatQuantity(stock.quantity) }}
              </td>

              <td class="px-5 py-4 text-right">
                {{ formatQuantity(stock.product?.minimum_stock) }}
              </td>

              <td class="px-5 py-4 text-right">
                {{ formatMoney(stock.product?.list_price) }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="isLowStock(stock)
                    ? 'bg-red-100 text-red-700'
                    : 'bg-green-100 text-green-700'"
                >
                  {{ isLowStock(stock) ? 'Sắp hết hàng' : 'Còn hàng' }}
                </span>
              </td>
            </tr>

            <tr v-if="!stocks.length">
              <td colspan="7" class="p-12 text-center text-slate-500">
                Chưa có dữ liệu tồn kho tại cơ sở này.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
