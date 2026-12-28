<?php

namespace App\Support;

/**
 * Membaca foto boardgame dari public/images/boardgame/ secara otomatis,
 * jadi menambah foto cukup dengan menaruh file (tanpa mengubah kode).
 *
 * Aturan nama file:
 *  - isi-kotak.jpg            → foto utama (Beranda "Isi Kotak" dan Guidebook "Komponen")
 *  - 01-papan-permainan.jpg   → galeri; angka di depan menentukan urutan dan tidak ikut tampil,
 *                               sisanya menjadi keterangan ("Papan permainan")
 */
class BoardgamePhotos
{
    public const FOLDER = 'images/boardgame';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** @return array{main: ?array, gallery: list<array>} */
    public static function all(): array
    {
        $dir = public_path(self::FOLDER);
        $main = null;
        $gallery = [];

        foreach (is_dir($dir) ? scandir($dir) : [] as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if ($file[0] === '.' || ! in_array($ext, self::EXTENSIONS, true)) {
                continue;
            }

            $size = @getimagesize($dir.DIRECTORY_SEPARATOR.$file);
            if (! $size) {
                continue; // bukan gambar yang valid
            }

            $name = pathinfo($file, PATHINFO_FILENAME);
            $photo = [
                'url' => asset(self::FOLDER.'/'.rawurlencode($file)),
                'caption' => self::caption($name),
                'width' => $size[0],
                'height' => $size[1],
            ];

            if (strtolower($name) === 'isi-kotak') {
                $main = $photo;
            } else {
                $gallery[strtolower($file)] = $photo;
            }
        }

        ksort($gallery, SORT_NATURAL);

        return ['main' => $main, 'gallery' => array_values($gallery)];
    }

    /** "02-kartu_tantangan" → "Kartu tantangan" */
    public static function caption(string $name): string
    {
        $text = preg_replace('/^\d+[\s._-]*/', '', $name);
        $text = trim(preg_replace('/[\s._-]+/', ' ', $text));

        return $text === '' ? 'Foto boardgame' : ucfirst(strtolower($text));
    }
}
