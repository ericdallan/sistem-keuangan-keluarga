<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Panduan Pengguna — SKK.Digital</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            color: #2d3436;
            line-height: 1.5;
            margin: 0;
            padding: 18px 22px;
        }
        .header {
            background: #146c43;
            color: #ffffff;
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 17px;
        }
        .header p {
            margin: 0;
            font-size: 10px;
            color: #d1e7dd;
        }
        .role-section {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 16px;
            page-break-inside: avoid;
        }
        .role-title {
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 3px 0;
        }
        .role-badge {
            display: inline-block;
            font-size: 9px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 10px;
            margin-bottom: 8px;
        }
        .summary {
            color: #495057;
            margin: 0 0 10px 0;
        }
        .sub-title {
            font-size: 11px;
            font-weight: bold;
            margin: 10px 0 6px 0;
            color: #146c43;
        }
        ul.clean {
            margin: 0 0 10px 0;
            padding-left: 16px;
        }
        ul.clean li {
            margin-bottom: 3px;
        }
        .step-box {
            background: #f8f9fa;
            border-left: 3px solid #198754;
            padding: 7px 10px;
            margin-bottom: 6px;
            border-radius: 4px;
        }
        .step-title {
            font-weight: bold;
            margin-bottom: 2px;
        }
        .tips-box {
            background: #fff3cd;
            border-left: 3px solid #ffc107;
            padding: 8px 10px;
            border-radius: 4px;
            margin-top: 8px;
        }
        table.matrix {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 9.5px;
        }
        table.matrix th {
            background: #146c43;
            color: #ffffff;
            text-align: left;
            padding: 6px 8px;
        }
        table.matrix td {
            border-bottom: 1px solid #e9ecef;
            padding: 6px 8px;
        }
        table.matrix tr:nth-child(even) td {
            background: #f8f9fa;
        }
        .footer {
            margin-top: 16px;
            text-align: center;
            font-size: 9px;
            color: #6c757d;
            border-top: 1px solid #dee2e6;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Panduan Pengguna — Sistem Keuangan Keluarga (SKK.Digital)</h1>
        <p>Dicetak pada: {{ $generatedAt }} &nbsp;|&nbsp; Dokumen Resmi Panduan Role Keluarga</p>
    </div>

    @foreach ($guides as $guide)
        <div class="role-section">
            <div class="role-title" style="color: {{ $guide['color'] }};">{{ $guide['title'] }}</div>
            <span class="role-badge" style="background: {{ $guide['bg'] }}; color: {{ $guide['color'] }};">
                {{ $guide['badge'] }}
            </span>
            <p class="summary">{{ $guide['summary'] }}</p>

            <div class="sub-title" style="color: {{ $guide['color'] }};">Hak Akses &amp; Fitur Utama</div>
            <ul class="clean">
                @foreach ($guide['highlights'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <div class="sub-title" style="color: {{ $guide['color'] }};">Alur Kerja Langkah demi Langkah</div>
            @foreach ($guide['workflows'] as $wf)
                <div class="step-box" style="border-left-color: {{ $guide['color'] }};">
                    <div class="step-title">{{ $wf['step'] }}. {{ $wf['title'] }}</div>
                    <div>{{ $wf['desc'] }}</div>
                </div>
            @endforeach

            <div class="tips-box">
                <strong>Tips Penggunaan:</strong>
                <ul class="clean" style="margin-top: 4px; margin-bottom: 0;">
                    @foreach ($guide['tips'] as $tip)
                        <li>{{ $tip }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endforeach

    <div class="role-section">
        <div class="role-title" style="color: #146c43;">Matriks Perbandingan Hak Akses Role</div>
        <table class="matrix">
            <thead>
                <tr>
                    <th>Fitur / Modul</th>
                    <th>Admin (Suami)</th>
                    <th>User (Istri)</th>
                    <th>User (Anak)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($permissions as $row)
                    <tr>
                        <td><strong>{{ $row['fitur'] }}</strong></td>
                        <td>{{ $row['admin'] }}</td>
                        <td>{{ $row['wife'] }}</td>
                        <td>{{ $row['child'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        SKK.Digital — Sistem Keuangan Keluarga &bull; Panduan Pengguna PDF
    </div>
</body>
</html>
