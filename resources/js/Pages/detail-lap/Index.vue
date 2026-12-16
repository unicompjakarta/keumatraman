<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const now = new Date()

const props = defineProps({
  branches: { type: Array, default: () => [] },
  filters: {
    type: Object,
    default: () => ({
      branch_id: null,
      month: new Date().getMonth() + 1, // Langsung inisialisasi di sini tanpa variabel luar
      year: new Date().getFullYear()    // Langsung inisialisasi di sini tanpa variabel luar
    })
  },
  infakPaid: { type: Array, default: () => [] },
  infakUnpaid: { type: Array, default: () => [] },
  pengeluaranList: { type: Array, default: () => [] },
  pengajuanList: { type: Array, default: () => [] },
  totals: {
    type: Object,
    default: () => ({
      infak_paid: 0,
      infak_unpaid: 0,
      pengeluaran: 0,
      pengajuan: 0,
    }),
  },
})

const filterForm = ref({
  branch_id: props.filters.branch_id ?? props.branches[0]?.id ?? '',
  month: Number(props.filters.month || now.getMonth() + 1),
  year: Number(props.filters.year || now.getFullYear()),
})

const searchInfak = ref('')
const searchPengeluaran = ref('')
const searchPengajuan = ref('')

const daftarBulan = [
  { value: 1, label: 'Januari' },
  { value: 2, label: 'Februari' },
  { value: 3, label: 'Maret' },
  { value: 4, label: 'April' },
  { value: 5, label: 'Mei' },
  { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' },
  { value: 8, label: 'Agustus' },
  { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' },
  { value: 11, label: 'November' },
  { value: 12, label: 'Desember' },
]

const tahunSekarang = now.getFullYear()
const daftarTahun = Array.from({ length: 7 }, (_, i) => tahunSekarang - 5 + i)

function applyFilter() {
  router.get('/detail-lap', {
    branch_id: filterForm.value.branch_id,
    month: filterForm.value.month,
    year: filterForm.value.year,
  }, {
    preserveState: true,
    replace: true,
  })
}

function formatRupiah(val) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(val || 0))
}

