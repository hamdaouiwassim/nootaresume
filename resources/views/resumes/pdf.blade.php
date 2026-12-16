<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $title ?? 'Resume' }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <style>
{!! $styleCss !!}
{!! $resumeCss !!}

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
    }

    .pdf-stage {
      width: 794px;
      margin: 0 auto;
      padding: 0;
      background: #ffffff;
    }

    .pdf-stage > .cv {
      position: static !important;
      transform: none !important;
      box-shadow: none !important;
      margin: 0 auto !important;
    }
  </style>
</head>
<body>
  <div id="pdfStage" class="pdf-stage"></div>

  <script>
{!! $storeJs !!}
{!! $renderJs !!}

    (function () {
      const payload = @json($resumePayload);
      window.LARAVEL_RESUME = payload;
      window.currentResume = payload;

      const stage = document.getElementById('pdfStage');
      const data = Object.assign({}, payload.data || {});
      if (Array.isArray(payload.section_order) && payload.section_order.length) {
        data.section_order = payload.section_order;
      }

      stage.innerHTML = window.CVRender.render(data, payload.template, payload.color);
      window.CVRender.paginate(stage.firstElementChild, payload.pageBreaks || []);

      const waitForFonts = (document.fonts && document.fonts.ready)
        ? Promise.race([document.fonts.ready, new Promise((resolve) => setTimeout(resolve, 1200))])
        : Promise.resolve();

      waitForFonts.then(() => {
        // Re-run pagination after web fonts settle to avoid text reflow clipping
        const pageBreaks = payload.pageBreaks || [];
        stage.innerHTML = window.CVRender.render(data, payload.template, payload.color);
        window.CVRender.paginate(stage.firstElementChild, pageBreaks);
        window.__PDF_READY__ = true;
      });
    })();
  </script>
</body>
</html>

