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
```

- The height is in pixels. If omitted, the plugin's **Default height** setting is used.
- The PDF path must be inside the **Allowed folder** and end in `.pdf`. Anything else shows an error message instead of the PDF.
- If JavaScript is off or pdf.js fails to load, visitors see an "Open the PDF in a new tab" link.

## Settings

Content plugin (**System → Plugins → Content - Bears PDF Viewer**):

| Setting | Default | Description |
| --- | --- | --- |
| Allowed folder | `images` | Folder, relative to the site root, that PDFs must be in |
| Default height | `800` | Height in pixels of the viewing area when none is given in the article |
| Dark mode | No | Dark viewer colors and inverted PDF pages. Overrides the color settings below |
| Toolbar background | empty | Toolbar color. Empty uses the template color (Layla: `--base-color`) |
| Frame background | empty | Background behind the PDF pages. Empty uses the template accent color (Layla: `--button-color`) |
| Button background | empty | Button color. Empty uses the template color (Layla: `--button-color`) |
| Button hover background | empty | Hover color. Empty uses the template color (Layla: `--button-hover-color`) |
| Button text color | empty | Button text color. Empty uses the template color (Layla: `--primary`) |
| Button size | Medium | Small, medium, or large toolbar buttons and text |

Color settings take effect on the page immediately after the cache is cleared. Templates that don't define these CSS variables use the built-in colors when a setting is empty.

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

The content plugin loads two files from:

```
plugins/content/bears_pdfviewer/media/plg_content_bears_pdfviewer/js/pdfjs/
├── pdf.mjs
└── pdf.worker.mjs
```

These come from the `pdfjs-dist` npm package (`build/` folder). Run this in PowerShell from the repository root:

```powershell
cd E:\MY_PROJECTS\Bears-pdf-viewer
New-Item -ItemType Directory -Force plugins\content\bears_pdfviewer\media\plg_content_bears_pdfviewer\js\pdfjs | Out-Null
New-Item -ItemType Directory -Force $env:TEMP\pdfjs-src | Out-Null
cd $env:TEMP\pdfjs-src
npm pack pdfjs-dist
tar -xzf (Get-ChildItem pdfjs-dist-*.tgz).Name
Copy-Item package\build\pdf.mjs, package\build\pdf.worker.mjs E:\MY_PROJECTS\Bears-pdf-viewer\plugins\content\bears_pdfviewer\media\plg_content_bears_pdfviewer\js\pdfjs\
```

Without Node.js, download `pdfjs-<version>-dist.zip` from the [pdf.js releases page](https://github.com/mozilla/pdf.js/releases) and copy `build/pdf.mjs` and `build/pdf.worker.mjs` into the same folder.

Commit these two files. The packager ships what is in the repository, so the viewer won't work without them.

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
- **Blank PDF pages:** The file may be damaged or password-protected. Open it directly in a browser to check.
- **Editor button does not appear:** Make sure **Editors Button - Bears PDF** is enabled, and that the editor's button settings don't hide third-party buttons.
- **Content Security Policy blocks the viewer:** Allow scripts and workers from your own site (`script-src 'self'`, `worker-src 'self'`).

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
