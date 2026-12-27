<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { customerService } from '@/services/customerService'

const route = useRoute()
const router = useRouter()

const branchId = computed(() => route.params.branchId)
const customerId = computed(() => route.params.id)
const isEditing = computed(() => Boolean(customerId.value))

const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const form = reactive({
  name: '',
  phone: '',
  email: '',
  address: '',
  notes: '',
  is_active: true,
})

async function loadCustomer() {
  if (!isEditing.value) return

  const response = await customerService.getById(customerId.value)
  const customer = response.data.data

  Object.assign(form, {
    name: customer.name || '',
    phone: customer.phone || '',
    email: customer.email || '',
    address: customer.address || '',
    notes: customer.notes || '',
    is_active: Boolean(customer.is_active),
  })
}

async function initialize() {
  initializing.value = true
  message.value = ''

  try {
    await loadCustomer()
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin khách hàng.'
  } finally {
    initializing.value = false
  }
}

async function saveCustomer() {
  loading.value = true
  message.value = ''
  errors.value = {}

  try {
    const data = {
      name: form.name,
      phone: form.phone || null,
      email: form.email || null,
      address: form.address || null,
      notes: form.notes || null,
      is_active: form.is_active,
    }

    if (isEditing.value) {
      await customerService.update(customerId.value, data)
    } else {
      await customerService.create(data)
    }

    await router.push({
      name: 'customers',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      error.response?.data?.message ||
      'Không thể lưu thông tin khách hàng.'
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
          {{ isEditing ? 'Chỉnh sửa khách hàng' : 'Thêm khách hàng mới' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Mã khách hàng được hệ thống tự động tạo sau khi lưu.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'customers', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <div
      v-if="initializing"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải thông tin khách hàng...
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveCustomer"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>
      <div class="border-b border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin liên hệ
        </h2>

        <p class="mt-1 text-sm text-slate-500">
          Số điện thoại giúp tìm nhanh khách hàng khi lập hóa đơn.
        </p>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Họ tên khách hàng <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.name"
              type="text"
              required
              placeholder="Ví dụ: Nguyễn Văn A"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.name" class="mt-1 block text-red-600">
              {{ errors.name[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Số điện thoại
            </span>

            <input
              v-model.trim="form.phone"
              type="tel"
              placeholder="Ví dụ: 0901234567"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.phone" class="mt-1 block text-red-600">
              {{ errors.phone[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Email
            </span>

            <input
              v-model.trim="form.email"
              type="email"
              placeholder="Ví dụ: khachhang@gmail.com"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.email" class="mt-1 block text-red-600">
              {{ errors.email[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Địa chỉ
            </span>

            <input
              v-model.trim="form.address"
              type="text"
              placeholder="Nhập địa chỉ khách hàng"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />
          </label>
        </div>
      </div>

      <div class="p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin bổ sung
        </h2>

        <label class="mt-5 block">
          <span class="mb-1.5 block text-sm font-semibold text-slate-700">
            Ghi chú
          </span>

          <textarea
            v-model.trim="form.notes"
            rows="4"
            placeholder="Thông tin cần lưu ý về khách hàng..."
            class="w-full resize-none rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
          ></textarea>
        </label>

        <label
          class="mt-5 flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4"
        >
          <input
            v-model="form.is_active"
            type="checkbox"
            class="h-5 w-5 accent-amber-500"
          />

          <span>
            <strong class="block text-slate-800">
              Đang hoạt động
            </strong>

            <small class="text-slate-500">
              Cho phép lựa chọn khách hàng khi tạo xe và lập hóa đơn.
            </small>
          </span>
        </label>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'customers', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold text-slate-700 hover:bg-slate-100"
        >
          Hủy
        </RouterLink>

        <button
          type="submit"
          :disabled="loading"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 hover:bg-amber-400 disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu khách hàng' }}
        </button>
      </div>
    </form>
  </section>
</template>
