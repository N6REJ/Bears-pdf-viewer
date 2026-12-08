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

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Database\DatabaseInterface;

class PlgContentbears_pdfviewerInstallerScript extends InstallerScript
{
    protected $minimumJoomla = '5.1.0';

    protected $minimumPhp = '8.1';

    public function postflight($type, $parent)
    {
        if ($type !== 'install') {
            return true;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('content'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('bears_pdfviewer'));

        $db->setQuery($query)->execute();

        return true;
    }
}
