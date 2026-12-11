<?php

/**
 * Bears PDF Button
 *
 * @version     2026.12.10.1
 * @package     Bears PDF Viewer
 * @author      N6REJ
 * @email       troy@hallhome.us
 * @website     https://www.hallhome.us
 * @copyright Copyright (C) 2026 Troy Hall (N6REJ)
 * @license     GNU General Public License version 3 or later; see LICENSE
 */

namespace N6REJ\Plugin\EditorsXtd\BearsPdfButton\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

final class BearsPdfButton extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onEditorButtonsSetup' => 'onEditorButtonsSetup'];
    }

    public function onEditorButtonsSetup(EditorButtonsSetupEvent $event): void
    {
        $disabled = $event->getDisabledButtons();

        if (\in_array($this->_name, $disabled)) {
            return;
        }

        $button = $this->onDisplay($event->getEditorId(), $event->getAsset(), $event->getAuthor());

        if ($button) {
            $event->getButtonsRegistry()->add($button);
        }
    }

    public function onDisplay($name, $asset, $author)
    {
        $doc       = $this->getApplication()->getDocument();
        $user      = $this->getApplication()->getIdentity();
        $extension = $this->getApplication()->getInput()->get('option');

        if ($extension === 'com_categories') {
            $parts     = explode('.', $this->getApplication()->getInput()->get('extension', 'com_content'));
            $extension = $parts[0];
        }

        $asset = $asset !== '' ? $asset : $extension;

        if (
            $user->authorise('core.edit', $asset)
            || $user->authorise('core.create', $asset)
            || (\count($user->getAuthorisedCategories($asset, 'core.create')) > 0)
            || ($user->authorise('core.edit.own', $asset) && $author === $user->id)
            || (\count($user->getAuthorisedCategories($extension, 'core.edit')) > 0)
            || (\count($user->getAuthorisedCategories($extension, 'core.edit.own')) > 0 && $author === $user->id)
        ) {
            $this->loadLanguage();

            $wa = $doc->getWebAssetManager();

            // TinyMCE loads "editor-button.<button name>" and JCE loads "editor-button.<name property>"
            foreach (['editor-button.pdfbutton', 'editor-button.editors-xtd_pdfbutton'] as $asset) {
                if (!$wa->assetExists('script', $asset)) {
                    $wa->registerScript(
                        $asset,
                        'plg_editors-xtd_pdfbutton/button-pdf.js',
                        [],
                        ['type' => 'module'],
                        ['webcomponent.media-select', 'editors', 'joomla.dialog']
                    );
                }
            }

            $doc->addScriptOptions('media-picker-api', ['apiBaseUrl' => Uri::base(true) . '/index.php?option=com_media&format=json']);

            if (!$doc->getScriptOptions('media-picker')) {
                $mediaParams = ComponentHelper::getParams('com_media');

                $doc->addScriptOptions('media-picker', [
                    'images' => array_map('trim', explode(',', $mediaParams->get('image_extensions', 'bmp,gif,jpg,jpeg,png,webp'))),
                    'audios' => array_map('trim', explode(',', $mediaParams->get('audio_extensions', 'mp3,m4a,mp4a,ogg'))),
                    'videos' => array_map('trim', explode(',', $mediaParams->get('video_extensions', 'mp4,mp4v,mpeg,mov,webm'))),
                    'documents' => array_map('trim', explode(',', $mediaParams->get('doc_extensions', 'doc,odg,odp,ods,odt,pdf,ppt,txt,xcf,xls,csv'))),
                ]);
            }

            Text::script('JCLOSE');
            Text::script('PLG_EDITORS-XTD_BEARS_PDFBUTTON_INSERT');
            Text::script('PLG_EDITORS-XTD_BEARS_PDFBUTTON_INVALID');

            $link = 'index.php?option=com_media&view=media&tmpl=component&e_name=' . $name
                . '&asset=' . $asset . '&mediatypes=0,1,2,3&author=' . $author;

            return new Button(
                $this->_name,
                [
                    'action'  => 'modal-pdf',
                    'text'    => Text::_('PLG_EDITORS-XTD_BEARS_PDFBUTTON_BUTTON'),
                    'name'    => $this->_type . '_' . $this->_name,
                    'icon'    => 'file',
                    'link'    => $link,
                    'iconSVG' => '<svg width="24" height="24" viewBox="0 0 24 24"><path d="M6 2h8l6 6v14H6z" fill="none" stroke="currentColor" stroke-width="2"/>'
                        . '<text x="12" y="18" font-size="6" font-family="sans-serif" font-weight="bold" text-anchor="middle" fill="currentColor">PDF</text></svg>',
                ],
                [
                    'popupType'  => 'iframe',
                    'textHeader' => Text::_('PLG_EDITORS-XTD_BEARS_PDFBUTTON_BUTTON'),
                    'iconHeader' => 'icon-file',
                ]
            );
        }

        return false;
    }
}
