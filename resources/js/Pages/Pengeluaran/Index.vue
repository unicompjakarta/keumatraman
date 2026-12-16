<!-- <script setup>
import AppLayout from "@/Layouts/AppLayout.vue"
import { useForm, router } from "@inertiajs/vue3"
import { watchEffect } from "vue"

defineOptions({
  layout: AppLayout,
})

const props = defineProps({
  pengeluaranList: {
    type: Array,
    default: () => [],
  },
  pengajuanList: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  branches: {
    type: Array,
    default: () => [],
  },
  months: {
    type: Array,
    default: () => [],
  },
  years: {
    type: Array,
    default: () => [],
  },
  report: {
    type: Object,
    default: null,
  },
})

const filterForm = useForm({
  branch_id: props.filters.branch_id ?? "",
  month: props.filters.month ?? "",
  year: props.filters.year ?? "",
})

const formPengeluaran = useForm({
  branch_id: "",
  month: "",
  year: "",
  tanggal: "",
  kategori: "",
  keterangan: "",
  jumlah: "",
})

const formPengajuan = useForm({
  branch_id: "",
  month: "",
  year: "",
  tanggal: "",
  keperluan: "",
  keterangan: "",
  jumlah: "",
})

watchEffect(() => {
  formPengeluaran.branch_id = props.filters.branch_id ?? ""
  formPengeluaran.month = props.filters.month ?? ""
  formPengeluaran.year = props.filters.year ?? ""

  formPengajuan.branch_id = props.filters.branch_id ?? ""
  formPengajuan.month = props.filters.month ?? ""
  formPengajuan.year = props.filters.year ?? ""
})

