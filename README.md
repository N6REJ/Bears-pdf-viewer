# Bears PDF Viewer

Joomla 5 and 6 package that displays PDF files inside articles. It contains:

- **Content - Bears PDF Viewer** (`plg_content_bears_pdfviewer`): renders `{pdf}...{/pdf}` tags with [pdf.js](https://github.com/mozilla/pdf.js), one canvas per page. No iframes are used, so PDFs look the same in every browser, including mobile.
- **Editors Button - Bears PDF** (`plg_editors-xtd_pdfbutton`): adds a **PDF** button to the article editor. It opens the Media Manager, and inserts the tag for the PDF you pick.

## Usage

### Using the editor button

1. Edit an article and click the **PDF** button below the editor.
2. Choose a `.pdf` file in the Media Manager and click **Insert PDF**.
3. The tag `{pdf}images/manual.pdf{/pdf}` is inserted at the cursor.

### Typing the tag

Put a PDF inside the allowed folder (default `images/`), then add one of these to article text:

```
{pdf}images/manual.pdf{/pdf}
{pdf height=800}images/manual.pdf{/pdf}
{pdf width=600}images/manual.pdf{/pdf}
{pdf height=600 width=75%}images/manual.pdf{/pdf}
```

- The height is in pixels. If omitted, the plugin's **Default height** setting is used.
- The width is in pixels (`600` or `600px`) or a percentage of the article column (`75%`). If omitted, the plugin's **Default width** setting is used; when that is empty too, the viewer fills the column. A viewer narrower than the column is centered, and never wider than the column on small screens.
- Both attributes can be given in either order, and each may be quoted (`width="75%"`).
- The PDF path must be inside the **Allowed folder** and end in `.pdf`. Anything else shows an error message instead of the PDF.
- If JavaScript is off or pdf.js fails to load, visitors see an "Open the PDF in a new tab" link.

## Settings

Content plugin (**System → Plugins → Content - Bears PDF Viewer**):

| Setting | Default | Description |
| --- | --- | --- |
| Allowed folder | `images` | Folder, relative to the site root, that PDFs must be in |
| Default height | `800` | Height in pixels of the viewing area when none is given in the article |
| Default width | empty | Width of the viewing area when none is given in the article: pixels (`600`) or a percentage of the column (`75%`). Empty uses the full column width |
| Dark mode | No | Dark viewer colors and inverted PDF pages. Overrides the color settings below |
| Toolbar background | empty | Toolbar color. Empty uses the template color (Layla: `--base-color`) |
| Border color | empty | Border color of the viewer's buttons and page-number box. Empty uses the template accent color (Layla: `--button-color`). Dark mode overrides it |
| Focus outline color | empty | Outline shown on the viewer's buttons and links when they have keyboard focus. Empty uses the template accent color (Layla: `--button-color`) |
| Frame background | empty | Background behind the PDF pages. Empty uses the template accent color (Layla: `--button-color`) |
| Button background | empty | Background of the toolbar buttons. Empty uses white |
| Button hover background | empty | Hover color. Empty uses the template color (Layla: `--button-hover-color`) |
| Button text color | empty | Text color of the toolbar buttons. Empty uses the template accent color (Layla: `--button-color`) |
| Button size | Medium | Small, medium, or large toolbar buttons, using the template's `btn-sm`, `btn`, and `btn-lg` sizes |

Color settings take effect on the page immediately after the cache is cleared. Templates that don't define these CSS variables use the built-in colors when a setting is empty.

The plugin appends the newest asset file time to the CSS, viewer script, pdf.js module and worker URLs. Joomla serves `/media` files with a one year cache lifetime, so without that stamp a browser would keep using an old copy of the viewer long after an update.

The editor button has no settings. It inserts paths for files in the Media Manager's local `images` adapter, in the form `images/...`. If you change **Allowed folder**, the button will still insert `images/...` tags, which the content plugin will reject. Keep the allowed folder as `images` unless you only type tags by hand.

## Requirements

- Joomla 5.1 or later (5.x and 6.x)
- A TinyMCE or other editor that supports Joomla's editor buttons, for the PDF button
- The pdf.js files described below, included in the package

## Installation

1. Add the pdf.js files (see the next section).
2. Download the package ZIP from the GitHub releases page. To build one yourself, zip the repository contents and leave out `.git`, `.github`, `.idea`, `README.md`, and `updates.xml`.
3. Install it in **System → Install → Extensions**. This installs both plugins.
4. Both plugins are enabled automatically on a fresh install. Check them in **System → Plugins** if the PDF button or viewer doesn't work. Updates keep whatever state you set, so a plugin you disabled stays disabled.

The editor button appears in the article editor when its plugin is enabled and the editor's button list allows it.

### pdf.js files (required)

The content plugin loads its files from:

```
plugins/content/bears_pdfviewer/media/plg_content_bears_pdfviewer/js/pdfjs/
├── pdf.mjs
├── pdf.worker.mjs
└── wasm/
    ├── jbig2.wasm
    ├── openjpeg.wasm
    └── qcms_bg.wasm
```

`pdf.mjs` and `pdf.worker.mjs` come from the `pdfjs-dist` npm package (`build/` folder). The `wasm` files come from the same package (`wasm/` folder). Run this in PowerShell from the repository root:

```powershell
cd E:\MY_PROJECTS\Bears-pdf-viewer
New-Item -ItemType Directory -Force plugins\content\bears_pdfviewer\media\plg_content_bears_pdfviewer\js\pdfjs\wasm | Out-Null
New-Item -ItemType Directory -Force $env:TEMP\pdfjs-src | Out-Null
cd $env:TEMP\pdfjs-src
npm pack pdfjs-dist
tar -xzf (Get-ChildItem pdfjs-dist-*.tgz).Name
Copy-Item package\build\pdf.mjs, package\build\pdf.worker.mjs E:\MY_PROJECTS\Bears-pdf-viewer\plugins\content\bears_pdfviewer\media\plg_content_bears_pdfviewer\js\pdfjs\
Copy-Item package\wasm\jbig2.wasm, package\wasm\openjpeg.wasm, package\wasm\qcms_bg.wasm E:\MY_PROJECTS\Bears-pdf-viewer\plugins\content\bears_pdfviewer\media\plg_content_bears_pdfviewer\js\pdfjs\wasm\
```

Without Node.js, download `pdfjs-<version>-dist.zip` from the [pdf.js releases page](https://github.com/mozilla/pdf.js/releases) and copy `build/pdf.mjs`, `build/pdf.worker.mjs`, and the three `.wasm` files from `wasm/` into the same folders.

`jbig2.wasm` is the important one: pdf.js 6 uses it to decode scanned PDFs (CCITT Group 4 and JBIG2 images). Without it those pages render as blank white sheets, and the browser console warns `Ensure that the wasmUrl API parameter is provided`. `openjpeg.wasm` is needed for JPEG 2000 images; `qcms_bg.wasm` for embedded ICC color profiles.

Commit these files. The packager ships what is in the repository, so the viewer won't work without them.

The server must serve `.wasm` files as `application/wasm`. Most Apache, LiteSpeed, and nginx setups already do. If not, add this to `.htaccess`:

```apache
AddType application/wasm .wasm
```

### Server security extensions

Admin Tools' **.htaccess Maker** does not allow `.wasm` (or `.mjs`) by default. It builds a whitelist like this:

```apache
RewriteRule ^(components|modules|templates|images|plugins|media|libraries|files)/.*\.(...|zip|mjs)$ - [L,NC]
RewriteRule ^(components|modules|templates|images|plugins|media|libraries|files)/ - [F]
```

The second rule refuses everything else, so the wasm files return 403 until they are listed. To fix it:

1. Go to **Components → Admin Tools for Joomla! → .htaccess Maker**.
2. Under **Frontend protection**, open **Frontend file types allowed in selected directories** and add `mjs` and `wasm`.
3. If backend protection is enabled, add both to **Backend file types allowed in selected directories** as well.
4. Click **Save and Create .htaccess**.

The same two lists feed the nginx and IIS/`web.config` makers (Admin Tools 8.x), so update those too if you use them. Other hardening extensions, such as RSFirewall, keep their own allow lists; add there if they block the files.

Without Admin Tools the viewer works on a stock Joomla `.htaccess`, because Joomla's default file does not restrict static file types.

#### Admin Tools and the Content-Security-Policy

There is a second, separate blocker. Admin Tools' **Disable client-side risky behavior in frontend static content** option sends this header with every file under `/media`:

```
Content-Security-Policy: default-src 'self'; script-src 'none';
```

The pdf.js worker inherits that policy, and a worker with `script-src 'none'` cannot compile WebAssembly. The wasm file loads (200, `application/wasm`), then the browser refuses it, and the page stays blank. The console shows:

```
#getWasmInstance: CompileError ... because 'unsafe-eval' is not an allowed source of script ...
Unable to decode image "img_p0_1": "Jbig2Error: JBig2 failed to initialize"
```

The package ships `media/plg_content_bears_pdfviewer/js/.htaccess`, which clears the flag for that one folder and drops the header. It is installed with the plugin and needs no setup on Apache or LiteSpeed.

If you prefer to keep the package free of `.htaccess` files, add the same folder to Admin Tools instead:

1. **Components → Admin Tools for Joomla! → .htaccess Maker**
2. Under **Exceptions**, add `media/plg_content_bears_pdfviewer/js` to **Allow direct access, except .php files, to these directories**.
3. **Save and Create .htaccess**

That entry both allows the files and skips the risky-behaviour CSP for them.

On nginx the `.htaccess` file is ignored, because nginx does not read it. Add the equivalent exception to the Admin Tools nginx configuration, or drop the header for that path in your server block.

## Repository layout

```
Bears-pdf-viewer/
├── pkg_bears_pdfviewer.xml              package manifest
├── plugins/
│   ├── content/bears_pdfviewer/         content plugin
│   └── editors-xtd/pdfbutton/           editor button plugin
├── updates.xml                          update feed
├── .github/workflows/                   packager and stats workflows
├── LICENSE
└── README.md
```

## Troubleshooting

- **Empty box, or the fallback link only:** Check that both pdf.js files exist in the `js/pdfjs/` folder. Then open the browser developer console and look for 404 errors or messages about the worker.
- **"The PDF could not be shown" message:** The path doesn't match the allowed folder, doesn't end in `.pdf`, or contains `..`.
- **Blank white pages in a PDF that opens fine elsewhere:** The PDF is a scan that pdf.js can't decode. Make sure `js/pdfjs/wasm/jbig2.wasm` is installed and the console shows no `wasmUrl` warning. Scanned PDFs from fax or office copiers usually need it.
- **The wasm file returns 200 but scans are still blank:** A CSP from Admin Tools or your server is blocking WebAssembly. The console shows a `CompileError` mentioning `unsafe-eval`. See *Admin Tools and the Content-Security-Policy* above.
- **Editor button does not appear:** Make sure **Editors Button - Bears PDF** is enabled, and that the editor's button settings don't hide third-party buttons.
- **Content Security Policy blocks the viewer:** Allow scripts and workers from your own site (`script-src 'self'`, `worker-src 'self'`), and allow WebAssembly (`'wasm-unsafe-eval'`).

## Development

- Content plugin: `plugins/content/bears_pdfviewer/src/Extension/BearsPdfViewer.php`
- Button plugin: `plugins/editors-xtd/pdfbutton/src/Extension/BearsPdfButton.php`
- Button script: `plugins/editors-xtd/pdfbutton/media/plg_editors-xtd_pdfbutton/js/button-pdf.js`
- Viewer script: `plugins/content/bears_pdfviewer/media/plg_content_bears_pdfviewer/js/pdfembed.js`
- Styles: `plugins/content/bears_pdfviewer/media/plg_content_bears_pdfviewer/css/pdfembed.css`

## Releases

Releases are built by the Joomla Extension Packager GitHub Action (see `.github/workflows/package-packager.yml`). Merged pull requests to `main` produce a new version, a ZIP, and an updated `updates.xml` feed.

## License

GNU General Public License version 3 or later. See [LICENSE](LICENSE).

pdf.js is licensed under the Apache License 2.0.

## Author

Troy Hall (N6REJ), [hallhome.us](https://hallhome.us)
