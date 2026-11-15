@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Input Paket Baru</h2>
            <p class="text-sm text-gray-500">Formulir pendaftaran paket dan perhitungan ongkos kirim</p>
        </div>
        <a href="/dashboard/loket" class="text-blue-600 hover:text-blue-800 font-medium text-sm flex items-center">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    <form action="{{ url('/paket/store') }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
        @csrf
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- KOLOM KIRI: Data Pelanggan -->
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4">1. Data Pengirim</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama Pengirim</label>
                            <input type="text" name="nama_pengirim" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon / WhatsApp</label>
                            <input type="text" name="telepon_pengirim" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-lg font-bold text-gray-800 border-b pb-2 mb-4">2. Data Penerima</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama Penerima</label>
                            <input type="text" name="nama_penerima" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon</label>
                            <input type="text" name="telepon_penerima" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Alamat Lengkap</label>
                            <textarea name="alamat_penerima" rows="3" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: Data Paket & Tarif -->
            <div class="space-y-6 bg-gray-50 p-6 rounded-xl border border-gray-200">
                <h3 class="text-lg font-bold text-gray-800 border-b border-gray-300 pb-2 mb-4">3. Detail Paket & Tarif</h3>
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Zona Tujuan</label>
                        <!-- Asumsi data statis untuk visual, sesuaikan dengan database nantinya -->
                        <select name="zona_tujuan" id="zona_tujuan" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="Zona 1" data-harga="9000">Zona 1 - Bandung Raya (Rp 9.000/kg)</option>
                            <option value="Zona 2" data-harga="12000">Zona 2 - Jawa Barat (Rp 12.000/kg)</option>
                            <option value="Zona 3" data-harga="15000">Zona 3 - Jabodetabek (Rp 15.000/kg)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Berat Aktual (Kg)</label>
                            <input type="number" step="0.1" name="berat_kg" id="berat_kg" value="1" required class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Layanan</label>
                            <select name="jenis_layanan" id="jenis_layanan" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 bg-white">
                                <option value="Reguler">Reguler</option>
                                <option value="Express">Express (+Rp 5.000)</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3 pt-2">
                        <input type="checkbox" name="is_cod" id="is_cod" class="w-5 h-5 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                        <label for="is_cod" class="text-sm font-semibold text-gray-700">Paket ini adalah COD (Cash on Delivery)</label>
                    </div>

                    <div id="cod_input" class="hidden">
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Nilai Tagihan COD (Rp)</label>
                        <input type="number" name="nilai_cod" placeholder="Misal: 150000" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Ringkasan Tarif -->
                    <div class="mt-6 pt-6 border-t border-gray-300">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-gray-600 font-medium">Berat Ditagihkan:</span>
                            <span id="label_berat_tagih" class="font-bold text-gray-800">1 Kg</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 font-medium text-lg">Total Ongkos Kirim:</span>
                            <span id="label_total_ongkir" class="font-bold text-2xl text-blue-600">Rp 9.000</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg transition-colors flex items-center">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Proses & Cetak Resi
            </button>
        </div>
    </form>
</div>

<script>
    // Script Sederhana untuk Kalkulator Ongkir Real-time
    const zonaSelect = document.getElementById('zona_tujuan');
    const beratInput = document.getElementById('berat_kg');
    const layananSelect = document.getElementById('jenis_layanan');
    const labelBeratTagih = document.getElementById('label_berat_tagih');
    const labelTotalOngkir = document.getElementById('label_total_ongkir');
    
    // Toggle input COD
    document.getElementById('is_cod').addEventListener('change', function() {
        document.getElementById('cod_input').classList.toggle('hidden', !this.checked);
    });

    function hitungOngkir() {
        const selectedOption = zonaSelect.options[zonaSelect.selectedIndex];
        const hargaPerKg = parseInt(selectedOption.getAttribute('data-harga')) || 0;
        
        let beratActual = parseFloat(beratInput.value) || 0;
        let beratTagih = Math.ceil(beratActual); // Pembulatan ke atas
        if(beratTagih < 1) beratTagih = 1; // Minimal 1 kg
        
        let total = hargaPerKg * beratTagih;
        
        if(layananSelect.value === 'Express') {
            total += 5000;
        }

        labelBeratTagih.innerText = beratTagih + ' Kg';
        labelTotalOngkir.innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    zonaSelect.addEventListener('change', hitungOngkir);
    beratInput.addEventListener('input', hitungOngkir);
    layananSelect.addEventListener('change', hitungOngkir);
</script>
@endsection