<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { branchService } from '@/services/branchService'
import { branchStockService } from '@/services/branchStockService'
import { stockTransferService } from '@/services/stockTransferService'
import StockBatchSearchSelect from '@/components/StockBatchSearchSelect.vue'

const route = useRoute()
const router = useRouter()
const branchContext = useBranchContextStore()

const branchId = computed(() => route.params.branchId)

const branches = ref([])
const stocks = ref([])
const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

function localDateTime() {
  const date = new Date()
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 16)
}

function emptyItem() {
  return {
    product_id: '',
    stock_batch_id: '',
    quantity: 1,
  }
}

const form = reactive({
  destination_branch_id: '',
  transfer_date: localDateTime(),
  notes: '',
  items: [emptyItem()],
})

const destinationBranches = computed(() =>
  branches.value.filter(
    (branch) =>
      Number(branch.id) !== Number(branchContext.branchId),
  ),
)

function addItem() {
  form.items.push(emptyItem())
}

function removeItem(index) {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

function selectBatch(item, option) {
  item.stock_batch_id = option.batch.id
  item.product_id = option.product.id
}

function selectedBatch(batchId) {
  for (const stock of stocks.value) {
    const batch = stock.product?.stock_batches?.find(
      (row) => Number(row.id) === Number(batchId),
    )

    if (batch) {
      return {
        batch,
        product: stock.product,
      }
    }
  }

  return null
}

function batchQuantity(batchId) {
  return Number(
    selectedBatch(batchId)?.batch?.remaining_quantity || 0,
  )
}

function batchUnit(batchId) {
  return selectedBatch(batchId)?.product?.unit || ''
}

function batchCost(batchId) {
  const cost = selectedBatch(batchId)?.batch?.unit_cost

  return cost === undefined
    ? '—'
    : `${Number(cost).toLocaleString('vi-VN')} ₫`
}

function formatQuantity(value) {
  return Number(value || 0).toLocaleString('vi-VN', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  })
}

function hasDuplicateBatches() {
  const ids = form.items
    .map((item) => Number(item.stock_batch_id))
    .filter(Boolean)

  return new Set(ids).size !== ids.length
}
async function initialize() {
  initializing.value = true
  message.value = ''

  try {
    const [branchResponse, stockResponse] = await Promise.all([
      branchService.getAll({
        is_active: 1,
        per_page: 100,
      }),

      branchStockService.getAll({
        branch_id: branchContext.branchId,
        per_page: 100,
      }),
    ])

    branches.value = branchResponse.data.data

    stocks.value = stockResponse.data.data.filter(
      (stock) =>
        Number(stock.quantity) > 0 &&
        stock.product?.stock_batches?.some(
          (batch) => Number(batch.remaining_quantity) > 0,
        ),
    )
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải dữ liệu chuyển kho.'
  } finally {
    initializing.value = false
  }
}

function validateItems() {
  if (!form.destination_branch_id) {
    message.value = 'Vui lòng chọn cơ sở nhận.'
    return false
  }

  if (
    Number(form.destination_branch_id) ===
    Number(branchContext.branchId)
  ) {
    message.value =
      'Cơ sở nhận phải khác cơ sở xuất.'
    return false
  }

  if (hasDuplicateBatches()) {
    message.value =
      'Một lô hàng chỉ được chọn một lần trong cùng phiếu.'
    return false
  }

  for (const item of form.items) {
    if (!item.product_id || !item.stock_batch_id) {
      message.value =
        'Vui lòng chọn đầy đủ sản phẩm và lô hàng.'
      return false
    }

    const quantity = Number(item.quantity || 0)
    const available = batchQuantity(item.stock_batch_id)

    if (quantity <= 0) {
      message.value =
        'Số lượng chuyển phải lớn hơn 0.'
      return false
    }

    if (quantity > available) {
      message.value =
        'Số lượng chuyển không được vượt tồn của lô đã chọn.'
      return false
    }
  }

  return true
}

