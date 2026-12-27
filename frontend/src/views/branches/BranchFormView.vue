<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { branchService } from '@/services/branchService'

const route = useRoute()
const router = useRouter()

const branchId = computed(() => route.params.id)
const isEditing = computed(() => Boolean(branchId.value))

const loading = ref(false)
const initializing = ref(false)
const message = ref('')
const errors = ref({})

const form = reactive({
  name: '',
  phone: '',
  email: '',
  address: '',
  notes: '',
  is_active: true,
})

async function initialize() {
  if (!isEditing.value) return

  initializing.value = true

  try {
    const response = await branchService.getById(branchId.value)
    const branch = response.data.data

    Object.assign(form, {
      name: branch.name || '',
      phone: branch.phone || '',
      email: branch.email || '',
      address: branch.address || '',
      notes: branch.notes || '',
      is_active: Boolean(branch.is_active),
    })
  } catch (error) {
    message.value =
      error.response?.data?.message ||
      'Không thể tải thông tin cơ sở.'
  } finally {
    initializing.value = false
  }
}

async function saveBranch() {
  loading.value = true
  message.value = ''
  errors.value = {}

  try {
    const data = {
      name: form.name,
      phone: form.phone || null,
      email: form.email || null,
      address: form.address || null,
      notes: form.notes || null,
      is_active: form.is_active,
    }

    if (isEditing.value) {
      await branchService.update(branchId.value, data)
    } else {
      await branchService.create(data)
    }

    await router.push({ name: 'branches' })
  } catch (error) {
    errors.value = error.response?.data?.errors || {}

    message.value =
      error.response?.data?.message ||
      'Không thể lưu thông tin cơ sở.'
  } finally {
    loading.value = false
  }
}

onMounted(initialize)
</script>

<template>
  <main class="min-h-screen bg-slate-100">
    <header
      class="flex h-20 items-center justify-between bg-slate-950 px-10"
    >
      <div class="flex items-center gap-4">
        <img
          src="/logo-tien-auto.png"
          alt="Tiến AUTO"
          class="h-14 w-28 object-contain"
        />

        <div>
          <h1 class="text-xl font-black text-white">TIẾN AUTO</h1>
          <p class="text-sm text-slate-400">Quản trị hệ thống</p>
        </div>
      </div>

      <RouterLink
        :to="{ name: 'branches' }"
        class="rounded-lg border border-amber-500 px-4 py-2 font-semibold text-amber-400 hover:bg-amber-500 hover:text-slate-950"
      >
        Quay lại danh sách
      </RouterLink>
    </header>

    <section class="mx-auto max-w-4xl p-10">
      <div class="mb-6">
        <h2 class="text-2xl font-bold text-slate-900">
          {{ isEditing ? 'Chỉnh sửa cơ sở' : 'Thêm cơ sở mới' }}
        </h2>

        <p class="mt-1 text-sm text-slate-500">
          Mã cơ sở sẽ được hệ thống tự động tạo sau khi lưu.
        </p>
      </div>

      <div
        v-if="initializing"
        class="rounded-xl border bg-white p-10 text-center text-slate-500"
      >
        Đang tải thông tin cơ sở...
      </div>
      <form
        v-else
        class="overflow-hidden rounded-xl border bg-white shadow-sm"
        @submit.prevent="saveBranch"
      >
        <p
          v-if="message"
          class="border-b border-red-200 bg-red-50 px-6 py-4 text-red-700"
        >
          {{ message }}
        </p>

        <div class="border-b border-slate-200 p-6">
          <h3 class="text-lg font-bold text-slate-900">
            Thông tin cơ sở
          </h3>

          <div class="mt-5 grid grid-cols-2 gap-5">
            <label class="col-span-2">
              <span class="mb-1.5 block text-sm font-semibold">
                Tên cơ sở <span class="text-red-500">*</span>
              </span>

              <input
                v-model.trim="form.name"
                required
                placeholder="Ví dụ: Tiến AUTO - Cơ sở Hải Châu"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100"
              />

              <small v-if="errors.name" class="mt-1 block text-red-600">
                {{ errors.name[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1.5 block text-sm font-semibold">
                Số điện thoại
              </span>

              <input
                v-model.trim="form.phone"
                type="tel"
                placeholder="Ví dụ: 0777751968"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />

              <small v-if="errors.phone" class="mt-1 block text-red-600">
                {{ errors.phone[0] }}
              </small>
            </label>

            <label>
              <span class="mb-1.5 block text-sm font-semibold">
                Email
              </span>

              <input
                v-model.trim="form.email"
                type="email"
                placeholder="Ví dụ: tienauto@gmail.com"
                class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
              />

              <small v-if="errors.email" class="mt-1 block text-red-600">
                {{ errors.email[0] }}
              </small>
            </label>
          </div>
        </div>

        <div class="p-6">
          <label class="block">
            <span class="mb-1.5 block text-sm font-semibold">
              Địa chỉ
            </span>

            <input
              v-model.trim="form.address"
              placeholder="Ví dụ: 57 đường 2 Tháng 9, Đà Nẵng"
              class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            />

            <small v-if="errors.address" class="mt-1 block text-red-600">
              {{ errors.address[0] }}
            </small>
          </label>

          <label class="mt-5 block">
            <span class="mb-1.5 block text-sm font-semibold">
              Ghi chú
            </span>

            <textarea
              v-model.trim="form.notes"
              rows="4"
              placeholder="Thông tin bổ sung về cơ sở..."
              class="w-full resize-none rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
            ></textarea>
          </label>

          <label
            class="mt-5 flex cursor-pointer items-center gap-3 rounded-lg border bg-slate-50 p-4"
          >
            <input
              v-model="form.is_active"
              type="checkbox"
              class="h-5 w-5 accent-amber-500"
            />

            <span>
              <strong class="block text-slate-800">
                Cơ sở đang hoạt động
              </strong>

              <small class="text-slate-500">
                Cho phép chủ gara lựa chọn và phát sinh giao dịch tại cơ sở này.
              </small>
            </span>
          </label>
        </div>

        <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
          <RouterLink
            :to="{ name: 'branches' }"
            class="rounded-lg border bg-white px-5 py-2.5 font-semibold"
          >
            Hủy
          </RouterLink>

          <button
            type="submit"
            :disabled="loading"
            class="rounded-lg bg-amber-500 px-6 py-2.5 font-bold text-slate-950 disabled:opacity-60"
          >
            {{ loading ? 'Đang lưu...' : 'Lưu cơ sở' }}
          </button>
        </div>
      </form>
    </section>
  </main>
</template>
