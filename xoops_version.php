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
 * @copyright    {@link https://xoops.org/ XOOPS Project}
 * @license      {@link https://www.gnu.org/licenses/gpl-2.0.html GNU GPL 2 or later}
 * @since
 * @author       XOOPS Development Team,
 */

use XoopsModules\Extcal\{
    CategoryHandler,
    Helper
};

require_once __DIR__ . '/preloads/autoloader.php';

$moduleDirName = basename(__DIR__);

require_once __DIR__ . '/include/constantes.php';
//require_once __DIR__ . '/class/Config.php';
//$loc_de = setlocale (LC_ALL, 'french');

//echo "local :" .  setlocale(LC_TIME, $xoopsConfig['language'])."</ br>";
setlocale(LC_TIME, $xoopsConfig['language']);

//***************************************************************************************
$modversion['version']          = '3.0.0';
$modversion['module_status']    = 'Alpha 1';
$modversion['release_date']     = '2026/12/27';
$modversion['name']             = _MI_EXTCAL_NAME;
$modversion['description']      = _MI_EXTCAL_DESC;
$modversion['credits']          = 'Zoullou';
$modversion['author']           = 'Zoullou, Mage, Mamba, JJ Delalandre (JJDai)';
$modversion['nickname']         = '';
$modversion['website']          = '';
$modversion['license']          = 'GPL see LICENSE';
$modversion['license_url']      = 'www.gnu.org/licenses/gpl-2.0.html/';
$modversion['official']         = 0;
$modversion['image']            = 'assets/images/logoModule.png';
$modversion['dirname']          = basename(__DIR__);
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['system_menu']      = 1;
$modversion['help']             = 'page=help';
$modversion['modicons16']       = 'assets/images/icons/16';
$modversion['modicons32']       = 'assets/images/icons/32';
//about
$modversion['module_website_url']  = 'www.xoops.org/';
$modversion['module_website_name'] = 'XOOPS';
$modversion['min_php']             = '8.2';
$modversion['min_xoops']           = '2.8.0-Alpha1';
$modversion['min_admin']           = '1.2';
$modversion['min_db']              = ['mysql' => '5.5'];
// Admin things
$modversion['hasAdmin']   = 1;
$modversion['adminindex'] = 'admin/index.php';
$modversion['adminmenu']  = 'admin/menu.php';

//Install/Uninstall Functions
$modversion['onInstall'] = 'include/oninstall.php';
$modversion['onUpdate']  = 'include/onupdate.php';
//$modversion['onUninstall'] = 'include/onuninstall.php';

// Menu

// definitioin des menus
$modversion['hasMain'] = 1;
$i                     = 0;

if (isset($GLOBALS['xoopsModule']) && is_object($GLOBALS['xoopsModule'])
    && 'extcal' === $GLOBALS['xoopsModule']->getVar('dirname')) {
    $user            = $GLOBALS['xoopsUser'] ?? null;
    $categoryHandler = Helper::getInstance()->getHandler(_EXTCAL_CLN_CAT);
    if ($categoryHandler->haveSubmitRight($user)) {
        $modversion['sub'][0]['name'] = _MI_EXTCAL_SUBMIT_EVENT;
        $modversion['sub'][0]['url']  = _EXTCAL_FILE_NEW_EVENT;
    }

    $modversion['sub'][] = ['name' => _MI_EXTCAL_NAV_SEARCH, 'url' => 'view_search.php'];
}

////////////////////////////////////////////////////////////////////////////
// ------------------- Mysql ------------------- //
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';

// Tables created by sql file (without prefix!)
$modversion['tables'] = [
    $moduleDirName . '_' . 'cat',
    $moduleDirName . '_' . 'event',
    $moduleDirName . '_' . 'eventmember',
    $moduleDirName . '_' . 'eventnotmember',
    $moduleDirName . '_' . 'file',
    $moduleDirName . '_' . 'location',
];

// SQL

// Comments
$modversion['hasComments']          = 1;
$modversion['comments']['itemName'] = 'event';
$modversion['comments']['pageName'] = 'event.php';

// Search
$modversion['hasSearch']      = 1;
$modversion['search']['file'] = 'include/search.inc.php';
$modversion['search']['func'] = 'extcal_search';

// Config items

//-----------------------------------------------------------------------------
//-----------------------------------------------------------------------------
$modversion['config'][] = [
    'name'        => 'start_page',
    'title'       => '_MI_EXTCAL_START_PAGE',
    'description' => '',
    'formtype'    => 'select',
    'valuetype'   => 'text',
    'default'     => 'view_calendar-month.php',
    // the values are the names of the pages of version 2, so the choice made there stays
    'options'     => [
        '_MI_EXTCAL_NAV_CALMONTH' => 'view_calendar-month.php',
        '_MI_EXTCAL_NAV_CALWEEK'  => 'view_calendar-week.php',
        '_MI_EXTCAL_NAV_DAY'      => 'view_day.php',
        '_MI_EXTCAL_NAV_MONTH'    => 'view_month.php',
        '_MI_EXTCAL_NAV_YEAR'     => 'view_year.php',
    ],
];

$modversion['config'][] = [
    'name'        => 'week_start_day',
    'title'       => '_MI_EXTCAL_WEEK_START_DAY',
    'description' => '_MI_EXTCAL_WEEK_START_DAY_DESC',
    'formtype'    => 'select',
    'valuetype'   => 'int',
    'default'     => 1,
    'options'     => [
        '_MI_EXTCAL_DAY_SUNDAY'    => 0,
        '_MI_EXTCAL_DAY_MONDAY'    => 1,
        '_MI_EXTCAL_DAY_TUESDAY'   => 2,
        '_MI_EXTCAL_DAY_WEDNESDAY' => 3,
        '_MI_EXTCAL_DAY_THURSDAY'  => 4,
        '_MI_EXTCAL_DAY_FRIDAY'    => 5,
        '_MI_EXTCAL_DAY_SATURDAY'  => 6,
    ],
];

xoops_load('XoopsEditorHandler');
$editorHandler = \XoopsEditorHandler::getInstance();
$editorList    = array_flip($editorHandler->getList());

$modversion['config'][] = [
    'name'        => 'editorAdmin',
    'title'       => '_MI_EXTCAL_EDITOR_ADMIN',
    'description' => '_MI_EXTCAL_EDITOR_ADMIN_DESC',
    'formtype'    => 'select',
    'valuetype'   => 'text',
    'options'     => $editorList,
    'default'     => 'dhtml',
];

$modversion['config'][] = [
    'name'        => 'editorUser',
    'title'       => '_MI_EXTCAL_EDITOR_USER',
    'description' => '_MI_EXTCAL_EDITOR_USER_DESC',
    'formtype'    => 'select',
    'valuetype'   => 'text',
    'options'     => $editorList,
    'default'     => 'dhtml',
];

$modversion['config'][] = [
    'name'        => 'rss_cache_time',
    'title'       => '_MI_EXTCAL_RSS_CACHE_TIME',
    'description' => '_MI_EXTCAL_RSS_CACHE_TIME_DESC',
    'formtype'    => 'textbox',
    'valuetype'   => 'int',
    'default'     => _EXTCAL_TS_MINUTE,
];

$modversion['config'][] = [
    'name'        => 'rss_nb_event',
    'title'       => '_MI_EXTCAL_RSS_NB_EVENT',
    'description' => '_MI_EXTCAL_RSS_NB_EVENT_DESC',
    'formtype'    => 'textbox',
    'valuetype'   => 'int',
    'default'     => 10,
];

$modversion['config'][] = [
    'name'        => 'whos_going',
    'title'       => '_MI_EXTCAL_WHOS_GOING',
    'description' => '_MI_EXTCAL_WHOS_GOING_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'whosnot_going',
    'title'       => '_MI_EXTCAL_WHOSNOT_GOING',
    'description' => '_MI_EXTCAL_WHOSNOT_GOING_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'event_date_month',
    'title'       => '_MI_EXTCAL_EM_DATE_PATTERN',
    'description' => '_MI_EXTCAL_EM_DATE_PATTERN_DESC',
    'formtype'    => 'textbox',
    'valuetype'   => 'text',
    'default'     => _MI_EXTCAL_EM_DATE_PATTERN_VALUE,
];

$modversion['config'][] = [
    'name'        => 'event_date_event',
    'title'       => '_MI_EXTCAL_EE_DATE_PATTERN',
    'description' => '_MI_EXTCAL_EE_DATE_PATTERN_DESC',
    'formtype'    => 'textbox',
    'valuetype'   => 'text',
    'default'     => _MI_EXTCAL_EE_DATE_PATTERN_VALUE,
];

$modversion['config'][] = [
    'name'        => 'allowed_file_extention',
    'title'       => '_MI_EXTCAL_FILE_EXTENTION',
    'description' => '_MI_EXTCAL_FILE_EXTENTION_DESC',
    'formtype'    => 'select_multi',
    'valuetype'   => 'array',
    'default'     => ['doc', 'jpg', 'jpeg', 'gif', 'png', 'pdf', 'txt'],
    'options'     => [
        'ai'    => 'ai',
        'aif'   => 'aif',
        'aiff'  => 'aiff',
        'au'    => 'au',
        'avi'   => 'avi',
        'bmp'   => 'bmp',
        'doc'   => 'doc',
        'dot'   => 'dot',
        'eps'   => 'eps',
        'gif'   => 'gif',
        'gtar'  => 'gtar',
        'gz'    => 'gz',
        'hqx'   => 'hqx',
        'ics'   => 'ics',
        'ifb'   => 'ifb',
        'jpe'   => 'jpe',
        'jpeg'  => 'jpeg',
        'jpg'   => 'jpg',
        'kar'   => 'kar',
        'lha'   => 'lha',
        'lzh'   => 'lzh',
        'm3u'   => 'm3u',
        'mid'   => 'mid',
        'midi'  => 'midi',
        'mod'   => 'mod',
        'mov'   => 'mov',
        'mp1'   => 'mp1',
        'mp2'   => 'mp2',
        'mp3'   => 'mp3',
        'mpe'   => 'mpe',
        'mpeg'  => 'mpeg',
        'mpg'   => 'mpg',
        'pbm'   => 'pbm',
        'pdf'   => 'pdf',
        'pgm'   => 'pgm',
        'png'   => 'png',
        'pnm'   => 'pnm',
        'ppm'   => 'ppm',
        'ppt'   => 'ppt',
        'ps'    => 'ps',
        'qt'    => 'qt',
        'ra'    => 'ra',
        'ram'   => 'ram',
        'rm'    => 'rm',
        'rpm'   => 'rpm',
        'rtf'   => 'rtf',
        'sit'   => 'sit',
        'snd'   => 'snd',
        'tar'   => 'tar',
        'tif'   => 'tif',
        'tiff'  => 'tiff',
        'tsv'   => 'tsv',
        'txt'   => 'txt',
        'wav'   => 'wav',
        'wbmp'  => 'wbmp',
        'wbxml' => 'wbxml',
        'wml'   => 'wml',
        'wmlc'  => 'wmlc',
        'wmls'  => 'wmls',
        'wmlsc' => 'wmlsc',
        'xbm'   => 'xbm',
        'xla'   => 'xla',
        'xls'   => 'xls',
        'xlt'   => 'xlt',
        'xpm'   => 'xpm',
        'zip'   => 'zip',
    ],
];

$modversion['config'][] = [
    'name'        => 'allow_html',
    'title'       => '_MI_EXTCAL_HTML',
    'description' => '_MI_EXTCAL_HTML_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 0,
];

//modif JJD ------------------------------------------------------------
$modversion['config'][] = [
    'name'        => 'break',
    'title'       => '_MI_EXTCAL_SHOW_FORMOPTIONS',
    'description' => '',
    'formtype'    => 'line_break',
    'valuetype'   => 'textbox',
    'default'     => 'head',
];

$modversion['config'][] = [
    'name'        => 'formShowIcon',
    'title'       => '_MI_EXTCAL_FORMSHOW_ICON',
    'description' => '_MI_EXTCAL_FORMSHOW_ICON_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowLocation',
    'title'       => '_MI_EXTCAL_FORMSHOW_LOCATION',
    'description' => '_MI_EXTCAL_FORMSHOW_LOCATION_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowPrice',
    'title'       => '_MI_EXTCAL_FORMSHOW_PRICE',
    'description' => '_MI_EXTCAL_FORMSHOW_PRICE_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowOrganizer',
    'title'       => '_MI_EXTCAL_FORMSHOW_ORGANIZER',
    'description' => '_MI_EXTCAL_FORMSHOW_ORGANIZER_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowContact',
    'title'       => '_MI_EXTCAL_FORMSHOW_CONTACT',
    'description' => '_MI_EXTCAL_FORMSHOW_CONTACT_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowUrl',
    'title'       => '_MI_EXTCAL_FORMSHOW_URL',
    'description' => '_MI_EXTCAL_FORMSHOW_URL_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowEmail',
    'title'       => '_MI_EXTCAL_FORMSHOW_EMAIL',
    'description' => '_MI_EXTCAL_FORMSHOW_EMAIL_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowAddress',
    'title'       => '_MI_EXTCAL_FORMSHOW_ADDRESS',
    'description' => '_MI_EXTCAL_FORMSHOW_ADDRESS_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowRecurence',
    'title'       => '_MI_EXTCAL_FORMSHOW_RECURENCE',
    'description' => '_MI_EXTCAL_FORMSHOW_RECURENCE_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowFile',
    'title'       => '_MI_EXTCAL_FORMSHOW_FILE',
    'description' => '_MI_EXTCAL_FORMSHOW_FILE_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'formShowPicture',
    'title'       => '_MI_EXTCAL_FORMSHOW_PICTURE',
    'description' => '_MI_EXTCAL_FORMSHOW_PICTURE_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

$modversion['config'][] = [
    'name'        => 'break' . $i,
    'title'       => '_MI_EXTCAL_SHOW_OTHEROPTIONS',
    'description' => '',
    'formtype'    => 'line_break',
    'valuetype'   => 'textbox',
    'default'     => 'head',
];

//----------------------------------------------------------
/*
inutilise pour le moment, prevu pour ajout navigation dans minical
*/
$modversion['config'][] = [
    'name'        => 'nbEventsByPage',
    'title'       => '_MI_EXTCAL_NB_EVENTS_BY_PAGE',
    'description' => '_MI_EXTCAL_NB_EVENTS_BY_PAGE_DESC',
    'formtype'    => 'int',
    'valuetype'   => 'int',
    'default'     => 10,

    // utilisation de security image
];

/**
 * Make Sample button visible?
 */
$modversion['config'][] = [
    'name'        => 'displaySampleButton',
    'title'       => '_MI_EXTCAL_SHOW_SAMPLE_BUTTON',
    'description' => '_MI_EXTCAL_SHOW_SAMPLE_BUTTON_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 1,
];

/**
 * Show Developer Tools?
 */
$modversion['config'][] = [
    'name'        => 'displayDeveloperTools',
    'title'       => '_MI_EXTCAL_SHOW_DEV_TOOLS',
    'description' => '_MI_EXTCAL_SHOW_DEV_TOOLS_DESC',
    'formtype'    => 'yesno',
    'valuetype'   => 'int',
    'default'     => 0,
];

//modif JJD ------------------------------------------------------------

// ------------------- Templates ------------------- //
$modversion['templates'] = [
    ['file' => 'extcal_calendar.tpl', 'description' => ''],
    ['file' => 'extcal_event_page.tpl', 'description' => ''],
    ['file' => 'extcal_place.tpl', 'description' => ''],
    ['file' => 'extcal_search_page.tpl', 'description' => ''],
    ['file' => 'extcal_form.tpl', 'description' => ''],
    ['file' => 'extcal_tabs.tpl', 'description' => ''],
    ['file' => 'extcal_post.tpl', 'description' => ''],
    ['file' => 'extcal_rss.tpl', 'description' => ''],
    ['file' => 'admin/extcal_admin_cat_list.tpl', 'description' => 'Category list'],
];

//-------------------------------------------------------------

// Blocs

// The numbers must stay: XOOPS finds the block of a site by them. Number 1 was the empty Spotlight block.
$modversion['blocks'][0] = [
    'file'        => 'minical.php',
    'name'        => _MI_EXTCAL_BNAME1,
    'description' => _MI_EXTCAL_BNAME1_DESC,
    'show_func'   => 'bExtcalMinicalShow',
    'options'     => '0|1|0',
    'edit_func'   => 'bExtcalMinicalEdit',
    'template'    => 'extcal_block_month.tpl',
];

$modversion['blocks'][2] = [
    'file'        => 'upcoming.php',
    'name'        => _MI_EXTCAL_BNAME3,
    'description' => _MI_EXTCAL_BNAME3_DESC,
    'show_func'   => 'bExtcalUpcomingShow',
    'options'     => '5|25|30|0',
    'edit_func'   => 'bExtcalUpcomingEdit',
    'template'    => 'extcal_block_upcoming.tpl',
];

$modversion['blocks'][3] = [
    'file'        => 'day_events.php',
    'name'        => _MI_EXTCAL_BNAME4,
    'description' => _MI_EXTCAL_BNAME4_DESC,
    'show_func'   => 'bExtcalDayShow',
    'options'     => '5|25|0',
    'edit_func'   => 'bExtcalDayEdit',
    'template'    => 'extcal_block_day.tpl',
];

$modversion['blocks'][4] = [
    'file'        => 'new_events.php',
    'name'        => _MI_EXTCAL_BNAME5,
    'description' => _MI_EXTCAL_BNAME5_DESC,
    'show_func'   => 'bExtcalNewShow',
    'options'     => '5|25|0',
    'edit_func'   => 'bExtcalNewEdit',
    'template'    => 'extcal_block_new.tpl',
];

$modversion['blocks'][5] = [
    'file'        => 'random_events.php',
    'name'        => _MI_EXTCAL_BNAME6,
    'description' => _MI_EXTCAL_BNAME6_DESC,
    'show_func'   => 'bExtcalRandomShow',
    'options'     => '5|25|0',
    'edit_func'   => 'bExtcalRandomEdit',
    'template'    => 'extcal_block_random.tpl',
];

$modversion['blocks'][6] = [
    'file'        => 'category_events.php',
    'name'        => _MI_EXTCAL_BNAME7,
    'description' => _MI_EXTCAL_BNAME7_DESC,
    'show_func'   => 'bExtcalUpcomingByCategoryShow',
    'options'     => '5|25|0',
    'edit_func'   => 'bExtcalUpcomingByCategoryEdit',
    'template'    => 'extcal_block_upcomingByCategory.tpl',
];

//---------------------------------------------------------
// Notifications
$modversion['hasNotification']             = 1;
$modversion['notification']['lookup_file'] = 'include/notification.inc.php';
$modversion['notification']['lookup_func'] = 'extcal_notify_iteminfo';

$modversion['notification']['category'][] = [
    'name'           => 'global',
    'title'          => _MI_EXTCAL_GLOBAL_NOTIFY,
    'description'    => _MI_EXTCAL_GLOBAL_NOTIFYDSC,
    'subscribe_from' => '*',
    'item_name'      => '',
];

$modversion['notification']['category'][] = [
    'name'           => 'cat',
    'title'          => _MI_EXTCAL_CAT_NOTIFY,
    'description'    => _MI_EXTCAL_CAT_NOTIFYDSC,
    'subscribe_from' => ['calendar.php'],
    'item_name'      => 'cat',
];

$modversion['notification']['category'][] = [
    'name'           => 'event',
    'title'          => _MI_EXTCAL_EVENT_NOTIFY,
    'description'    => _MI_EXTCAL_EVENT_NOTIFYDSC,
    'subscribe_from' => 'event.php',
    'item_name'      => 'event',
    'allow_bookmark' => 1,
];

$modversion['notification']['event'][] = [
    'name'          => 'new_event',
    'category'      => 'global',
    'title'         => _MI_EXTCAL_NEW_EVENT_NOTIFY,
    'caption'       => _MI_EXTCAL_NEW_EVENT_NOTIFYCAP,
    'description'   => _MI_EXTCAL_NEW_EVENT_NOTIFYDSC,
    'mail_template' => 'global_new_event',
    'mail_subject'  => _MI_EXTCAL_NEW_EVENT_NOTIFYSBJ,
];

$modversion['notification']['event'][] = [
    'name'          => 'new_event_pending',
    'category'      => 'global',
    'title'         => _MI_EXTCAL_NEW_EVENT_PENDING_NOTIFY,
    'caption'       => _MI_EXTCAL_NEW_EVENT_PENDING_NOTIFYCAP,
    'description'   => _MI_EXTCAL_NEW_EVENT_PENDING_NOTIFYDSC,
    'mail_template' => 'global_new_event_pending',
    'mail_subject'  => _MI_EXTCAL_NEW_EVENT_PENDING_NOTIFYSBJ,
    'admin_only'    => 1,
];

$modversion['notification']['event'][] = [
    'name'          => 'new_event_cat',
    'category'      => 'cat',
    'title'         => _MI_EXTCAL_NEW_EVENT_CAT_NOTIFY,
    'caption'       => _MI_EXTCAL_NEW_EVENT_CAT_NOTIFYCAP,
    'description'   => _MI_EXTCAL_NEW_EVENT_CAT_NOTIFYDSC,
    'mail_template' => 'cat_new_event',
    'mail_subject'  => _MI_EXTCAL_NEW_EVENT_CAT_NOTIFYSBJ,
];

// XoopsInfo
$modversion['developer_website_url']  = 'https://xoops.org/';
$modversion['developer_website_name'] = 'XOOPS Project';
$modversion['download_website']       = 'https://xoops.org/';
$modversion['status_fileinfo']        = '';
$modversion['demo_site_url']          = 'https://xoops.org/';
$modversion['demo_site_name']         = 'XOOPS Project';
$modversion['support_site_url']       = 'https://xoops.org/';
$modversion['support_site_name']      = 'XOOPS Project';
$modversion['submit_bug']             = 'https://github.com/XoopsModules25x/extcal/issues';
$modversion['submit_feature']         = 'https://github.com/XoopsModules25x/extcal/issues';

// Preferences of the shared administration: look, keyboard shortcuts, order of the tabs
if (class_exists(\Xoops\ModuleTools\Admin\Workspace::class)) {
    \Xoops\ModuleTools\Admin\Workspace::register($modversion, 'admin/workspace-tools.php');
}
