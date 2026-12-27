<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { customerService } from '@/services/customerService'
import { vehicleService } from '@/services/vehicleService'

const route = useRoute()
const router = useRouter()

const branchId = computed(() => route.params.branchId)
const vehicleId = computed(() => route.params.id)
const isEditing = computed(() => Boolean(vehicleId.value))

const customers = ref([])
const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const form = reactive({
  customer_id: route.query.customer_id || '',
  license_plate: '',
  brand: '',
  model: '',
  manufacture_year: '',
  color: '',
  vin: '',
  notes: '',
  is_active: true,
})

async function initialize() {
  initializing.value = true
  message.value = ''

  try {
    const customerResponse = await customerService.getAll({
      is_active: 1,
      per_page: 100,
    })

    customers.value = customerResponse.data.data

    if (isEditing.value) {
      const response = await vehicleService.getById(vehicleId.value)
      const vehicle = response.data.data

      Object.assign(form, {
        customer_id: vehicle.customer_id || '',
        license_plate: vehicle.license_plate || '',
        brand: vehicle.brand || '',
        model: vehicle.model || '',
        manufacture_year: vehicle.manufacture_year || '',
        color: vehicle.color || '',
        vin: vehicle.vin || '',
        notes: vehicle.notes || '',
        is_active: Boolean(vehicle.is_active),
      })
    }
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin xe.'
  } finally {
    initializing.value = false
  }
}

async function saveVehicle() {
  loading.value = true
  message.value = ''
  errors.value = {}

  const data = {
    customer_id: form.customer_id,
    license_plate: form.license_plate
      .trim()
      .toUpperCase()
      .replace(/\s+/g, ''),
    brand: form.brand || null,
    model: form.model || null,
    manufacture_year: form.manufacture_year || null,
    color: form.color || null,
    vin: form.vin
      ? form.vin.trim().toUpperCase()
      : null,
    notes: form.notes || null,
    is_active: form.is_active,
  }

  try {
    if (isEditing.value) {
      await vehicleService.update(vehicleId.value, data)
    } else {
      await vehicleService.create(data)
    }

    await router.push({
      name: 'vehicles',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      error.response?.data?.message ||
      'Không thể lưu thông tin xe.'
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
          {{ isEditing ? 'Chỉnh sửa thông tin xe' : 'Thêm xe ô tô' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Quản lý thông tin nhận dạng và chủ sở hữu xe.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'vehicles', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <div
      v-if="initializing"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải thông tin xe...
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveVehicle"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Chủ sở hữu và biển số
        </h2>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Khách hàng <span class="text-red-500">*</span>
            </span>

            <select
              v-model="form.customer_id"
              required
              class="w-full rounded-lg border bg-white px-4 py-3 outline-none focus:border-amber-500"
            >
              <option value="">Chọn khách hàng</option>

              <option
                v-for="customer in customers"
                :key="customer.id"
                :value="customer.id"
              >
                {{ customer.code }} - {{ customer.name }}
                {{ customer.phone ? `(${customer.phone})` : '' }}
              </option>
            </select>

            <small
              v-if="errors.customer_id"
              class="mt-1 block text-red-600"
            >
              {{ errors.customer_id[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Biển số xe <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.license_plate"
              required
              placeholder="Ví dụ: 43A12345"
              class="w-full rounded-lg border px-4 py-3 uppercase outline-none focus:border-amber-500"
            />

            <small
              v-if="errors.license_plate"
              class="mt-1 block text-red-600"
            >
              {{ errors.license_plate[0] }}
            </small>
          </label>
        </div>
      </div>

      <div class="border-b p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin xe
        </h2>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Hãng xe
            </span>
            <input
              v-model.trim="form.brand"
              placeholder="Ví dụ: Toyota"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Dòng xe
            </span>
            <input
              v-model.trim="form.model"
              placeholder="Ví dụ: Fortuner"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Năm sản xuất
            </span>
            <input
              v-model.number="form.manufacture_year"
              type="number"
              min="1886"
              :max="new Date().getFullYear() + 1"
              placeholder="Ví dụ: 2022"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold">
              Màu xe
            </span>
            <input
              v-model.trim="form.color"
              placeholder="Ví dụ: Trắng"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />
          </label>
        </div>
      </div>
      <div class="p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin bổ sung
        </h2>

        <div class="mt-5 space-y-5">
          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold">
              Số VIN
            </span>

            <input
              v-model.trim="form.vin"
              type="text"
              placeholder="Nhập số khung VIN nếu có"
              class="w-full rounded-lg border px-4 py-3 uppercase outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small
              v-if="errors.vin"
              class="mt-1 block text-red-600"
            >
              {{ errors.vin[0] }}
            </small>
          </label>

          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold">
              Ghi chú
            </span>

            <textarea
              v-model.trim="form.notes"
              rows="4"
              placeholder="Thông tin cần lưu ý về xe..."
              class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            ></textarea>
          </label>

          <label
            class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4"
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
                Cho phép lựa chọn xe này khi lập hóa đơn.
              </small>
            </span>
          </label>
        </div>
      </div>

      <div
        class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4"
      >
        <RouterLink
          :to="{ name: 'vehicles', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold text-slate-700 hover:bg-slate-100"
        >
          Hủy
        </RouterLink>

        <button
          type="submit"
          :disabled="loading"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu thông tin xe' }}
        </button>
      </div>
    </form>
  </section>
</template>
