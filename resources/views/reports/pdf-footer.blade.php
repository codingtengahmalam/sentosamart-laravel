{{--
    The footer on every page of the PDF Report, as a Chromium footer template: Gotenberg loads no
    assets for it and fills `pageNumber` and `totalPages`, so its styles are inline, with the
    Nabita values (content-tertiary #6b6b6b, stroke-primary #e5e5e5) and the page's 10 mm sides.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <style>
        html, body { margin: 0; padding: 0; }
        body { width: 100%; font-family: Inter, system-ui, -apple-system, 'Segoe UI', sans-serif; font-size: 11px; line-height: 14px; color: #6b6b6b; -webkit-print-color-adjust: exact; }
        .page { box-sizing: border-box; width: 100%; padding: 0 10mm; }
        .footer { display: flex; justify-content: space-between; gap: 16px; padding-top: 6px; border-top: 1px solid #e5e5e5; }
    </style>
</head>
<body>
    <div class="page">
        <div class="footer">
            <span>Dibuat otomatis oleh modul monitoring Sentosa Mart</span>
            <span>Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></span>
        </div>
    </div>
</body>
</html>
