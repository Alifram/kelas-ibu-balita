@extends('layouts.app')

@section('title', 'Riwayat Pengukuran Balita')
@section('subtitle', 'Riwayat pemantauan pertumbuhan dan perkembangan balita.')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">{{ $balita->nama }}</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $balita->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                        @if ($balita->tanggal_lahir)
                            · Lahir {{ $balita->tanggal_lahir->format('d-m-Y') }}
                        @endif
                    </p>
                </div>

                <a href="{{ route('admin.tumbuh-kembang.index') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Kembali ke Monitoring
                </a>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 border-t border-gray-100 pt-5 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-gray-500">Ibu / Wali</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $balita->ibuWali?->nama ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Posyandu</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $balita->ibuWali?->posyandu?->nama ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Kelas</p>
                    <p class="mt-1 font-medium text-gray-800">
                        {{ $balita->kelas?->nama ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-800">Riwayat Pengukuran</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Daftar hasil pengukuran balita berdasarkan tanggal terbaru.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tanggal</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Umur</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Berat Badan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tinggi Badan</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Lingkar Kepala</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Status</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase text-gray-500">Keterangan</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($riwayat as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->tanggal?->format('d-m-Y') ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->umur_bulan !== null ? $item->umur_bulan . ' bulan' : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->berat_badan !== null ? $item->berat_badan . ' kg' : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->tinggi_badan !== null ? $item->tinggi_badan . ' cm' : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    {{ $item->lingkar_kepala !== null ? $item->lingkar_kepala . ' cm' : '-' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($item->status_risiko === 'normal')
                                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                            Normal
                                        </span>
                                    @elseif ($item->status_risiko === 'berisiko')
                                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                            Berisiko
                                        </span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                </td>

                                <td class="min-w-48 px-5 py-4 text-sm text-gray-700">
                                    {{ $item->keterangan ?: $item->catatan ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-gray-500">
                                    Belum ada riwayat pengukuran untuk balita ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($riwayat->hasPages())
                <div class="border-t border-gray-200 px-5 py-4">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
