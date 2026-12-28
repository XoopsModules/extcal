<?php declare(strict_types=1);

/*
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * Brings an older version up to date
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use XoopsModules\Extcal\{Common, Utility};

if (!defined('XOOPS_ROOT_PATH') || !($GLOBALS['xoopsUser'] ?? null) instanceof \XoopsUser || !$GLOBALS['xoopsUser']->isAdmin()) {
    exit('Restricted access');
}

function xoops_module_pre_update_extcal(\XoopsModule $module): bool
{
    if (!Utility::isSiteReady($module)) {
        return false;
    }
    $utility      = new Utility();
    $configurator = new Common\Configurator();
    foreach ($configurator->uploadFolders as $folder) {
        $utility::prepareFolder($folder);
    }
    (new Common\Migrate())->synchronizeSchema();

    return true;
}

/**
 * @param int|string|null $previousVersion 237, "2.40.0-RC 3" or "3.0.0"
 */
function xoops_module_update_extcal(\XoopsModule $module, $previousVersion = null): bool
{
    // XOOPS goes on with an update when the step before has refused it; then nothing of version 2 is deleted here
    if (!Utility::isSiteReady($module)) {
        return false;
    }
    $previous = (string)$previousVersion;
    $number   = preg_match('/^(\d+)\.(\d+)/', $previous, $match) ? 100 * (int)$match[1] + (int)$match[2] : (int)$previous;
    foreach (['2_04' => 204, '2_15' => 215, '2_21' => 221, '2_28' => 228, '2_33' => 233, '2_34' => 234, '2_35' => 235, '2_37' => 237] as $key => $version) {
        $file = dirname(__DIR__) . '/versions/Extcal_' . $key . '.php';
        if ($number > 0 && $number < $version && is_file($file)) {
            require_once $file;
            $class = 'Extcal_' . $key;
            new $class($module, ['previousVersion' => $number]);
        }
    }

    // files of version 2 that would stay behind when the new ones are copied over them
    $root = dirname(__DIR__);
    $old  = [];
    foreach (require __DIR__ . '/removed-files.php' as $name) {
        extcal_remove($root . '/' . $name);
        if (str_ends_with($name, '.tpl')) {
            $old[] = $GLOBALS['xoopsDB']->quote(basename($name));
        }
    }
    $old[] = "'extcal_mail_member_html.tpl'";
    $names = implode(',', $old);
    $files = $GLOBALS['xoopsDB']->prefix('tplfile');
    $texts = $GLOBALS['xoopsDB']->prefix('tplsource');
    $GLOBALS['xoopsDB']->exec("DELETE s FROM `$texts` s INNER JOIN `$files` f ON f.tpl_id = s.tpl_id WHERE f.tpl_module = 'extcal' AND f.tpl_file IN ($names)");
    $GLOBALS['xoopsDB']->exec("DELETE FROM `$files` WHERE tpl_module = 'extcal' AND tpl_file IN ($names)");

    return true;
}

function extcal_remove(string $path): void
{
    if (is_dir($path) && !is_link($path)) {
        foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $name) {
            extcal_remove($path . '/' . $name);
        }
        @rmdir($path);
    } elseif (is_file($path)) {
        @unlink($path);
    }
}
