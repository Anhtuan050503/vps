<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { productService } from '@/services/productService'
import { productCategoryService } from '@/services/productCategoryService'

const route = useRoute()
const router = useRouter()

const productId = computed(() => route.params.id)
const branchId = computed(() => route.params.branchId)
const isEditing = computed(() => Boolean(productId.value))

const categories = ref([])
const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const form = reactive({
  name: '',
  product_category_id: '',
  unit: '',
  list_price: '',
  minimum_stock: '',
  description: '',
  is_active: true,
})

async function initialize() {
  initializing.value = true
  message.value = ''

  try {
    const categoryResponse = await productCategoryService.getAll({
      is_active: 1,
      per_page: 100,
    })

    categories.value = categoryResponse.data.data

    if (isEditing.value) {
      const response = await productService.getById(productId.value)
      const product = response.data.data

      Object.assign(form, {
        name: product.name || '',
        product_category_id: product.product_category_id || '',
        unit: product.unit || '',
        list_price: product.list_price || '',
        minimum_stock: product.minimum_stock || '',
        description: product.description || '',
        is_active: Boolean(product.is_active),
      })
    }
  } catch (error) {
    message.value =
      error.response?.data?.message || 'Không thể tải dữ liệu sản phẩm.'
  } finally {
    initializing.value = false
  }
}

async function saveProduct() {
  loading.value = true
  message.value = ''
  errors.value = {}

  const data = {
    name: form.name,
    product_category_id: form.product_category_id || null,
    unit: form.unit,
    image: null,
    base_price: 0,
    list_price: Number(form.list_price || 0),
    minimum_stock: Number(form.minimum_stock || 0),
    description: form.description || null,
    is_active: form.is_active,
  }

  try {
    if (isEditing.value) {
      await productService.update(productId.value, data)
    } else {
      await productService.create(data)
    }

    await router.push({
      name: 'products',
      params: { branchId: branchId.value },
    })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}
    message.value =
      error.response?.data?.message || 'Không thể lưu sản phẩm.'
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
          {{ isEditing ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
          Mã sản phẩm được hệ thống tự động tạo sau khi lưu.
        </p>
      </div>

      <RouterLink
        :to="{ name: 'products', params: { branchId } }"
        class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-medium text-slate-700 hover:bg-slate-50"
      >
        Quay lại
      </RouterLink>
    </div>

    <div
      v-if="initializing"
      class="rounded-xl border bg-white p-8 text-center text-slate-500 shadow-sm"
    >
      Đang tải dữ liệu sản phẩm...
    </div>

    <form
      v-else
      class="overflow-hidden rounded-xl border bg-white shadow-sm"
      @submit.prevent="saveProduct"
    >
      <div
        v-if="message"
        class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
      >
        {{ message }}
      </div>

      <div class="border-b border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin chung
        </h2>

        <p class="mt-1 text-sm text-slate-500">
          Nhập tên, danh mục và đơn vị tính của sản phẩm.
        </p>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Tên sản phẩm <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.name"
              type="text"
              required
              placeholder="Ví dụ: Dầu nhớt Castrol 5W-30"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.name" class="mt-1 block text-red-600">
              {{ errors.name[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Danh mục
            </span>

            <select
              v-model="form.product_category_id"
              class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            >
              <option value="">Không chọn danh mục</option>

              <option
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Đơn vị tính <span class="text-red-500">*</span>
            </span>

            <input
              v-model.trim="form.unit"
              type="text"
              required
              placeholder="Ví dụ: Cái, chai, bộ, lít..."
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small v-if="errors.unit" class="mt-1 block text-red-600">
              {{ errors.unit[0] }}
            </small>
          </label>
        </div>
      </div>

      <div class="border-b border-slate-200 p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Giá bán và tồn kho
        </h2>

        <p class="mt-1 text-sm text-slate-500">
          Giá vốn thực tế được xác định theo từng lần nhập kho.
        </p>

        <div class="mt-5 grid grid-cols-2 gap-5">
          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Giá niêm yết
            </span>

            <div class="relative">
              <input
                v-model="form.list_price"
                type="number"
                min="0"
                step="1"
                placeholder="Ví dụ: 250000"
                class="w-full rounded-lg border border-slate-300 px-4 py-3 pr-14 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
              />

              <span
                class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-500"
              >
                VNĐ
              </span>
            </div>

            <small v-if="errors.list_price" class="mt-1 block text-red-600">
              {{ errors.list_price[0] }}
            </small>
          </label>

          <label>
            <span class="mb-1.5 block text-sm font-semibold text-slate-700">
              Mức tồn tối thiểu
            </span>

            <input
              v-model="form.minimum_stock"
              type="number"
              min="0"
              step="0.001"
              placeholder="Ví dụ: 5"
              class="w-full rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
            />

            <small
              v-if="errors.minimum_stock"
              class="mt-1 block text-red-600"
            >
              {{ errors.minimum_stock[0] }}
            </small>
          </label>
        </div>
      </div>

      <div class="p-6">
        <h2 class="text-lg font-bold text-slate-900">
          Thông tin bổ sung
        </h2>

        <label class="mt-5 block">
          <span class="mb-1.5 block text-sm font-semibold text-slate-700">
            Mô tả
          </span>

          <textarea
            v-model.trim="form.description"
            rows="4"
            placeholder="Nhập thông tin mô tả sản phẩm..."
            class="w-full resize-none rounded-lg border border-slate-300 px-4 py-3 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
          ></textarea>
        </label>

        <label
          class="mt-5 flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4"
        >
          <input
            v-model="form.is_active"
            type="checkbox"
            class="h-5 w-5 accent-amber-500"
          />

          <span>
            <span class="block font-semibold text-slate-800">
              Đang hoạt động
            </span>
            <span class="block text-sm text-slate-500">
              Sản phẩm có thể được sử dụng trong nhập kho và hóa đơn.
            </span>
          </span>
        </label>
      </div>

      <div
        class="flex justify-end gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4"
      >
        <RouterLink
          :to="{ name: 'products', params: { branchId } }"
          class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 font-semibold text-slate-700 hover:bg-slate-100"
        >
          Hủy
        </RouterLink>

        <button
          type="submit"
          :disabled="loading"
          class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 transition hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-60"
        >
          {{ loading ? 'Đang lưu...' : 'Lưu sản phẩm' }}
        </button>
      </div>
    </form>
  </section>
</template>