function applyFilter() {
  router.get(
    "/pengeluaran",
    {
      branch_id: filterForm.branch_id,
      month: filterForm.month,
      year: filterForm.year,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

function submitPengeluaran() {
  formPengeluaran.post("/pengeluaran/expense", {
    preserveScroll: true,
    onSuccess: () => {
      formPengeluaran.reset("tanggal", "kategori", "keterangan", "jumlah")
    },
  })
}

function submitPengajuan() {
  formPengajuan.post("/pengeluaran/proposal", {
    preserveScroll: true,
    onSuccess: () => {
      formPengajuan.reset("tanggal", "keperluan", "keterangan", "jumlah")
    },
  })
}

function formatRupiah(val) {
  const number = Number(val || 0)

  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(number)
}

function formatDate(value) {
  if (!value) return "-"

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return value

  return date.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  })
}

function formatPeriod(value) {
  if (!value) return "-"

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return value

  return date.toLocaleDateString("id-ID", {
    month: "long",
    year: "numeric",
  })
}

function deletePengeluaran(item) {
  if (!item?.id) return
  if (!confirm("Hapus pengeluaran ini?")) return

  router.delete(route("pengeluaran.destroy", item.id), {
    preserveScroll: true,
  })
}

function deletePengajuan(item) {
  if (!item?.id) return
  if (!confirm("Hapus pengajuan ini?")) return

  router.delete(route("pengajuan.destroy", item.id), {
    preserveScroll: true,
  })
}
</script> -->
<script setup>
import AppLayout from "@/Layouts/AppLayout.vue"
import { useForm, router } from "@inertiajs/vue3"
import { watchEffect } from "vue"
import { useToast } from "vue-toastification";
import { ref } from "vue";


const toast = useToast();

const activeTab = ref('pengeluaran')

defineOptions({
  layout: AppLayout,
})

const props = defineProps({
  pengeluaranList: {
    type: Array,
    default: () => [],
  },
  pengajuanList: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  branches: {
    type: Array,
    default: () => [],
  },
  months: {
    type: Array,
    default: () => [],
  },
  years: {
    type: Array,
    default: () => [],
  },
  report: {
    type: Object,
    default: null,
  },
})

const filterForm = useForm({
  branch_id: props.filters.branch_id ?? "",
  month: props.filters.month ?? "",
  year: props.filters.year ?? "",
})


const getTodayDate = () => {
  const today = new Date();
  const offset = today.getTimezoneOffset();
  const localDate = new Date(today.getTime() - (offset * 60 * 1000));
  return localDate.toISOString().split('T')[0];
}


const formPengeluaran = useForm({
  branch_id: "",
  month: "",
  year: "",
  tanggal: getTodayDate(),
  kategori: "",
  keterangan: "",
  jumlah: "",
})


const formPengajuan = useForm({
  branch_id: "",
  month: "",
  year: "",
  tanggal: getTodayDate(),
  keperluan: "",
  keterangan: "",
  jumlah: "",
})

watchEffect(() => {


  formPengajuan.branch_id = props.filters.branch_id ?? ""
  formPengajuan.month = props.filters.month ?? ""
  formPengajuan.year = props.filters.year ?? ""
})

function applyFilter() {
  router.get(
    "/pengeluaran",
    {
      branch_id: filterForm.branch_id,
      month: filterForm.month,
      year: filterForm.year,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}



function submitPengeluaran() {

  // 1. Amankan pengisian data filter tepat sebelum dikirim
  formPengeluaran.branch_id = props.filters?.branch_id ?? ""
  formPengeluaran.month = props.filters?.month ?? ""
  formPengeluaran.year = props.filters?.year ?? ""

  // 2. Lakukan post request
  formPengeluaran.post("/pengeluaran/expense", {
    preserveScroll: true,
    onSuccess: () => {
      // Tampilkan toast sukses jika berhasil masuk database
      if (typeof toast !== 'undefined') {
        toast.success("Pengeluaran berhasil disimpan!");
      } else {
        alert("Pengeluaran berhasil disimpan!"); // Fallback jika belum pasang library toast
      }

      // Reset hanya field input utama saja
      formPengeluaran.reset("tanggal", "kategori", "keterangan", "jumlah")
    },
    onError: (err) => {
      console.error("Gagal Validasi:", err)

      // Ambil semua pesan kendala/error dari backend
      const errorMessages = Object.values(err)

      if (errorMessages.length > 0) {
        // Gabungkan semua pesan kendala dengan baris baru (\n)
        const kendalaTeks = errorMessages.join("\n")

        // Tampilkan ke Toast
        if (typeof toast !== 'undefined') {
          toast.error(`Gagal menyimpan:\n${kendalaTeks}`, { timeout: 5000 })
        } else {
          // Fallback menggunakan alert bawaan browser jika plugin toast belum siap
          alert(`Gagal menyimpan data karena kendala berikut:\n\n${kendalaTeks}`)
        }
      }
    }
  })
}


function submitPengajuan() {
  formPengajuan.branch_id = props.filters?.branch_id ?? ""
  formPengajuan.month = props.filters?.month ?? ""
  formPengajuan.year = props.filters?.year ?? ""

  formPengajuan.post("/pengeluaran/proposal", {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pengajuan berhasil disimpan!")
      formPengajuan.reset("tanggal", "keperluan", "keterangan", "jumlah")
    },
    onError: (err) => {
      console.error("Gagal Validasi Pengajuan:", err)
      const errorMessages = Object.values(err)
      if (errorMessages.length > 0) {
        toast.error(`Gagal menyimpan pengajuan:\n${errorMessages.join("\n")}`)
      }
    }
  })
}


function formatRupiah(val) {
  const number = Number(val || 0)
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(number)
}

function formatDate(value) {
  if (!value) return "-"
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return date.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  })
}

function deletePengeluaran(item) {
  if (!item?.id) return
  if (!confirm("Hapus pengeluaran ini?")) return
  router.delete(route("pengeluaran.destroy", item.id), {
    preserveScroll: true,
  })
}

function deletePengajuan(item) {
  if (!item?.id) return
  if (!confirm("Hapus pengajuan ini?")) return
  router.delete(route("pengajuan.destroy", item.id), {
    preserveScroll: true,
  })
}

