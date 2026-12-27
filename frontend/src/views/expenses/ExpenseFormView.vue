<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBranchContextStore } from '@/stores/branchContext'
import { expenseService } from '@/services/expenseService'

const route = useRoute()
const router = useRouter()
const branchContext = useBranchContextStore()

const branchId = computed(() => route.params.branchId)
const expenseId = computed(() => route.params.id)
const isEditing = computed(() => Boolean(expenseId.value))

const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const categories = [
  'Lương nhân viên',
  'Thuê mặt bằng',
  'Điện nước',
  'Vận chuyển',
  'Sửa chữa thiết bị',
  'Chi phí khác',
]

function currentDate() {
  const date = new Date()
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 10)
}

const form = reactive({
  name: '',
  category: '',
  amount: '',
  expense_date: currentDate(),
  notes: '',
})

async function initialize() {
  if (!isEditing.value) return

  initializing.value = true
  message.value = ''

  try {
    const response = await expenseService.getById(expenseId.value)
    const expense = response.data.data

    if (
      Number(expense.branch_id) !==
      Number(branchContext.branchId)
    ) {
      throw new Error(
        'Khoản chi không thuộc cơ sở đang làm việc.',
      )
    }

    Object.assign(form, {
      name: expense.name || '',
      category: expense.category || '',
      amount: expense.amount || '',
      expense_date:
        String(expense.expense_date || '').slice(0, 10),
      notes: expense.notes || '',
    })
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      error.message ||
      'Không thể tải thông tin khoản chi.'
  } finally {
    initializing.value = false
  }
}

async function saveExpense() {
  loading.value = true
  message.value = ''
  errors.value = {}

  try {
    const data = {
      branch_id: branchContext.branchId,
      name: form.name,
      category: form.category,
      amount: Number(form.amount),
      expense_date: form.expense_date,
      notes: form.notes || null,
    }

    if (isEditing.value) {
      await expenseService.update(expenseId.value, data)
    } else {
      await expenseService.create(data)
    }

    await router.push({
      name: 'expenses',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      error.response?.data?.message ||
      'Không thể lưu khoản chi.'
  } finally {
    loading.value = false
  }
}

onMounted(initialize)
</script>
<template>
  <section>
    <div class="mb-6 flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          {{ isEditing ? 'Chỉnh sửa khoản chi' : 'Thêm khoản chi' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Ghi nhận chi phí tại {{ branchContext.branch?.name }}.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'expenses', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <div
      v-if="initializing"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải thông tin khoản chi...
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveExpense"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin khoản chi
        </h2>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Cơ sở
            </span>

            <input
              :value="branchContext.branch?.name"
              disabled
              class="w-full rounded-lg border bg-slate-100 px-4 py-3 text-slate-600"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Ngày phát sinh <span class="text-red-500">*</span>
            </span>

            <input
              v-model="form.expense_date"
              type="date"
              required
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />

            <small
              v-if="errors.expense_date"
              class="mt-1 block text-red-600"
            >
              {{ errors.expense_date[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Tên khoản chi <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.name"
              required
              placeholder="Ví dụ: Tiền điện tháng 12"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />

            <small v-if="errors.name" class="mt-1 block text-red-600">
              {{ errors.name[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Danh mục <span class="text-red-500">*</span>
            </span>

            <select
              v-model="form.category"
              required
              class="w-full rounded-lg border bg-white px-4 py-3 outline-none focus:border-amber-500"
            >
              <option value="">Chọn danh mục</option>

              <option
                v-for="category in categories"
                :key="category"
                :value="category"
              >
                {{ category }}
              </option>
            </select>

            <small
              v-if="errors.category"
              class="mt-1 block text-red-600"
            >
              {{ errors.category[0] }}
            </small>
          </label>

          <label class="col-span-2">
            <span class="mb-1.5 block text-sm font-semibold">
              Số tiền <span class="text-red-500">*</span>
            </span>

            <div class="relative">
              <input
                v-model="form.amount"
                type="number"
                min="1"
                step="1"
                required
                placeholder="Ví dụ: 500000"
                class="w-full rounded-lg border px-4 py-3 pr-16 outline-none focus:border-amber-500"
              />

              <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500">
                VNĐ
              </span>
            </div>

            <small v-if="errors.amount" class="mt-1 block text-red-600">
              {{ errors.amount[0] }}
            </small>
          </label>
        </div>
      </div>

      <div class="p-6">
        <label class="block">
          <span class="mb-1.5 block text-sm font-semibold">Ghi chú</span>

          <textarea
            v-model.trim="form.notes"
            rows="4"
            placeholder="Thông tin bổ sung về khoản chi..."
            class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
          ></textarea>
        </label>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'expenses', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
        >
          Hủy
        </RouterLink>

        <button
          type="submit"
          :disabled="loading"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu khoản chi' }}
        </button>
      </div>
    </form>
  </section>
</template>
