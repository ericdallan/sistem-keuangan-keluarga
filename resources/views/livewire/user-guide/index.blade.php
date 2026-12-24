{{-- resources/views/livewire/user-guide/index.blade.php --}}
<div class="py-2">
    <div class="container-fluid">

        {{-- Header Banner --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="px-4 py-3 text-white d-flex flex-wrap align-items-center justify-content-between gap-3"
                    style="background:var(--sk-primary-gradient);border-radius:1rem;box-shadow:0 4px 20px rgba(25,135,84,.25)">
                    <div>
                        <h5 class="fw-bold mb-0">
                            <i class="bi bi-book-half me-2"></i>Panduan Pengguna (User Guide)
                        </h5>
                        <p class="mb-0 opacity-75" style="font-size:.82rem">
                            Petunjuk lengkap penggunaan SKK.Digital untuk Admin (Suami), User (Istri), dan User (Anak)
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('user-guide.pdf', ['role' => $activeRole]) }}"
                            class="btn btn-light btn-sm rounded-pill fw-semibold d-flex align-items-center gap-2"
                            style="font-size:.78rem;padding:7px 14px;color:#146c43">
                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                            PDF {{ $activeGuide['short_title'] }}
                        </a>
                        <a href="{{ route('user-guide.pdf', ['role' => 'all']) }}"
                            class="btn btn-light btn-sm rounded-pill fw-semibold d-flex align-items-center gap-2"
                            style="font-size:.78rem;padding:7px 14px">
                            <i class="bi bi-download"></i>
                            PDF Lengkap (Semua Role)
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Role Tabs --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="p-2 d-flex flex-wrap gap-2"
                    style="background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.06)">
                    @foreach ($guides as $key => $guide)
                        @php $isActive = $activeRole === $key; @endphp
                        <button wire:click="setRole('{{ $key }}')" type="button"
                            class="btn btn-sm fw-semibold d-flex align-items-center gap-2 px-3 py-2"
                            style="border-radius:.75rem;border:none;{{ $isActive ? 'background:' . $guide['color'] . ';color:#fff' : 'background:#f8f9fa;color:#495057' }}">
                            <i class="bi {{ $guide['icon'] }}"></i>
                            <span>{{ $guide['title'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Active Role Guide Content --}}
        <div class="row g-4 mb-4">
            {{-- Left: Overview + Highlights + Tips --}}
            <div class="col-lg-5">
                <div class="p-4 h-100" style="background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.06)">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                            style="width:48px;height:48px;background:{{ $activeGuide['bg'] }};color:{{ $activeGuide['color'] }};font-size:1.35rem">
                            <i class="bi {{ $activeGuide['icon'] }}"></i>
                        </div>
                        <div>
                            <span class="badge rounded-pill mb-1"
                                style="background:{{ $activeGuide['bg'] }};color:{{ $activeGuide['color'] }};font-size:.7rem">
                                {{ $activeGuide['badge'] }}
                            </span>
                            <h5 class="fw-bold mb-0" style="font-size:1.05rem">{{ $activeGuide['title'] }}</h5>
                        </div>
                    </div>

                    <p class="text-muted mb-4" style="font-size:.85rem;line-height:1.6">
                        {{ $activeGuide['summary'] }}
                    </p>

                    <h6 class="fw-bold mb-2" style="font-size:.85rem;color:#2d3436">
                        <i class="bi bi-check2-circle me-1" style="color:{{ $activeGuide['color'] }}"></i>
                        Fitur &amp; Hak Akses Utama
                    </h6>
                    <ul class="list-unstyled mb-4" style="font-size:.82rem">
                        @foreach ($activeGuide['highlights'] as $item)
                            <li class="d-flex align-items-start gap-2 mb-2">
                                <i class="bi bi-check-circle-fill mt-1 flex-shrink-0"
                                    style="color:{{ $activeGuide['color'] }};font-size:.75rem"></i>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="p-3 rounded-3" style="background:#f8f9fa;border-left:4px solid {{ $activeGuide['color'] }}">
                        <div class="fw-bold mb-2" style="font-size:.8rem;color:{{ $activeGuide['color'] }}">
                            <i class="bi bi-lightbulb-fill me-1"></i>Tips Penggunaan
                        </div>
                        <ul class="mb-0 ps-3 text-muted" style="font-size:.78rem">
                            @foreach ($activeGuide['tips'] as $tip)
                                <li class="mb-1">{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Right: Step-by-Step Workflow --}}
            <div class="col-lg-7">
                <div class="p-4 h-100" style="background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.06)">
                    <h5 class="fw-bold mb-4" style="font-size:1rem">
                        <i class="bi bi-signpost-split me-2" style="color:{{ $activeGuide['color'] }}"></i>
                        Alur Kerja Langkah demi Langkah
                    </h5>

                    <div class="d-flex flex-column gap-3">
                        @foreach ($activeGuide['workflows'] as $wf)
                            <div class="d-flex align-items-start gap-3 p-3 rounded-3"
                                style="background:#f8f9fa;border:1px solid rgba(0,0,0,.05)">
                                <div class="d-flex align-items-center justify-content-center rounded-circle fw-bold flex-shrink-0"
                                    style="width:34px;height:34px;background:{{ $activeGuide['color'] }};color:#fff;font-size:.85rem">
                                    {{ $wf['step'] }}
                                </div>
                                <div>
                                    <div class="fw-bold mb-1" style="font-size:.88rem;color:#2d3436">
                                        {{ $wf['title'] }}
                                    </div>
                                    <div class="text-muted" style="font-size:.8rem;line-height:1.55">
                                        {{ $wf['desc'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Permission Matrix DataTable --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="p-4" style="background:#fff;border-radius:1rem;box-shadow:0 2px 12px rgba(0,0,0,.06)">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h5 class="fw-bold mb-0" style="font-size:1rem">
                            <i class="bi bi-table me-2" style="color:var(--sk-primary)"></i>
                            Matriks Perbandingan Hak Akses Role
                        </h5>
                        <span class="badge rounded-pill px-3 py-1" style="background:var(--sk-primary-light);color:var(--sk-primary);font-size:.72rem">
                            3 Role Aktif
                        </span>
                    </div>

                    <div class="table-responsive" wire:key="dt-user-guide-matrix">
                        <table class="table table-hover align-middle mb-0 js-datatable"
                            data-dt-paging="false"
                            data-dt-searching="true"
                            data-dt-empty="false"
                            style="font-size:.84rem">
                            <thead>
                                <tr style="background:#f8f9fa">
                                    <th class="ps-3 py-3 border-0 text-muted text-uppercase" style="font-size:.7rem">Fitur / Modul</th>
                                    <th class="py-3 border-0 text-uppercase" style="font-size:.7rem;color:#198754">Admin (Suami)</th>
                                    <th class="py-3 border-0 text-uppercase" style="font-size:.7rem;color:#0d6efd">User (Istri)</th>
                                    <th class="pe-3 py-3 border-0 text-uppercase" style="font-size:.7rem;color:#6f42c1">User (Anak)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($permissions as $row)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $row['fitur'] }}</td>
                                        <td><span class="badge rounded-pill" style="background:#d1e7dd;color:#0a5c36">{{ $row['admin'] }}</span></td>
                                        <td><span class="badge rounded-pill" style="background:#cfe2ff;color:#084298">{{ $row['wife'] }}</span></td>
                                        <td class="pe-3"><span class="badge rounded-pill" style="background:#e2d9f3;color:#432874">{{ $row['child'] }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
