
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .error-container {
            background: white;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            max-width: 450px;
        }

        h1 {
            font-size: 64px;
            color: #dc3545;
            margin: 0;
        }

        h2 {
            color: #333;
        }

        p {
            color: #666;
            line-height: 1.6;
        }

        a {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 22px;
            background: #435ebe;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
    </style>
</head>
<body>

    <div class="error-container">
        <h1>403</h1>

        <h2>Akses Ditolak</h2>

        <p>
            Maaf, Anda tidak memiliki hak akses
            untuk mengakses halaman ini.
            Silakan kembali ke halaman utama.
        </p>

        @if(auth()->user()->hasRole('production'))
    <a href="{{ route('production-request.index') }}">
        Kembali ke Permintaan Produksi
    </a>
@else
    <a href="{{ route('dashboard') }}">
        Kembali ke Dashboard
    </a>
@endif
    </div>

</body>
</html>
