<?php declare(strict_types=1);

namespace XoopsModules\Extcal;

/**
 * classGenerator
 * walls_watermarks.
 *
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 *
 *
 * L'utilisation de ce formulaire d'adminitration suppose
 * que la classe correspondante de la table a été générées avec classGenerator
 **/
require_once XOOPS_ROOT_PATH . '/class/uploader.php';

use XoopsModules\Extcal\{
    CategoryHandler,
    Common,
    Constants,
    EventHandler,
    Helper
};

/** @var CategoryHandler $categoryHandler */

/**
 * Class Utility
 */
class Utility extends Common\SysUtility
{
    //--------------- Custom module methods -----------------------------

    /**
     * Does this site have everything the module needs? What is missing goes into the errors of the module.
     */
    public static function isSiteReady(\XoopsModule $module): bool
    {
        $ready   = self::checkVerXoops($module) && self::checkVerPhp($module);
        $missing = \array_keys(\array_filter([
            'ModuleTools 1.12' => !\class_exists(\Xoops\ModuleTools\Admin\ModuleWorkspace::class),
            'XMF 1.6'          => !\class_exists(\Xmf\Permissions\PermissionPage::class),
        ]));
        if ($missing) {
            $module->setErrors(\sprintf(\constant('CO_EXTCAL_ERROR_LIBRARIES'), \implode(', ', $missing)));
        }

        return $ready && !$missing;
    }

    /**
     * The address of the icon of an event, or else of its category; empty when there is none or icons are turned off.
     */
    public static function iconUrl(string $ofEvent, string $ofCategory = ''): string
    {
        if (1 != Helper::getInstance()->getConfig('formShowIcon', 1)) {
            return '';
        }
        // "0" is what the form sends for "none"
        $name = \in_array($ofEvent, ['', '0'], true) ? $ofCategory : $ofEvent;
        if (!\preg_match('/^[\w][\w .-]*\.(?:png|gif|jpe?g|webp|svg)$/iD', $name) || !\is_file(\dirname(__DIR__) . '/assets/css/images/' . $name)) {
            return '';
        }

        return \XOOPS_URL . '/modules/extcal/assets/css/images/' . \rawurlencode($name);
    }

    /**
     * @param $REQUEST
     * @param $event_picture1
     * @param $event_picture2
     */
    public static function loadImg($REQUEST, &$event_picture1, &$event_picture2): void
    {
        ///////////////////////////////////////////////////////////////////////////////
        $uploaddir_event = XOOPS_ROOT_PATH . '/uploads/extcal/';
        $uploadurl_event = XOOPS_URL . '/uploads/extcal/';
        //$picture = '';
        for ($j = 1; $j < 3; ++$j) {
            $delimg = @$REQUEST['delimg_' . $j];
            $delimg = isset($delimg) ? (int)$delimg : 0;
            if (0 == $delimg && !empty($REQUEST['xoops_upload_file'][$j])) {
                $upload = new \XoopsMediaUploader(
                    $uploaddir_event,
                    [
                        'image/gif',
                        'image/jpeg',
                        'image/pjpeg',
                        'image/x-png',
                        'image/png',
                        'image/jpg',
                    ],
                    3145728,
                    null,
                    null
                );
                if ($upload->fetchMedia($REQUEST['xoops_upload_file'][$j])) {
                    $upload->setPrefix('event_');
                    $upload->fetchMedia($REQUEST['xoops_upload_file'][$j]);
                    if (!$upload->upload()) {
                        $errors = $upload->getErrors();
                        \redirect_header('<script>javascript:history.go(-1)</script>', 3, $errors);
                    } else {
                        if (1 == $j) {
                            $event_picture1 = $upload->getSavedFileName();
                        } elseif (2 == $j) {
                            $event_picture2 = $upload->getSavedFileName();
                        }
                    }
                } elseif ('' !== self::uploadedPictureName($REQUEST['file' . $j] ?? '')) {
                    if (1 == $j) {
                        $event_picture1 = self::uploadedPictureName($REQUEST['file' . $j]);
                    } elseif (2 == $j) {
                        $event_picture2 = self::uploadedPictureName($REQUEST['file' . $j]);
                    }
                }
            } else {
                if (1 == $j) {
                    $event_picture1 = '';
                } elseif (2 == $j) {
                    $event_picture2 = '';
                }
                $name = self::uploadedPictureName($REQUEST['file' . $j] ?? '');
                if ('' !== $name && \is_file($uploaddir_event . $name)) {
                    \unlink($uploaddir_event . $name);
                }
            }
        }
        //exit;
        ///////////////////////////////////////////////////////////////////////////////
    }

    /**
     * Reduce a client-supplied picture name to a file the uploader could have written:
     * a bare name with the 'event_' prefix and an image extension. Anything else is ''.
     *
     * @param mixed $name request value
     */
    public static function uploadedPictureName($name): string
    {
        $name = \basename((string)$name);

        return \preg_match('/^event_[A-Za-z0-9._-]+\.(gif|jpe?g|png)\z/i', $name) ? $name : '';
    }

    /*
    Sunday 2009-11-01 00:00:00
    Sunday 2009-11-08 00:00:00
    Sunday 2009-11-15 00:00:00
    Sunday 2009-11-22 00:00:00
    Sunday 2009-11-29 00:00:00
    Sunday 2009-12-06 00:00:00
    ...
    */

    // function date_diff($date1, $date2) {
    //     $current = $date1;
    //     $datetime2 = date_create($date2);
    //     $count = 0;
    //     while (date_create($current) < $datetime2) {
    //         $current = gmdate("Y-m-d", strtotime("+1 day", strtotime($current)));
    //         ++$count;
    //     }
    //     return $count;
    // }
}
