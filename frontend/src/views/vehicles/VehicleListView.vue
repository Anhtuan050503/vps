<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { vehicleService } from '@/services/vehicleService'

const route = useRoute()
const router = useRouter()

const branchId = computed(() => route.params.branchId)
const customerId = computed(() => route.query.customer_id || '')

const vehicles = ref([])
const search = ref('')
const loading = ref(false)
const message = ref('')
const messageType = ref('error')

async function loadVehicles() {
  loading.value = true
  message.value = ''

  try {
    const response = await vehicleService.getAll({
      search: search.value || undefined,
      customer_id: customerId.value || undefined,
      per_page: 100,
    })

    vehicles.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách xe.'
  } finally {
    loading.value = false
  }
}

async function deleteVehicle(vehicle) {
  const confirmed = window.confirm(
    `Chuyển xe "${vehicle.license_plate}" vào thùng rác?`,
  )

  if (!confirmed) return

  try {
    await vehicleService.remove(vehicle.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển xe vào thùng rác.'
    await loadVehicles()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message || 'Không thể xóa xe.'
  }
}

async function clearFilters() {
  search.value = ''

  await router.replace({
    name: 'vehicles',
    params: { branchId: branchId.value },
  })

  await loadVehicles()
}

onMounted(loadVehicles)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Xe ô tô
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Quản lý xe và liên kết với khách hàng.
        </p>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{ name: 'vehicles.trash', params: { branchId } }"
          class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
        >
          Thùng rác
        </RouterLink>

        <RouterLink
          :to="{ name: 'vehicles.create', params: { branchId } }"
          class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950"
        >
          + Thêm xe
        </RouterLink>
      </div>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <div
        v-if="customerId"
        class="flex items-center justify-between border-b bg-blue-50 px-5 py-3 text-blue-700"
      >
        <span>Đang lọc xe theo một khách hàng.</span>

        <button
          type="button"
          class="font-semibold hover:underline"
          @click="clearFilters"
        >
          Xóa bộ lọc
        </button>
      </div>

      <form
        class="flex gap-3 border-b p-5"
        @submit.prevent="loadVehicles"
      >
        <input
          v-model.trim="search"
          placeholder="Tìm biển số, hãng xe, dòng xe, khách hàng..."
          class="flex-1 rounded-lg border px-4 py-2.5 outline-none focus:border-amber-500"
        />

        <button class="rounded-lg bg-slate-900 px-6 font-semibold text-white">
          Tìm kiếm
        </button>

        <button
          v-if="search || customerId"
          type="button"
          class="rounded-lg border px-5 font-semibold"
          @click="clearFilters"
        >
          Xóa lọc
        </button>
      </form>
      <p
        v-if="message"
        class="m-5 rounded-lg p-4"
        :class="
          messageType === 'success'
            ? 'bg-green-50 text-green-700'
            : 'bg-red-50 text-red-700'
        "
      >
        {{ message }}
      </p>

      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải danh sách xe...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Biển số</th>
              <th class="px-5 py-4">Khách hàng</th>
              <th class="px-5 py-4">Hãng và dòng xe</th>
              <th class="px-5 py-4">Năm sản xuất</th>
              <th class="px-5 py-4">Màu xe</th>
              <th class="px-5 py-4">Trạng thái</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="vehicle in vehicles"
              :key="vehicle.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4">
                <span
                  class="inline-block rounded-lg bg-slate-900 px-3 py-1.5 font-bold uppercase tracking-wide text-white"
                >
                  {{ vehicle.license_plate }}
                </span>

                <p
                  v-if="vehicle.vin"
                  class="mt-2 text-xs text-slate-500"
                >
                  VIN: {{ vehicle.vin }}
                </p>
              </td>

              <td class="px-5 py-4">
                <p class="font-semibold text-slate-900">
                  {{ vehicle.customer?.name || '—' }}
                </p>

                <p
                  v-if="vehicle.customer?.phone"
                  class="mt-1 text-sm text-slate-500"
                >
                  {{ vehicle.customer.phone }}
                </p>
              </td>

              <td class="px-5 py-4">
                <p class="font-semibold">
                  {{ vehicle.brand || 'Chưa cập nhật' }}
                </p>

                <p class="mt-1 text-sm text-slate-500">
                  {{ vehicle.model || 'Chưa cập nhật dòng xe' }}
                </p>
              </td>

              <td class="px-5 py-4">
                {{ vehicle.manufacture_year || '—' }}
              </td>

              <td class="px-5 py-4">
                {{ vehicle.color || '—' }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    vehicle.is_active
                      ? 'bg-green-100 text-green-700'
                      : 'bg-slate-200 text-slate-600'
                  "
                >
                  {{ vehicle.is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'vehicles.edit',
                    params: {
                      branchId,
                      id: vehicle.id,
                    },
                  }"
                  class="mr-4 font-medium text-blue-600 hover:underline"
                >
                  Sửa
                </RouterLink>

                <button
                  type="button"
                  class="font-medium text-red-600 hover:underline"
                  @click="deleteVehicle(vehicle)"
                >
                  Xóa
                </button>
              </td>
            </tr>

            <tr v-if="!vehicles.length">
              <td colspan="7" class="p-12 text-center text-slate-500">
                Không tìm thấy xe phù hợp.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
