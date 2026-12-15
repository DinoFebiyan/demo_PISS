@extends($layout)

@section('title', 'Referensi AI — JEB')
@section('header_title', 'Referensi AI')

@section('content')
<style>
    .ref-wrapper { width: 100%; }

    .ref-toolbar {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .ref-search {
        position: relative;
        flex: 1 1 260px;
        min-width: 0;
    }

    .ref-search input {
        width: 100%;
        padding: 11px 42px 11px 15px;
        border: 1px solid var(--abu-border);
        border-radius: 10px;
        background: #fff;
        font-family: inherit;
        font-size: 0.85rem;
        color: var(--teks);
        outline: none;
    }

    .ref-search input:focus { border-color: var(--merah); }

    .ref-search button {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        border: none;
        background: none;
        color: var(--emas);
        cursor: pointer;
        padding: 6px 9px;
    }

    .ref-btn-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: var(--merah);
        color: #fff;
        text-decoration: none;
        padding: 11px 18px;
        border-radius: 10px;
        font-size: 0.82rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .ref-btn-add:hover { background: var(--merah-gelap); }

    .ref-card {
        background: #fff;
        border: 1px solid var(--abu-border);
        border-radius: 14px;
        overflow: hidden;
    }

    .ref-card-head {
        padding: 16px 22px;
        border-bottom: 1px solid var(--abu-border);
    }

    .ref-card-head h3 { font-size: 0.95rem; color: var(--teks); }

    .ref-card-head p {
        font-size: 0.75rem;
        color: var(--teks-abu);
        margin-top: 3px;
    }

    .ref-table-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .ref-table {
        width: 100%;
        min-width: 880px;
        border-collapse: collapse;
    }

    .ref-table thead { background: #F5EBEB; }

    .ref-table th {
        text-align: left;
        padding: 13px 16px;
        font-size: 0.7rem;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: #b07d7d;
        font-weight: 700;
        white-space: nowrap;
    }

    .ref-table td {
        padding: 13px 16px;
        border-top: 1px solid #f0e8e8;
        font-size: 0.82rem;
        color: var(--teks);
        vertical-align: top;
    }

    .ref-img {
        width: 64px;
        height: 52px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid var(--abu-border);
        background: #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #9ca3af;
    }

    .ref-nama { font-weight: 700; }

    .ref-muted { color: var(--teks-abu); font-size: 0.76rem; line-height: 1.5; }

    .ref-actions { white-space: nowrap; }

    .ref-btn-edit,
    .ref-btn-hapus {
        display: inline-block;
        border: none;
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        margin-right: 4px;
    }

    .ref-btn-edit { background: #eff6ff; color: #3b82f6; }
    .ref-btn-hapus { background: #fef2f2; color: #ef4444; }

    .ref-pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 22px;
        border-top: 1px solid var(--abu-border);
    }

    .ref-pagination p { font-size: 0.75rem; color: var(--teks-abu); }

    .ref-pages { display: flex; gap: 6px; }

    .ref-pages a,
    .ref-pages span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        border: 1px solid var(--abu-border);
        background: #fff;
        color: var(--teks);
        font-size: 0.75rem;
        text-decoration: none;
    }

    .ref-pages span.active {
        background: var(--merah);
        color: #fff;
        border-color: var(--merah);
        font-weight: 700;
    }

    .ref-pages span.disabled { color: #ccc; cursor: not-allowed; }

    @media (max-width: 640px) {
        .ref-toolbar { gap: 8px; }
        .ref-btn-add { flex: 1 1 100%; }
    }
</style>

<div class="ref-wrapper">
    <div class="ref-toolbar">
        <form method="GET" action="{{ route($routePrefix.'.kelola-referensi-tari') }}" class="ref-search">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama referensi, kategori, busana, gerakan, atau filosofi...">
            <button type="submit" title="Cari"><i class="fas fa-search"></i></button>
        </form>
        <a href="{{ route($routePrefix.'.tambah-referensi-tari') }}" class="ref-btn-add">
            <i class="fas fa-plus"></i> Tambah Referensi AI
        </a>
    </div>

    <div class="ref-card">
        <div class="ref-card-head">
            <h3>Daftar Referensi AI</h3>
            <p>Data dan foto referensi di sini otomatis membantu AI mengenali tarian, festival/event, maupun busana & properti saat membuat draf Berita, Event, dan Katalog.</p>
        </div>

        <div class="ref-table-wrap">
            <table class="ref-table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Nama Referensi</th>
                        <th>Kategori</th>
                        <th>Nama Busana</th>
                        <th>Gerakan Khas</th>
                        <th>Filosofi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($referensi as $item)
                    <tr>
                        <td>
                            @if($item->gambar_referensi && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->gambar_referensi))
                                <img src="{{ asset('storage/'.$item->gambar_referensi) }}" alt="{{ $item->nama_tari }}" class="ref-img">
                            @else
                                <div class="ref-img"><i class="fas fa-image"></i></div>
                            @endif
                        </td>
                        <td><span class="ref-nama">{{ $item->nama_tari }}</span></td>
                        <td class="ref-muted">
                            @php
                                $labelKategori = [
                                    'tari' => 'Tarian Tradisional / Kreasi',
                                    'event' => 'Festival / Event Sanggar',
                                    'busana' => 'Busana, Mahkota & Properti',
                                ][$item->kategori ?? 'tari'] ?? ($item->kategori ?? 'tari');
                            @endphp
                            {{ $labelKategori }}
                        </td>
                        <td class="ref-muted">{{ $item->nama_busana ? \Illuminate\Support\Str::limit($item->nama_busana, 90) : '—' }}</td>
                        <td class="ref-muted">{{ $item->gerakan_khas ? \Illuminate\Support\Str::limit($item->gerakan_khas, 90) : '—' }}</td>
                        <td class="ref-muted">{{ $item->filosofi ? \Illuminate\Support\Str::limit($item->filosofi, 90) : '—' }}</td>
                        <td class="ref-actions">
                            <a href="{{ route($routePrefix.'.edit-referensi-tari', $item->id) }}" class="ref-btn-edit">Edit</a>
                            <button class="ref-btn-hapus" onclick="showPopupHapus('delete-ref-{{ $item->id }}')">Hapus</button>
                            <form id="delete-ref-{{ $item->id }}" action="{{ route($routePrefix.'.hapus-referensi-tari', $item->id) }}" method="POST" style="display:none;">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="text-align:center; padding:28px; color:var(--teks-abu);">
                            Belum ada referensi. Tambahkan data tarian, event, atau busana agar AI lebih mengenali sanggar.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ref-pagination">
            @if($referensi->total() > 0)
                <p>Menampilkan {{ $referensi->firstItem() }} - {{ $referensi->lastItem() }} dari {{ $referensi->total() }} referensi</p>
            @else
                <p>Menampilkan 0 referensi</p>
            @endif

            <div class="ref-pages">
                @if($referensi->onFirstPage())
                    <span class="disabled"><i class="fas fa-chevron-left"></i></span>
                @else
                    <a href="{{ $referensi->previousPageUrl() }}"><i class="fas fa-chevron-left"></i></a>
                @endif

                <span class="active">{{ $referensi->currentPage() }}</span>

                @if($referensi->hasMorePages())
                    <a href="{{ $referensi->nextPageUrl() }}"><i class="fas fa-chevron-right"></i></a>
                @else
                    <span class="disabled"><i class="fas fa-chevron-right"></i></span>
                @endif
            </div>
        </div>
    </div>
</div>

@include('popup.hapus')
@endsection
