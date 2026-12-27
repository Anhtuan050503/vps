<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { productService } from '@/services/productService'
import { stockReceiptService } from '@/services/stockReceiptService'
import ProductSearchSelect from '@/components/ProductSearchSelect.vue'
const route = useRoute()
const router = useRouter()
const branchContext = useBranchContextStore()

const branchId = computed(() => route.params.branchId)
const products = ref([])
const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const showQuickProduct = ref(false)
const selectedItemIndex = ref(0)
const quickProductErrors = ref({})

const now = new Date()
now.setMinutes(now.getMinutes() - now.getTimezoneOffset())

function emptyItem() {
  return {
    product_id: '',
    quantity: 1,
    unit_cost: '',
  }
}

const form = reactive({
  receipt_date: now.toISOString().slice(0, 16),
  notes: '',
  items: [emptyItem()],
})

const quickProduct = reactive({
  name: '',
  unit: '',
  list_price: '',
  minimum_stock: '',
})

const totalAmount = computed(() =>
  form.items.reduce(
    (total, item) =>
      total +
      Number(item.quantity || 0) *
        Number(item.unit_cost || 0),
    0,
  ),
)

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function addItem() {
  form.items.push(emptyItem())
}

function removeItem(index) {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

function openQuickProduct(index) {
  selectedItemIndex.value = index

  Object.assign(quickProduct, {
    name: '',
    unit: '',
    list_price: '',
    minimum_stock: '',
  })

  quickProductErrors.value = {}
  showQuickProduct.value = true
}

async function loadProducts() {
  initializing.value = true

  try {
    const response = await productService.getAll({
      is_active: 1,
      per_page: 100,
    })

    products.value = response.data.data
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách sản phẩm.'
  } finally {
    initializing.value = false
  }
}

async function createQuickProduct() {
  quickProductErrors.value = {}

  try {
    const response = await productService.create({
      name: quickProduct.name,
      product_category_id: null,
      unit: quickProduct.unit,
      image: null,
      base_price: 0,
      list_price: Number(quickProduct.list_price || 0),
      minimum_stock: Number(quickProduct.minimum_stock || 0),
      description: null,
      is_active: true,
    })

    const product = response.data.data
    products.value.push(product)

    form.items[selectedItemIndex.value].product_id = product.id
    showQuickProduct.value = false
  } catch (error) {
    quickProductErrors.value =
      error.response?.data?.errors || {}

    message.value =
      error.response?.data?.message ||
      'Không thể tạo nhanh sản phẩm.'
  }
}

async function saveReceipt() {
  loading.value = true
  message.value = ''
  errors.value = {}

  try {
    const response = await stockReceiptService.create({
      branch_id: branchContext.branchId,
      receipt_date: form.receipt_date,
      notes: form.notes || null,
      items: form.items,
    })

    await router.push({
      name: 'stock-receipts.show',
      params: {
        branchId: branchId.value,
        id: response.data.data.id,
      },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      errors.value.items?.[0] ||
      error.response?.data?.message ||
      'Không thể lưu phiếu nhập kho.'
  } finally {
    loading.value = false
  }
}

onMounted(loadProducts)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Tạo phiếu nhập kho
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Nhập hàng vào {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'stock-receipts', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <form
      class="overflow-visible rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveReceipt"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin phiếu nhập
        </h2>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Cơ sở nhập kho
            </span>

            <input
              :value="branchContext.branch?.name"
              disabled
              class="w-full rounded-lg border bg-slate-100 px-4 py-3 text-slate-600"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Ngày nhập <span class="text-red-500">*</span>
            </span>

            <input
              v-model="form.receipt_date"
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
              Sản phẩm nhập kho
            </h2>
            <p class="mt-1 text-sm text-slate-500">
              Giá nhập được dùng để tính giá vốn FIFO.
            </p>
          </div>

          <button
            type="button"
            class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-700"
            @click="addItem"
          >
            + Thêm dòng
          </button>
        </div>

        <div
          v-if="initializing"
          class="mt-5 rounded-lg bg-slate-50 p-6 text-center text-slate-500"
        >
          Đang tải danh sách sản phẩm...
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
              class="text-sm font-semibold text-red-600"
              @click="removeItem(index)"
            >
              Xóa dòng
            </button>
          </div>
                    <div class="grid grid-cols-12 gap-4">
            <label class="col-span-6">
              <span class="mb-1.5 block text-sm font-semibold">
                Sản phẩm <span class="text-red-500">*</span>
              </span>

             <ProductSearchSelect
  v-model="item.product_id"
  :products="products"
  placeholder="Nhập mã hoặc tên sản phẩm..."
/>

<input
  v-model="item.product_id"
  type="text"
  required
  class="sr-only"
/>
              <p
  v-if="item.product_id"
  class="mt-2 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700"
>
  Đã chọn sản phẩm. Hãy nhập số lượng và giá nhập.
</p>


              <button
                type="button"
                class="mt-2 text-sm font-semibold text-amber-700 hover:underline"
                @click="openQuickProduct(index)"
              >
                + Tạo nhanh sản phẩm mới
              </button>
            </label>

            <label class="col-span-2">
              <span class="mb-1.5 block text-sm font-semibold">
                Số lượng *
              </span>

              <input
                v-model.number="item.quantity"
                type="number"
                min="0.001"
                step="0.001"
                required
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>

            <label class="col-span-4">
              <span class="mb-1.5 block text-sm font-semibold">
                Giá nhập mỗi đơn vị *
              </span>

              <div class="relative">
                <input
                  v-model="item.unit_cost"
                  type="number"
                  min="0"
                  step="1"
                  required
                  placeholder="Ví dụ: 90000"
                  class="w-full rounded-lg border px-4 py-3 pr-14 outline-none focus:border-amber-500"
                />

                <span
                  class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-slate-500"
                >
                  VNĐ
                </span>
              </div>
            </label>
          </div>

          <p class="mt-4 text-right font-semibold text-slate-700">
            Thành tiền:
            {{ formatMoney(Number(item.quantity || 0) * Number(item.unit_cost || 0)) }}
          </p>
        </div>
      </template>
      </div>

      <div class="p-6">
        <label class="block">
          <span class="mb-1.5 block text-sm font-semibold">Ghi chú</span>
          <textarea
            v-model.trim="form.notes"
            rows="3"
            placeholder="Ghi chú cho phiếu nhập..."
            class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
          ></textarea>
        </label>

        <div class="mt-6 rounded-xl bg-slate-950 p-5 text-right text-white">
          <p class="text-sm text-slate-400">Tổng giá trị phiếu nhập</p>
          <p class="mt-1 text-3xl font-bold text-amber-400">
            {{ formatMoney(totalAmount) }}
          </p>
        </div>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'stock-receipts', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
        >
          Hủy
        </RouterLink>

        <button
          :disabled="loading || initializing"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu phiếu nhập' }}
        </button>
      </div>
    </form>
    <div
      v-if="showQuickProduct"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4"
      @click.self="showQuickProduct = false"
    >
      <div class="w-full max-w-xl overflow-visible rounded-xl bg-white shadow-2xl">
        <div
          class="flex items-center justify-between border-b border-slate-200 px-6 py-4"
        >
          <div>
            <h2 class="text-xl font-bold text-slate-900">
              Tạo nhanh sản phẩm
            </h2>

            <p class="mt-1 text-sm text-slate-500">
              Sản phẩm mới sẽ tự động được chọn vào phiếu nhập.
            </p>
          </div>

          <button
            type="button"
            class="text-2xl text-slate-400 hover:text-slate-700"
            @click="showQuickProduct = false"
          >
            ×
          </button>
        </div>

        <div class="space-y-5 p-6">
          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Tên sản phẩm <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="quickProduct.name"
              type="text"
              placeholder="Ví dụ: Dầu nhớt Castrol 5W-30"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small
              v-if="quickProductErrors.name"
              class="mt-1 block text-red-600"
            >
              {{ quickProductErrors.name[0] }}
            </small>
          </label>

          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Đơn vị tính <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="quickProduct.unit"
              type="text"
              placeholder="Ví dụ: Cái, chai, bộ, lít..."
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small
              v-if="quickProductErrors.unit"
              class="mt-1 block text-red-600"
            >
              {{ quickProductErrors.unit[0] }}
            </small>
          </label>

          <div class="grid grid-cols-2 gap-4">
            <label>
              <span class="mb-1.5 block text-sm font-semibold text-slate-700">
                Giá niêm yết
              </span>

              <input
                v-model="quickProduct.list_price"
                type="number"
                min="0"
                step="1"
                placeholder="Ví dụ: 150000"
                class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>

            <label>
              <span class="mb-1.5 block text-sm font-semibold text-slate-700">
                Tồn tối thiểu
              </span>

              <input
                v-model="quickProduct.minimum_stock"
                type="number"
                min="0"
                step="0.001"
                placeholder="Ví dụ: 5"
                class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>
          </div>

          <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">
            Mã sản phẩm sẽ được hệ thống tự động tạo.
          </p>
        </div>

        <div
          class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4"
        >
          <button
            type="button"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold text-slate-700"
            @click="showQuickProduct = false"
          >
            Hủy
          </button>

          <button
            type="button"
            class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
            @click="createQuickProduct"
          >
            Tạo sản phẩm
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
