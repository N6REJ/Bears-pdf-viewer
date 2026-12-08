/**
 * Bears PDF Button: opens the Media Manager and inserts {pdf}path{/pdf}
 *
 * @copyright  (C) 2026 Troy Hall (N6REJ)
 * @license    GNU General Public License version 3 or later; see LICENSE
 */

import { JoomlaEditorButton } from 'editor-api';
import JoomlaDialog from 'joomla.dialog';

const getSitePath = async (path) => {
  const apiBase = Joomla.getOptions('media-picker-api', {}).apiBaseUrl || 'index.php?option=com_media&format=json';
  const url = new URL(apiBase, window.location.origin);
  url.searchParams.append('task', 'api.files');
  url.searchParams.append('url', true);
  url.searchParams.append('path', path);
  url.searchParams.append('mediatypes', '0,1,2,3');
  url.searchParams.append(Joomla.getOptions('csrf.token'), 1);

  const response = await fetch(url, { method: 'GET', headers: { 'Content-Type': 'application/json' } });
  const result = await response.json();
  const fileUrl = result.success && result.data && result.data[0] ? result.data[0].url : '';
  const { rootFull } = Joomla.getOptions('system.paths');
  const parts = fileUrl.split(rootFull);

  if (parts.length < 2 || !parts[1].toLowerCase().endsWith('.pdf')) {
    return '';
  }

  return parts[1];
};

JoomlaEditorButton.registerAction('modal-pdf', (editor, options) => {
  let dialog;
  options.popupButtons = [
    {
      label: Joomla.Text._('PLG_EDITORS-XTD_BEARS_PDFBUTTON_INSERT'),
      className: 'button button-success btn btn-success',
      location: 'header',
      onClick: () => {
        if (!Joomla.selectedMediaFile || !Joomla.selectedMediaFile.path) {
          return;
        }

        getSitePath(Joomla.selectedMediaFile.path)
          .then((sitePath) => {
            if (!sitePath) {
              window.alert(Joomla.Text._('PLG_EDITORS-XTD_BEARS_PDFBUTTON_INVALID'));
              return;
            }

            editor.replaceSelection(`{pdf}${sitePath}{/pdf}`);
            dialog.close();
            Joomla.selectedMediaFile = {};
          })
          .catch(() => window.alert(Joomla.Text._('PLG_EDITORS-XTD_BEARS_PDFBUTTON_INVALID')));
      },
    },
    {
      label: '',
      ariaLabel: Joomla.Text._('JCLOSE'),
      className: 'button-close btn-close',
      data: { buttonClose: '', dialogClose: '' },
      location: 'header',
    },
  ];

  dialog = new JoomlaDialog(options);
  dialog.addEventListener('joomla-dialog:close', () => {
    Joomla.Modal.setCurrent(null);
    dialog.destroy();
  });
  Joomla.Modal.setCurrent(dialog);
  dialog.show();
});
