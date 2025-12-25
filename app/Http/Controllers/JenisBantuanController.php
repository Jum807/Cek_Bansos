<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Kreait\Firebase\Factory;

class JenisBantuanController extends Controller
{
    protected function db()
    {
        return (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')))
            ->withDatabaseUri(env('FIREBASE_DATABASE_URL'))
            ->createDatabase();
    }

    public function index()
    {
        $db  = $this->db();
        $ref = $db->getReference('jenis_bantuan')->getValue() ?? [];
        $rows = [];
        foreach ($ref as $id => $val) {
            if (is_array($val)) {
                $nama = trim($val['nama'] ?? '');
                if ($nama === '') continue;
                $rows[] = [
                    'id'       => $id,
                    'nama'     => $nama,
                    'kategori' => $val['kategori'] ?? ($val['jenis'] ?? null),
                ];
            } else {
                $nama = trim((string)$val);
                if ($nama === '') continue;
                $rows[] = [
                    'id'       => $id,
                    'nama'     => $nama,
                    'kategori' => null,
                ];
            }
        }
        usort($rows, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
        return view('petugas.JenisBantuan.index', compact('rows'));
    }

    public function create()
    {
        return view('petugas.JenisBantuan.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'     => 'required|string|min:2|max:100',
            'kategori' => 'nullable|string|max:50', // kolom opsional untuk UI
        ]);

        $db   = $this->db();
        $nama = trim($data['nama']);
        $slug = Str::slug($nama);
        $key = $slug; $i = 2;
        while ($db->getReference("jenis_bantuan/$key")->getValue()) {
            $key = $slug.'-'.$i++;
        }

        $payload = ['nama' => $nama];
        if (!empty($data['kategori'])) {
            $payload['kategori'] = trim($data['kategori']);
        }

        $db->getReference("jenis_bantuan/$key")->set($payload);
        return redirect()->route('petugas.jenis.index')->with('success', 'Jenis bantuan ditambahkan.');
    }

    public function edit(string $id)
    {
        $db   = $this->db();
        $item = $db->getReference("jenis_bantuan/$id")->getValue();

        if (!$item) {
            return redirect()->route('petugas.jenis.index')->with('error', 'Data tidak ditemukan.');
        }

        $nama     = is_array($item) ? ($item['nama'] ?? '') : (string)$item;
        $kategori = is_array($item) ? ($item['kategori'] ?? ($item['jenis'] ?? '')) : '';

        return view('petugas.JenisBantuan.edit', compact('id','nama','kategori'));
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'nama'     => 'required|string|min:2|max:100',
            'kategori' => 'nullable|string|max:50',
        ]);

        $db = $this->db();
        if (!$db->getReference("jenis_bantuan/$id")->getValue()) {
            return redirect()->route('petugas.jenis.index')->with('error', 'Data tidak ditemukan.');
        }

        $payload = ['nama' => trim($data['nama'])];
        if ($request->has('kategori')) {
            $kat = trim((string)($data['kategori'] ?? ''));
            if ($kat === '') {
                $db->getReference("jenis_bantuan/$id/kategori")->remove();
            } else {
                $payload['kategori'] = $kat;
            }
        }

        $db->getReference("jenis_bantuan/$id")->update($payload);

        return redirect()->route('petugas.jenis.index')->with('success', 'Jenis bantuan diperbarui.');
    }
    public function destroy(string $id)
    {
        $db = $this->db();
        if (!$db->getReference("jenis_bantuan/$id")->getValue()) {
            return redirect()->route('petugas.jenis.index')->with('error', 'Data tidak ditemukan.');
        }

        $db->getReference("jenis_bantuan/$id")->remove();
        return redirect()->route('petugas.jenis.index')->with('success', 'Jenis bantuan dihapus.');
    }
}
