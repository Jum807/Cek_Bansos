<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Kreait\Firebase\Factory;

class JenisBantuanController extends Controller
{
    /** @var \Kreait\Firebase\Database */
    protected $db;

    public function __construct()
    {

        $this->db = (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')))
            ->withDatabaseUri(env('FIREBASE_DATABASE_URL'))
            ->createDatabase();
    }
    private function render(string $name, array $data = [])
    {
        $candidates = [
            "petugas.JenisBantuan.$name",
            "petugas.jenis.$name",
            "petugas.jenis_bantuan.$name",
        ];

        foreach ($candidates as $view) {
            if (View::exists($view)) {
                return view($view, $data);
            }
        }

        $msg = 'View tidak ditemukan. Dicoba: ' . implode(' | ', $candidates);
        abort(500, $msg);
    }
    public function index()
    {
        $raw = $this->db->getReference('jenis_bantuan')->getValue() ?? [];
        $rows = [];
        foreach ($raw as $id => $val) {
            $nama = is_array($val) ? (string)($val['nama'] ?? '') : (string)$val;
            $nama = trim($nama);
            if ($nama === '') {
                continue;
            }

            $rows[] = [
                'id'       => (string)$id,
                'nama'     => $nama,
                'kategori' => is_array($val) ? ($val['kategori'] ?? ($val['jenis'] ?? null)) : null,
            ];
        }

        usort($rows, static fn($a, $b) => strcasecmp($a['nama'], $b['nama']));

        return $this->render('index', compact('rows'));
    }

    public function create()
    {
        return $this->render('create');
    }

    public function store(Request $request)
    {
        $v = Validator::make(
            $request->all(),
            [
                'nama'     => 'required|string|min:2|max:120',
                'kategori' => 'required|string|max:120',
            ],
            [
                'nama.required'     => 'Nama jenis bantuan wajib diisi.',
                'kategori.required' => 'Kategori wajib diisi.',
            ]
        );

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $namaBaru     = trim((string)$request->input('nama', ''));
        $kategoriBaru = trim((string)$request->input('kategori', ''));
        $exists = $this->db->getReference('jenis_bantuan')->getValue() ?? [];
        foreach ($exists as $val) {
            $nama = is_array($val) ? ($val['nama'] ?? '') : (string)$val;
            if (mb_strtolower(trim($nama)) === mb_strtolower($namaBaru)) {
                return back()
                    ->with('error', 'Nama jenis bantuan sudah ada.')
                    ->withInput();
            }
        }

        $payload = [
            'nama'     => $namaBaru,
            'kategori' => $kategoriBaru,
        ];


        $this->db->getReference('jenis_bantuan')->push($payload);

        return redirect()
            ->route('petugas.jenis.index')
            ->with('success', 'Jenis bantuan berhasil ditambahkan.');
    }

    public function edit(string $id)
    {
        $snap = $this->db->getReference("jenis_bantuan/{$id}")->getSnapshot();
        if (!$snap->exists()) {
            return redirect()
                ->route('petugas.jenis.index')
                ->with('error', 'Data tidak ditemukan.');
        }

        $row = $snap->getValue();

        $nama     = is_array($row) ? (string)($row['nama'] ?? '') : (string)$row;
        $kategori = is_array($row) ? (string)($row['kategori'] ?? ($row['jenis'] ?? '')) : '';

        return $this->render('edit', compact('id', 'nama', 'kategori'));
    }
    public function update(Request $request, string $id)
    {
        $v = Validator::make(
            $request->all(),
            [
                'nama'     => 'required|string|min:2|max:120',
                'kategori' => 'required|string|max:120',
            ],
            [
                'nama.required'     => 'Nama jenis bantuan wajib diisi.',
                'kategori.required' => 'Kategori wajib diisi.',
            ]
        );

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $ref  = $this->db->getReference("jenis_bantuan/{$id}");
        $snap = $ref->getSnapshot();
        if (!$snap->exists()) {
            return redirect()
                ->route('petugas.jenis.index')
                ->with('error', 'Data tidak ditemukan.');
        }

        $namaBaru     = trim((string)$request->input('nama', ''));
        $kategoriBaru = trim((string)$request->input('kategori', ''));
        $all = $this->db->getReference('jenis_bantuan')->getValue() ?? [];
        foreach ($all as $otherId => $val) {
            if ((string)$otherId === (string)$id) {
                continue;
            }

            $nama = is_array($val) ? ($val['nama'] ?? '') : (string)$val;
            if (mb_strtolower(trim($nama)) === mb_strtolower($namaBaru)) {
                return back()
                    ->with('error', 'Nama jenis bantuan sudah ada.')
                    ->withInput();
            }
        }

        $update = [
            'nama'     => $namaBaru,
            'kategori' => $kategoriBaru,
        ];

        $this->db->getReference("jenis_bantuan/{$id}/jenis")->remove();

        $ref->update($update);

        return redirect()
            ->route('petugas.jenis.index')
            ->with('success', 'Jenis bantuan berhasil diupdate.');
    }


    public function destroy(string $id)
    {
        $this->db->getReference("jenis_bantuan/{$id}")->remove();

        return redirect()
            ->route('petugas.jenis.index')
            ->with('success', 'Jenis bantuan berhasil dihapus.');
    }
}
