const moduleUrl = new URL(import.meta.url);

// The plugin appends ?v=<newest asset time> when it emits the script tag.
// Forwarding it here gives the module, the worker and the wasm a fresh URL
// whenever the plugin is updated, instead of a one year old cached copy.
const version  = moduleUrl.search;
const pdfjsDir = new URL('./pdfjs/', moduleUrl);

const pdfjsLib = await import(new URL(`pdf.mjs${version}`, pdfjsDir).href);

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(`pdf.worker.mjs${version}`, pdfjsDir).href;

// pdf.js 6 decodes JBIG2 and CCITT scanned images with a WebAssembly module.
// Without wasmUrl, those pages render blank.
const wasmUrl = new URL('wasm/', pdfjsDir).href;

const ZOOM_STEP = 0.25;
const ZOOM_MIN = 0.5;
const ZOOM_MAX = 3;

function createButton(label, title, onClick) {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'bears-pdfviewer-button';
  button.textContent = label;
  button.title = title;
  button.setAttribute('aria-label', title);
  button.addEventListener('click', onClick);

  return button;
}

async function renderPdf(container) {
  const src = container.dataset.src;
  const pdf = await pdfjsLib.getDocument({ url: src, wasmUrl }).promise;
  const total = pdf.numPages;
  let zoom = 1;
  let current = 1;
  let token = 0;

  container.replaceChildren();

  const toolbar = document.createElement('div');
  toolbar.className = 'bears-pdfviewer-toolbar';

  const pageInput = document.createElement('input');
  pageInput.type = 'number';
  pageInput.min = '1';
  pageInput.max = String(total);
  pageInput.value = '1';
  pageInput.className = 'bears-pdfviewer-page-input';
  pageInput.setAttribute('aria-label', 'Page');

  const pageTotal = document.createElement('span');
  pageTotal.textContent = `of ${total}`;

  const zoomLabel = document.createElement('span');
  zoomLabel.className = 'bears-pdfviewer-zoom';

  const download = document.createElement('a');
  download.className = 'bears-pdfviewer-button';
  download.href = src;
  download.download = '';
  download.textContent = 'Download';
  download.title = 'Download the PDF';

  const pages = document.createElement('div');
  pages.className = 'bears-pdfviewer-pages';

  function setCurrent(number) {
    current = number;
    pageInput.value = String(number);
  }

  function goToPage(number) {
    const target = Math.min(Math.max(number, 1), total);
    const canvas = pages.children[target - 1];

    if (!canvas) {
      return;
    }

    container.scrollTop = Math.max(canvas.offsetTop - toolbar.offsetHeight - 8, 0);
    setCurrent(target);
  }

  async function renderPages() {
    const id = ++token;
    const available = Math.max(container.clientWidth - 24, 200);

    pages.replaceChildren();

    for (let number = 1; number <= total; number++) {
      const page = await pdf.getPage(number);

      if (id !== token) {
        return;
      }

      const base = page.getViewport({ scale: 1 });
      const viewport = page.getViewport({ scale: (available / base.width) * zoom });

      const canvas = document.createElement('canvas');
      canvas.width = Math.floor(viewport.width);
      canvas.height = Math.floor(viewport.height);
      canvas.className = 'bears-pdfviewer-page';
      pages.appendChild(canvas);

      await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;

      if (id !== token) {
        return;
      }
    }

    goToPage(current);
  }

  function setZoom(value) {
    zoom = Math.min(Math.max(value, ZOOM_MIN), ZOOM_MAX);
    zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
    renderPages().catch((error) => console.error('Bears PDF Viewer:', src, error));
  }

  pageInput.addEventListener('change', () => goToPage(Number(pageInput.value)));

  toolbar.append(
    createButton('‹', 'Previous page', () => goToPage(current - 1)),
    pageInput,
    pageTotal,
    createButton('›', 'Next page', () => goToPage(current + 1)),
    createButton('−', 'Zoom out', () => setZoom(zoom - ZOOM_STEP)),
    zoomLabel,
    createButton('+', 'Zoom in', () => setZoom(zoom + ZOOM_STEP)),
    createButton('Fit', 'Fit to width', () => setZoom(1)),
    download,
    createButton('Print', 'Open the PDF to print', () => window.open(src, '_blank', 'noopener'))
  );

  const sizeClass = container.classList.contains('bears-pdfviewer-size-small') ? 'btn-sm'
    : container.classList.contains('bears-pdfviewer-size-large') ? 'btn-lg' : '';

  toolbar.querySelectorAll('.bears-pdfviewer-button').forEach((button) => {
    button.classList.add('btn');

    if (sizeClass) {
      button.classList.add(sizeClass);
    }
  });

  container.append(toolbar, pages);

  container.addEventListener('scroll', () => {
    const line = container.scrollTop + toolbar.offsetHeight + 40;
    let number = 1;

    Array.from(pages.children).forEach((canvas, index) => {
      if (canvas.offsetTop <= line) {
        number = index + 1;
      }
    });

    if (number !== current) {
      setCurrent(number);
    }
  });

  zoomLabel.textContent = '100%';

  await renderPages();
}

document.querySelectorAll('.bears-pdfviewer').forEach((container) => {
  renderPdf(container).catch((error) => {
    console.error('Bears PDF Viewer:', container.dataset.src, error);
    container.classList.add('bears-pdfviewer-failed');
  });
});
