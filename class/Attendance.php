<?php declare(strict_types=1);

namespace XoopsModules\Extcal;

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
 * Members say that they come or do not come.
 *
 * @copyright 2000-2026 XOOPS Project (https://xoops.org)
 * @license   GNU GPL 2.0 or later (https://www.gnu.org/licenses/gpl-2.0.html)
 */
final class Attendance
{
    public function __construct(private readonly Helper $helper)
    {
    }

    /**
     * Handles the form of the event page and sends the visitor back to it.
     */
    public function answer(bool $comes): never
    {
        $user    = $GLOBALS['xoopsUser'] ?? null;
        $eventId = \Xmf\Request::getInt('event', 0, 'POST');
        $mode    = \Xmf\Request::getCmd('mode', '', 'POST');
        if (!$user instanceof \XoopsUser || !$this->helper->getConfig($comes ? 'whos_going' : 'whosnot_going') || !\in_array($mode, ['add', 'remove'], true)) {
            \redirect_header('index.php', 3, \_NOPERM);
        }
        $page = 'event.php?event=' . $eventId;
        if (!$GLOBALS['xoopsSecurity']->check()) {
            \redirect_header($page, 3, \implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        $event = $this->helper->getHandler(\_EXTCAL_CLN_EVENT)->getEvent($eventId);
        if (!$event) {
            \redirect_header('index.php', 3, \_NOPERM);
        }
        $uid     = (int)$user->getVar('uid');
        $members = $this->helper->getHandler($comes ? \_EXTCAL_CLN_MEMBER : \_EXTCAL_CLN_NOT_MEMBER);
        if ('remove' === $mode) {
            $comes ? $members->deleteEventmember([$eventId, $uid]) : $members->deleteEventNotMember([$eventId, $uid]);
        } elseif ($comes) {
            $members->createEventmember(['event_id' => $eventId, 'uid' => $uid]);
            if (!$this->hasSeat($event, $uid)) {
                $members->deleteEventmember([$eventId, $uid]);
                \redirect_header($page, 3, \_MD_EXTCAL_MAX_MEMBER_REACHED);
            }
        } else {
            $members->createEventNotMember(['event_id' => $eventId, 'uid' => $uid]);
        }

        [$subject, $message, $reply] = match (true) {
            $comes && 'add' === $mode => [\_MD_EXTCAL_SUBJECT_1, \_MD_EXTCAL_MSG_1, \_MD_EXTCAL_WHOS_GOING_ADDED_TO_EVENT],
            $comes                    => [\_MD_EXTCAL_SUBJECT_2, \_MD_EXTCAL_MSG_2, \_MD_EXTCAL_WHOS_GOING_REMOVED_TO_EVENT],
            'add' === $mode           => [\_MD_EXTCAL_SUBJECT_3, \_MD_EXTCAL_MSG_3, \_MD_EXTCAL_WHOSNOT_GOING_ADDED_TO_EVENT],
            default                   => [\_MD_EXTCAL_SUBJECT_4, \_MD_EXTCAL_MSG_4, \_MD_EXTCAL_WHOSNOT_GOING_REMOVED_TO_EVENT],
        };
        $this->tell($event, $user, $subject, $message);
        \redirect_header($page, 2, $reply);
    }

    /**
     * Two members can take the last seat at the same moment; the one who was entered first keeps it.
     */
    private function hasSeat(Event $event, int $uid): bool
    {
        $seats = (int)$event->getVar('event_nbmember');
        if ($seats < 1) {
            return true;
        }
        $db     = $GLOBALS['xoopsDB'];
        $table  = $db->prefix('extcal_eventmember');
        $id     = (int)$event->getVar('event_id');
        $result = $db->query("SELECT COUNT(*) FROM `$table` WHERE event_id = $id AND eventmember_id <= (SELECT m.eventmember_id FROM `$table` m WHERE m.event_id = $id AND m.uid = $uid)");
        [$place] = $db->isResultSet($result) ? $db->fetchRow($result) : [0];

        return (int)$place <= $seats;
    }

    /**
     * A mail to the one who entered the event and to the member. An answer counts even when the mail cannot be sent.
     */
    private function tell(Event $event, \XoopsUser $user, string $subject, string $message): void
    {
        $name  = $user->getVar('name', 'n') ?: $user->getVar('uname', 'n');
        $owner = \xoops_getHandler('member')->getUser((int)$event->getVar('event_submitter'));
        $title = \html_entity_decode((string)$event->getVar('event_title'), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $date  = Time::getHandler()->getFormatedDate($this->helper->getConfig('event_date_event'), (int)$event->getVar('event_start'));
        $to    = \array_unique(\array_filter([$owner ? $owner->getVar('email', 'n') : '', $user->getVar('email', 'n')]));
        foreach ($to as $address) {
            try {
                $mailer = \xoops_getMailer();
                $mailer->useMail();
                $mailer->setToEmails($address);
                $mailer->setFromEmail($GLOBALS['xoopsConfig']['adminmail']);
                $mailer->setFromName($GLOBALS['xoopsConfig']['sitename']);
                $mailer->setSubject($subject . ' - ' . $name . ' - ' . $title);
                $mailer->setBody(\strip_tags(\sprintf($message, $name)) . "\n\n" . $title . "\n" . $date . "\n" . \XOOPS_URL . '/modules/extcal/event.php?event=' . $event->getVar('event_id') . "\n");
                $mailer->send();
            } catch (\Throwable) {
                continue;
            }
        }
    }
}
