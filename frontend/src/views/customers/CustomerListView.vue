<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { customerService } from '@/services/customerService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const customers = ref([])
const search = ref('')
const loading = ref(false)
const message = ref('')
const messageType = ref('error')

async function loadCustomers() {
  loading.value = true
  message.value = ''

  try {
    const response = await customerService.getAll({
      search: search.value || undefined,
      per_page: 100,
    })

    customers.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách khách hàng.'
  } finally {
    loading.value = false
  }
}

async function deleteCustomer(customer) {
  const confirmed = window.confirm(
    `Chuyển khách hàng "${customer.name}" vào thùng rác?`,
  )

  if (!confirmed) return

  try {
    await customerService.remove(customer.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển khách hàng vào thùng rác.'
    await loadCustomers()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa khách hàng.'
  }
}

function clearSearch() {
  search.value = ''
  loadCustomers()
}

onMounted(loadCustomers)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Khách hàng
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Quản lý thông tin khách hàng dùng chung toàn hệ thống.
        </p>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{ name: 'customers.trash', params: { branchId } }"
          class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 font-semibold text-slate-700"
        >
          Thùng rác
        </RouterLink>

        <RouterLink
          :to="{ name: 'customers.create', params: { branchId } }"
          class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950"
        >
          + Thêm khách hàng
        </RouterLink>
      </div>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="flex gap-3 border-b border-slate-200 p-5"
        @submit.prevent="loadCustomers"
      >
        <input
          v-model.trim="search"
          placeholder="Tìm tên, mã, số điện thoại hoặc biển số xe..."
          class="flex-1 rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-amber-500"
        />

        <button
          class="rounded-lg bg-slate-900 px-6 font-semibold text-white"
        >
          Tìm kiếm
        </button>

        <button
          v-if="search"
          type="button"
          class="rounded-lg border px-5 font-semibold"
          @click="clearSearch"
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
        Đang tải danh sách khách hàng...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã</th>
              <th class="px-5 py-4">Khách hàng</th>
              <th class="px-5 py-4">Liên hệ</th>
              <th class="px-5 py-4">Địa chỉ</th>
              <th class="px-5 py-4 text-center">Số xe</th>
              <th class="px-5 py-4">Trạng thái</th>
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

              <td class="px-5 py-4">
                <p class="font-semibold text-slate-900">
                  {{ customer.name }}
                </p>

                <p
                  v-if="customer.notes"
                  class="mt-1 max-w-xs truncate text-sm text-slate-500"
                >
                  {{ customer.notes }}
                </p>
              </td>

              <td class="px-5 py-4">
                <p>{{ customer.phone || '—' }}</p>
                <p
                  v-if="customer.email"
                  class="mt-1 text-sm text-slate-500"
                >
                  {{ customer.email }}
                </p>
              </td>

              <td class="max-w-xs px-5 py-4 text-slate-600">
                {{ customer.address || '—' }}
              </td>

              <td class="px-5 py-4 text-center">
                <RouterLink
                  :to="{
                    name: 'vehicles',
                    params: { branchId },
                    query: { customer_id: customer.id },
                  }"
                  class="inline-flex min-w-9 justify-center rounded-full bg-blue-100 px-3 py-1 text-sm font-semibold text-blue-700"
                >
                  {{ customer.vehicles_count || 0 }}
                </RouterLink>
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    customer.is_active
                      ? 'bg-green-100 text-green-700'
                      : 'bg-slate-200 text-slate-600'
                  "
                >
                  {{ customer.is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'customers.edit',
                    params: {
                      branchId,
                      id: customer.id,
                    },
                  }"
                  class="mr-4 font-medium text-blue-600 hover:underline"
                >
                  Sửa
                </RouterLink>

                <button
                  type="button"
                  class="font-medium text-red-600 hover:underline"
                  @click="deleteCustomer(customer)"
                >
                  Xóa
                </button>
              </td>
            </tr>

            <tr v-if="!customers.length">
              <td colspan="7" class="p-12 text-center text-slate-500">
                Không tìm thấy khách hàng phù hợp.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>
