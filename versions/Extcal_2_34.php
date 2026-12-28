<?php declare(strict_types=1);
/**
 * extcal module.
 *
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright           2000-2026 XOOPS Project (https://xoops.org)
 * @license             GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 *
 * @since               2.2
 *
 * @author              JJDai <https://xoops.kiolo.com>
 **/
//----------------------------------------------------
class Extcal_2_34
{
    //----------------------------------------------------
    /**
     * @param              $options
     */
    public function __construct(\XoopsModule $module, $options)
    {
        global $xoopsDB;

        $this->alterTable_etablissement();
    }

    //----------------------------------------------------
    public function alterTable_etablissement(): void
    {
        global $xoopsDB;
        $tbl = $xoopsDB->prefix('extcal_etablissement');

        $sql = <<<__sql__
            ALTER TABLE `{$tbl}`
             CHANGE `desc` `description` TEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL;
            __sql__;

        $xoopsDB->queryF($sql);
        //echo "<hr>{$sql}<hr>";
    }

    //----------------------------------------------------

    //-----------------------------------------------------------------
}   // fin de la classe
