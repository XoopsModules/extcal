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
 * The rights of the groups: all categories, or one category with all its rights
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */

use Xmf\Permissions\CapabilityDefinition;
use Xmf\Permissions\PermissionPage;
use Xmf\Permissions\PermissionSection;
use Xmf\Request;
use XoopsModules\Extcal\Perm;

require_once __DIR__ . '/admin_header.php';

$moduleId = (int)$helper->getModule()->getVar('mid');
$order    = new \CriteriaCompo();
$order->setSort('cat_weight, cat_name');
$categories = [];
foreach ($categoryHandler->getObjects($order) as $category) {
    $categories[(int)$category->getVar('cat_id')] = (string)$category->getVar('cat_name', 'n');
}
$chosen = Request::getInt('category', 0, 'GET');
$chosen = isset($categories[$chosen]) ? $chosen : 0;

$rights = [
    new CapabilityDefinition('extcal_cat_view', _AM_EXTCAL_PERM_VIEW, _AM_EXTCAL_VIEW_PERMISSION_DESC),
    new CapabilityDefinition('extcal_cat_submit', _AM_EXTCAL_PERM_SUBMIT, _AM_EXTCAL_SUBMIT_PERMISSION_DESC),
    new CapabilityDefinition('extcal_cat_autoapprove', _AM_EXTCAL_PERM_AUTOAPPROVE, _AM_EXTCAL_AUTOAPPROVE_PERMISSION_DESC),
    new CapabilityDefinition('extcal_cat_edit', _AM_EXTCAL_PERM_EDIT, _AM_EXTCAL_EDIT_PERMISSION_DESC),
];
if ($chosen) {
    $sections = [new PermissionSection('category', $categories[$chosen], $rights, [$chosen => $categories[$chosen]], _AM_EXTCAL_PERM_ONE_DESC)];
} else {
    $defaults = [];
    foreach ($rights as $right) {
        $defaults[Perm::RIGHTS[$right->name]] = $right->label;
    }
    $sections = [
        new PermissionSection('categories', _AM_EXTCAL_CATEGORY, $rights, $categories, _AM_EXTCAL_PERM_ALL_DESC),
        new PermissionSection('defaults', _AM_EXTCAL_PERM_NEW_CATEGORIES, [new CapabilityDefinition('extcal_perm_mask', _AM_EXTCAL_PERM_NEW_CATEGORIES)], $defaults, _AM_EXTCAL_PERM_NEW_DESC),
    ];
}
$page = new PermissionPage($moduleId, $sections, ['no_items' => _AM_EXTCAL_PERM_NO_CATEGORY], action: 'permissions.php' . ($chosen ? '?category=' . $chosen : ''));
$page->handle();

// other groups that administer the module; the webmasters are marked in the table itself
$admins = array_intersect_key(
    xoops_getHandler('member')->getGroupList(),
    array_flip(array_diff(Perm::getHandler()->adminGroups($moduleId), [(int)XOOPS_GROUP_ADMIN]))
);
$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$moduleWorkspace->header();
$moduleWorkspace->navigation($adminObject, basename(__FILE__));
if ($admins) {
    echo '<p>' . $escape(sprintf(_AM_EXTCAL_PERM_ADMINS, html_entity_decode(implode(', ', $admins), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) . '</p>';
}
if ($categories) {
    echo '<form method="get" action="permissions.php" style="margin-block-end:12px"><label>' . $escape(_AM_EXTCAL_PERM_SELECT)
         . ' <select name="category" onchange="this.form.submit()"><option value="0">' . $escape(_AM_EXTCAL_PERM_ALL_CATEGORIES) . '</option>';
    foreach ($categories as $id => $name) {
        echo '<option value="' . $id . '"' . ($id === $chosen ? ' selected' : '') . '>' . $escape($name) . '</option>';
    }
    echo '</select></label> <noscript><button type="submit">' . $escape(_GO) . '</button></noscript></form>';
}
if ($chosen) {
    // The table of one category starts with the groups as rows. The page remembers it when somebody swaps it.
    echo <<<HTML
        <script>
            try {
                const key = 'xmfwb:xmfwb-{$moduleId}';
                const layout = JSON.parse(localStorage.getItem(key) || '{}') || {};
                if (layout.category?.flipped === undefined) {
                    layout.category = {...layout.category, flipped: true};
                    localStorage.setItem(key, JSON.stringify(layout));
                }
            } catch { /* the browser keeps nothing: the rights are the rows then */ }
        </script>
        HTML;
}
echo $page->render();
require_once __DIR__ . '/admin_footer.php';
