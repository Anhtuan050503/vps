<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { invoiceService } from '@/services/invoiceService'
import { useRoute, useRouter } from 'vue-router'
const route = useRoute()
const branchId = computed(() => route.params.branchId)
const router = useRouter()
const invoice = ref(null)
const loading = ref(false)
const message = ref('')

const showPaymentForm = ref(false)
const paymentLoading = ref(false)
const paymentMessage = ref('')
const paymentErrors = ref({})

const showConfirmForm = ref(false)
const confirmLoading = ref(false)
const confirmMessage = ref('')

function localDateTime() {
  const date = new Date()
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 16)
}
async function deleteDraft() {
  const confirmed = window.confirm(
    'Bạn có chắc muốn xóa bản nháp này?',
  )

  if (!confirmed) return

  try {
    await invoiceService.deleteDraft(invoice.value.id)

    await router.push({
      name: 'invoices',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    message.value =
      error.response?.data?.errors?.invoice?.[0] ||
      error.response?.data?.message ||
      'Không thể xóa bản nháp.'
  }
}

const paymentForm = reactive({
  payment_date: localDateTime(),
  amount: '',
  method: 'cash',
  notes: '',
})

const confirmForm = reactive({
  paid_amount: '',
  payment_method: 'cash',
})

const remainingAmount = computed(() =>
  Math.max(
    Number(invoice.value?.total_amount || 0) -
      Number(invoice.value?.paid_amount || 0),
    0,
  ),
)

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
    className: 'bg-slate-100 text-slate-700',
  }
}

function paymentMethod(method) {
  return {
    cash: 'Tiền mặt',
    bank_transfer: 'Chuyển khoản',
    other: 'Khác',
  }[method] || 'Không xác định'
}

function printInvoice() {
  window.print()
}

async function loadInvoice() {
  loading.value = true
  message.value = ''

  try {
    const response = await invoiceService.getById(route.params.id)
    const data = response.data.data

    if (Number(data.branch_id) !== Number(branchId.value)) {
      throw new Error('Hóa đơn không thuộc cơ sở đang làm việc.')
    }

    invoice.value = data
  } catch (error) {
    invoice.value = null
    message.value =
      error.response?.data?.message ||
      error.message ||
      'Không thể tải hóa đơn.'
  } finally {
    loading.value = false
  }
}

function openPaymentForm() {
  paymentForm.payment_date = localDateTime()
  paymentForm.amount = remainingAmount.value
  paymentForm.method = 'cash'
  paymentForm.notes = ''
  paymentMessage.value = ''
  paymentErrors.value = {}
  showPaymentForm.value = true
}

async function submitPayment() {
  paymentLoading.value = true
  paymentMessage.value = ''
  paymentErrors.value = {}

  try {
    await invoiceService.addPayment(invoice.value.id, {
      payment_date: paymentForm.payment_date,
      amount: Number(paymentForm.amount),
      method: paymentForm.method,
      notes: paymentForm.notes || null,
    })

    showPaymentForm.value = false
    await loadInvoice()
  } catch (error) {
    paymentErrors.value = error.response?.data?.errors || {}
    paymentMessage.value =
      paymentErrors.value.amount?.[0] ||
      paymentErrors.value.invoice?.[0] ||
      error.response?.data?.message ||
      'Không thể ghi nhận thanh toán.'
  } finally {
    paymentLoading.value = false
  }
}
function openConfirmForm() {
  confirmForm.paid_amount = ''
  confirmForm.payment_method = 'cash'
  confirmMessage.value = ''
  showConfirmForm.value = true
}

async function confirmDraft() {
  confirmLoading.value = true
  confirmMessage.value = ''

  try {
    await invoiceService.confirm(invoice.value.id, {
      paid_amount: Number(confirmForm.paid_amount || 0),
      payment_method: confirmForm.payment_method,
    })

    showConfirmForm.value = false
    await loadInvoice()
  } catch (error) {
    confirmMessage.value =
      error.response?.data?.errors?.items?.[0] ||
      error.response?.data?.errors?.paid_amount?.[0] ||
      error.response?.data?.errors?.invoice?.[0] ||
      error.response?.data?.message ||
      'Không thể xác nhận bản nháp.'
  } finally {
    confirmLoading.value = false
  }
}

