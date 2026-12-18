<!-- <script setup>
import AppLayout from "@/Layouts/AppLayout.vue"
import { useForm, router } from "@inertiajs/vue3"
import { computed, ref } from "vue"
import { useToast } from "vue-toastification"

defineOptions({
  layout: AppLayout,
})

const toast = useToast()
const activeTab = ref("pengeluaran")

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
  periods: {
    type: Array,
    default: () => [],
  },
  report: {
    type: Object,
    default: null,
  },
})

function normalizeDateInput(val) {
  if (!val) return ""
  return String(val).slice(0, 10)
}

function getTodayDate() {
  const today = new Date()
  const offset = today.getTimezoneOffset()
  const localDate = new Date(today.getTime() - offset * 60 * 1000)
  return localDate.toISOString().split("T")[0]
}

const activePeriodStart = computed(
  () => normalizeDateInput(props.report?.period_start) || normalizeDateInput(props.filters?.period_start)
)

const activePeriodEnd = computed(
  () => normalizeDateInput(props.report?.period_end) || normalizeDateInput(props.filters?.period_end)
)

const totalPengeluaran = computed(() =>
  (props.pengeluaranList || []).reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const totalPengajuan = computed(() =>
  (props.pengajuanList || []).reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const filterForm = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
})

const formPengeluaran = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
  tanggal: getTodayDate(),
  kategori: "",
  keterangan: "",
  jumlah: "",
})

const formPengajuan = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
  tanggal: getTodayDate(),
  keperluan: "",
  keterangan: "",
  jumlah: "",
})

function onSelectPresetPeriod(event) {
  const selectedKey = event.target.value
  if (!selectedKey) return

  const found = props.periods.find(
    (p) => `${normalizeDateInput(p.period_start)}|${normalizeDateInput(p.period_end)}` === selectedKey
  )

  if (found) {
    filterForm.period_start = normalizeDateInput(found.period_start)
    filterForm.period_end = normalizeDateInput(found.period_end)
  }
}

function applyFilter() {
  router.get(
    "/pengeluaran",
    {
      branch_id: filterForm.branch_id,
      period_start: filterForm.period_start,
      period_end: filterForm.period_end,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

function syncContextToForm(targetForm) {
  targetForm.branch_id = filterForm.branch_id || (props.filters?.branch_id ?? "")
  targetForm.period_start = filterForm.period_start || activePeriodStart.value
  targetForm.period_end = filterForm.period_end || activePeriodEnd.value
}

function notifyValidationErrors(err, prefix = "Gagal menyimpan") {
  const messages = Object.values(err || {})
  if (messages.length > 0) {
    toast.error(`${prefix}:\n${messages.join("\n")}`, { timeout: 5000 })
  }
}

function submitPengeluaran() {
  syncContextToForm(formPengeluaran)

  formPengeluaran.post("/pengeluaran/expense", {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pengeluaran berhasil disimpan!")
      formPengeluaran.reset("tanggal", "kategori", "keterangan", "jumlah")
      formPengeluaran.tanggal = getTodayDate()
    },
    onError: (err) => {
      console.error("Gagal Validasi:", err)
      notifyValidationErrors(err, "Gagal menyimpan pengeluaran")
    },
  })
}

function submitPengajuan() {
  syncContextToForm(formPengajuan)

  formPengajuan.post("/pengeluaran/proposal", {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pengajuan berhasil disimpan!")
      formPengajuan.reset("tanggal", "keperluan", "keterangan", "jumlah")
      formPengajuan.tanggal = getTodayDate()
    },
    onError: (err) => {
      console.error("Gagal Validasi Pengajuan:", err)
      notifyValidationErrors(err, "Gagal menyimpan pengajuan")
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

function parseLocalDate(value) {
  if (!value) return null
  const str = String(value).slice(0, 10)
  const parts = str.split("-")
  if (parts.length === 3) {
    const [y, m, d] = parts.map(Number)
    const dt = new Date(y, m - 1, d)
    return Number.isNaN(dt.getTime()) ? null : dt
  }
  const dt = new Date(value)
  return Number.isNaN(dt.getTime()) ? null : dt
}

function formatDate(value) {
  const date = parseLocalDate(value)
  if (!date) return value || "-"
  return date.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  })
}

function formatPeriodRange(start, end) {
  if (start && end) return `${formatDate(start)} – ${formatDate(end)}`
  if (start) return formatDate(start)
  if (end) return formatDate(end)
  return "-"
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
import { computed, ref, watch } from "vue"
import { useToast } from "vue-toastification"

defineOptions({
  layout: AppLayout,
})

const toast = useToast()
const activeTab = ref("pengeluaran")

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
  periods: {
    type: Array,
    default: () => [],
  },
  report: {
    type: Object,
    default: null,
  },
})

function normalizeDateInput(val) {
  if (!val) return ""
  return String(val).slice(0, 10)
}

function getTodayDate() {
  const today = new Date()
  const offset = today.getTimezoneOffset()
  const localDate = new Date(today.getTime() - offset * 60 * 1000)
  return localDate.toISOString().split("T")[0]
}

const activePeriodStart = computed(
  () => normalizeDateInput(props.filters?.period_start) || normalizeDateInput(props.report?.period_start)
)

const activePeriodEnd = computed(
  () => normalizeDateInput(props.filters?.period_end) || normalizeDateInput(props.report?.period_end)
)

const totalPengeluaran = computed(() =>
  (props.pengeluaranList || []).reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const totalPengajuan = computed(() =>
  (props.pengajuanList || []).reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const filterForm = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
})

const formPengeluaran = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
  tanggal: getTodayDate(),
  kategori: "",
  keterangan: "",
  jumlah: "",
})

