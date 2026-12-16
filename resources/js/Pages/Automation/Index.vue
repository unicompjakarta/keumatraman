<script setup>
import { ref, reactive, watch, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
  infakData: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  }
});

const filterForm = reactive({
  month: props.filters.month || new Date().getMonth() + 1,
  year: props.filters.year || new Date().getFullYear()
});

const search = ref('');

const daftarBulan = [
  { value: 1, label: 'Januari' }, { value: 2, label: 'Februari' }, { value: 3, label: 'Maret' },
  { value: 4, label: 'April' }, { value: 5, label: 'Mei' }, { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' }, { value: 8, label: 'Agustus' }, { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' }, { value: 11, label: 'November' }, { value: 12, label: 'Desember' }
];

const daftarTahun = Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - 2 + i);

// Filter pencarian nama lokal di Vue
const filteredData = computed(() => {
  return props.infakData.filter(row =>
    row.student_name?.toLowerCase().includes(search.value.toLowerCase())
  );
});

const applyFilter = () => {
  router.get('/automation-penagihan', { ...filterForm }, { preserveState: true, replace: true });
};

watch([() => filterForm.month, () => filterForm.year], () => {
  applyFilter();
});

const formatRupiah = (val) => {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};
</script>

<template>
  <AppLayout>
    <div class="p-6 space-y-6">
      <!-- Header Dashboard -->
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
        <div>
          <h1 class="text-2xl font-bold text-gray-800">Automation Penagihan Infak</h1>
          <p class="text-sm text-gray-500 mt-0.5">Management integrasi log WhatsApp / Email Reminder via n8n.</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200">
            <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
            Connected to n8n Webhook
          </span>
        </div>
      </div>

      <!-- Filter Periode Periode -->
      <div class="bg-white rounded-xl border border-gray-100 p-4 shadow-sm grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
        <div>
          <label class="text-xs font-bold text-gray-600 uppercase tracking-wider">Bulan</label>
          <select v-model="filterForm.month" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-50 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 transition">
            <option v-for="b in daftarBulan" :key="b.value" :value="b.value">{{ b.label }}</option>
          </select>
        </div>
        <div>
          <label class="text-xs font-bold text-gray-600 uppercase tracking-wider">Tahun</label>
          <select v-model="filterForm.year" class="mt-1 w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-50 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 transition">
            <option v-for="t in daftarTahun" :key="t" :value="t">{{ t }}</option>
          </select>
        </div>
        <div>
          <input v-model="search" type="text" placeholder="Cari nama student..." class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-50 text-sm focus:bg-white focus:ring-2 focus:ring-blue-500 transition" />
        </div>
      </div>

      <!-- Main Datatable -->
      <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left border-collapse">
            <thead class="bg-gray-50 border-b border-gray-100 text-xs uppercase text-gray-600 font-bold tracking-wider">
              <tr>
                <th class="px-6 py-4">No</th>
                <th class="px-6 py-4">Nama Student</th>
                <th class="px-6 py-4">Handphone</th>
                <th class="px-6 py-4">Status Bayar</th>
                <th class="px-6 py-4 text-center">Tagihan 1</th>
                <th class="px-6 py-4 text-center">Tagihan 2</th>
                <th class="px-6 py-4 text-center">Tagihan 3</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
              <tr v-for="(row, index) in filteredData" :key="row.bill_id" class="hover:bg-gray-50/80 transition">
                <td class="px-6 py-4 text-gray-400 font-medium">{{ index + 1 }}</td>
                <td class="px-6 py-4 font-semibold text-gray-900">{{ row.student_name }}</td>
                <td class="px-6 py-4">
                  <span class="font-mono text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded">
                    {{ row.student_phone || 'Tidak ada nomor' }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span v-if="Number(row.paid_amount) > 0" class="px-2.5 py-1 text-xs font-bold rounded-full bg-green-100 text-green-800">
                    🟢 Sudah Bayar
                  </span>
                  <span v-else class="px-2.5 py-1 text-xs font-bold rounded-full bg-red-100 text-red-800">
                    🔴 Belum Bayar
                  </span>
                </td>

                <!-- KOLOM STATUS AUTOMATION TAGIHAN 1, 2, 3 -->
                <!-- Jika Sudah Bayar (paid_amount > 0) -> Logika: Automation Tidak Dijalankan -->
                <td class="px-6 py-4 text-center">
                  <span v-if="Number(row.paid_amount) > 0" class="text-gray-400 text-xs">—</span>
                  <span v-else-if="row.tagihan_1" class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-100 text-indigo-800">✓ Terkirim</span>
                  <span v-else class="px-2 py-0.5 text-xs font-semibold rounded bg-yellow-50 text-yellow-600 border border-yellow-200">Menunggu Jadwal</span>
                </td>

                <td class="px-6 py-4 text-center">
                  <span v-if="Number(row.paid_amount) > 0" class="text-gray-400 text-xs">—</span>
                  <span v-else-if="row.tagihan_2" class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-100 text-indigo-800">✓ Terkirim</span>
                  <span v-else class="px-2 py-0.5 text-xs font-semibold rounded bg-yellow-50 text-yellow-600 border border-yellow-200">Menunggu Jadwal</span>
                </td>

                <td class="px-6 py-4 text-center">
                  <span v-if="Number(row.paid_amount) > 0" class="text-gray-400 text-xs">—</span>
                  <span v-else-if="row.tagihan_3" class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-100 text-indigo-800">✓ Terkirim</span>
                  <span v-else class="px-2 py-0.5 text-xs font-semibold rounded bg-yellow-50 text-yellow-600 border border-yellow-200">Menunggu Jadwal</span>
                </td>
              </tr>

              <tr v-if="filteredData.length === 0">
                <td colspan="7" class="px-6 py-12 text-center text-gray-400 italic">
                  Tidak ada data penagihan infak untuk periode bulan ini.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
