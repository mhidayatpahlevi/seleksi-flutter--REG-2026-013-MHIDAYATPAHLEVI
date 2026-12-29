<div class="table-responsive">
    <table class="table text-gray-800 text-nowrap mb-0">
        <thead>
            <tr>@if($showEmployee ?? false)<th>Pegawai</th><th>Unit kerja</th>@endif<th>Tanggal</th><th>Masuk (WIB)</th><th>Pulang (WIB)</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    @if($showEmployee ?? false)
                        <td><a href="{{ route('pegawai.show',$record->id) }}">{{ $record->nama }}</a><small class="d-block">NIP {{ $record->nip }}</small></td>
                        <td>{{ $record->nama_unit }}</td>
                    @endif
                    <td>{{ \Illuminate\Support\Carbon::parse($record->tanggal)->locale('id')->isoFormat('D MMMM YYYY') }}</td>
                    @foreach([$record->jam_masuk, $record->jam_pulang] as $time)
                        <td>{{ $time ? \Illuminate\Support\Carbon::parse($time)->timezone('Asia/Jakarta')->format('H:i') : '—' }}</td>
                    @endforeach
                    <td><span class="badge badge-{{ $record->status === 'hadir' ? 'success' : 'warning' }}">{{ ucfirst($record->status) }}</span>
                        @if($record->pulang_awal ?? false) <span class="badge badge-warning">Pulang awal</span> @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ ($showEmployee ?? false) ? 6 : 4 }}" class="text-center py-5">Belum ada data presensi.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
