<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { productCategoryService } from '@/services/productCategoryService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const categories = ref([])
const loading = ref(false)
const message = ref('')
const isError = ref(false)

async function loadTrash() {
  loading.value = true
  message.value = ''

  try {
    const response = await productCategoryService.getTrash()
    categories.value = response.data.data
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể tải thùng rác.'
  } finally {
    loading.value = false
  }
}

async function restoreCategory(category) {
  if (!confirm(`Khôi phục danh mục "${category.name}"?`)) return

  try {
    await productCategoryService.restore(category.id)
    isError.value = false
    message.value = 'Khôi phục danh mục thành công.'
    await loadTrash()
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message || 'Không thể khôi phục danh mục.'
  }
}

async function permanentlyDelete(category) {
  if (!confirm(`Xóa vĩnh viễn danh mục "${category.name}"?`)) return

  try {
    await productCategoryService.forceDelete(category.id)
    isError.value = false
    message.value = 'Đã xóa vĩnh viễn danh mục.'
    await loadTrash()
  } catch (error) {
    isError.value = true
    message.value =
      error.response?.data?.message ||
      'Không thể xóa danh mục đã phát sinh dữ liệu.'
  }
}

onMounted(loadTrash)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Thùng rác danh mục
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Khôi phục hoặc xóa vĩnh viễn danh mục sản phẩm.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'product-categories', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2.5 font-semibold text-slate-700"
      >
        Quay lại danh sách
      </RouterLink>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <p
        v-if="message"
        class="m-5 rounded-lg p-3"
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
            <th class="px-5 py-4">Tên danh mục</th>
            <th class="px-5 py-4">Ngày xóa</th>
            <th class="px-5 py-4 text-right">Thao tác</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <tr v-for="category in categories" :key="category.id">
            <td class="px-5 py-4 font-semibold text-amber-700">
              {{ category.code }}
            </td>
            <td class="px-5 py-4 font-semibold">
              {{ category.name }}
            </td>
            <td class="px-5 py-4 text-slate-600">
              {{ category.deleted_at }}
            </td>
            <td class="px-5 py-4 text-right">
              <button
                class="mr-4 font-medium text-blue-600 hover:underline"
                @click="restoreCategory(category)"
              >
                Khôi phục
              </button>

              <button
                class="font-medium text-red-600 hover:underline"
                @click="permanentlyDelete(category)"
              >
                Xóa vĩnh viễn
              </button>
            </td>
          </tr>

          <tr v-if="!categories.length">
            <td colspan="4" class="p-12 text-center text-slate-500">
              Thùng rác đang trống.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
