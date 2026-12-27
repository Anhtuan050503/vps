<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { productService } from '@/services/productService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const products = ref([])
const loading = ref(false)
const message = ref('')
const messageType = ref('success')

async function loadTrash() {
  loading.value = true
  message.value = ''

  try {
    const response = await productService.getTrash()
    products.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message || 'Không thể tải thùng rác.'
  } finally {
    loading.value = false
  }
}

async function restoreProduct(product) {
  if (!confirm(`Khôi phục sản phẩm "${product.name}"?`)) return

  try {
    await productService.restore(product.id)
    messageType.value = 'success'
    message.value = 'Khôi phục sản phẩm thành công.'
    await loadTrash()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message || 'Không thể khôi phục sản phẩm.'
  }
}

async function permanentlyDelete(product) {
  if (!confirm(`Xóa vĩnh viễn sản phẩm "${product.name}"?`)) return

  try {
    await productService.forceDelete(product.id)
    messageType.value = 'success'
    message.value = 'Đã xóa vĩnh viễn sản phẩm.'
    await loadTrash()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa vĩnh viễn sản phẩm đã phát sinh giao dịch.'
  }
}

onMounted(loadTrash)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Thùng rác sản phẩm
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Khôi phục hoặc xóa vĩnh viễn sản phẩm.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'products', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <p
        v-if="message"
        class="m-5 rounded-lg p-3"
        :class="messageType === 'error'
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
            <th class="px-5 py-4">Tên sản phẩm</th>
            <th class="px-5 py-4">Danh mục</th>
            <th class="px-5 py-4">Ngày xóa</th>
            <th class="px-5 py-4 text-right">Thao tác</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <tr v-for="product in products" :key="product.id">
            <td class="px-5 py-4 font-semibold text-amber-700">
              {{ product.sku }}
            </td>
            <td class="px-5 py-4 font-semibold">{{ product.name }}</td>
            <td class="px-5 py-4">
              {{ product.category?.name || 'Chưa phân loại' }}
            </td>
            <td class="px-5 py-4">{{ product.deleted_at }}</td>
            <td class="px-5 py-4 text-right">
              <button
                class="mr-4 font-medium text-blue-600"
                @click="restoreProduct(product)"
              >
                Khôi phục
              </button>
              <button
                class="font-medium text-red-600"
                @click="permanentlyDelete(product)"
              >
                Xóa vĩnh viễn
              </button>
            </td>
          </tr>

          <tr v-if="!products.length">
            <td colspan="5" class="p-12 text-center text-slate-500">
              Thùng rác đang trống.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
