<div wire:poll.5s>
    <div class="d-flex gap-2 mb-3">
        <input type="number" min="0" wire:model.defer="tahun" class="form-control" placeholder="Tahun (0=semua)">
        <select wire:model.defer="bulan" class="form-select">
            <option value="0">Semua Bulan</option>
            @foreach(range(1,12) as $b)
                <option value="{{ $b }}">{{ $b }}</option>
            @endforeach
        </select>
        <input type="text" wire:model.defer="nik" class="form-control" placeholder="Cari NIK">
        <button wire:click="$refresh" class="btn btn-primary">Terapkan</button>
    </div>

    <table class="table table-striped align-middle">
        <thead>
            <tr>
                <th style="width:160px">NIK</th>
                <th>Nama Lengkap</th>
                <th>Kecamatan</th>
                <th style="width:140px">Tanggal</th>
                <th style="width:100px">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $r)
                <tr>
                    <td>{{ $r['nik'] }}</td>
                    <td>{{ $r['nama'] }}</td>
                    <td>{{ $r['kecamatan'] }}</td>
                    <td>{{ $r['tanggal'] }}</td>
                    <td>
                        <a href="{{ route('atasan.penerima.edit', $r['nik']) }}" class="btn btn-sm btn-warning">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-muted text-center">Belum ada data</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
