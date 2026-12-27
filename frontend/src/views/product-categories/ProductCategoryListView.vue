<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { productCategoryService } from '@/services/productCategoryService'

const route = useRoute()
const branchId = computed(() => route.params.branchId)

const categories = ref([])
const search = ref('')
const loading = ref(false)
const message = ref('')
const messageType = ref('error')

async function loadCategories() {
  loading.value = true
  message.value = ''

  try {
    const response = await productCategoryService.getAll({
      search: search.value || undefined,
      per_page: 100,
    })

    categories.value = response.data.data
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể tải danh mục sản phẩm.'
  } finally {
    loading.value = false
  }
}

async function deleteCategory(category) {
  if (!confirm(`Chuyển danh mục "${category.name}" vào thùng rác?`)) {
    return
  }

  try {
    await productCategoryService.remove(category.id)
    messageType.value = 'success'
    message.value = 'Đã chuyển danh mục vào thùng rác.'
    await loadCategories()
  } catch (error) {
    messageType.value = 'error'
    message.value =
      error.response?.data?.message ||
      'Không thể xóa danh mục sản phẩm.'
  }
}

onMounted(loadCategories)
</script>

<template>
  <section>
    <div class="mb-6 flex items-end justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          Danh mục sản phẩm
        </h1>

        <p class="mt-1 text-sm text-slate-500">
          Phân nhóm sản phẩm dùng chung trong toàn hệ thống.
        </p>
      </div>

      <div class="flex gap-3">
        <RouterLink
          :to="{
            name: 'product-categories.trash',
            params: { branchId },
          }"
          class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 font-semibold text-slate-700 hover:bg-slate-50"
        >
          Thùng rác
        </RouterLink>

        <RouterLink
          :to="{
            name: 'product-categories.create',
            params: { branchId },
          }"
          class="rounded-lg bg-amber-500 px-5 py-2.5 font-bold text-slate-950 hover:bg-amber-400"
        >
          + Thêm danh mục
        </RouterLink>
      </div>
    </div>

    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
      <form
        class="flex gap-3 border-b border-slate-200 p-5"
        @submit.prevent="loadCategories"
      >
        <input
          v-model.trim="search"
          placeholder="Tìm theo mã hoặc tên danh mục..."
          class="flex-1 rounded-lg border border-slate-300 px-4 py-2.5 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
        />

        <button
          class="rounded-lg bg-slate-900 px-6 py-2.5 font-semibold text-white hover:bg-slate-800"
        >
          Tìm kiếm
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
        Đang tải danh mục...
      </div>

      <table v-else class="w-full text-left">
        <thead class="bg-slate-50 text-sm text-slate-600">
          <tr>
            <th class="px-5 py-4">Mã</th>
            <th class="px-5 py-4">Tên danh mục</th>
            <th class="px-5 py-4">Mô tả</th>
            <th class="px-5 py-4">Trạng thái</th>
            <th class="px-5 py-4 text-right">Thao tác</th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100">
          <tr
            v-for="category in categories"
            :key="category.id"
            class="hover:bg-slate-50"
          >
            <td class="px-5 py-4 font-semibold text-amber-700">
              {{ category.code }}
            </td>

            <td class="px-5 py-4 font-semibold text-slate-900">
              {{ category.name }}
            </td>

            <td class="max-w-sm px-5 py-4 text-slate-600">
              {{ category.description || '—' }}
            </td>

            <td class="px-5 py-4">
              <span
                class="rounded-full px-3 py-1 text-xs font-semibold"
                :class="
                  category.is_active
                    ? 'bg-green-100 text-green-700'
                    : 'bg-slate-200 text-slate-600'
                "
              >
                {{ category.is_active ? 'Hoạt động' : 'Tạm ngưng' }}
              </span>
            </td>

            <td class="px-5 py-4 text-right">
              <RouterLink
                :to="{
                  name: 'product-categories.edit',
                  params: { branchId, id: category.id },
                }"
                class="mr-4 font-medium text-blue-600 hover:underline"
              >
                Sửa
              </RouterLink>

              <button
                type="button"
                class="font-medium text-red-600 hover:underline"
                @click="deleteCategory(category)"
              >
                Xóa
              </button>
            </td>
          </tr>

          <tr v-if="!categories.length">
            <td colspan="5" class="p-12 text-center text-slate-500">
              Chưa có danh mục phù hợp.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
