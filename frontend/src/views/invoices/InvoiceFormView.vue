<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { branchStockService } from '@/services/branchStockService'
import { customerService } from '@/services/customerService'
import { vehicleService } from '@/services/vehicleService'
import { invoiceService } from '@/services/invoiceService'
import StockBatchSearchSelect from '@/components/StockBatchSearchSelect.vue'
import CustomerSearchSelect from '@/components/CustomerSearchSelect.vue'

const route = useRoute()
const router = useRouter()
const branchContext = useBranchContextStore()

const branchId = computed(() => route.params.branchId)
const invoiceId = computed(() => route.params.id)
const isEditingDraft = computed(() => Boolean(invoiceId.value))

const customers = ref([])
const vehicles = ref([])
const stocks = ref([])
const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const showQuickCustomer = ref(false)
const customerLoading = ref(false)
const customerErrors = ref({})
const customerMessage = ref('')

const showQuickVehicle = ref(false)
const vehicleLoading = ref(false)
const vehicleMessage = ref('')
const vehicleErrors = ref({})

function localDateTime() {
  const date = new Date()
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 16)
}

function emptyItem(type = 'product') {
  return {
    item_type: type,
    product_id: '',
    stock_batch_id: '',
    description: '',
    warranty_months: '',
    quantity: 1,
    unit_price: '',
    notes: '',
  }
}

const form = reactive({
  customer_id: '',
  vehicle_id: '',
  invoice_date: localDateTime(),
  discount_amount: '',
  paid_amount: '',
  notes: '',
  items: [emptyItem()],
})

const quickCustomer = reactive({
  name: '',
  phone: '',
  email: '',
  address: '',
  notes: '',
})

const quickVehicle = reactive({
  license_plate: '',
  brand: '',
  model: '',
  manufacture_year: '',
  color: '',
})

const subtotal = computed(() =>
  form.items.reduce(
    (sum, item) =>
      sum +
      Number(item.quantity || 0) *
        Number(item.unit_price || 0),
    0,
  ),
)

const totalAmount = computed(() =>
  Math.max(
    subtotal.value - Number(form.discount_amount || 0),
    0,
  ),
)

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function addProduct() {
  form.items.push(emptyItem('product'))
}

function addService() {
  form.items.push(emptyItem('service'))
}

