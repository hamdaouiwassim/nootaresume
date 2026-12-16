<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $title ?? 'Document' }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    @page {
      size: A4;
      margin: 0;
    }

    html, body {
      width: 794px;
      margin: 0 !important;
      padding: 0 !important;
      background: #ffffff !important;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }

    .doc-pdf-stage {
      width: 794px;
      margin: 0 auto;
    }

    .doc-sheet {
      box-shadow: none !important;
      margin: 0 auto !important;
    }
  </style>
</head>
<body>
  <div id="docPdfStage" class="doc-pdf-stage"></div>

  <script>
{!! $documentsJs !!}

    (function () {
      const kind = @json($kind);
      const payload = @json($docPayload);
      const stage = document.getElementById('docPdfStage');

      stage.innerHTML = kind === 'work-certificate'
        ? window.CVDocs.renderWorkCertificate(payload.data, payload.template, payload.color)
        : window.CVDocs.renderCoverLetter(payload.data, payload.template, payload.color);

      const waitForFonts = (document.fonts && document.fonts.ready)
        ? Promise.race([document.fonts.ready, new Promise((resolve) => setTimeout(resolve, 1200))])
        : Promise.resolve();

      waitForFonts.then(() => {
        window.__PDF_READY__ = true;
      });
    })();
  </script>
</body>
</html>

