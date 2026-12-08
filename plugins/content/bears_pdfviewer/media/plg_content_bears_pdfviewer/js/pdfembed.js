import * as pdfjsLib from './pdfjs/pdf.mjs';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL('./pdfjs/pdf.worker.mjs', import.meta.url).href;

async function renderPdf(container) {
    const pdf = await pdfjsLib.getDocument(container.dataset.src).promise;
    container.replaceChildren();

    for (let number = 1; number <= pdf.numPages; number++) {
        const page = await pdf.getPage(number);
        const base = page.getViewport({ scale: 1 });
        const scale = (container.clientWidth || base.width) / base.width;
        const viewport = page.getViewport({ scale });

        const canvas = document.createElement('canvas');
        canvas.width = Math.floor(viewport.width);
        canvas.height = Math.floor(viewport.height);
        canvas.className = 'bears-pdfviewer-page';
        container.appendChild(canvas);

        await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
    }
}

document.querySelectorAll('.bears-pdfviewer').forEach((container) => {
    renderPdf(container).catch(() => {
        container.classList.add('bears-pdfviewer-failed');
    });
});
