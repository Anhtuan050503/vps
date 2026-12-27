<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { customerService } from '@/services/customerService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const customers = ref([])
const loading = ref(false)
const message = ref('')
const isError = ref(false)

async function loadTrash() {
  loading.value = true
  message.value = ''

  try {
    const response = await customerService.getTrash()
    customers.value = response.data.data
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể tải thùng rác.'
  } finally {
    loading.value = false
  }
}

async function restoreCustomer(customer) {
  if (!confirm(`Khôi phục khách hàng "${customer.name}"?`)) return

  try {
    await customerService.restore(customer.id)
    isError.value = false
    message.value = 'Khôi phục khách hàng thành công.'
    await loadTrash()
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể khôi phục khách hàng.'
  }
}

onMounted(loadTrash)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Thùng rác khách hàng
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Khôi phục các khách hàng đã xóa.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'customers', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <p
        v-if="message"
        class="m-5 rounded-lg p-4"
        :class="isError
          ? 'bg-red-50 text-red-700'
          : 'bg-green-50 text-green-700'"
      >
        {{ message }}
      </p>

      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải dữ liệu...
      </div>

      <table v-else class="w-full text-left">
        <thead class="bg-slate-50 text-sm text-slate-600">
          <tr>
            <th class="px-5 py-4">Mã</th>
            <th class="px-5 py-4">Khách hàng</th>
            <th class="px-5 py-4">Điện thoại</th>
            <th class="px-5 py-4">Địa chỉ</th>
            <th class="px-5 py-4">Ngày xóa</th>
            <th class="px-5 py-4 text-right">Thao tác</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <tr
            v-for="customer in customers"
            :key="customer.id"
            class="hover:bg-slate-50"
          >
            <td class="px-5 py-4 font-semibold text-amber-700">
              {{ customer.code }}
            </td>
            <td class="px-5 py-4 font-semibold">{{ customer.name }}</td>
            <td class="px-5 py-4">{{ customer.phone || '—' }}</td>
            <td class="px-5 py-4">{{ customer.address || '—' }}</td>
            <td class="px-5 py-4 text-slate-600">
              {{ customer.deleted_at }}
            </td>
            <td class="px-5 py-4 text-right">
              <button
                class="font-semibold text-blue-600 hover:underline"
                @click="restoreCustomer(customer)"
              >
                Khôi phục
              </button>
            </td>
          </tr>

          <tr v-if="!customers.length">
            <td colspan="6" class="p-12 text-center text-slate-500">
              Thùng rác khách hàng đang trống.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
