<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { productCategoryService } from '@/services/productCategoryService'

const route = useRoute()
const router = useRouter()

const categoryId = computed(() => route.params.id)
const branchId = computed(() => route.params.branchId)
const isEditing = computed(() => Boolean(categoryId.value))

const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const form = reactive({
  name: '',
  description: '',
  is_active: true,
})

async function loadCategory() {
  if (!isEditing.value) return

  const response = await productCategoryService.getById(categoryId.value)
  const category = response.data.data

  Object.assign(form, {
    name: category.name || '',
    description: category.description || '',
    is_active: Boolean(category.is_active),
  })
}

async function initialize() {
  initializing.value = true

  try {
    await loadCategory()
  } catch (error) {
    message.value =
      error.response?.data?.message || 'Không thể tải danh mục.'
  } finally {
    initializing.value = false
  }
}

async function saveCategory() {
  loading.value = true
  message.value = ''
  errors.value = {}

  try {
    if (isEditing.value) {
      await productCategoryService.update(categoryId.value, form)
    } else {
      await productCategoryService.create(form)
    }

    await router.push({
      name: 'product-categories',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}
    message.value =
      error.response?.data?.message || 'Không thể lưu danh mục.'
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
          {{ isEditing ? 'Chỉnh sửa danh mục' : 'Thêm danh mục mới' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Mã danh mục được hệ thống tự động tạo sau khi lưu.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'product-categories', params: { branchId } }"
        class="rounded-lg border bg-white px-4 py-2 font-semibold text-slate-700"
      >
        Quay lại
      </RouterLink>
    </div>

    <div
      v-if="initializing"
      class="rounded-xl border bg-white p-10 text-center text-slate-500"
    >
      Đang tải dữ liệu...
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveCategory"
    >
      <p
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </p>

      <div class="p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin danh mục
        </h2>

        <div class="mt-5 space-y-5">
          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Tên danh mục <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.name"
              required
              placeholder="Ví dụ: Dầu nhớt, phụ tùng động cơ..."
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.name" class="mt-1 block text-red-600">
              {{ errors.name[0] }}
            </small>
          </label>

          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Mô tả
            </span>

            <textarea
              v-model.trim="form.description"
              rows="5"
              placeholder="Mô tả ngắn về nhóm sản phẩm..."
              class="w-full resize-none rounded-lg border border-slate-300 px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            ></textarea>
          </label>

          <label
            class="flex cursor-pointer items-center gap-3 rounded-lg border bg-slate-50 p-4"
          >
            <input
              v-model="form.is_active"
              type="checkbox"
              class="h-5 w-5 accent-amber-500"
            />

            <span>
              <strong class="block text-slate-800">Đang hoạt động</strong>
              <small class="text-slate-500">
                Cho phép sử dụng danh mục khi tạo sản phẩm.
              </small>
            </span>
          </label>
        </div>
      </div>

      <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
        <RouterLink
          :to="{ name: 'product-categories', params: { branchId } }"
          class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
        >
          Hủy
        </RouterLink>

        <button
          :disabled="loading"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu danh mục' }}
        </button>
      </div>
    </form>
  </section>
</template>
