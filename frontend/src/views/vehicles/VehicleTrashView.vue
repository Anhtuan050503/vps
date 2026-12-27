<script setup>
import { onMounted, ref } from 'vue'
import { vehicleService } from '@/services/vehicleService'

const vehicles = ref([])
const loading = ref(false)
const message = ref('')
const isError = ref(false)

async function loadTrash() {
  loading.value = true
  message.value = ''

  try {
    const response = await vehicleService.getTrash()
    vehicles.value = response.data.data
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể tải thùng rác.'
  } finally {
    loading.value = false
  }
}

async function restoreVehicle(vehicle) {
  if (!confirm(`Khôi phục xe "${vehicle.license_plate}"?`)) return

  try {
    await vehicleService.restore(vehicle.id)
    isError.value = false
    message.value = 'Khôi phục xe thành công.'
    await loadTrash()
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể khôi phục xe.'
  }
}

onMounted(loadTrash)
</script>

<template>
  <main class="min-h-screen bg-slate-100 p-4 md:p-8">
    <section class="mx-auto max-w-6xl rounded-xl bg-white p-6 shadow">
      <h1 class="text-2xl font-bold">Thùng rác xe ô tô</h1>

      <RouterLink
        :to="{ name: 'vehicles' }"
        class="mt-2 inline-block text-blue-600"
      >
        Quay lại danh sách
      </RouterLink>

      <p
        v-if="message"
        class="my-4"
        :class="isError ? 'text-red-600' : 'text-green-700'"
      >
        {{ message }}
      </p>

      <p v-if="loading" class="mt-6">Đang tải...</p>

      <div v-else class="mt-6 overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-100">
            <tr>
              <th class="p-3">Biển số</th>
              <th class="p-3">Chủ xe</th>
              <th class="p-3">Hãng/Dòng xe</th>
              <th class="p-3">Ngày xóa</th>
              <th class="p-3">Thao tác</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="vehicle in vehicles"
              :key="vehicle.id"
              class="border-b"
            >
              <td class="p-3 font-semibold">
                {{ vehicle.license_plate }}
              </td>
              <td class="p-3">{{ vehicle.customer?.name || '—' }}</td>
              <td class="p-3">
                {{ vehicle.brand || '—' }} {{ vehicle.model || '' }}
              </td>
              <td class="p-3">{{ vehicle.deleted_at }}</td>
              <td class="p-3">
                <button
                  class="text-blue-600 hover:underline"
                  @click="restoreVehicle(vehicle)"
                >
                  Khôi phục
                </button>
              </td>
            </tr>

            <tr v-if="!vehicles.length">
              <td colspan="5" class="p-6 text-center text-slate-500">
                Thùng rác trống.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
