<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { productService } from '@/services/productService'
import AppPagination from '@/components/AppPagination.vue'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const products = ref([])
const pagination = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
})

const search = ref('')
const loading = ref(false)
const message = ref('')
const messageType = ref('error')
function clearSearch() {
  search.value = ''
  loadProducts(1)
}

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

async function loadProducts(page = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await productService.getAll({
      search: search.value || undefined,
      per_page: 15,
      page,
    })

    products.value = response.data.data

    Object.assign(pagination.value, {
      current_page: response.data.current_page,
      last_page: response.data.last_page,
      from: response.data.from || 0,
      to: response.data.to || 0,
      total: response.data.total || 0,
    })
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh sách sản phẩm.'
  } finally {
    loading.value = false
  }
}


async function deleteProduct(product) {
  const confirmed = window.confirm(
    `Chuyển sản phẩm "${product.name}" vào thùng rác?`,
  )

  if (!confirmed) return

  try {
    await productService.remove(product.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển sản phẩm vào thùng rác.'
    await loadProducts(pagination.value.current_page)
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message || 'Không thể xóa sản phẩm.'
  }
}

onMounted(loadProducts)
</script>
<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Danh sách sản phẩm
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Quản lý danh mục sản phẩm dùng chung toàn hệ thống.
        </p>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{ name: 'products.trash', params: { branchId } }"
          class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"
        >
          Thùng rác
        </RouterLink>

        <RouterLink
          :to="{ name: 'products.create', params: { branchId } }"
          class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
        >
          + Thêm sản phẩm
        </RouterLink>
      </div>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="flex gap-3 border-b border-slate-200 p-5"
        @submit.prevent="loadProducts(1)"
      >
        <input
          v-model.trim="search"
          placeholder="Tìm theo mã hoặc tên sản phẩm..."
          class="flex-1 rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
        />

        <button
          class="rounded-lg bg-slate-900 px-6 py-2.5 font-semibold text-white hover:bg-slate-800"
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
        class="m-5 rounded-lg p-3"
        :class="
          messageType === 'success'
            ? 'bg-green-50 text-green-700'
            : 'bg-red-50 text-red-700'
        "
      >
        {{ message }}
      </p>

      <div v-if="loading" class="p-10 text-center text-slate-500">
        Đang tải danh sách sản phẩm...
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50 text-sm text-slate-600">
            <tr>
              <th class="px-5 py-4">Mã</th>
              <th class="px-5 py-4">Tên sản phẩm</th>
              <th class="px-5 py-4">Danh mục</th>
              <th class="px-5 py-4">Đơn vị</th>
              <th class="px-5 py-4 text-right">Giá niêm yết</th>
              <th class="px-5 py-4">Trạng thái</th>
              <th class="px-5 py-4 text-right">Thao tác</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="product in products"
              :key="product.id"
              class="hover:bg-slate-50"
            >
              <td class="px-5 py-4 font-semibold text-amber-700">
                {{ product.sku }}
              </td>

              <td class="px-5 py-4 font-semibold text-slate-900">
                {{ product.name }}
              </td>

              <td class="px-5 py-4 text-slate-600">
                {{ product.category?.name || 'Chưa phân loại' }}
              </td>

              <td class="px-5 py-4">{{ product.unit }}</td>

              <td class="px-5 py-4 text-right font-semibold">
                {{ formatMoney(product.list_price) }}
              </td>

              <td class="px-5 py-4">
                <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="
                    product.is_active
                      ? 'bg-green-100 text-green-700'
                      : 'bg-slate-200 text-slate-600'
                  "
                >
                  {{ product.is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                </span>
              </td>

              <td class="px-5 py-4 text-right">
                <RouterLink
                  :to="{
                    name: 'products.edit',
                    params: { branchId, id: product.id },
                  }"
                  class="mr-4 font-medium text-blue-600 hover:underline"
                >
                  Sửa
                </RouterLink>

                <button
                  type="button"
                  class="font-medium text-red-600 hover:underline"
                  @click="deleteProduct(product)"
                >
                  Xóa
                </button>
              </td>
            </tr>

            <tr v-if="!products.length">
              <td colspan="7" class="p-12 text-center text-slate-500">
                Chưa có sản phẩm phù hợp.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppPagination
  v-if="!loading"
  :pagination="pagination"
  @change="loadProducts"
/>

    </div>
  </section>
</template>
