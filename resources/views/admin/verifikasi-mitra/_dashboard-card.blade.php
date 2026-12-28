{{--
    Kartu antrean verifikasi mitra di dashboard admin.
    Butuh $mitraQueue (docs/approval-mitra/kontrak-frontend.md §3):
    ['count' => int, 'late_count' => int (menunggu > 3 hari), 'items' => [['key','nama','jenis','submitted_at','late' => bool], … maks. 4, terbaru dulu]]
--}}
@php
    $q = $mitraQueue;
    $ago = fn ($iso) => \Illuminate\Support\Carbon::parse($iso)->locale('id')->diffForHumans();
@endphp
<div class="panel anim-2" aria-labelledby="mitra-queue-title">
    <div class="flex items-center gap-3 flex-wrap">
        <span class="inline-flex items-center justify-center shrink-0" style="width:36px;height:36px;border-radius:11px;background:#e6fbf7;color:#0f766e;"><i class="fas fa-user-check"></i></span>
        <div class="min-w-0">
            <p class="section-label" id="mitra-queue-title" style="margin:0;">Pengajuan Mitra Menunggu</p>
            <p style="margin:2px 0 0;font-size:12.5px;color:#64748b;">
                @if ($q['count'] === 0)
                    Tidak ada pengajuan yang perlu ditinjau
                @else
                    {{ $q['count'] }} pengajuan perlu ditinjau
                    @if ($q['late_count'] > 0)<b style="color:#dc2626;"> · {{ $q['late_count'] }} lewat 3 hari</b>@endif
                @endif
                @if (($q['draf_count'] ?? 0) > 0)
                    <a href="{{ route('admin.verifikasi-mitra.index', ['status' => 'draf']) }}" style="color:#64748b;text-decoration:underline;"> · {{ $q['draf_count'] }} akun belum mengajukan</a>
                @endif
            </p>
        </div>
        <a href="{{ route('admin.verifikasi-mitra.index') }}" class="page-back" style="margin-left:auto;padding:7px 12px;font-size:12px;">Buka antrean <i class="fas fa-arrow-right"></i></a>
    </div>

    @if ($q['items'])
        <ul style="list-style:none;margin:14px 0 0;padding:0;display:grid;grid-template-columns:minmax(0,1fr);gap:8px;">
            @foreach ($q['items'] as $it)
                <li>
                    <a href="{{ route('admin.verifikasi-mitra.show', $it['key']) }}"
                       style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:12px;border:1px solid {{ $it['late'] ? '#fecaca' : '#e8edf6' }};background:{{ $it['late'] ? '#fff5f5' : '#f8fafc' }};text-decoration:none;">
                        <i class="fas {{ $it['jenis'] === 'industri' ? 'fa-building' : 'fa-school' }}" style="width:18px;text-align:center;color:#64748b;"></i>
                        <span style="min-width:0;flex:1;">
                            <span style="display:block;font-size:13.5px;font-weight:700;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $it['nama'] }}</span>
                            <span style="display:block;font-size:12px;color:#64748b;">{{ $it['jenis'] === 'industri' ? 'Industri' : 'Pendidikan' }}</span>
                        </span>
                        <span style="font-size:12px;font-weight:700;white-space:nowrap;color:{{ $it['late'] ? '#dc2626' : '#d97706' }};">
                            @if ($it['late'])<i class="fas fa-triangle-exclamation"></i> @endif{{ $ago($it['submitted_at']) }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