function formatPeriod(value) {
  if (!value) return "-"

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) return value

  return date.toLocaleDateString("id-ID", {
    month: "long",
    year: "numeric",
  })
}
</script>
<template>
  <div class="p-6 space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Pengeluaran & Pengajuan</h1>
      <p class="text-sm text-gray-500 mt-1">
        Input pengeluaran operasional dan pengajuan dana
      </p>

    </div>

    <!-- FILTER -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm text-gray-600 mb-1">Cabang</label>
          <select
            v-model="filterForm.branch_id"
            class="w-full border border-gray-300 rounded-lg px-3 py-2"
          >
            <option value="">Pilih cabang</option>
            <option
              v-for="branch in branches"
              :key="branch.id"
              :value="branch.id"
            >
              {{ branch.name }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm text-gray-600 mb-1">Bulan</label>
          <select
            v-model="filterForm.month"
            class="w-full border border-gray-300 rounded-lg px-3 py-2"
          >
            <option
              v-for="month in months"
              :key="month.value"
              :value="month.value"
            >
              {{ month.label }}
            </option>
          </select>
        </div>

        <div>
          <label class="block text-sm text-gray-600 mb-1">Tahun</label>
          <select
            v-model="filterForm.year"
            class="w-full border border-gray-300 rounded-lg px-3 py-2"
          >
            <option
              v-for="year in years"
              :key="year.value"
              :value="year.value"
            >
              {{ year.label }}
            </option>
          </select>
        </div>

        <div class="flex items-end">
          <button
            @click="applyFilter"
            type="button"
            class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg font-medium"
          >
            Tampilkan
          </button>
        </div>
      </div>
    </div>


    <div class="max-w-2xl mx-auto">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
  <!-- HEADER / HEADER NAVIGASI TAB -->
  <div class="flex border-b border-gray-200 bg-gray-50">
      <button
        @click="activeTab = 'pengeluaran'"
        type="button"
        :class="[
          'flex-1 text-center py-3.5 font-semibold text-sm transition-colors border-b-2',
          activeTab === 'pengeluaran'
            ? 'border-blue-600 text-blue-600 bg-white'
            : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-100'
        ]"
      >
        Form Pengeluaran
      </button>
      <button
        @click="activeTab = 'pengajuan'"
        type="button"
        :class="[
          'flex-1 text-center py-3.5 font-semibold text-sm transition-colors border-b-2',
          activeTab === 'pengajuan'
            ? 'border-green-600 text-green-600 bg-white'
            : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-100'
        ]"
      >
        Form Pengajuan
      </button>
    </div>


  <!-- KONTEN FORM (DIBUNGKUS BERDASARKAN TAB YANG AKTIF) -->
  <div class="p-6">

    <!-- TAMPILKAN HANYA JIKA TAB PENGELUARAN AKTIF -->
    <div v-if="activeTab === 'pengeluaran'" class="space-y-4">
      <div>
        <label class="block text-sm text-gray-600 mb-1">Tanggal</label>
        <input
          v-model="formPengeluaran.tanggal"
          type="date"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengeluaran.errors.tanggal" class="text-red-500 text-sm mt-1">
          {{ formPengeluaran.errors.tanggal }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Kategori</label>
        <select
          v-model="formPengeluaran.kategori"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        >
          <option value="">Pilih kategori</option>
          <option value="Operasional">Operasional</option>
          <option value="ATK">ATK</option>
          <option value="Transport">Transport</option>
          <option value="Konsumsi">Konsumsi</option>
          <option value="Lainnya">Lainnya</option>
        </select>
        <div v-if="formPengeluaran.errors.kategori" class="text-red-500 text-sm mt-1">
          {{ formPengeluaran.errors.kategori }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Keterangan</label>
        <input
          v-model="formPengeluaran.keterangan"
          type="text"
          placeholder="Contoh: Beli tinta printer"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengeluaran.errors.keterangan" class="text-red-500 text-sm mt-1">
          {{ formPengeluaran.errors.keterangan }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Jumlah</label>
        <input
          v-model="formPengeluaran.jumlah"
          type="number"
          placeholder="0"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengeluaran.errors.jumlah" class="text-red-500 text-sm mt-1">
          {{ formPengeluaran.errors.jumlah }}
        </div>
      </div>

      <div class="pt-2">
        <button
          @click="submitPengeluaran"
          type="button"
          :disabled="formPengeluaran.processing"
          class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white px-4 py-2 rounded-lg font-medium transition"
        >
          {{ formPengeluaran.processing ? "Menyimpan..." : "Simpan Pengeluaran" }}
        </button>
      </div>
    </div>

    <!-- TAMPILKAN HANYA JIKA TAB PENGAJUAN AKTIF -->
    <div v-if="activeTab === 'pengajuan'" class="space-y-4">
      <div>
        <label class="block text-sm text-gray-600 mb-1">Tanggal</label>
        <input
          v-model="formPengajuan.tanggal"
          type="date"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengajuan.errors.tanggal" class="text-red-500 text-sm mt-1">
          {{ formPengajuan.errors.tanggal }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Keperluan</label>
        <select
          v-model="formPengajuan.keperluan"
          class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white"
        >
          <option value="">Pilih keperluan</option>
          <option value="Konsumsi">Konsumsi</option>
          <option value="Operasional">Operasional</option>
          <option value="ATK">ATK</option>
          <option value="Transport">Transport</option>
        </select>
        <div v-if="formPengajuan.errors.keperluan" class="text-red-500 text-sm mt-1">
          {{ formPengajuan.errors.keperluan }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Keterangan</label>
        <input
          v-model="formPengajuan.keterangan"
          type="text"
          placeholder="Tambahan catatan pengajuan"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengajuan.errors.keterangan" class="text-red-500 text-sm mt-1">
          {{ formPengajuan.errors.keterangan }}
        </div>
      </div>

      <div>
        <label class="block text-sm text-gray-600 mb-1">Jumlah</label>
        <input
          v-model="formPengajuan.jumlah"
          type="number"
          placeholder="0"
          class="w-full border border-gray-300 rounded-lg px-3 py-2"
        />
        <div v-if="formPengajuan.errors.jumlah" class="text-red-500 text-sm mt-1">
          {{ formPengajuan.errors.jumlah }}
        </div>
      </div>

      <div class="pt-2">
        <button
          @click="submitPengajuan"
          type="button"
          :disabled="formPengajuan.processing"
          class="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white px-4 py-2 rounded-lg font-medium transition"
        >
          {{ formPengajuan.processing ? "Menyimpan..." : "Simpan Pengajuan" }}
        </button>
      </div>
    </div>

  </div>
</div>
</div>

    <!-- TABEL PENGELUARAN -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-4">Data Pengeluaran</h2>

      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Tanggal</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kategori</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Keterangan</th>
              <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Jumlah</th>
              <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="item in pengeluaranList"
              :key="item.id"
              class="border-t border-gray-200"
            >
              <td class="px-4 py-3 text-sm text-gray-700">{{ formatDate(item.tanggal) }}</td>
              <td class="px-4 py-3 text-sm text-gray-700">{{ item.kategori }}</td>
              <td class="px-4 py-3 text-sm text-gray-700">{{ item.keterangan }}</td>
              <td class="px-4 py-3 text-sm text-right font-medium text-gray-900">
                {{ formatRupiah(item.jumlah) }}
              </td>
              <td class="px-4 py-3 text-sm text-right">
                <button
                  type="button"
                  class="px-3 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700"
                  @click="deletePengeluaran(item)"
                >
                  Delete
                </button>
              </td>
            </tr>

            <tr v-if="pengeluaranList.length === 0">
              <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">
                Belum ada data pengeluaran
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TABEL PENGAJUAN -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
      <h2 class="text-lg font-semibold text-gray-900 mb-4">Data Pengajuan</h2>

      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Periode</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Kategori</th>
              <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700">Keterangan</th>

              <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Jumlah</th>
              <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="item in pengajuanList"
              :key="item.id"
              class="border-t border-gray-200"
            >
              <td class="px-4 py-3 text-sm text-gray-700">
                {{ formatPeriod(item.tanggal) }}
              </td>
              <td class="px-4 py-3 text-sm text-gray-700">{{ item.keperluan }}</td>
              <td class="px-4 py-3 text-sm text-gray-700">{{ item.keterangan || "-" }}</td>

              <td class="px-4 py-3 text-sm text-right font-medium text-gray-900">
                {{ formatRupiah(item.jumlah) }}
              </td>
              <td class="px-4 py-3 text-sm text-right">
                <button
                  type="button"
                  class="px-3 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700"
                  @click="deletePengajuan(item)"
                >
                  Delete
                </button>
              </td>
            </tr>

            <tr v-if="pengajuanList.length === 0">
              <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-400">
                Belum ada data pengajuan
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
