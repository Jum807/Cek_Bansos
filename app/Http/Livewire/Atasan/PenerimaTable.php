<?php
declare(strict_types=1);

namespace App\Http\Livewire\Atasan;

use Livewire\Component;
use App\Services\PenerimaService;

class PenerimaTable extends Component
{
    /** @var int */
    public $tahun = 0;

    /** @var int */
    public $bulan = 0;

    /** @var string */
    public $nik = '';

    // (opsional) sinkronkan query string ?tahun=&bulan=&nik=
    protected $updatesQueryString = ['tahun', 'bulan', 'nik'];

    public function render()
    {
        /** @var PenerimaService $svc */
        $svc = app(PenerimaService::class);

        $rows = $svc->getFromPetugas([
            'tahun' => (int) $this->tahun,
            'bulan' => (int) $this->bulan,
            'nik'   => trim((string) $this->nik),
        ]);

        return view('livewire.atasan.penerima-table', [
            'rows' => $rows,
        ]);
    }
}