function formatDate(value) {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return date.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

function matches(text, q) {
  if (!q) return true
  return String(text || '').toLowerCase().includes(q.toLowerCase())
}

const paidRows = computed(() =>
  props.infakPaid.filter((row) => matches(row.student_name, searchInfak.value))
)
const unpaidRows = computed(() =>
  props.infakUnpaid.filter((row) => matches(row.student_name, searchInfak.value))
)
const pengeluaranRows = computed(() =>
  props.pengeluaranList.filter((row) =>
    matches(`${row.kategori} ${row.keterangan}`, searchPengeluaran.value)
  )
)
const pengajuanRows = computed(() =>
  props.pengajuanList.filter((row) =>
    matches(`${row.keperluan} ${row.keterangan} ${row.status}`, searchPengajuan.value)
  )
)

function queryString() {
  const params = new URLSearchParams({
    branch_id: String(filterForm.value.branch_id || ''),
    month: String(filterForm.value.month),
    year: String(filterForm.value.year),
  })
  return params.toString()
}

function printReport() {
  window.open(`/detail-lap/print?${queryString()}`, '_blank')
}

function downloadExcel() {
  window.location.href = `/detail-lap/excel?${queryString()}`
}

function previewReport() {
  window.open(`/laporan/bulanan?${queryString()}`, '_blank')
}
</script>

<template>
  <AppLayout>
    <div class="p-6 space-y-6">
      <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-gray-800">Detail Laporan</h1>
          <p class="text-sm text-gray-500 mt-1">
            Rincian infak, pengeluaran, dan pengajuan berdasarkan periode.
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-sm font-medium"
            @click="printReport"
          >
            Print
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-medium"
            @click="downloadExcel"
          >
            Download
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 text-sm font-medium"
            @click="previewReport"
          >
            Preview
          </button>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="text-xs font-semibold text-gray-600 uppercase">Cabang</label>
            <select
              v-model="filterForm.branch_id"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
              @change="applyFilter"
            >
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-600 uppercase">Bulan</label>
            <select
              v-model.number="filterForm.month"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
              @change="applyFilter"
            >
              <option v-for="item in daftarBulan" :key="item.value" :value="item.value">
                {{ item.label }}
              </option>
            </select>
          </div>
          <div>
            <label class="text-xs font-semibold text-gray-600 uppercase">Tahun</label>
            <select
              v-model.number="filterForm.year"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
              @change="applyFilter"
            >
              <option v-for="tahun in daftarTahun" :key="tahun" :value="tahun">
                {{ tahun }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <!-- Datatable 1: Infak -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">1. Rincian Pembayaran Infak</h2>
          <input
            v-model="searchInfak"
            type="text"
            placeholder="Cari nama..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3 text-right">Jumlah Infak</th>
                <th class="px-4 py-3 text-right">Dibayar</th>
              </tr>
            </thead>
            <tbody>
              <tr class="bg-emerald-50">
                <td colspan="4" class="px-4 py-2 font-semibold text-emerald-800 text-center">
                  Sudah Bayar
                </td>
              </tr>
              <tr
                v-for="(row, index) in paidRows"
                :key="'paid-' + row.bill_id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3 font-medium text-gray-900">{{ row.student_name }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.jumlah_infak) }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.paid_amount) }}</td>
              </tr>
              <tr v-if="paidRows.length === 0">
                <td colspan="4" class="px-4 py-4 text-center text-gray-400">
                  Tidak ada data yang sudah bayar
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="3" class="px-4 py-3 text-right">Total Dibayar</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals.infak_paid) }}</td>
              </tr>

              <tr class="bg-rose-50">
                <td colspan="4" class="px-4 py-2 font-semibold text-rose-800 text-center">
                  Belum Bayar
                </td>
              </tr>
              <tr
                v-for="(row, index) in unpaidRows"
                :key="'unpaid-' + row.bill_id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3 font-medium text-gray-900">{{ row.student_name }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.jumlah_infak) }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.paid_amount) }}</td>
              </tr>
              <tr v-if="unpaidRows.length === 0">
                <td colspan="4" class="px-4 py-4 text-center text-gray-400">
                  Tidak ada data yang belum bayar
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="2" class="px-4 py-3 text-right">Total Infak Belum Bayar</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals.infak_unpaid) }}</td>
                <td class="px-4 py-3"></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Datatable 2: Pengeluaran -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">2. Data Pengeluaran</h2>
          <input
            v-model="searchPengeluaran"
            type="text"
            placeholder="Cari pengeluaran..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3">Keterangan</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in pengeluaranRows"
                :key="row.id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3">{{ formatDate(row.tanggal) }}</td>
                <td class="px-4 py-3">{{ row.kategori }}</td>
                <td class="px-4 py-3">{{ row.keterangan }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.jumlah) }}</td>
              </tr>
              <tr v-if="pengeluaranRows.length === 0">
                <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                  Belum ada data pengeluaran untuk periode ini
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="4" class="px-4 py-3 text-right">Total</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals.pengeluaran) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Datatable 3: Pengajuan -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">3. Data Pengajuan</h2>
          <input
            v-model="searchPengajuan"
            type="text"
            placeholder="Cari pengajuan..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Keperluan</th>
                <th class="px-4 py-3">Keterangan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in pengajuanRows"
                :key="row.id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3">{{ formatDate(row.tanggal) }}</td>
                <td class="px-4 py-3">{{ row.keperluan }}</td>
                <td class="px-4 py-3">{{ row.keterangan || '-' }}</td>
                <td class="px-4 py-3">{{ row.status }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.jumlah) }}</td>
              </tr>
              <tr v-if="pengajuanRows.length === 0">
                <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                  Belum ada data pengajuan untuk periode ini
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="5" class="px-4 py-3 text-right">Total</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals.pengajuan) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
