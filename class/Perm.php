<?php declare(strict_types=1);

namespace XoopsModules\Extcal;

/**
 * Who may do what in which category. Administrators of the module may do everything everywhere.
 */
class Perm
{
    /** right => number of the default for new categories (extcal_perm_mask) */
    public const RIGHTS = ['extcal_cat_view' => 1, 'extcal_cat_submit' => 2, 'extcal_cat_autoapprove' => 4, 'extcal_cat_edit' => 8];

    /** @var array<string, array<int, int[]>> */
    private array $allowed = [];

    public static function getHandler(): self
    {
        static $permHandler;

        return $permHandler ??= new self();
    }

    /**
     * @param \XoopsUser|string|null $user
     *
     * @return int[]|int
     */
    public function getUserGroup($user)
    {
        return $user instanceof \XoopsUser ? $user->getGroups() : \XOOPS_GROUP_ANONYMOUS;
    }

    /**
     * The categories where the user has the right.
     *
     * @param \XoopsUser|string|null $user
     *
     * @return int[]
     */
    public function getAuthorizedCat($user, string $perm): array
    {
        $userId = $user instanceof \XoopsUser ? (int)$user->getVar('uid') : 0;
        if (!isset($this->allowed[$perm][$userId])) {
            $module = \xoops_getHandler('module')->getByDirname('extcal');
            if (!$module) {
                return [];
            }
            $mid = (int)$module->getVar('mid');
            $ids = $user instanceof \XoopsUser && $user->isAdmin($mid)
                ? $this->allCategories()
                : \xoops_getHandler('groupperm')->getItemIds($perm, $this->getUserGroup($user), $mid);

            $ids = \array_map('intval', $ids);
            if ('extcal_cat_view' !== $perm) {
                // nobody can work in a category that is hidden
                $ids = \array_intersect($ids, $this->getAuthorizedCat($user, 'extcal_cat_view'));
            }
            $this->allowed[$perm][$userId] = \array_values($ids);
        }

        return $this->allowed[$perm][$userId];
    }

    /**
     * @param \XoopsUser|string|null $user
     */
    public function isAllowed($user, string $perm, $catId): bool
    {
        return \in_array((int)$catId, $this->getAuthorizedCat($user, $perm), true);
    }

    /**
     * The groups whose members are administrators of the module. Their rights need no setting.
     *
     * @return int[]
     */
    public function adminGroups(int $moduleId): array
    {
        $groups = \array_map('intval', \xoops_getHandler('groupperm')->getGroupIds('module_admin', $moduleId, 1));

        return \array_values(\array_unique([(int)\XOOPS_GROUP_ADMIN, ...$groups]));
    }

    /**
     * @return int[]
     */
    private function allCategories(): array
    {
        $db     = $GLOBALS['xoopsDB'];
        $result = $db->query('SELECT cat_id FROM ' . $db->prefix('extcal_cat'));
        $ids    = [];
        while ($db->isResultSet($result) && ($row = $db->fetchRow($result))) {
            $ids[] = (int)$row[0];
        }

        return $ids;
    }
}
