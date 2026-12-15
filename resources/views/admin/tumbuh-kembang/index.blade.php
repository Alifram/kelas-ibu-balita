@extends('layouts.app')

@section('title', 'Monitoring Tumbuh Kembang')
@section('subtitle', 'Pemantauan hasil pengukuran tumbuh kembang balita.')

@section('content')
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @php
                $kartu = [
                    ['label' => 'Total Balita', 'nilai' => $statistik['total'] ?? 0],
                    ['label' => 'Pernah Diukur', 'nilai' => $statistik['diukur'] ?? 0],
                    ['label' => 'Status Normal', 'nilai' => $statistik['normal'] ?? 0],
                    ['label' => 'Berisiko', 'nilai' => $statistik['berisiko'] ?? 0],
                    ['label' => 'Belum Dinilai', 'nilai' => $statistik['belum_dinilai'] ?? 0],
                ];
            @endphp

            @foreach ($kartu as $item)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">{{ $item['label'] }}</p>
                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ number_format($item['nilai']) }}
                    </p>
                </div>
            @endforeach
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.tumbuh-kembang.index') }}"
                class="grid grid-cols-1 gap-4 md:grid-cols-4">

                <div>
                    <label for="cari" class="mb-1 block text-sm font-medium text-gray-700">
                        Cari Balita / Ibu
                    </label>
                    <input
                        type="text"
                        id="cari"
                        name="cari"
                        value="{{ request('cari') }}"
                        placeholder="Masukkan nama..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div>
                    <label for="posyandu_id" class="mb-1 block text-sm font-medium text-gray-700">
                        Posyandu
                    </label>
                    <select
                        id="posyandu_id"
                        name="posyandu_id"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                        <option value="">Semua Posyandu</option>
                        @foreach ($posyandu as $item)
                            <option value="{{ $item->id }}"
                                @selected((string) request('posyandu_id') === (string) $item->id)>
                                {{ $item->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-gray-700">
                        Status Pengukuran
                    </label>
                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                        <option value="">Semua Status</option>
                        <option value="normal" @selected(request('status') === 'normal')>
                            Normal
                        </option>
                        <option value="berisiko" @selected(request('status') === 'berisiko')>
                            Berisiko
                        </option>
                        <option value="belum_dinilai" @selected(request('status') === 'belum_dinilai')>
                            Belum Dinilai
                        </option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Terapkan
                    </button>
                    <a href="{{ route('admin.tumbuh-kembang.index') }}"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-800">Data Pemantauan Balita</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Status ditampilkan berdasarkan pengukuran terakhir setiap balita.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Balita</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Ibu / Wali</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Posyandu</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Kelas</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Pengukuran Terakhir</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($balita as $item)
                            @php
                                $pengukuran = $item->pengukuranTerakhir;
                                $status = $pengukuran?->status_risiko;
                            @endphp

                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-medium text-gray-800">{{ $item->nama }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->ibuWali?->nama ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->ibuWali?->posyandu?->nama ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->kelas?->nama ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    @if ($pengukuran)
                                        <p>{{ $pengukuran->tanggal?->format('d-m-Y') ?? '-' }}</p>
                                        <p class="text-xs text-gray-500">
                                            BB {{ $pengukuran->berat_badan ?? '-' }} kg
                                            · TB {{ $pengukuran->tinggi_badan ?? '-' }} cm
                                        </p>
                                    @else
                                        <span class="text-gray-400">Belum ada pengukuran</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($status === 'normal')
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            Normal
                                        </span>
                                    @elseif ($status === 'berisiko')
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            Berisiko
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a
                                        href="{{ route('admin.tumbuh-kembang.riwayat', $item) }}"
                                        class="text-sm font-semibold text-blue-600 hover:text-blue-800"
                                    >
                                        Lihat Riwayat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-gray-500">
                                    Tidak ada data balita yang sesuai dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($balita->hasPages())
                <div class="border-t border-gray-200 px-5 py-4">
                    {{ $balita->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
