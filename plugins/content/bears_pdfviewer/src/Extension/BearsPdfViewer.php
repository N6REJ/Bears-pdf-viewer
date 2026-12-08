<?php

/**
 * Bears PDF Viewer
 *
 * @version     2026.12.08.1
 * @package     Bears PDF Viewer
 * @author      N6REJ
 * @email       troy@hallhome.us
 * @website     https://www.hallhome.us
 * @copyright Copyright (C) 2026 Troy Hall (N6REJ)
 * @license     GNU General Public License version 3 or later; see LICENSE
 */

namespace N6REJ\Plugin\Content\BearsPdfViewer\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

final class BearsPdfViewer extends CMSPlugin implements SubscriberInterface
{
    /**
     * Matches {pdf}path/file.pdf{/pdf} and {pdf height=800}path/file.pdf{/pdf}
     *
     * @var    string
     * @since  2026.12.08
     */
    private const PATTERN = '#\{pdf(?:\s+height=(\d+))?\}\s*(.*?)\s*\{/pdf\}#i';

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare'];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $article = $event->getItem();

        if (!isset($article->text) || stripos($article->text, '{pdf') === false) {
            return;
        }

        if (!$this->getApplication()->isClient('site')) {
            return;
        }

        $folder        = trim((string) $this->params->get('allowed_folder', 'images'), '/') ?: 'images';
        $defaultHeight = (int) $this->params->get('default_height', 800) ?: 800;
        $found         = 0;

        $article->text = preg_replace_callback(
            self::PATTERN,
            function (array $matches) use ($folder, $defaultHeight, &$found): string {
                $found++;

                $height = !empty($matches[1]) ? (int) $matches[1] : $defaultHeight;
                $path   = trim($matches[2]);

                if (
                    str_contains($path, '..')
                    || !preg_match('#^' . preg_quote($folder, '#') . '/[^"\'<>\s]+\.pdf$#i', $path)
                ) {
                    return '<p class="bears-pdfviewer-error">' . Text::_('PLG_CONTENT_BEARS_PDFVIEWER_INVALID_PATH') . '</p>';
                }

                $url = htmlspecialchars(Uri::root(true) . '/' . $path, ENT_QUOTES, 'UTF-8');

                return '<div class="bears-pdfviewer" data-src="' . $url . '" style="height:' . $height . 'px">'
                    . '<p class="bears-pdfviewer-fallback"><a href="' . $url . '" target="_blank" rel="noopener">'
                    . Text::_('PLG_CONTENT_BEARS_PDFVIEWER_OPEN') . '</a></p>'
                    . '</div>';
            },
            $article->text
        );

        if ($found) {
            $wa = $this->getApplication()->getDocument()->getWebAssetManager();
            $wa->registerAndUseStyle('plg_content_bears_pdfviewer.css', 'plg_content_bears_pdfviewer/css/pdfembed.css');
            $wa->registerAndUseScript(
                'plg_content_bears_pdfviewer.js',
                'plg_content_bears_pdfviewer/js/pdfembed.js',
                [],
                ['type' => 'module']
            );
        }
    }
}