function removeItem(index) {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}
function selectBatch(item, option) {
  item.stock_batch_id = option.batch.id
  item.product_id = option.product.id
  item.description = option.product.name || ''
  item.unit_price = Number(option.product.list_price || 0)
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

function batchAvailableQuantity(batchId) {
  return Number(
    selectedBatch(batchId)?.batch?.remaining_quantity || 0,
  )
}

function batchUnit(batchId) {
  return selectedBatch(batchId)?.product?.unit || ''
}

function formatBatchCost(batchId) {
  const cost = selectedBatch(batchId)?.batch?.unit_cost

  return cost === undefined ? '—' : formatMoney(cost)
}

async function loadVehicles(resetSelection = true) {
  vehicles.value = []

  if (resetSelection) {
    form.vehicle_id = ''
  }

  if (!form.customer_id) return

  const response = await vehicleService.getAll({
    customer_id: form.customer_id,
    per_page: 100,
  })

  vehicles.value = response.data.data
}

async function loadDraft() {
  if (!isEditingDraft.value) return

  const response = await invoiceService.getById(invoiceId.value)
  const draft = response.data.data

  if (draft.status !== 'draft') {
    throw new Error('Chỉ bản nháp mới được chỉnh sửa.')
  }

  if (Number(draft.branch_id) !== Number(branchContext.branchId)) {
    throw new Error('Bản nháp không thuộc cơ sở đang làm việc.')
  }

  form.customer_id = draft.customer_id || ''
  form.vehicle_id = ''
  form.invoice_date = String(draft.invoice_date).slice(0, 16)
  form.discount_amount = draft.discount_amount || ''
  form.paid_amount = ''
  form.notes = draft.notes || ''

  form.items = draft.items.map((item) => ({
    item_type: item.item_type,
    product_id: item.product_id || '',
    stock_batch_id: item.stock_batch_id || '',
    description: item.description || '',
    warranty_months: item.warranty_months ?? '',
    quantity: Number(item.quantity),
    unit_price: Number(item.unit_price),
    notes: item.notes || '',
  }))

  if (draft.customer_id) {
    await loadVehicles(false)
    form.vehicle_id = draft.vehicle_id || ''
  }
}

async function initialize() {
  initializing.value = true
  message.value = ''

  try {
    const [customerResponse, stockResponse] = await Promise.all([
      customerService.getAll({
        is_active: 1,
        per_page: 100,
      }),
      branchStockService.getAll({
        branch_id: branchContext.branchId,
        per_page: 100,
      }),
    ])

    customers.value = customerResponse.data.data

    stocks.value = stockResponse.data.data.filter(
      (stock) =>
        Number(stock.quantity) > 0 &&
        stock.product?.stock_batches?.some(
          (batch) => Number(batch.remaining_quantity) > 0,
        ),
    )

    await loadDraft()
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      error.message ||
      'Không thể tải dữ liệu hóa đơn.'
  } finally {
    initializing.value = false
  }
}
function openQuickCustomer() {
  Object.assign(quickCustomer, {
    name: '',
    phone: '',
    email: '',
    address: '',
    notes: '',
  })

  customerErrors.value = {}
  customerMessage.value = ''
  showQuickCustomer.value = true
}

function clearCustomer() {
  form.customer_id = ''
  form.vehicle_id = ''
  vehicles.value = []
}

async function createQuickCustomer() {
  customerLoading.value = true
  customerErrors.value = {}
  customerMessage.value = ''

  try {
    const response = await customerService.create({
      name: quickCustomer.name,
      phone: quickCustomer.phone || null,
      email: quickCustomer.email || null,
      address: quickCustomer.address || null,
      notes: quickCustomer.notes || null,
      is_active: true,
    })

    const customer = response.data.data

    customers.value.push(customer)
    form.customer_id = customer.id
    form.vehicle_id = ''
    showQuickCustomer.value = false
  } catch (error) {
    customerErrors.value =
      error.response?.data?.errors || {}

    customerMessage.value =
      error.response?.data?.message ||
      'Không thể tạo nhanh khách hàng.'
  } finally {
    customerLoading.value = false
  }
}

function openQuickVehicle() {
  if (!form.customer_id) {
    message.value =
      'Vui lòng chọn hoặc tạo khách hàng trước khi thêm xe.'
    return
  }

  Object.assign(quickVehicle, {
    license_plate: '',
    brand: '',
    model: '',
    manufacture_year: '',
    color: '',
  })

  vehicleErrors.value = {}
  vehicleMessage.value = ''
  showQuickVehicle.value = true
}

async function createQuickVehicle() {
  vehicleLoading.value = true
  vehicleErrors.value = {}
  vehicleMessage.value = ''

  try {
    const response = await vehicleService.create({
      customer_id: form.customer_id,
      license_plate: quickVehicle.license_plate
        .trim()
        .toUpperCase()
        .replace(/\s+/g, ''),
      brand: quickVehicle.brand || null,
      model: quickVehicle.model || null,
      manufacture_year:
        quickVehicle.manufacture_year === ''
          ? null
          : Number(quickVehicle.manufacture_year),
      color: quickVehicle.color || null,
      vin: null,
      notes: null,
      is_active: true,
    })

    const vehicle = response.data.data

    vehicles.value.push(vehicle)
    form.vehicle_id = vehicle.id
    showQuickVehicle.value = false
  } catch (error) {
    vehicleErrors.value =
      error.response?.data?.errors || {}

    vehicleMessage.value =
      vehicleErrors.value.license_plate?.[0] ||
      vehicleErrors.value.customer_id?.[0] ||
      error.response?.data?.message ||
      'Không thể tạo nhanh xe.'
  } finally {
    vehicleLoading.value = false
  }
}
function hasDuplicateBatches() {
  const batchIds = form.items
    .filter((item) => item.item_type === 'product')
    .map((item) => Number(item.stock_batch_id))
    .filter(Boolean)

  return new Set(batchIds).size !== batchIds.length
}

function validateInvoice(status) {
  if (!form.items.length) {
    message.value = 'Hóa đơn phải có ít nhất một nội dung.'
    return false
  }

  if (hasDuplicateBatches()) {
    message.value =
      'Một lô hàng chỉ được chọn một lần trong cùng hóa đơn.'
    return false
  }

  for (const item of form.items) {
    const quantity = Number(item.quantity || 0)
    const unitPrice = Number(item.unit_price || 0)

    if (!String(item.description || '').trim()) {
      message.value =
        'Vui lòng nhập đầy đủ nội dung sản phẩm hoặc dịch vụ.'
      return false
    }

    if (quantity <= 0) {
      message.value = 'Số lượng phải lớn hơn 0.'
      return false
    }

    if (unitPrice < 0) {
      message.value = 'Đơn giá không được nhỏ hơn 0.'
      return false
    }

    if (item.item_type === 'product') {
      if (!item.product_id || !item.stock_batch_id) {
        message.value = 'Vui lòng chọn sản phẩm và lô hàng.'
        return false
      }

      if (
        status === 'completed' &&
        quantity > batchAvailableQuantity(item.stock_batch_id)
      ) {
        message.value =
          `Lô hàng "${item.description}" không đủ số lượng tồn.`
        return false
      }
    }

    if (
      item.warranty_months !== '' &&
      Number(item.warranty_months) < 0
    ) {
      message.value = 'Thời gian bảo hành không hợp lệ.'
      return false
    }
  }

  const discount = Number(form.discount_amount || 0)
  const paid = Number(form.paid_amount || 0)

  if (discount < 0 || discount > subtotal.value) {
    message.value =
      'Giảm giá không được nhỏ hơn 0 hoặc vượt quá tạm tính.'
    return false
  }

  if (
    status === 'completed' &&
    (paid < 0 || paid > totalAmount.value)
  ) {
    message.value =
      'Tiền thanh toán không được vượt quá tổng hóa đơn.'
    return false
  }

  return true
}

function buildItemsPayload() {
  return form.items.map((item) => ({
    item_type: item.item_type,

    product_id:
      item.item_type === 'product'
        ? Number(item.product_id)
        : null,

    stock_batch_id:
      item.item_type === 'product'
        ? Number(item.stock_batch_id)
        : null,

    description: String(item.description).trim(),

    warranty_months:
      item.warranty_months === ''
        ? null
        : Number(item.warranty_months),

    quantity: Number(item.quantity),
    unit_price: Number(item.unit_price),
    notes: item.notes?.trim() || null,
  }))
}
async function saveInvoice(status = 'completed') {
  message.value = ''
  errors.value = {}

  const saveStatus = isEditingDraft.value
    ? 'draft'
    : status

  if (!validateInvoice(saveStatus)) return

  loading.value = true

  const payload = {
    branch_id: branchContext.branchId,
    customer_id: form.customer_id
      ? Number(form.customer_id)
      : null,
    vehicle_id: form.vehicle_id
      ? Number(form.vehicle_id)
      : null,
    invoice_date: form.invoice_date,
    discount_amount: Number(form.discount_amount || 0),
    notes: form.notes?.trim() || null,
    items: buildItemsPayload(),
  }

  try {
    let response

    if (isEditingDraft.value) {
      response = await invoiceService.updateDraft(
        invoiceId.value,
        payload,
      )
    } else {
      response = await invoiceService.create({
        ...payload,
        status: saveStatus,
        paid_amount:
          saveStatus === 'completed'
            ? Number(form.paid_amount || 0)
            : 0,
      })
    }

    await router.push({
      name: 'invoices.show',
      params: {
        branchId: branchId.value,
        id: response.data.data.id,
      },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      errors.value.items?.[0] ||
      errors.value.vehicle_id?.[0] ||
      errors.value.discount_amount?.[0] ||
      errors.value.paid_amount?.[0] ||
      errors.value.invoice?.[0] ||
      error.response?.data?.message ||
      'Không thể lưu hóa đơn.'
  } finally {
    loading.value = false
  }
}

watch(
  () => form.customer_id,
  async (newCustomerId, oldCustomerId) => {
    if (initializing.value) return

    if (Number(newCustomerId) === Number(oldCustomerId)) {
      return
    }

    try {
      await loadVehicles(true)
    } catch (error) {
      message.value =
        error.response?.data?.message ||
        'Không thể tải danh sách xe của khách hàng.'
    }
  },
)

onMounted(initialize)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          {{ isEditingDraft ? 'Chỉnh sửa bản nháp' : 'Tạo hóa đơn' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Lập hóa đơn tại {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'invoices', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold"
      >
        Quay lại
      </RouterLink>
    </div>

    <form
      class="overflow-visible rounded-xl border bg-white shadow-sm"
      @submit.prevent="
        saveInvoice(isEditingDraft ? 'draft' : 'completed')
      "
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold">Thông tin hóa đơn</h2>

        <div class="mt-5 grid grid-cols-4 gap-5">
          <label>
            <span class="mb-1 block text-sm font-semibold">
              Cơ sở
            </span>

            <input
              :value="branchContext.branch?.name"
              disabled
              class="w-full rounded-lg border bg-slate-100 px-4 py-3"
            />
          </label>

          <label>
            <span class="mb-1 block text-sm font-semibold">
              Ngày lập <span class="text-red-500">*</span>
            </span>

            <input
              v-model="form.invoice_date"
              type="datetime-local"
              required
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>

          <div>
            <span class="mb-1 block text-sm font-semibold">
              Khách hàng
            </span>

            <CustomerSearchSelect
              v-model="form.customer_id"
              :customers="customers"
            />

            <div class="mt-2 flex gap-4 text-sm">
              <button
                type="button"
                class="font-semibold text-amber-700 hover:underline"
                @click="openQuickCustomer"
              >
                + Tạo nhanh khách hàng
              </button>

              <button
                v-if="form.customer_id"
                type="button"
                class="font-semibold text-slate-500 hover:underline"
                @click="clearCustomer"
              >
                Chuyển thành khách lẻ
              </button>
            </div>
          </div>

          <div>
            <span class="mb-1 block text-sm font-semibold">
              Xe ô tô
            </span>

            <select
              v-model="form.vehicle_id"
              :disabled="!form.customer_id"
              class="w-full rounded-lg border bg-white px-4 py-3 outline-none focus:border-amber-500 disabled:bg-slate-100"
            >
              <option value="">Không chọn xe</option>

              <option
                v-for="vehicle in vehicles"
                :key="vehicle.id"
                :value="vehicle.id"
              >
                {{ vehicle.license_plate }} -
                {{ vehicle.brand || '' }} {{ vehicle.model || '' }}
              </option>
            </select>

            <button
              v-if="form.customer_id"
              type="button"
              class="mt-2 text-sm font-semibold text-amber-700 hover:underline"
              @click="openQuickVehicle"
            >
              + Thêm nhanh xe cho khách hàng
            </button>
          </div>
        </div>
      </div>

      <div class="border-b p-6">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-lg font-bold">Chi tiết hóa đơn</h2>

            <p class="mt-1 text-sm text-slate-500">
              Chọn sản phẩm theo lô giá nhập hoặc thêm dịch vụ.
            </p>
          </div>

          <div class="flex gap-3">
            <button
              type="button"
              :disabled="!stocks.length"
              class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-700 disabled:opacity-40"
              @click="addProduct"
            >
              + Thêm sản phẩm
            </button>

            <button
              type="button"
              class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white"
              @click="addService"
            >
              + Thêm dịch vụ
            </button>
          </div>
        </div>

        <div
          v-if="initializing"
          class="mt-5 rounded-lg bg-slate-50 p-6 text-center"
        >
          Đang tải dữ liệu...
        </div>
        <template v-else>
          <div
            v-for="(item, index) in form.items"
            :key="index"
            class="mt-5 rounded-xl border border-slate-200 p-5"
          >
            <div class="mb-4 flex items-center justify-between">
              <span
                class="rounded-full px-3 py-1 text-xs font-bold"
                :class="
                  item.item_type === 'product'
                    ? 'bg-amber-100 text-amber-800'
                    : 'bg-blue-100 text-blue-700'
                "
              >
                {{ item.item_type === 'product' ? 'Sản phẩm' : 'Dịch vụ' }}
              </span>

              <button
                type="button"
                class="font-semibold text-red-600 hover:underline"
                @click="removeItem(index)"
              >
                Xóa dòng
              </button>
            </div>

            <div
              v-if="item.item_type === 'product'"
              class="grid grid-cols-12 gap-4"
            >
              <label class="col-span-4">
                <span class="mb-1 block text-sm font-semibold">
                  Sản phẩm và giá nhập *
                </span>

                <StockBatchSearchSelect
                  v-model="item.stock_batch_id"
                  :stocks="stocks"
                  @change="(option) => selectBatch(item, option)"
                />

                <input
                  v-model="item.stock_batch_id"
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
                      {{ formatBatchCost(item.stock_batch_id) }}
                    </strong>

                    <span>
                      Còn:
                      {{ batchAvailableQuantity(item.stock_batch_id) }}
                      {{ batchUnit(item.stock_batch_id) }}
                    </span>
                  </div>
                </div>
              </label>

              <label class="col-span-2">
                <span class="mb-1 block text-sm font-semibold">
                  Số lượng *
                </span>

                <input
                  v-model.number="item.quantity"
                  type="number"
                  min="0.001"
                  step="0.001"
                  :max="batchAvailableQuantity(item.stock_batch_id)"
                  required
                  class="w-full rounded-lg border px-4 py-3"
                />
              </label>

              <label class="col-span-3">
                <span class="mb-1 block text-sm font-semibold">
                  Giá bán *
                </span>

                <input
                  v-model.number="item.unit_price"
                  type="number"
                  min="0"
                  step="1"
                  required
                  class="w-full rounded-lg border px-4 py-3"
                />
              </label>

              <label class="col-span-3">
                <span class="mb-1 block text-sm font-semibold">
                  Bảo hành
                </span>

                <div class="relative">
                  <input
                    v-model="item.warranty_months"
                    type="number"
                    min="0"
                    max="1200"
                    placeholder="12"
                    class="w-full rounded-lg border px-4 py-3 pr-20"
                  />

                  <span
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-slate-500"
                  >
                    tháng
                  </span>
                </div>
              </label>

              <div class="col-span-6 text-sm text-slate-600">
                Sản phẩm:
                <strong>
                  {{ item.description || 'Chưa chọn sản phẩm' }}
                </strong>
              </div>

              <label class="col-span-6">
                <input
                  v-model.trim="item.notes"
                  placeholder="Ghi chú riêng cho sản phẩm..."
                  class="w-full rounded-lg border px-4 py-2.5"
                />
              </label>
            </div>
            <div v-else class="grid grid-cols-12 gap-4">
              <label class="col-span-5">
                <span class="mb-1 block text-sm font-semibold">
                  Nội dung dịch vụ *
                </span>

                <input
                  v-model.trim="item.description"
                  required
                  placeholder="Ví dụ: Công lắp đặt màn hình"
                  class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
                />
              </label>

              <label class="col-span-2">
                <span class="mb-1 block text-sm font-semibold">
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

              <label class="col-span-3">
                <span class="mb-1 block text-sm font-semibold">
                  Đơn giá *
                </span>

                <div class="relative">
                  <input
                    v-model.number="item.unit_price"
                    type="number"
                    min="0"
                    step="1"
                    required
                    class="w-full rounded-lg border px-4 py-3 pr-14 outline-none focus:border-amber-500"
                  />

                  <span
                    class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-slate-500"
                  >
                    VNĐ
                  </span>
                </div>
              </label>

              <label class="col-span-2">
                <span class="mb-1 block text-sm font-semibold">
                  Bảo hành
                </span>

                <div class="relative">
                  <input
                    v-model="item.warranty_months"
                    type="number"
                    min="0"
                    max="1200"
                    placeholder="0"
                    class="w-full rounded-lg border px-4 py-3 pr-16 outline-none focus:border-amber-500"
                  />

                  <span
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500"
                  >
                    tháng
                  </span>
                </div>
              </label>

              <label class="col-span-12">
                <span class="mb-1 block text-sm font-semibold">
                  Ghi chú dòng
                </span>

                <input
                  v-model.trim="item.notes"
                  placeholder="Thông tin bổ sung cho dịch vụ..."
                  class="w-full rounded-lg border px-4 py-2.5 outline-none focus:border-amber-500"
                />
              </label>
            </div>

            <div
              class="mt-4 flex items-center justify-end border-t border-slate-200 pt-4"
            >
              <p class="font-bold text-slate-900">
                Thành tiền:
                {{
                  formatMoney(
                    Number(item.quantity || 0) *
                      Number(item.unit_price || 0),
                  )
                }}
              </p>
            </div>
          </div>
        </template>
      </div>
      <div class="grid grid-cols-12 gap-6 p-6">
        <div class="col-span-7">
          <label class="block">
            <span class="mb-1 block text-sm font-semibold">
              Ghi chú chung
            </span>

            <textarea
              v-model.trim="form.notes"
              rows="5"
              placeholder="Thông tin sửa chữa, bảo hành hoặc lưu ý..."
              class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            ></textarea>
          </label>
        </div>

        <div class="col-span-5 rounded-xl bg-slate-50 p-5">
          <h2 class="mb-4 text-lg font-bold">Thanh toán</h2>

          <div class="mb-4 flex justify-between">
            <span>Tạm tính</span>
            <strong>{{ formatMoney(subtotal) }}</strong>
          </div>

          <label class="mb-4 block">
            <span class="mb-1 block text-sm font-semibold">
              Giảm giá
            </span>

            <input
              v-model="form.discount_amount"
              type="number"
              min="0"
              :max="subtotal"
              step="1"
              placeholder="0"
              class="w-full rounded-lg border bg-white px-4 py-3"
            />
          </label>

          <div class="mb-4 flex justify-between border-y py-4">
            <span class="font-bold">Tổng cộng</span>

            <strong class="text-2xl text-amber-700">
              {{ formatMoney(totalAmount) }}
            </strong>
          </div>

          <label v-if="!isEditingDraft" class="block">
            <span class="mb-1 block text-sm font-semibold">
              Khách thanh toán
            </span>

            <input
              v-model="form.paid_amount"
              type="number"
              min="0"
              :max="totalAmount"
              step="1"
              placeholder="0"
              class="w-full rounded-lg border bg-white px-4 py-3"
            />
          </label>

          <div
            v-if="!isEditingDraft"
            class="mt-4 flex justify-between"
          >
            <span>Còn phải thu</span>

            <strong class="text-red-600">
              {{
                formatMoney(
                  Math.max(
                    totalAmount - Number(form.paid_amount || 0),
                    0,
                  ),
                )
              }}
            </strong>
          </div>

          <p
            v-else
            class="mt-4 rounded-lg bg-blue-50 p-3 text-sm text-blue-700"
          >
            Bản nháp chưa ghi nhận thanh toán hoặc trừ kho.
          </p>
        </div>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'invoices', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
        >
          Hủy
        </RouterLink>

        <button
          v-if="!isEditingDraft"
          type="button"
          :disabled="loading || initializing"
          class="rounded-lg border border-amber-500 bg-white px-6 py-2.5 font-bold text-amber-700 disabled:opacity-50"
          @click="saveInvoice('draft')"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu bản nháp' }}
        </button>

        <button
          type="submit"
          :disabled="loading || initializing"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-50"
        >
          {{
            loading
              ? 'Đang lưu...'
              : isEditingDraft
                ? 'Cập nhật bản nháp'
                : 'Tạo hóa đơn chính thức'
          }}
        </button>
      </div>
    </form>
    <!-- Tạo nhanh khách hàng -->
    <div
      v-if="showQuickCustomer"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4"
      @click.self="showQuickCustomer = false"
    >
      <form
        class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl"
        @submit.prevent="createQuickCustomer"
      >
        <header class="flex items-center justify-between border-b px-6 py-4">
          <div>
            <h2 class="text-xl font-bold">
              Tạo nhanh khách hàng
            </h2>

            <p class="mt-1 text-sm text-slate-500">
              Khách hàng mới sẽ tự động được chọn vào hóa đơn.
            </p>
          </div>

          <button
            type="button"
            class="text-2xl text-slate-400 hover:text-slate-700"
            @click="showQuickCustomer = false"
          >
            ×
          </button>
        </header>

        <div class="p-6">
          <p
            v-if="customerMessage"
            class="mb-5 rounded-lg bg-red-50 p-3 text-red-700"
          >
            {{ customerMessage }}
          </p>

          <div class="grid grid-cols-2 gap-5">
            <label>
              <span class="mb-1 block font-semibold">
                Họ tên <span class="text-red-500">*</span>
              </span>

              <input
                v-model.trim="quickCustomer.name"
                required
                placeholder="Ví dụ: Nguyễn Văn A"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />

              <small
                v-if="customerErrors.name"
                class="mt-1 block text-red-600"
              >
                {{ customerErrors.name[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1 block font-semibold">
                Số điện thoại
              </span>

              <input
                v-model.trim="quickCustomer.phone"
                type="tel"
                placeholder="Ví dụ: 0901234567"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />

              <small
                v-if="customerErrors.phone"
                class="mt-1 block text-red-600"
              >
                {{ customerErrors.phone[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1 block font-semibold">Email</span>

              <input
                v-model.trim="quickCustomer.email"
                type="email"
                placeholder="Email khách hàng"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />

              <small
                v-if="customerErrors.email"
                class="mt-1 block text-red-600"
              >
                {{ customerErrors.email[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1 block font-semibold">Địa chỉ</span>

              <input
                v-model.trim="quickCustomer.address"
                placeholder="Địa chỉ khách hàng"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>
          </div>

          <label class="mt-5 block">
            <span class="mb-1 block font-semibold">Ghi chú</span>

            <textarea
              v-model.trim="quickCustomer.notes"
              rows="3"
              placeholder="Thông tin cần lưu ý..."
              class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            ></textarea>
          </label>
        </div>

        <footer class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
          <button
            type="button"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
            @click="showQuickCustomer = false"
          >
            Hủy
          </button>

          <button
            type="submit"
            :disabled="customerLoading"
            class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 disabled:opacity-60"
          >
            {{ customerLoading ? 'Đang tạo...' : 'Tạo khách hàng' }}
          </button>
        </footer>
      </form>
    </div>
    <!-- Tạo nhanh xe ô tô -->
    <div
      v-if="showQuickVehicle"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4"
      @click.self="showQuickVehicle = false"
    >
      <form
        class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl"
        @submit.prevent="createQuickVehicle"
      >
        <header class="flex items-center justify-between border-b px-6 py-4">
          <div>
            <h2 class="text-xl font-bold text-slate-900">
              Thêm nhanh xe ô tô
            </h2>

            <p class="mt-1 text-sm text-slate-500">
              Xe mới sẽ tự động được chọn vào hóa đơn.
            </p>
          </div>

          <button
            type="button"
            class="text-2xl text-slate-400 hover:text-slate-700"
            @click="showQuickVehicle = false"
          >
            ×
          </button>
        </header>

        <div class="p-6">
          <p
            v-if="vehicleMessage"
            class="mb-5 rounded-lg bg-red-50 p-3 text-red-700"
          >
            {{ vehicleMessage }}
          </p>

          <div class="grid grid-cols-2 gap-5">
            <label>
              <span class="mb-1 block font-semibold">
                Biển số xe <span class="text-red-500">*</span>
              </span>

              <input
                v-model.trim="quickVehicle.license_plate"
                required
                placeholder="Ví dụ: 43A50381"
                class="w-full rounded-lg border px-4 py-3 uppercase outline-none focus:border-amber-500"
              />

              <small
                v-if="vehicleErrors.license_plate"
                class="mt-1 block text-red-600"
              >
                {{ vehicleErrors.license_plate[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1 block font-semibold">Hãng xe</span>

              <input
                v-model.trim="quickVehicle.brand"
                placeholder="Ví dụ: Mitsubishi"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>

            <label>
              <span class="mb-1 block font-semibold">Dòng xe</span>

              <input
                v-model.trim="quickVehicle.model"
                placeholder="Ví dụ: Xpander"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>

            <label>
              <span class="mb-1 block font-semibold">
                Năm sản xuất
              </span>

              <input
                v-model.number="quickVehicle.manufacture_year"
                type="number"
                min="1886"
                :max="new Date().getFullYear() + 1"
                placeholder="Ví dụ: 2024"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>

            <label class="col-span-2">
              <span class="mb-1 block font-semibold">Màu xe</span>

              <input
                v-model.trim="quickVehicle.color"
                placeholder="Ví dụ: Trắng"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />
            </label>
          </div>
        </div>

        <footer class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
          <button
            type="button"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
            @click="showQuickVehicle = false"
          >
            Hủy
          </button>

          <button
            type="submit"
            :disabled="vehicleLoading"
            class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 disabled:opacity-60"
          >
            {{ vehicleLoading ? 'Đang tạo...' : 'Tạo và chọn xe' }}
          </button>
        </footer>
      </form>
    </div>
  </section>
</template>
