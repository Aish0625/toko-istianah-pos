<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline — Toko Istianah</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.5rem;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            padding: 2.5rem 2rem;
            text-align: center;
            max-width: 360px;
            width: 100%;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
        }
        .icon { font-size: 3.5rem; margin-bottom: 1rem; }
        h1 { font-size: 1.25rem; color: #212529; margin-bottom: .5rem; }
        p  { font-size: .9rem; color: #6c757d; line-height: 1.6; }
        button {
            margin-top: 1.5rem;
            padding: .6rem 1.8rem;
            background: #0d6efd;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: .95rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">📡</div>
        <h1>Anda sedang offline</h1>
        <p>Periksa koneksi internet Anda, lalu coba lagi.</p>
        <button onclick="window.location.reload()">🔄 Coba Lagi</button>
    </div>
</body>
</html>
