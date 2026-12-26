<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MuscleVerseAdminApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Ubah isi kartu Muscle Verse (judul, konten, aktif) lewat /api/admin/cards.
 * Kartu tidak bisa ditambah atau dihapus: kode kartu = gambar AR di kartu fisik.
 */
class CardController extends Controller
{
    public const TYPES = [
        'materi' => 'Materi', 'pengetahuan' => 'Pengetahuan', 'tantangan' => 'Tantangan',
        'kejadian' => 'Kejadian', 'recovery' => 'Recovery', 'battle' => 'Battle',
    ];

    /** Batas panjang isi kartu di Admin API. */
    public const MAX_CONTENT = 5000;

    public function __construct(private MuscleVerseAdminApi $api)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:50'],
            'tipe' => ['nullable', 'in:'.implode(',', array_keys(self::TYPES))],
            'level' => ['nullable', 'integer', 'between:1,3'],
            'aktif' => ['nullable', 'in:0,1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $filters['cari'] = trim((string) ($filters['cari'] ?? ''));

        $res = $this->api->cards($filters);

        return view('admin.kartu.index', [
            'filters' => $filters,
            'types' => self::TYPES,
            'error' => $res['ok'] ? null : $res['message'],
            'cards' => $res['ok'] ? array_values(array_filter((array) ($res['json']['data'] ?? []), 'is_array')) : [],
            'meta' => (array) ($res['json']['meta'] ?? []),
        ]);
    }

    public function edit(int $id): View|RedirectResponse
    {
        // Isi lengkap WAJIB diambil dari detail; daftar hanya berisi cuplikan.
        $res = $this->api->card($id);
        if (! $res['ok']) {
            return redirect()->route('admin.kartu.index')->withErrors(['api' => $this->notFound($res)]);
        }

        $card = (array) ($res['json']['kartu'] ?? []);

        return view('admin.kartu.edit', [
            'card' => $card,
            'types' => self::TYPES,
            'pages' => ($card['tipe'] ?? '') === 'materi' ? self::pages($card['konten'] ?? null) : [],
        ]);
    }

    /** DELETE /admin/kartu/{id}/halaman/{n}: hapus satu halaman kartu materi. */
    public function destroyPage(Request $request, int $id, int $n): RedirectResponse
    {
        $request->validate(['judul_halaman' => ['required', 'string', 'max:300']]);

        // Ambil isi TERBARU dari server, jangan dari form (bisa sudah berubah / terpotong)
        $res = $this->api->card($id);
        if (! $res['ok']) {
            return back()->withErrors(['api' => $this->notFound($res)]);
        }
        $card = (array) ($res['json']['kartu'] ?? []);
        if (($card['tipe'] ?? '') !== 'materi') {
            return back()->withErrors(['api' => 'Hapus per halaman hanya untuk kartu materi.']);
        }

        $pages = self::pages($card['konten'] ?? null);
        $target = $pages[$n - 1] ?? null;
        // Pastikan halaman yang dihapus masih sama dengan yang dilihat admin
        if ($target === null || $target['title'] !== $request->input('judul_halaman')) {
            return redirect()->route('admin.kartu.edit', $id)
                ->withErrors(['api' => 'Isi kartu sudah berubah sejak halaman ini dibuka. Periksa lagi lalu ulangi.']);
        }
        if (count($pages) <= 1) {
            return back()->withErrors(['api' => 'Kartu materi harus punya minimal 1 halaman. Ubah isinya saja bila perlu.']);
        }

        unset($pages[$n - 1]);
        $konten = implode("\n\n", array_column($pages, 'raw'));

        return $this->saveContent($request, $id, $card, $konten, 'Halaman "'.$target['title'].'" dihapus dari '.($card['kode'] ?? 'kartu').'.');
    }

    /** DELETE /admin/kartu/{id}/isi: kosongkan isi teks kartu (bukan materi). */
    public function clearContent(Request $request, int $id): RedirectResponse
    {
        $res = $this->api->card($id);
        if (! $res['ok']) {
            return back()->withErrors(['api' => $this->notFound($res)]);
        }
        $card = (array) ($res['json']['kartu'] ?? []);
        if (($card['tipe'] ?? '') === 'materi') {
            return back()->withErrors(['api' => 'Isi kartu materi tidak bisa dikosongkan. Hapus per halaman saja.']);
        }

        return $this->saveContent($request, $id, $card, null, 'Isi '.($card['kode'] ?? 'kartu').' dikosongkan.');
    }

