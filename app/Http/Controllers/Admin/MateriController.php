<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Materi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MateriController extends Controller
{
    public function index(Request $request): View
    {
        $query = Materi::withCount('kelas');

        $query->when($request->filled('q'), function ($query) use ($request) {
            $cari = $request->string('q')->toString();

            $query->where('judul', 'like', "%{$cari}%");
        });

        $query->when($request->filled('kategori'), function ($query) use ($request) {
            $query->where('kategori', $request->input('kategori'));
        });

        $materi = $query
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $statistik = [
            'total' => Materi::count(),
            'terdistribusi' => Materi::has('kelas')->count(),
            'berkas' => Materi::whereNotNull('file_path')->count(),
            'kelas' => Kelas::has('materi')->count(),
        ];

        return view('admin.materi.index', compact(
            'materi',
            'statistik'
        ));
    }

    public function create(): View
    {
        return view('admin.materi.form', [
            'materi' => new Materi(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, true);

        Materi::create($data);

        return redirect()
            ->route('admin.materi.index')
            ->with(
                'success',
                'Materi berhasil ditambahkan. Lanjutkan ke Distribusi Materi untuk membagikannya.'
            );
    }

    public function edit(Materi $materi): View
    {
        return view('admin.materi.form', compact('materi'));
    }

    public function update(
        Request $request,
        Materi $materi
    ): RedirectResponse {
        $data = $this->validasi(
            $request,
            !$materi->file_path
        );

        $fileLama = $materi->file_path;
        $fileBaru = $data['file_path'] ?? null;

        $materi->update($data);

        // Hapus file lama hanya setelah data berhasil diperbarui.
        if ($fileBaru && $fileLama) {
            Storage::disk('materials')->delete($fileLama);
        }

        return redirect()
            ->route('admin.materi.index')
            ->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(Materi $materi): RedirectResponse
    {
        $filePath = $materi->file_path;

        // Relasi pivot kelas_materi akan terhapus melalui cascade.
        $materi->delete();

        if ($filePath) {
            Storage::disk('materials')->delete($filePath);
        }

        return redirect()
            ->route('admin.materi.index')
            ->with(
                'success',
                'Materi beserta distribusinya berhasil dihapus.'
            );
    }

    private function validasi(
        Request $request,
        bool $berkasWajib
    ): array {
        $data = $request->validate([
            'judul' => [
                'required',
                'string',
                'max:150',
            ],

            'kategori' => [
                'required',
                Rule::in(Materi::KATEGORI),
            ],

            'kelompok_usia' => [
                'nullable',
                Rule::in(array_keys(Kelas::KELOMPOK_USIA)),
            ],

            'deskripsi' => [
                'nullable',
                'string',
                'max:500',
            ],

            'konten' => [
                $berkasWajib ? 'required_without:berkas' : 'nullable',
                'nullable',
                'string',
            ],

            'berkas' => [
                'nullable',
                'file',
                'mimes:pdf,mp4,webm,jpg,jpeg,png,doc,docx,ppt,pptx',
                'max:10240',
            ],
        ], [
            'judul.required' => 'Judul materi wajib diisi.',
            'judul.max' => 'Judul materi maksimal 150 karakter.',

            'kategori.required' => 'Kategori materi wajib dipilih.',
            'kategori.in' => 'Kategori materi tidak tersedia.',

            'kelompok_usia.in' => 'Kelompok usia yang dipilih tidak tersedia.',

            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',

            'konten.required_without' => 'Isi materi wajib diisi jika tidak mengunggah berkas.',

            'berkas.file' => 'Berkas yang diunggah tidak valid.',
            'berkas.mimes' => 'Format berkas harus PDF, MP4, WEBM, JPG, JPEG, PNG, DOC, DOCX, PPT, atau PPTX.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        if ($request->hasFile('berkas')) {
            $file = $request->file('berkas');

            $path = $file->store('materi', 'materials');

            if (!$path) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas gagal disimpan. Silakan coba kembali.',
                ]);
            }

            $data['file_path'] = $path;
            $data['file_nama'] = $file->getClientOriginalName();
            $data['file_ukuran'] = $file->getSize();
            $data['tipe'] = Materi::tipeDariEkstensi(
                $file->getClientOriginalExtension()
            );
        } elseif ($berkasWajib) {
            $data['tipe'] = 'artikel';
        }

        unset($data['berkas']);

        return $data;
    }
}