async function saveTransfer() {
  message.value = ''
  errors.value = {}

  if (!validateItems()) return

  loading.value = true

  try {
    const response = await stockTransferService.create({
      source_branch_id: branchContext.branchId,
      destination_branch_id:
        Number(form.destination_branch_id),
      transfer_date: form.transfer_date,
      notes: form.notes || null,

      items: form.items.map((item) => ({
        product_id: Number(item.product_id),
        stock_batch_id: Number(item.stock_batch_id),
        quantity: Number(item.quantity),
      })),
    })

    await router.push({
      name: 'stock-transfers.show',
      params: {
        branchId: branchId.value,
        id: response.data.data.id,
      },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      errors.value.items?.[0] ||
      errors.value.destination_branch_id?.[0] ||
      error.response?.data?.message ||
      'Không thể lưu phiếu chuyển kho.'
  } finally {
    loading.value = false
  }
}

onMounted(initialize)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Tạo phiếu chuyển kho
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Chuyển hàng từ {{ branchContext.branch?.name }} sang cơ sở khác.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'stock-transfers', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <form
      class="overflow-visible rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveTransfer"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin chuyển kho
        </h2>

        <div class="mt-5 grid grid-cols-3 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Cơ sở xuất
            </span>

            <input
              :value="branchContext.branch?.name"
              disabled
              class="w-full rounded-lg border bg-slate-100 px-4 py-3 text-slate-600"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Cơ sở nhận <span class="text-red-500">*</span>
            </span>

            <select
              v-model="form.destination_branch_id"
              required
              class="w-full rounded-lg border bg-white px-4 py-3 outline-none focus:border-amber-500"
            >
              <option value="">Chọn cơ sở nhận</option>

              <option
                v-for="branch in destinationBranches"
                :key="branch.id"
                :value="branch.id"
              >
                {{ branch.code }} - {{ branch.name }}
              </option>
            </select>

            <small
              v-if="errors.destination_branch_id"
              class="mt-1 block text-red-600"
            >
              {{ errors.destination_branch_id[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Ngày chuyển <span class="text-red-500">*</span>
            </span>

            <input
              v-model="form.transfer_date"
              type="datetime-local"
              required
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>
        </div>
      </div>

      <div class="border-b p-6">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-lg font-bold text-slate-900">
              Sản phẩm chuyển kho
            </h2>

            <p class="mt-1 text-sm text-slate-500">
              Chọn đúng lô theo giá nhập và số lượng còn lại.
            </p>
          </div>

          <button
            type="button"
            :disabled="!stocks.length"
            class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-700 disabled:opacity-40"
            @click="addItem"
          >
            + Thêm dòng
          </button>
        </div>

        <div
          v-if="initializing"
          class="mt-5 rounded-lg bg-slate-50 p-6 text-center text-slate-500"
        >
          Đang tải các lô hàng...
        </div>

        <div
          v-else-if="!stocks.length"
          class="mt-5 rounded-lg bg-amber-50 p-5 text-amber-800"
        >
          Cơ sở hiện tại chưa có lô hàng còn tồn để chuyển.
        </div>
        <template v-else>
          <div
            v-for="(item, index) in form.items"
            :key="index"
            class="mt-5 rounded-xl border border-slate-200 p-5"
          >
            <div class="mb-4 flex items-center justify-between">
              <strong class="text-slate-700">
                Sản phẩm {{ index + 1 }}
              </strong>

              <button
                type="button"
                class="text-sm font-semibold text-red-600 hover:underline"
                @click="removeItem(index)"
              >
                Xóa dòng
              </button>
            </div>

            <div class="grid grid-cols-12 gap-4">
              <label class="col-span-8">
                <span class="mb-1.5 block text-sm font-semibold">
                  Sản phẩm và giá nhập
                  <span class="text-red-500">*</span>
                </span>

                <StockBatchSearchSelect
                  v-model="item.stock_batch_id"
                  :stocks="stocks"
                  @change="(option) => selectBatch(item, option)"
                />

                <input
                  v-model="item.stock_batch_id"
                  type="text"
                  required
                  class="sr-only"
                />

                <div
                  v-if="item.stock_batch_id"
                  class="mt-2 rounded-lg bg-orange-50 p-3 text-sm"
                >
                  <div class="flex justify-between gap-3">
                    <strong class="text-orange-700">
                      Giá nhập:
                      {{ batchCost(item.stock_batch_id) }}
                    </strong>

                    <span class="text-slate-600">
                      Còn:
                      {{
                        formatQuantity(
                          batchQuantity(item.stock_batch_id),
                        )
                      }}
                      {{ batchUnit(item.stock_batch_id) }}
                    </span>
                  </div>
                </div>
              </label>

              <label class="col-span-4">
                <span class="mb-1.5 block text-sm font-semibold">
                  Số lượng chuyển
                  <span class="text-red-500">*</span>
                </span>

                <div class="relative">
                  <input
                    v-model.number="item.quantity"
                    type="number"
                    min="0.001"
                    step="0.001"
                    :max="batchQuantity(item.stock_batch_id)"
                    required
                    class="w-full rounded-lg border px-4 py-3 pr-16 outline-none focus:border-amber-500"
                  />

                  <span
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-slate-500"
                  >
                    {{ batchUnit(item.stock_batch_id) }}
                  </span>
                </div>

                <small
                  v-if="item.stock_batch_id"
                  class="mt-1 block text-slate-500"
                >
                  Chuyển tối đa:
                  {{
                    formatQuantity(
                      batchQuantity(item.stock_batch_id),
                    )
                  }}
                  {{ batchUnit(item.stock_batch_id) }}
                </small>
              </label>
            </div>

            <p
              v-if="
                item.stock_batch_id &&
                Number(item.quantity) >
                  batchQuantity(item.stock_batch_id)
              "
              class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"
            >
              Số lượng chuyển vượt quá số lượng còn lại của lô.
            </p>
          </div>
        </template>
      </div>

      <div class="p-6">
        <label class="block">
          <span class="mb-1.5 block text-sm font-semibold">
            Ghi chú
          </span>

          <textarea
            v-model.trim="form.notes"
            rows="4"
            placeholder="Nhập nội dung chuyển kho..."
            class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
          ></textarea>
        </label>

        <div class="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
          Hệ thống sẽ trừ đúng lô tại cơ sở xuất và tạo lô mới
          có cùng giá nhập tại cơ sở nhận.
        </div>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'stock-transfers', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
        >
          Hủy
        </RouterLink>

        <button
          type="submit"
          :disabled="
            loading ||
            initializing ||
            !stocks.length ||
            !form.destination_branch_id
          "
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-50"
        >
          {{ loading ? 'Đang chuyển...' : 'Lưu phiếu chuyển' }}
        </button>
      </div>
    </form>
  </section>
</template>