const formPengajuan = useForm({
  branch_id: props.filters?.branch_id ?? "",
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
  tanggal: getTodayDate(),
  keperluan: "",
  keterangan: "",
  jumlah: "",
})

watch(
  () => [props.filters?.branch_id, activePeriodStart.value, activePeriodEnd.value],
  ([newBranchId, newStart, newEnd]) => {
    filterForm.branch_id = newBranchId ?? ""
    if (newStart) filterForm.period_start = newStart
    if (newEnd) filterForm.period_end = newEnd
  }
)

function onSelectPresetPeriod(event) {
  const selectedKey = event.target.value
  if (!selectedKey) return

  const found = (props.periods || []).find(
    (p) => `${normalizeDateInput(p.period_start)}|${normalizeDateInput(p.period_end)}` === selectedKey
  )

  if (found) {
    filterForm.period_start = normalizeDateInput(found.period_start)
    filterForm.period_end = normalizeDateInput(found.period_end)
  }
}

function applyFilter() {
  router.get(
    "/pengeluaran",
    {
      branch_id: filterForm.branch_id,
      period_start: filterForm.period_start,
      period_end: filterForm.period_end,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

function syncContextToForm(targetForm) {
  targetForm.branch_id = filterForm.branch_id || (props.filters?.branch_id ?? "")
  targetForm.period_start = filterForm.period_start || activePeriodStart.value
  targetForm.period_end = filterForm.period_end || activePeriodEnd.value
}

function notifyValidationErrors(err, prefix = "Gagal menyimpan") {
  const messages = Object.values(err || {})
  if (messages.length > 0) {
    toast.error(`${prefix}:\n${messages.join("\n")}`, { timeout: 5000 })
  }
}

function submitPengeluaran() {
  syncContextToForm(formPengeluaran)

  formPengeluaran.post("/pengeluaran/expense", {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pengeluaran berhasil disimpan!")
      formPengeluaran.reset("tanggal", "kategori", "keterangan", "jumlah")
      formPengeluaran.tanggal = getTodayDate()
    },
    onError: (err) => {
      console.error("Gagal Validasi:", err)
      notifyValidationErrors(err, "Gagal menyimpan pengeluaran")
    },
  })
}

function submitPengajuan() {
  syncContextToForm(formPengajuan)

  formPengajuan.post("/pengeluaran/proposal", {
    preserveScroll: true,
    onSuccess: () => {
      toast.success("Pengajuan berhasil disimpan!")
      formPengajuan.reset("tanggal", "keperluan", "keterangan", "jumlah")
      formPengajuan.tanggal = getTodayDate()
    },
    onError: (err) => {
      console.error("Gagal Validasi Pengajuan:", err)
      notifyValidationErrors(err, "Gagal menyimpan pengajuan")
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

function parseLocalDate(value) {
  if (!value) return null
  const str = String(value).slice(0, 10)
  const parts = str.split("-")
  if (parts.length === 3) {
    const [y, m, d] = parts.map(Number)
    const dt = new Date(y, m - 1, d)
    return Number.isNaN(dt.getTime()) ? null : dt
  }
  const dt = new Date(value)
  return Number.isNaN(dt.getTime()) ? null : dt
}

function formatDate(value) {
  const date = parseLocalDate(value)
  if (!date) return value || "-"
  return date.toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  })
}

function formatPeriodRange(start, end) {
  if (start && end) return `${formatDate(start)} – ${formatDate(end)}`
  if (start) return formatDate(start)
  if (end) return formatDate(end)
  return "-"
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
const monthNamesId = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

function extractMonthYear(value) {
  if (!value) return ''

  // Format YYYY-MM atau YYYY-MM-DD (aman dari selisih timezone)
  const match = String(value).match(/^(\d{4})-(\d{1,2})/)
  if (match) {
    const year = match[1]
    const monthName = monthNamesId[Number(match[2]) - 1]
    return monthName ? `${monthName} ${year}` : year
  }

  const parsed = new Date(value)
  if (Number.isNaN(parsed.getTime())) return ''
  return `${monthNamesId[parsed.getMonth()]} ${parsed.getFullYear()}`
}

const pengajuanPeriodLabel = computed(() => {
  const sourceDate =
    activePeriodEnd.value ||
    activePeriodStart.value ||
    pengajuanList.value?.[0]?.tanggal ||
    ''

  return extractMonthYear(sourceDate)
})

</script>


<template>
  <div class="p-6 space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Pengeluaran & Pengajuan</h1>
        <p class="text-sm text-gray-500 mt-1">
          Input pengeluaran operasional dan pengajuan dana berdasarkan rentang periode laporan
        </p>
      </div>

      <div
        v-if="activePeriodStart || activePeriodEnd"
        class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 self-start md:self-auto"
      >
        Periode: {{ formatPeriodRange(activePeriodStart, activePeriodEnd) }}
      </div>
    </div>

    <!-- FILTER PERIODE -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
        <div class="md:col-span-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Cabang</label>
          <select
            v-model="filterForm.branch_id"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-slate-800/15"
          >
            <option value="">Pilih cabang</option>
            <option v-for="branch in branches" :key="branch.id" :value="branch.id">
              {{ branch.name }}
            </option>
          </select>
        </div>

        <div v-if="periods.length > 0" class="md:col-span-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Preset Periode</label>
          <select
            @change="onSelectPresetPeriod"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-slate-800/15"
          >
            <option value="">Pilih rentang periode</option>
            <option
              v-for="p in periods"
              :key="`${p.period_start}-${p.period_end}`"
              :value="`${normalizeDateInput(p.period_start)}|${normalizeDateInput(p.period_end)}`"
            >
              {{ p.label || formatPeriodRange(p.period_start, p.period_end) }}
            </option>
          </select>
        </div>

        <div :class="periods.length > 0 ? 'md:col-span-2' : 'md:col-span-3'">
          <label class="block text-sm font-medium text-gray-700 mb-1">Period Start</label>
          <input
            v-model="filterForm.period_start"
            type="date"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800/15"
          />
        </div>

        <div :class="periods.length > 0 ? 'md:col-span-2' : 'md:col-span-3'">
          <label class="block text-sm font-medium text-gray-700 mb-1">Period End</label>
          <input
            v-model="filterForm.period_end"
            type="date"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-800/15"
          />
        </div>

        <div class="md:col-span-2 flex items-end">
          <button
            @click="applyFilter"
            type="button"
            class="w-full bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition"
          >
            Tampilkan
          </button>
        </div>
      </div>

      <div
        v-if="filterForm.errors.period_start || filterForm.errors.period_end"
        class="mt-2.5 text-xs text-red-600 space-y-0.5"
      >
        <div v-if="filterForm.errors.period_start">{{ filterForm.errors.period_start }}</div>
        <div v-if="filterForm.errors.period_end">{{ filterForm.errors.period_end }}</div>
      </div>
    </div>

    <!-- FORM INPUT -->
    <div class="max-w-2xl mx-auto">
      <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="flex border-b border-gray-200 bg-gray-50">
          <button
            @click="activeTab = 'pengeluaran'"
            type="button"
            :class="[
              'flex-1 text-center py-3.5 font-semibold text-sm transition-colors border-b-2',
              activeTab === 'pengeluaran'
                ? 'border-blue-600 text-blue-600 bg-white'
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-100',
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
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-100',
            ]"
          >
            Form Pengajuan
          </button>
        </div>

        <div class="p-6">
          <!-- TAB PENGELUARAN -->
          <div v-if="activeTab === 'pengeluaran'" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
              <input
                v-model="formPengeluaran.tanggal"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
              />
              <p v-if="formPengeluaran.errors.tanggal" class="text-red-600 text-xs mt-1">
                {{ formPengeluaran.errors.tanggal }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
              <select
                v-model="formPengeluaran.kategori"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white"
              >
                <option value="">Pilih kategori</option>
                <option value="Operasional">Operasional</option>
                <option value="ATK">ATK</option>
                <option value="Transport">Transport</option>
                <option value="Konsumsi">Konsumsi</option>
                <option value="Lainnya">Lainnya</option>
              </select>
              <p v-if="formPengeluaran.errors.kategori" class="text-red-600 text-xs mt-1">
                {{ formPengeluaran.errors.kategori }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
              <input
                v-model="formPengeluaran.keterangan"
                type="text"
                placeholder="Contoh: Beli tinta printer"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
              />
              <p v-if="formPengeluaran.errors.keterangan" class="text-red-600 text-xs mt-1">
                {{ formPengeluaran.errors.keterangan }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
              <input
                v-model="formPengeluaran.jumlah"
                type="number"
                min="0"
                placeholder="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm tabular-nums"
              />
              <p v-if="formPengeluaran.errors.jumlah" class="text-red-600 text-xs mt-1">
                {{ formPengeluaran.errors.jumlah }}
              </p>
            </div>

            <div class="pt-2">
              <button
                @click="submitPengeluaran"
                type="button"
                :disabled="formPengeluaran.processing"
                class="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white px-4 py-2.5 rounded-lg text-sm font-medium transition"
              >
                {{ formPengeluaran.processing ? "Menyimpan..." : "Simpan Pengeluaran" }}
              </button>
            </div>
          </div>

          <!-- TAB PENGAJUAN -->
          <div v-if="activeTab === 'pengajuan'" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
              <input
                v-model="formPengajuan.tanggal"
                type="date"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
              />
              <p v-if="formPengajuan.errors.tanggal" class="text-red-600 text-xs mt-1">
                {{ formPengajuan.errors.tanggal }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Keperluan</label>
              <select
                v-model="formPengajuan.keperluan"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white"
              >
                <option value="">Pilih keperluan</option>
                <option value="Konsumsi">Konsumsi</option>
                <option value="Operasional">Operasional</option>
                <option value="ATK">ATK</option>
                <option value="Transport">Transport</option>
              </select>
              <p v-if="formPengajuan.errors.keperluan" class="text-red-600 text-xs mt-1">
                {{ formPengajuan.errors.keperluan }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
              <input
                v-model="formPengajuan.keterangan"
                type="text"
                placeholder="Tambahan catatan pengajuan"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
              />
              <p v-if="formPengajuan.errors.keterangan" class="text-red-600 text-xs mt-1">
                {{ formPengajuan.errors.keterangan }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah</label>
              <input
                v-model="formPengajuan.jumlah"
                type="number"
                min="0"
                placeholder="0"
                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm tabular-nums"
              />
              <p v-if="formPengajuan.errors.jumlah" class="text-red-600 text-xs mt-1">
                {{ formPengajuan.errors.jumlah }}
              </p>
            </div>

            <div class="pt-2">
              <button
                @click="submitPengajuan"
                type="button"
                :disabled="formPengajuan.processing"
                class="w-full bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white px-4 py-2.5 rounded-lg text-sm font-medium transition"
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
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Data Pengeluaran</h2>
        <span class="text-xs font-medium text-gray-500">
          {{ pengeluaranList.length }} item
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                Tanggal
              </th>
              <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                Kategori
              </th>
              <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                Keterangan
              </th>
              <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
                Jumlah
              </th>
              <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
                Aksi
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-200">
            <tr v-for="item in pengeluaranList" :key="item.id" class="hover:bg-gray-50/70">
              <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
                {{ formatDate(item.tanggal) }}
              </td>
              <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
                {{ item.kategori }}
              </td>
              <td class="px-4 py-3 text-sm text-gray-700">
                {{ item.keterangan }}
              </td>
              <td class="px-4 py-3 text-sm text-right font-medium text-gray-900 tabular-nums whitespace-nowrap">
                {{ formatRupiah(item.jumlah) }}
              </td>
              <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
                <button
                  type="button"
                  class="px-3 py-1.5 rounded-lg text-xs font-medium bg-red-600 text-white hover:bg-red-700 transition"
                  @click="deletePengeluaran(item)"
                >
                  Delete
                </button>
              </td>
            </tr>

            <tr v-if="pengeluaranList.length === 0">
              <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">
                Belum ada data pengeluaran pada periode ini
              </td>
            </tr>
          </tbody>

          <tfoot v-if="pengeluaranList.length > 0" class="bg-gray-50 border-t border-gray-200">
            <tr>
              <td colspan="3" class="px-4 py-3 text-sm font-semibold text-gray-700 text-right">
                Total Pengeluaran
              </td>
              <td class="px-4 py-3 text-sm font-bold text-gray-900 text-right tabular-nums">
                {{ formatRupiah(totalPengeluaran) }}
              </td>
              <td />
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- TABEL PENGAJUAN -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6">
  <div class="flex items-center justify-between mb-4">
    <h2 class="text-lg font-semibold text-gray-900">
      Data Pengajuan
      <span v-if="pengajuanPeriodLabel" class="text-gray-600 font-medium">
        — {{ pengajuanPeriodLabel }}
      </span>
    </h2>
    <span class="text-xs font-medium text-gray-500">
      {{ pengajuanList.length }} item
    </span>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full border border-gray-200 rounded-lg overflow-hidden">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
            Keperluan
          </th>
          <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
            Keterangan
          </th>
          <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
            Jumlah
          </th>
          <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600">
            Aksi
          </th>
        </tr>
      </thead>

      <tbody class="divide-y divide-gray-200">
        <tr v-for="item in pengajuanList" :key="item.id" class="hover:bg-gray-50/70">
          <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">
            {{ item.keperluan }}
          </td>
          <td class="px-4 py-3 text-sm text-gray-700">
            {{ item.keterangan || "-" }}
          </td>
          <td class="px-4 py-3 text-sm text-right font-medium text-gray-900 tabular-nums whitespace-nowrap">
            {{ formatRupiah(item.jumlah) }}
          </td>
          <td class="px-4 py-3 text-sm text-right whitespace-nowrap">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg text-xs font-medium bg-red-600 text-white hover:bg-red-700 transition"
              @click="deletePengajuan(item)"
            >
              Delete
            </button>
          </td>
        </tr>

        <tr v-if="pengajuanList.length === 0">
          <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-400">
            Belum ada data pengajuan pada periode ini
          </td>
        </tr>
      </tbody>

      <tfoot v-if="pengajuanList.length > 0" class="bg-gray-50 border-t border-gray-200">
        <tr>
          <td colspan="2" class="px-4 py-3 text-sm font-semibold text-gray-700 text-right">
            Total Pengajuan
          </td>
          <td class="px-4 py-3 text-sm font-bold text-gray-900 text-right tabular-nums">
            {{ formatRupiah(totalPengajuan) }}
          </td>
          <td />
        </tr>
      </tfoot>
    </table>
  </div>
</div>

  </div>
</template>