onMounted(loadInvoice)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between print:hidden">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Chi tiết hóa đơn
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Xem, xác nhận và in hóa đơn cho khách hàng.
        </p>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{ name: 'invoices', params: { branchId } }"
          class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
        >
          Quay lại
        </RouterLink>

        <button
          v-if="invoice?.status === 'draft'"
          type="button"
          class="rounded-lg bg-green-600 px-5 py-2.5 font-bold text-white"
          @click="openConfirmForm"
        >
          Xác nhận hóa đơn
        </button>
        <button
  v-if="invoice?.status === 'draft'"
  type="button"
  class="rounded-lg border border-red-500 px-5 py-2.5 font-bold text-red-600"
  @click="deleteDraft"
>
  Xóa bản nháp
</button>
        <RouterLink
  v-if="invoice?.status === 'draft'"
  :to="{
    name: 'invoices.edit',
    params: {
      branchId,
      id: invoice.id,
    },
  }"
  class="rounded-lg border border-blue-500 px-5 py-2.5 font-bold text-blue-600"
>
  Chỉnh sửa bản nháp
</RouterLink>

        <button
          v-if="invoice"
          type="button"
          class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950"
          @click="printInvoice"
        >
          {{ invoice.status === 'draft' ? 'In bản nháp' : 'In hóa đơn' }}
        </button>
      </div>
    </div>

    <div
      v-if="loading"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải hóa đơn...
    </div>

    <div
      v-else-if="message"
      class="rounded-xl border border-red-200 bg-red-50 p-5 text-red-700"
    >
      {{ message }}
    </div>

    <article
      v-else-if="invoice"
      class="invoice-print relative mx-auto max-w-5xl overflow-hidden rounded-xl border bg-white shadow-sm"
    >
      <div
        v-if="invoice.status === 'draft'"
        class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center overflow-hidden"
      >
        <span
          class="-rotate-45 text-8xl font-black tracking-widest text-red-500/10"
        >
          BẢN NHÁP
        </span>
      </div>

      <header
        class="border-b border-slate-200 bg-slate-950 px-6 py-4 text-white print:bg-white print:text-black"
      >
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-2xl font-black text-amber-400 print:text-black">
              NỘI THẤT Ô TÔ - TIẾN AUTO
            </h2>

            <p class="mt-1 text-sm">
              {{ invoice.branch?.address || 'Chưa cập nhật địa chỉ' }}
            </p>

            <p class="mt-1 text-sm">
              Điện thoại: {{ invoice.branch?.phone || '—' }}
            </p>
          </div>

          <div class="text-right">
            <h1 class="text-xl font-bold">
              {{ invoice.status === 'draft' ? 'BẢN NHÁP' : 'HÓA ĐƠN' }}
            </h1>

            <p class="mt-1 font-semibold text-amber-400 print:text-black">
              {{ invoice.code }}
            </p>

            <p class="mt-1 text-sm">
              Ngày: {{ formatDate(invoice.invoice_date) }}
            </p>
          </div>
        </div>
      </header>
      <div class="invoice-section border-b border-slate-200 p-5">
        <div class="grid grid-cols-2 gap-6">
          <div class="space-y-1.5">
            <p>
              <span class="text-slate-500">Khách hàng:</span>
              <strong class="ml-2">
                {{ invoice.customer?.name || 'Khách lẻ' }}
              </strong>
            </p>

            <p>
              <span class="text-slate-500">Số điện thoại:</span>
              <span class="ml-2">
                {{ invoice.customer?.phone || '—' }}
              </span>
            </p>

            <p>
              <span class="text-slate-500">Địa chỉ:</span>
              <span class="ml-2">
                {{ invoice.customer?.address || '—' }}
              </span>
            </p>
          </div>

          <div class="space-y-1.5">
            <p>
              <span class="text-slate-500">Dòng xe:</span>
              <strong class="ml-2">
                {{ invoice.vehicle?.brand || '—' }}
                {{ invoice.vehicle?.model || '' }}
              </strong>
            </p>

            <p>
              <span class="text-slate-500">Biển số:</span>
              <strong class="ml-2 uppercase">
                {{ invoice.vehicle?.license_plate || '—' }}
              </strong>
            </p>

            <p>
              <span class="text-slate-500">Thanh toán:</span>

              <span
                class="ml-2 rounded-full px-2 py-0.5 text-xs font-semibold print:border print:border-slate-400 print:bg-white print:text-black"
                :class="paymentStatus(invoice.payment_status).className"
              >
                {{ paymentStatus(invoice.payment_status).label }}
              </span>
            </p>
          </div>
        </div>

        <p class="mt-4 text-sm leading-6 text-slate-600">
          Trân trọng cảm ơn quý khách đã quan tâm đến sản phẩm và dịch vụ
          của chúng tôi. TIẾN AUTO xin gửi thông tin chi tiết như sau:
        </p>
      </div>

      <div class="invoice-section p-5">
        <table class="w-full table-fixed border-collapse text-left">
          <thead>
            <tr class="bg-slate-100 text-xs uppercase print:bg-white">
              <th class="w-[5%] border p-2 text-center">STT</th>
              <th class="w-[27%] border p-2">Tên sản phẩm/Dịch vụ</th>
              <th class="w-[11%] border p-2 text-center">Bảo hành</th>
              <th class="w-[8%] border p-2 text-center">ĐVT</th>
              <th class="w-[8%] border p-2 text-right">SL</th>
              <th class="w-[14%] border p-2 text-right">Đơn giá</th>
              <th class="w-[16%] border p-2 text-right">Thành tiền</th>
              <th class="w-[11%] border p-2">Ghi chú</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="(item, index) in invoice.items"
              :key="item.id"
            >
              <td class="border p-2 text-center">
                {{ index + 1 }}
              </td>

              <td class="border p-2">
                <p class="font-semibold">{{ item.description }}</p>

                <p
                  v-if="item.product?.sku"
                  class="mt-0.5 text-xs text-slate-500"
                >
                  {{ item.product.sku }}
                </p>
              </td>

              <td class="border p-2 text-center">
                {{
                  item.warranty_months
                    ? `${item.warranty_months} tháng`
                    : '—'
                }}
              </td>

              <td class="border p-2 text-center">
                {{
                  item.item_type === 'product'
                    ? item.product?.unit || '—'
                    : 'Lần'
                }}
              </td>

              <td class="border p-2 text-right">
                {{ formatQuantity(item.quantity) }}
              </td>

              <td class="border p-2 text-right">
                {{ formatMoney(item.unit_price) }}
              </td>

              <td class="border p-2 text-right font-semibold">
                {{ formatMoney(item.subtotal) }}
              </td>

              <td class="border p-2 text-sm">
                {{ item.notes || '—' }}
              </td>
            </tr>

            <tr v-if="!invoice.items?.length">
              <td colspan="8" class="border p-6 text-center">
                Hóa đơn chưa có nội dung.
              </td>
            </tr>
          </tbody>
        </table>
        <div class="mt-5 grid grid-cols-2 gap-6">
          <div>
            <p class="text-sm font-semibold text-slate-700">
              Ghi chú chung
            </p>

            <p class="mt-2 whitespace-pre-line text-sm text-slate-600">
              {{ invoice.notes || 'Không có ghi chú.' }}
            </p>

            <div class="mt-5 flex items-start gap-4">
              <img
                src="/images/qr-vietcombank.png"
                alt="QR thanh toán Vietcombank"
                class="h-32 w-32 border object-contain"
              />

              <div class="text-sm leading-6">
                <p class="font-bold text-green-700">VIETCOMBANK</p>
                <p>
                  STK:
                  <strong>9777715968</strong>
                </p>
                <p>
                  Chủ tài khoản:
                  <strong>TRAN THANH TIEN</strong>
                </p>
                <p class="mt-1 text-xs text-slate-500">
                  Quét mã QR để thanh toán.
                </p>
              </div>
            </div>
          </div>

          <div class="space-y-2">
            <div class="flex justify-between">
              <span>Tạm tính</span>
              <strong>{{ formatMoney(invoice.subtotal) }}</strong>
            </div>

            <div class="flex justify-between">
              <span>Giảm giá</span>
              <strong>
                - {{ formatMoney(invoice.discount_amount) }}
              </strong>
            </div>

            <div class="flex justify-between border-y py-3">
              <span class="font-bold">Tổng cộng</span>

              <strong class="text-xl text-amber-700 print:text-black">
                {{ formatMoney(invoice.total_amount) }}
              </strong>
            </div>

            <div class="flex justify-between">
              <span>Đã thanh toán</span>
              <strong class="text-green-700">
                {{ formatMoney(invoice.paid_amount) }}
              </strong>
            </div>

            <div class="flex justify-between">
              <span>Còn phải thu</span>
              <strong class="text-red-600">
                {{ formatMoney(remainingAmount) }}
              </strong>
            </div>

            <button
              v-if="
                invoice.status === 'completed' &&
                remainingAmount > 0
              "
              type="button"
              class="no-print mt-3 w-full rounded-lg bg-amber-500 px-4 py-2 font-bold text-slate-950"
              @click="openPaymentForm"
            >
              Ghi nhận thanh toán
            </button>
          </div>
        </div>

        <div class="mt-6 grid grid-cols-2 text-center">
          <div>
            <p class="font-semibold">Khách hàng</p>
            <p class="text-xs italic text-slate-500">
              Ký và ghi rõ họ tên
            </p>
            <div class="signature-space h-16"></div>
          </div>

          <div class="relative">
            <p class="font-semibold">
              NỘI THẤT Ô TÔ - TIẾN AUTO
            </p>
            <p class="text-xs italic text-slate-500">
              Đại diện đơn vị
            </p>

            <img
              src="/images/con-dau-tien-auto.png"
              alt="Con dấu Tiến AUTO"
              class="mx-auto mt-1 h-24 w-24 object-contain"
            />
          </div>
        </div>

        <p class="mt-4 text-center text-xs text-slate-500">
          Cảm ơn quý khách đã sử dụng sản phẩm và dịch vụ của
          TIẾN AUTO!
        </p>
      </div>
      <div
        v-if="invoice.status === 'completed'"
        class="payment-history border-t border-slate-200 p-5"
      >
        <div class="mb-4 flex items-center justify-between">
          <h3 class="text-lg font-bold text-slate-900">
            Lịch sử thanh toán
          </h3>

          <span class="text-sm text-slate-500">
            {{ invoice.payments?.length || 0 }} lần thanh toán
          </span>
        </div>

        <div
          v-if="invoice.payments?.length"
          class="overflow-hidden rounded-lg border"
        >
          <table class="w-full text-left">
            <thead class="bg-slate-50 text-sm text-slate-600">
              <tr>
                <th class="px-4 py-3">Thời gian</th>
                <th class="px-4 py-3">Phương thức</th>
                <th class="px-4 py-3">Người ghi nhận</th>
                <th class="px-4 py-3">Ghi chú</th>
                <th class="px-4 py-3 text-right">Số tiền</th>
              </tr>
            </thead>

            <tbody class="divide-y">
              <tr
                v-for="payment in invoice.payments"
                :key="payment.id"
              >
                <td class="px-4 py-3">
                  {{ formatDate(payment.payment_date) }}
                </td>

                <td class="px-4 py-3">
                  {{ paymentMethod(payment.method) }}
                </td>

                <td class="px-4 py-3">
                  {{ payment.creator?.name || '—' }}
                </td>

                <td class="px-4 py-3 text-slate-600">
                  {{ payment.notes || '—' }}
                </td>

                <td class="px-4 py-3 text-right font-bold text-green-700">
                  {{ formatMoney(payment.amount) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p
          v-else
          class="rounded-lg bg-slate-50 p-4 text-center text-slate-500"
        >
          Chưa có khoản thanh toán nào được ghi nhận.
        </p>
      </div>
    </article>

    <!-- Cửa sổ ghi nhận thanh toán -->
    <div
      v-if="showPaymentForm"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 print:hidden"
      @click.self="showPaymentForm = false"
    >
      <form
        class="w-full max-w-xl overflow-hidden rounded-xl bg-white shadow-2xl"
        @submit.prevent="submitPayment"
      >
        <header class="flex items-center justify-between border-b px-6 py-4">
          <div>
            <h2 class="text-xl font-bold">Ghi nhận thanh toán</h2>
            <p class="mt-1 text-sm text-slate-500">
              Còn phải thu: {{ formatMoney(remainingAmount) }}
            </p>
          </div>

          <button
            type="button"
            class="text-2xl text-slate-400"
            @click="showPaymentForm = false"
          >
            ×
          </button>
        </header>

        <div class="space-y-5 p-6">
          <p
            v-if="paymentMessage"
            class="rounded-lg bg-red-50 p-3 text-red-700"
          >
            {{ paymentMessage }}
          </p>

          <label class="block">
            <span class="mb-1 block font-semibold">
              Ngày thanh toán
            </span>
            <input
              v-model="paymentForm.payment_date"
              type="datetime-local"
              required
              class="w-full rounded-lg border p-3"
            />
          </label>
          <label class="block">
            <span class="mb-1 block font-semibold">
              Số tiền thanh toán
            </span>

            <div class="relative">
              <input
                v-model="paymentForm.amount"
                type="number"
                min="1"
                :max="remainingAmount"
                step="1"
                required
                class="w-full rounded-lg border p-3 pr-14"
              />

              <span
                class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-slate-500"
              >
                VNĐ
              </span>
            </div>

            <small
              v-if="paymentErrors.amount"
              class="mt-1 block text-red-600"
            >
              {{ paymentErrors.amount[0] }}
            </small>
          </label>

          <label class="block">
            <span class="mb-1 block font-semibold">
              Phương thức
            </span>

            <select
              v-model="paymentForm.method"
              required
              class="w-full rounded-lg border bg-white p-3"
            >
              <option value="cash">Tiền mặt</option>
              <option value="bank_transfer">Chuyển khoản</option>
              <option value="other">Khác</option>
            </select>
          </label>

          <label class="block">
            <span class="mb-1 block font-semibold">Ghi chú</span>

            <textarea
              v-model.trim="paymentForm.notes"
              rows="3"
              class="w-full resize-none rounded-lg border p-3"
            ></textarea>
          </label>
        </div>

        <footer class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
          <button
            type="button"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
            @click="showPaymentForm = false"
          >
            Hủy
          </button>

          <button
            type="submit"
            :disabled="paymentLoading"
            class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 disabled:opacity-60"
          >
            {{ paymentLoading ? 'Đang ghi nhận...' : 'Xác nhận thanh toán' }}
          </button>
        </footer>
      </form>
    </div>

    <!-- Cửa sổ xác nhận bản nháp -->
    <div
      v-if="showConfirmForm"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 print:hidden"
      @click.self="showConfirmForm = false"
    >
      <form
        class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl"
        @submit.prevent="confirmDraft"
      >
        <header class="border-b px-6 py-4">
          <h2 class="text-xl font-bold">Xác nhận hóa đơn</h2>
          <p class="mt-1 text-sm text-slate-500">
            Hệ thống sẽ trừ kho FIFO và ghi nhận doanh thu.
          </p>
        </header>

        <div class="space-y-5 p-6">
          <p
            v-if="confirmMessage"
            class="rounded-lg bg-red-50 p-3 text-red-700"
          >
            {{ confirmMessage }}
          </p>

          <div class="rounded-lg bg-amber-50 p-4">
            <p class="text-sm text-amber-800">Tổng hóa đơn</p>
            <p class="mt-1 text-2xl font-bold text-amber-800">
              {{ formatMoney(invoice.total_amount) }}
            </p>
          </div>

          <label class="block">
            <span class="mb-1 block font-semibold">
              Thanh toán ban đầu
            </span>

            <input
              v-model="confirmForm.paid_amount"
              type="number"
              min="0"
              :max="invoice.total_amount"
              step="1"
              class="w-full rounded-lg border p-3"
            />
          </label>

          <label class="block">
            <span class="mb-1 block font-semibold">Phương thức</span>

            <select
              v-model="confirmForm.payment_method"
              class="w-full rounded-lg border bg-white p-3"
            >
              <option value="cash">Tiền mặt</option>
              <option value="bank_transfer">Chuyển khoản</option>
              <option value="other">Khác</option>
            </select>
          </label>
        </div>

        <footer class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
          <button
            type="button"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
            @click="showConfirmForm = false"
          >
            Hủy
          </button>

          <button
            type="submit"
            :disabled="confirmLoading"
            class="rounded-lg bg-green-600 px-5 py-2.5 font-bold text-white disabled:opacity-60"
          >
            {{ confirmLoading ? 'Đang xác nhận...' : 'Xác nhận hóa đơn' }}
          </button>
        </footer>
      </form>
    </div>
  </section>
</template>