    /**
     * Pecah isi kartu materi menjadi halaman (dipisah baris kosong, format "Judul: isi").
     *
     * @return list<array{title: string, body: string, raw: string}>
     */
    public static function pages(?string $konten): array
    {
        if (! filled($konten)) {
            return [];
        }
        $parts = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $konten)));

        return array_values(array_map(function ($raw) {
            $raw = trim($raw);
            [$title, $body] = str_contains($raw, ':') ? array_map('trim', explode(':', $raw, 2)) : ['', $raw];

            return ['title' => $title !== '' ? $title : mb_strimwidth($raw, 0, 40, '…'), 'body' => $body, 'raw' => $raw];
        }, array_filter($parts, fn ($p) => trim($p) !== '')));
    }

    private function saveContent(Request $request, int $id, array $card, ?string $konten, string $status): RedirectResponse
    {
        // Hanya isi yang berubah; judul dan status aktif tidak ikut dikirim
        $res = $this->api->updateCard($id, ['konten' => $konten]);
        if (! $res['ok']) {
            return redirect()->route('admin.kartu.edit', $id)
                ->withErrors(['api' => $res['status'] === 422 ? collect($res['errors'])->flatten()->first() ?? $res['message'] : $this->notFound($res)]);
        }
        Log::info('Panel admin: isi kartu dihapus sebagian', ['admin' => $request->user()->email, 'kartu' => $id]);

        return redirect()->route('admin.kartu.edit', $id)->with('status', $status);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'konten' => ['nullable', 'string', 'max:'.self::MAX_CONTENT],
        ], [
            'required' => ':attribute wajib diisi.',
            'max' => ':attribute maksimal :max karakter.',
        ], ['judul' => 'Judul', 'konten' => 'Isi kartu']);

        // Samakan baris baru (Windows \r\n) tanpa menghapus baris kosong pemisah halaman materi
        $data['konten'] = filled($data['konten'] ?? null) ? str_replace("\r\n", "\n", $data['konten']) : null;
        $data['aktif'] = $request->boolean('aktif');

        // Bandingkan dengan isi TERBARU di server, lalu kirim hanya kolom yang berubah
        $current = $this->api->card($id);
        if (! $current['ok']) {
            return back()->withErrors(['api' => $this->notFound($current)])->withInput();
        }
        $card = (array) ($current['json']['kartu'] ?? []);
        $changes = self::changes($card, $data);

        if (! $changes) {
            return redirect()->route('admin.kartu.edit', $id)->with('status', 'Tidak ada perubahan, jadi tidak ada yang dikirim ke server.');
        }

        $res = $this->api->updateCard($id, $changes);
        if (! $res['ok']) {
            $errors = $res['status'] === 422 && $res['errors']
                ? collect($res['errors'])->mapWithKeys(fn ($m, $f) => [in_array($f, ['judul', 'konten', 'aktif'], true) ? $f : 'api' => (array) $m])->all()
                : ['api' => [$this->notFound($res)]];

            return back()->withErrors($errors)->withInput();
        }
        Log::info('Panel admin: kartu diubah', ['admin' => $request->user()->email, 'kartu' => $id, 'kolom' => array_keys($changes)]);

        $kode = $res['json']['kartu']['kode'] ?? 'Kartu';

        return redirect()->route('admin.kartu.edit', $id)->with('status', "{$kode} disimpan. Perubahan langsung berlaku saat kartu dipindai.");
    }

    /**
     * Kolom yang berbeda dari data kartu di server.
     *
     * @param  array{judul: string, konten: ?string, aktif: bool}  $new
     * @return array<string, mixed>
     */
    public static function changes(array $card, array $new): array
    {
        $text = fn ($v) => str_replace("\r\n", "\n", (string) ($v ?? ''));
        $changes = [];

        if ($new['judul'] !== (string) ($card['judul'] ?? '')) {
            $changes['judul'] = $new['judul'];
        }
        if ($text($new['konten']) !== $text($card['konten'] ?? null)) {
            $changes['konten'] = $new['konten'];
        }
        if ($new['aktif'] !== (bool) ($card['aktif'] ?? false)) {
            $changes['aktif'] = $new['aktif'];
        }

        return $changes;
    }

    private function notFound(array $res): string
    {
        return $res['status'] === 404 ? 'Kartu tidak ditemukan.' : $res['message'];
    }
}
