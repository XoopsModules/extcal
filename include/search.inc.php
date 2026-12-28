<?php declare(strict_types=1);

use XoopsModules\Extcal\{
    EventHandler,
    Helper
};

/**
 * @param $queryarray
 * @param $andor
 * @param $limit
 * @param $offset
 * @param $userid
 *
 * @return mixed
 */
function extcal_search($queryarray, $andor, $limit, $offset, $userid)
{

    $eventHandler = Helper::getInstance()->getHandler(_EXTCAL_CLN_EVENT);

    return $eventHandler->searchEvents(is_array($queryarray) ? $queryarray : null, (string)$andor, (int)$limit, (int)$offset, (int)$userid);
}
