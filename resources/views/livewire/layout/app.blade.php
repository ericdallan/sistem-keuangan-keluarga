<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $appName = config('app.name', 'SKK.Digital');
        $pageTitle = !empty($title) ? $title . ' — ' . $appName : $appName;
    @endphp
    <title>{{ $pageTitle }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:300,400,500,600,700,800&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('css/sk-digital.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sk-layout.css') }}">
    <style>
        .dt-container .dt-search input,
        .dt-container .dt-length select {
            border-radius: .6rem;
            font-size: .8rem;
            border-color: rgba(0, 0, 0, .12);
        }
        .dt-container .dt-info,
        .dt-container .dt-length label,
        .dt-container .dt-search label {
            font-size: .78rem;
            color: #6c757d;
        }
        .dt-container .pagination .page-link {
            font-size: .78rem;
            border-radius: .45rem;
            margin: 0 2px;
        }
        .dt-container .pagination .page-item.active .page-link {
            background-color: var(--sk-primary, #198754);
            border-color: var(--sk-primary, #198754);
        }
        table.dataTable > thead > tr > th {
            border-bottom: 1px solid rgba(0, 0, 0, .06) !important;
        }
    </style>
    @stack('styles')
</head>

<body x-data="skLayout()" @keydown.escape.window="closeMobile()">

    {{-- Overlay --}}
    <div class="sk-overlay" :class="{ 'show': mobileOpen }" @click="closeMobile()"></div>

    {{-- Sidebar --}}
    <livewire:layout.sidebar />

    {{-- Navbar --}}
    <livewire:layout.navbar :title="$title ?? ''" />

    {{-- Main --}}
    <main class="sk-main" :class="{ 'collapsed': collapsed }">
        @if (isset($header))
            <div class="mb-4">{{ $header }}</div>
        @endif
        {{ $slot }}
    </main>

    {{-- Global tooltip (dipakai sidebar saat collapsed) --}}
    <div id="sk-global-tooltip"
        style="position:fixed; display:none; background:#2d3436; color:#fff;
               font-size:0.78rem; font-weight:600; padding:0.3rem 0.7rem;
               border-radius:0.45rem; pointer-events:none; z-index:9999;
               white-space:nowrap; box-shadow:0 4px 12px rgba(0,0,0,0.18);
               font-family:'Figtree',sans-serif; transition: opacity .1s;">
    </div>
    {{-- Global Toast Container --}}
    <div id="sk-toast-container"
        style="position:fixed;
           top:calc(var(--sk-navbar-h) + .75rem);
           right:1.5rem;
           z-index:9999;
           display:flex;
           flex-direction:column;
           gap:.5rem">
    </div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.min.js"></script>
    @stack('scripts')

    {{-- Global Chart & DataTables Registry untuk Livewire --}}
    <script>
        window.SKK = window.SKK || {};
        window.SKK.charts = window.SKK.charts || {};

        window.SKK.destroyAllCharts = function() {
            Object.values(window.SKK.charts).forEach(chart => {
                if (chart && typeof chart.destroy === 'function') {
                    chart.destroy();
                }
            });
            window.SKK.charts = {};
        };

        window.SKK.registerChart = function(name, chartInstance) {
            if (window.SKK.charts[name]) {
                window.SKK.charts[name].destroy();
            }
            window.SKK.charts[name] = chartInstance;
        };

        window.SKK.initDataTables = function() {
            if (typeof DataTable === 'undefined') return;

            document.querySelectorAll('table.js-datatable').forEach((table) => {
                if (table.dataset.dtEmpty === 'true') return;
                if (DataTable.isDataTable(table)) return;

                const paging = table.dataset.dtPaging === 'true';
                const searching = table.dataset.dtSearching !== 'false';
                const noSortLast = table.dataset.dtNoSortLast === 'true';

                const columnDefs = [];
                if (noSortLast) {
                    columnDefs.push({ orderable: false, targets: -1 });
                }

                new DataTable(table, {
                    paging: paging,
                    searching: searching,
                    info: paging,
                    lengthChange: paging,
                    pageLength: 10,
                    order: [],
                    columnDefs: columnDefs,
                    language: {
                        search: 'Cari:',
                        searchPlaceholder: 'Ketik kata kunci...',
                        lengthMenu: 'Tampilkan _MENU_ data',
                        info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        infoFiltered: '(difilter dari _MAX_ total data)',
                        zeroRecords: 'Tidak ada data yang cocok',
                        paginate: {
                            first: 'Awal',
                            last: 'Akhir',
                            next: 'Berikutnya',
                            previous: 'Sebelumnya',
                        },
                    },
                });
            });
        };

        document.addEventListener('DOMContentLoaded', () => {
            window.SKK.initDataTables();
        });

        document.addEventListener('livewire:navigated', () => {
            setTimeout(() => window.SKK.initDataTables(), 30);
        });

        document.addEventListener('livewire:init', () => {
            Livewire.hook('commit', ({ succeed }) => {
                succeed(() => {
                    queueMicrotask(() => {
                        setTimeout(() => window.SKK.initDataTables(), 30);
                    });
                });
            });
        });

        // Auto-cleanup saat Livewire navigasi
        document.addEventListener('livewire:navigating', function() {
            window.SKK.destroyAllCharts();
        });
    </script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-modal', (data) => {
                // Mendukung pengiriman parameter 'modal' ATAU 'id'
                const modalId = data.modal || data.id;
                const el = document.getElementById(modalId);
                if (el) bootstrap.Modal.getOrCreateInstance(el).show();
            });

            Livewire.on('close-modal', ({
                modal
            }) => {
                const el = document.getElementById(modal);
                if (el) bootstrap.Modal.getOrCreateInstance(el).hide();
            });

        });

        function skLayout() {
            return {
                collapsed: localStorage.getItem('sk_sidebar') === 'collapsed',
                mobileOpen: false,
                toggle() {
                    if (window.innerWidth < 992) {
                        this.mobileOpen = !this.mobileOpen;
                    } else {
                        this.collapsed = !this.collapsed;
                        localStorage.setItem('sk_sidebar', this.collapsed ? 'collapsed' : 'expanded');
                    }
                },
                closeMobile() {
                    this.mobileOpen = false;
                },
            }
        }

        function skShowTooltip(event, label) {
            if (!document.querySelector('.sk-sidebar.collapsed')) return;
            const rect = event.currentTarget.getBoundingClientRect();
            const tip = document.getElementById('sk-global-tooltip');
            tip.textContent = label;
            tip.style.display = 'block';
            tip.style.top = (rect.top + rect.height / 2 - 14) + 'px';
            tip.style.left = (rect.right + 10) + 'px';
        }

        function skHideTooltip() {
            document.getElementById('sk-global-tooltip').style.display = 'none';
        }

        function skToast(message, type = 'success') {
            const config = {
                success: {
                    bg: '#d1e7dd',
                    border: '#198754',
                    color: '#198754',
                    icon: 'bi-check-circle-fill'
                },
                error: {
                    bg: '#f8d7da',
                    border: '#dc3545',
                    color: '#dc3545',
                    icon: 'bi-x-circle-fill'
                },
                warning: {
                    bg: '#fff3cd',
                    border: '#ffc107',
                    color: '#856404',
                    icon: 'bi-exclamation-triangle-fill'
                },
                info: {
                    bg: '#cff4fc',
                    border: '#0dcaf0',
                    color: '#055160',
                    icon: 'bi-info-circle-fill'
                },
            };

            const c = config[type] ?? config.success;

            const el = document.createElement('div');
            el.innerHTML = `
                <div class="d-flex align-items-center gap-3 p-3 shadow-sm"
                    style="background:#fff;border-radius:.875rem;border-left:4px solid ${c.border};
                        cursor:pointer;opacity:0;transition:opacity .3s,transform .3s;
                        transform:translateY(-8px);min-width:280px;max-width:320px">
                    <div class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                        style="width:34px;height:34px;background:${c.bg};color:${c.color};font-size:1rem">
                        <i class="bi ${c.icon}"></i>
                    </div>
                    <span class="fw-semibold flex-grow-1" style="font-size:.85rem;color:#2d3436">${message}</span>
                    <i class="bi bi-x flex-shrink-0" style="font-size:1rem;color:#adb5bd"></i>
                </div>
            `;

            const inner = el.firstElementChild;
            const container = document.getElementById('sk-toast-container');
            container.appendChild(inner);

            inner.addEventListener('click', () => dismiss(inner));

            requestAnimationFrame(() => {
                inner.style.opacity = '1';
                inner.style.transform = 'translateY(0)';
            });

            const timer = setTimeout(() => dismiss(inner), 3500);

            function dismiss(el) {
                clearTimeout(timer);
                el.style.opacity = '0';
                el.style.transform = 'translateY(-8px)';
                setTimeout(() => el.remove(), 300);
            }
        }

        // Listener untuk event dari Livewire
        document.addEventListener('livewire:init', () => {
            Livewire.on('toast', ({
                message,
                type
            }) => {
                skToast(message, type ?? 'success');
            });

            Livewire.on('update-page-title', (payload) => {
                const data = Array.isArray(payload) ? payload[0] : payload;
                const appName = @json(config('app.name', 'SKK.Digital'));
                document.title = data?.title ? `${data.title} — ${appName}` : appName;
            });
        });
    </script>
</body>

</html>
