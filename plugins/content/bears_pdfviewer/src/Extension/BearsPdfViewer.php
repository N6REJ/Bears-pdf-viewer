<?php

/**
 * Bears PDF Viewer
 *
 * @version     2026.12.09.1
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
    protected $autoloadLanguage = true;

    /**
     * Matches {pdf}path/file.pdf{/pdf} and {pdf height=800}path/file.pdf{/pdf}
     *
     * @var    string
     * @since  2026.12.08
     */
    private const PATTERN = '#\{pdf(?:\s+height=(\d+))?\}\s*(.*?)\s*\{/pdf\}#i';

    private function themeStyle(): string
    {
        $properties = [
            'toolbar_background'      => '--bears-pdfviewer-toolbar-bg',
            'frame_background'        => '--bears-pdfviewer-frame-bg',
            'focus_color'             => '--bears-pdfviewer-focus-color',
            'border_color'            => '--bears-pdfviewer-border-color',
            'button_background'       => '--bears-pdfviewer-button-bg',
            'button_hover_background' => '--bears-pdfviewer-button-hover-bg',
            'button_text_color'       => '--bears-pdfviewer-button-color',
        ];
        $style = '';

        foreach ($properties as $param => $property) {
            $color = trim((string) $this->params->get($param, ''));

            if (preg_match('/^#[0-9a-f]{3}([0-9a-f]{3})?$/i', $color)) {
                $style .= $property . ':' . $color . ';';
            }
        }

        return $style;
    }

    /**
     * Joomla's media folder is served with a one year cache lifetime, so a
     * changed asset keeps the old URL in browser caches. Stamping the URLs with
     * the newest file time gives updates a new URL instead.
     *
     * @since  2026.12.10
     */
    private function assetVersion(): string
    {
        $files   = [
            'css/pdfembed.css',
            'js/pdfembed.js',
            'js/pdfjs/pdf.mjs',
            'js/pdfjs/pdf.worker.mjs',
        ];
        $version = 0;

        foreach ($files as $file) {
            $time = @filemtime(JPATH_SITE . '/media/plg_content_bears_pdfviewer/' . $file);

            if ($time) {
                $version = max($version, $time);
            }
        }

        return $version ? (string) $version : '1';
    }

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
        $darkMode      = (bool) $this->params->get('dark_mode', 0);
        $themeStyle    = $darkMode ? '' : $this->themeStyle();
        $darkClass     = $darkMode ? ' bears-pdfviewer-dark' : '';
        $size          = (string) $this->params->get('button_size', 'medium');
        $sizeClass     = \in_array($size, ['small', 'medium', 'large'], true) ? ' bears-pdfviewer-size-' . $size : '';
        $assetVersion  = $this->assetVersion();

        $article->text = preg_replace_callback(
            self::PATTERN,
            function (array $matches) use ($folder, $defaultHeight, $themeStyle, $darkClass, $sizeClass, $assetVersion, &$found): string {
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

                $assets = '';

                if ($found === 1) {
                    $base   = Uri::root(true) . '/media/plg_content_bears_pdfviewer';
                    $assets = '<link rel="stylesheet" href="' . $base . '/css/pdfembed.css?v=' . $assetVersion . '">'
                        . '<script type="module" src="' . $base . '/js/pdfembed.js?v=' . $assetVersion . '"></script>';
                }

                return $assets . '<div class="bears-pdfviewer' . $sizeClass . $darkClass . '" data-src="' . $url . '" style="height:' . $height . 'px;' . $themeStyle . '">'
                    . '<p class="bears-pdfviewer-fallback"><a href="' . $url . '" target="_blank" rel="noopener">'
                    . Text::_('PLG_CONTENT_BEARS_PDFVIEWER_OPEN') . '</a></p>'
                    . '</div>';
            },
            $article->text
        );

    }
}
