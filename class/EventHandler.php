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
 * @copyright    {@link https://xoops.org/ XOOPS Project}
 * @license      {@link https://www.gnu.org/licenses/gpl-2.0.html GNU GPL 2 or later}
 * @since
 * @author       XOOPS Development Team,
 */

//use Punic\Exception;
use XoopsModules\Extcal\{
    Event,
    Form,
    Helper,
    Perm,
    Time
};

require_once \dirname(__DIR__) . '/include/constantes.php';

/**
 * Class EventHandler.
 */
class EventHandler extends ExtcalPersistableObjectHandler
{
    private $extcalPerm;
    private $extcalTime;

    public function __construct(?\XoopsDatabase $db = null)
    {
        if (null === $db) {
            $db = \XoopsDatabaseFactory::getDatabaseConnection();
        }
        $this->extcalPerm = Perm::getHandler();
        $this->extcalTime = Time::getHandler();
        parent::__construct($db, 'extcal_event', Event::class, 'event_id');
    }

    /**
     * @param $data
     *
     * @return bool
     */
    public function createEvent($data)
    {
        $event = $this->create();
        $this->checkDate($data);
        $this->userTimeToServerTime($data);
        $this->addRecurValue($data);
        $event->setVars($data);

        return $this->insert($event, true);
    }

    /**
     * @param $data
     *
     * @return \XoopsObject
     */
    public function createEventForPreview($data)
    {
        $event = $this->create();
        $this->checkDate($data);
        $this->addRecurValue($data);
        $event->setVars($data);

        return $event;
    }

    /**
     * @param $eventId
     * @param $data
     *
     * @return bool
     */
    public function modifyEvent($eventId, $data)
    {
        $event = $this->get($eventId);
        $this->checkDate($data);
        $this->userTimeToServerTime($data);
        $this->addRecurValue($data);
        $event->setVars($data);

        return $this->insert($event);
    }

    /**
     * @param $eventId
     */
    public function deleteEvent($eventId): void
    {
        /* TODO :
           - Delete who's going
           - Delete who's not going
           - Delete comment
           - Delete notifications
          */
        $this->deleteById($eventId, true);
    }

    /**
     * @param null $criteria
     * @param bool $force
     * @param bool $asObject
     */
    public function deleteAllEvents($criteria = null, $force = true, $asObject = false): void
    {
        /* TODO :
           - Delete who's going
           - Delete who's not going
           - Delete comment
           - Delete notifications
          */
        $this->deleteAll($criteria, $force, $asObject);
    }

    /**
     * @param null $criteria
     * @param bool $asObject
     *
     * @return array
     */
    public function getAllEvents($criteria = null, $asObject = false)
    {
        $rst = $this->getObjects($criteria, $asObject);
        if ($asObject) {
            return $rst;
        }

        return $this->objectToArray($rst);
    }

    // Return one approved event selected by his id

    /**
     * @param      $eventId
     * @param bool $skipPerm
     *
     * @return bool
     */
    public function getEvent($eventId, $skipPerm = false)
    {
        $user = $GLOBALS['xoopsUser'] ?? null;

        $criteriaCompo = new \CriteriaCompo();
        $criteriaCompo->add(new \Criteria('event_id', $eventId));
        $criteriaCompo->add(new \Criteria('event_approved', 1));
        if (!$skipPerm) {
            $this->addCatPermCriteria($criteriaCompo, $user);
        }
        $ret = $this->getObjects($criteriaCompo);

        return $ret[0] ?? false;
    }

    // Return one event selected by his id (approve or not)

    /**
     * @param      $eventId
     * @param bool $skipPerm
     *
     * @return bool
     */
    public function getEventWithNotApprove($eventId, $skipPerm = false)
    {
        $user = $GLOBALS['xoopsUser'] ?? null;

        $criteriaCompo = new \CriteriaCompo();
        $criteriaCompo->add(new \Criteria('event_id', $eventId));
        if (!$skipPerm) {
            $this->addCatPermCriteria($criteriaCompo, $user);
        }
        $ret = $this->getObjects($criteriaCompo);

        return $ret[0] ?? false;
    }

    /**
     * @param $events
     * @param $pattern
     */
    public function formatEventsDate(&$events, $pattern): void
    {
        //        $max = count($events);
        //        for ($i = 0; $i < $max; ++$i) {
        //            $this->formatEventDate($events[$i], $pattern);
        //        }
        foreach ($events as $i => $iValue) {
            $this->formatEventDate($events[$i], $pattern);
        }
    }

    //  function getPicture1(&$event) {
    //      return $event['event_picture1'];
    //  }
    //  function getPicture2(&$event) {
    //      return $event['event_picture2'];
    //  }
    //  function getDesc(&$event) {
    //      return $event['event_desc'];
    //  }

    /**
     * @param $event
     * @param $pattern
     */
    public function formatEventDate(&$event, $pattern): void
    {
        //TODO switch to using XOOPS function formatTimeStamp()
        if (!$event['event_isrecur']) {
            $event['formated_event_start'] = $this->extcalTime->getFormatedDate($pattern, $event['event_start']);
            $event['formated_event_end']   = $this->extcalTime->getFormatedDate($pattern, $event['event_end']);
        } else {
            $event['formated_event_start'] = $this->extcalTime->getFormatedDate($pattern, $event['event_start']);
            $event['formated_event_end']   = $this->extcalTime->getFormatedDate($pattern, $event['event_end']);
            $event['formated_reccur_rule'] = $this->extcalTime->getFormatedReccurRule($event['event_recur_rules']);
        }
        $event['formated_event_submitdate'] = $this->extcalTime->getFormatedDate($pattern, $event['event_submitdate']);
    }

    //JJD - to valid modif
    //     function checkDate(&$data)
    //     {
    //
    //         list($year, $month, $day) = explode("-", $data['event_start']['date']);
    //         $data['event_start']
    //             =
    //             mktime(0, 0, 0, $month, $day, $year) + $data['event_start']['time'];
    //         list($year, $month, $day) = explode("-", $data['event_end']['date']);
    //         $data['event_end']
    //             = mktime(0, 0, 0, $month, $day, $year) + $data['event_end']['time'];
    //
    //         if ($data['have_end'] == 0 || $data['event_start'] > $data['event_end']
    //) {
    //             $data['event_end'] = $data['event_start'];
    //         }
    //
    //     }

    /**
     * Posted date widgets arrive as ['date' => 'm/d/Y', 'time' => seconds]. A missing or
     * unparseable date falls back to $default (or now) instead of a TypeError or 1970.
     *
     * @param mixed    $value   posted array, or an existing timestamp
     * @param int|null $default timestamp used when no valid date was posted
     */
    private static function dateArrayToTimestamp($value, ?int $default = null): int
    {
        if (!\is_array($value)) {
            return (int)$value;
        }
        $date = \trim((string)($value['date'] ?? ''));
        $ts   = '' === $date ? false : \strtotime($date);
        if (false === $ts) {
            $ts = $default ?? \strtotime('today');
        }

        return $ts + (int)($value['time'] ?? 0);
    }

    /**
     * @param $data
     */
    public function checkDate(&$data): void
    {
        $data['event_start'] = self::dateArrayToTimestamp($data['event_start'] ?? null);
        $data['event_end']   = self::dateArrayToTimestamp($data['event_end'] ?? null, $data['event_start']);

        if (0 == $data['have_end'] || $data['event_start'] > $data['event_end']) {
            $data['event_end'] = $data['event_start'];
        }
    }

    /**
     * @param $data
     */
    private function userTimeToServerTime(&$data): void
    {
        $user = $GLOBALS['xoopsUser'] ?? null;

        $data['event_start'] = \userTimeToServerTime($data['event_start'], $this->extcalTime->getUserTimeZone($user));
        $data['event_end']   = \userTimeToServerTime($data['event_end'], $this->extcalTime->getUserTimeZone($user));
    }

    /**
     * @param $data
     */
    public function serverTimeToUserTime(&$data): void
    {
        $user = $GLOBALS['xoopsUser'] ?? null;

        $data['event_start']      = \xoops_getUserTimestamp($data['event_start'], $this->extcalTime->getUserTimeZone($user));
        $data['event_end']        = \xoops_getUserTimestamp($data['event_end'], $this->extcalTime->getUserTimeZone($user));
        $data['event_submitdate'] = \xoops_getUserTimestamp($data['event_submitdate'], $this->extcalTime->getUserTimeZone($user));
    }

    /**
     * @param $events
     */
    public function serverTimeToUserTimes(&$events): void
    {
        foreach ($events as $i => $iValue) {
            $this->serverTimeToUserTime($events[$i]);
        }
    }

    /**
     * @param $data
     */
    public function addRecurValue(&$data): void
    {
        $data['event_isrecur']     = $this->getIsRecur($_POST);
        $data['event_recur_rules'] = $this->getRecurRules($_POST);
        $data['event_recur_start'] = $this->getRecurStart($data, $_POST);
        $data['event_recur_end']   = $this->getRecurEnd($data, $_POST);
    }

    /*****************************************************************
     * evennement récurents
     ****************************************************************
     * @param $criteres
     * @return array
     */

    /*****************************************************************
     * Criteria
     ****************************************************************
     * @param     $day
     * @param     $month
     * @param     $year
     * @param int $cat
     * @return \CriteriaCompo
     */
    // Return the criteria compo object for a day
    // Return the criteria compo object for a week

    // Return the criteria compo object for a month

    // Return the criteria compo object for event occuring on a given year

    /**********************************************************************
     * Debut de - A virer in fine
     **********************************************************************/

    /**********************************************************************
     * FIN de  - A virer in fine
     **********************************************************************/

    /**********************************************************************
     * Construction of criteria according to the period
     *********************************************************************
     * @param int      $start
     * @param int      $end
     * @param int      $cat
     * @param int|null $user
     * @return \CriteriaCompo
     */

    // Return upcomming event

    // Return event occuring this day

    // Return last added event

    /**
     * @param      $start
     * @param      $limit
     * @param int  $cat
     * @param bool $skipPerm
     *
     * @return array
     */
    public function getNewEvent($start, $limit, $cat = 0, $skipPerm = false)
    {
        $criteriaCompo = new \CriteriaCompo();
        $this->addCatSelectCriteria($criteriaCompo, $cat);
        if (!$skipPerm) {
            $this->addCatPermCriteria($criteriaCompo, $GLOBALS['xoopsUser']);
        }
        $criteriaCompo->add(new \Criteria('event_approved', 1));
        $criteriaCompo->setSort('event_id');
        $criteriaCompo->setOrder('DESC');
        $criteriaCompo->setStart($start);
        $criteriaCompo->setLimit($limit);

        return $this->getObjects($criteriaCompo);
    }

    /**
     * @return int
     */
    public function getCountNewEvent()
    {
        $criteriaCompo = new \CriteriaCompo();
        $this->addCatSelectCriteria($criteriaCompo, 0);
        $criteriaCompo->add(new \Criteria('event_approved', 1));
        $criteriaCompo->setSort('event_id');

        return $this->getCount($criteriaCompo);
    }

    // Return random upcomming event

    /**
     * @return array
     */
    public function getPendingEvent()
    {
        $criteriaCompo = new \CriteriaCompo();
        $criteriaCompo->add(new \Criteria('event_approved', 0));
        $criteriaCompo->setSort('event_start');

        return $this->getObjects($criteriaCompo);
    }

    /**
     * @param                  $user
     */
    public function addCatPermCriteria(\CriteriaCompo $criteria, $user): void
    {
        $authorizedAccessCats = $this->extcalPerm->getAuthorizedCat($user, 'extcal_cat_view');
        $count                = \count($authorizedAccessCats);
        if ($count > 0) {
            $in = '(' . $authorizedAccessCats[0];
            \array_shift($authorizedAccessCats);
            foreach ($authorizedAccessCats as $authorizedAccessCat) {
                $in .= ',' . $authorizedAccessCat;
            }
            $in .= ')';
            $criteria->add(new \Criteria('cat_id', $in, 'IN'));
        } else {
            $criteria->add(new \Criteria('cat_id', '(0)', 'IN'));
        }
    }

    /**
     * @param $criteria
     * @param $cats
     */
    public function addCatSelectCriteria($criteria, $cats = null): void
    {
        if (!\is_array($cats) && $cats > 0) {
            $criteria->add(new \Criteria('cat_id', $cats));
        }
        if (\is_array($cats)) {
            if (!\in_array(0, $cats, true)) {
                $in = '(' . \current($cats);
                \array_shift($cats);
                foreach ($cats as $cat) {
                    $in .= ',' . $cat;
                }
                $in .= ')';
                $criteria->add(new \Criteria('cat_id', $in, 'IN'));
            }
        }
    }

    /**********************************************************************
     * formulaire d'edition des evennements*
     *********************************************************************
     * @param string $siteSide
     * @param string $mode
     * @param null   $data
     * @return Form\ThemeForm
     */
    public function getEventForm($siteSide = 'user', $mode = 'new', $data = null)
    {
        /** @var Helper $helper */
        $helper          = Helper::getInstance();
        $categoryHandler = $helper->getHandler(\_EXTCAL_CLN_CAT);
        $fileHandler     = $helper->getHandler(\_EXTCAL_CLN_FILE);

        if ('admin' === $siteSide) {
            $action = 'event.php?op=enreg';
            $cats   = $categoryHandler->getAllCat($GLOBALS['xoopsUser'], 'all');
        } else {
            $action = 'post.php';
            $cats   = $categoryHandler->getAllCat($GLOBALS['xoopsUser'] ?? null, 'extcal_cat_submit');
        }

        if ('user' === $siteSide && 'edit' === $mode) {
            $own  = $this->getEventWithNotApprove((int)($data['event_id'] ?? 0));
            $have = \array_map(static fn($category): int => (int)$category->getVar('cat_id'), $cats);
            if ($own && !\in_array((int)$own->getVar('cat_id'), $have, true) && ($category = $categoryHandler->getCat($own->getVar('cat_id')))) {
                $cats[] = $category;
            }
        }

        $reccurOptions = [];

        if ('edit' === $mode || 'clone' === $mode) {
            /** @var Event $event */
            if (!$event = $this->getEventWithNotApprove($data['event_id'])) {
                return false;
            }
            if ('clone' === $mode) {
                $newTitle         = $event->getVar('event_title', 'n') . ' (' . \_MD_EXTCAL_CLONE_OF . $data['event_id'] . ')';
                $data['event_id'] = 0;
                $event->setVar('event_id', 0);
                $event->setVar('event_title', $newTitle);
            }

            $formTitle      = \_MD_EXTCAL_EDIT_EVENT;
            $formName       = 'modify_event';
            $title          = $event->getVar('event_title', 'e');
            $cat            = $event->getVar('cat_id');
            $desc           = $event->getVar('event_desc', 'e');
            $nbMember       = $event->getVar('event_nbmember', 'e');
            $organisateur   = $event->getVar('event_organisateur');
            $contact        = $event->getVar('event_contact', 'e');
            $url            = $event->getVar('event_url', 'e');
            $email          = $event->getVar('event_email', 'e');
            $event_address  = $event->getVar('event_address', 'e');
            $startDateValue = \xoops_getUserTimestamp($event->getVar('event_start'), $this->extcalTime->getUserTimeZone($GLOBALS['xoopsUser']));
            $endDateValue   = \xoops_getUserTimestamp($event->getVar('event_end'), $this->extcalTime->getUserTimeZone($GLOBALS['xoopsUser']));
            $event_picture1 = $event->getVar('event_picture1');
            $event_picture2 = $event->getVar('event_picture2');
            $event_price    = $event->getVar('event_price');
            $event_location = $event->getVar('event_location');
            $event_icone    = $event->getVar('event_icone');

            // Configuring recurring form
            $eventOptions = \explode('|', (string)$event->getVar('event_recur_rules'));
            $reccurMode   = $eventOptions[0];
            \array_shift($eventOptions);
            switch ($reccurMode) {
                case 'daily':

                    $reccurOptions['rrule_freq']           = 'daily';
                    $reccurOptions['rrule_daily_interval'] = $eventOptions[0];

                    break;
                case 'weekly':

                    $reccurOptions['rrule_freq']            = 'weekly';
                    $reccurOptions['rrule_weekly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_weekly_bydays'] = $eventOptions;

                    break;
                case 'monthly':

                    $reccurOptions['rrule_freq']             = 'monthly';
                    $reccurOptions['rrule_monthly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    if (0 !== mb_strpos($eventOptions[0], 'MD')) {
                        $reccurOptions['rrule_monthly_byday'] = $eventOptions[0];
                    } else {
                        $reccurOptions['rrule_bymonthday'] = mb_substr($eventOptions[0], 2);
                    }

                    break;
                case 'yearly':

                    $reccurOptions['rrule_freq']            = 'yearly';
                    $reccurOptions['rrule_yearly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_yearly_byday'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_yearly_bymonths'] = $eventOptions;

                    break;
            }

            $files = $fileHandler->objectToArray($fileHandler->getEventFiles($data['event_id']));
            $fileHandler->formatFilesSize($files);
        } elseif ('preview' === $mode) {
            $formTitle      = \_MD_EXTCAL_SUBMIT_EVENT;
            $formName       = 'submit_event';
            $title          = $data['event_title'];
            $cat            = $data['cat_id'];
            $desc           = $data['event_desc'];
            $nbMember       = $data['event_nbmember'];
            $organisateur   = $data['event_organisateur'];
            $contact        = $data['event_contact'];
            $url            = $data['event_url'];
            $email          = $data['event_email'];
            $event_address  = $data['event_address'];
            $startDateValue = $data['event_start'];
            $endDateValue   = $data['event_end'];
            $eventEndOk     = $data['have_end'];
            $event_picture1 = $data['event_picture1'];
            $event_picture2 = $data['event_picture2'];
            $event_price    = $data['event_price'];
            $event_location = $data['event_location'];
            $event_icone    = $data['event_icone'];

            // Configuring recurring form
            $eventOptions = \explode('|', $this->getRecurRules($_POST));
            $reccurMode   = $eventOptions[0];
            \array_shift($eventOptions);
            switch ($reccurMode) {
                case 'daily':

                    $reccurOptions['rrule_freq']           = 'daily';
                    $reccurOptions['rrule_daily_interval'] = $eventOptions[0];

                    break;
                case 'weekly':

                    $reccurOptions['rrule_freq']            = 'weekly';
                    $reccurOptions['rrule_weekly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_weekly_bydays'] = $eventOptions;

                    break;
                case 'monthly':

                    $reccurOptions['rrule_freq']             = 'monthly';
                    $reccurOptions['rrule_monthly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    if (0 !== mb_strpos($eventOptions[0], 'MD')) {
                        $reccurOptions['rrule_monthly_byday'] = $eventOptions[0];
                    } else {
                        $reccurOptions['rrule_bymonthday'] = mb_substr($eventOptions[0], 2);
                    }

                    break;
                case 'yearly':

                    $reccurOptions['rrule_freq']            = 'yearly';
                    $reccurOptions['rrule_yearly_interval'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_yearly_byday'] = $eventOptions[0];
                    \array_shift($eventOptions);
                    $reccurOptions['rrule_yearly_bymonths'] = $eventOptions;

                    break;
            }

            $files = $fileHandler->objectToArray($fileHandler->getEventFiles($data['event_id']));
            $fileHandler->formatFilesSize($files);
        } else {
            $formTitle      = \_MD_EXTCAL_SUBMIT_EVENT;
            $formName       = 'submit_event';
            $title          = '';
            $cat            = '';
            $desc           = '';
            $nbMember       = 0;
            $organisateur   = '';
            $contact        = '';
            $url            = '';
            $email          = '';
            $event_address  = '';
            $startDateValue = 0;
            $endDateValue   = 0;
            $eventEndOk     = 0;
            $event_picture1 = '';
            $event_picture2 = '';
            $event_price    = '';
            $event_location = '';
            $files          = [];
            $event_icone    = '';
        }

        // Create XoopsForm Object
        $form = new Form\ThemeForm($formTitle, 'event_form', $action, 'post', true);
        // Add this extra to allow file upload
        $form->setExtra('enctype="multipart/form-data"');

        //-----------------------------------------------
        // Title
        $form->addElement(new \XoopsFormText(\_MD_EXTCAL_TITLE, 'event_title', 80, 255, $title), true);
        //-----------------------------------------------
        // Category select
        $catSelect = new \XoopsFormSelect(\_MD_EXTCAL_CATEGORY, 'cat_id', $cat);
        foreach ($cats as $cat) {
            $catSelect->addOption($cat->getVar('cat_id'), $cat->getVar('cat_name'));
        }
        $form->addElement($catSelect, true);
        // Icon
        if (1 == $helper->getConfig('formShowIcon', 1)) {
            $file_path = \dirname(__DIR__) . '/assets/css/images';
            $tf        = \XoopsLists::getImgListAsArray($file_path);
            \array_unshift($tf, \_MD_EXTCAL_NONE);
            $xfIcones = new \XoopsFormSelect(\_MD_EXTCAL_ICONE, 'event_icone', $event_icone, '');
            $xfIcones->addOptionArray($tf);
            $form->addElement($xfIcones, false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_icone', $event_icone), false);
        }
        //location
        if (1 == $helper->getConfig('formShowLocation', 1)) {
            $locationHandler = Helper::getInstance()->getHandler(\_EXTCAL_CLN_LOCATION);
            $location_select = new \XoopsFormSelect(\_MD_EXTCAL_LOCATION, 'event_location', $event_location);
            $criteria        = new \CriteriaCompo();
            $criteria->setSort('nom');
            $criteria->setOrder('ASC');

            //$lstLocation = $locationHandler->getList($criteria);
            $location_arr = $locationHandler->getAll($criteria);
            $tEts         = [];
            $tEts[0]      = \_MD_EXTCAL_NONE;
            foreach (\array_keys($location_arr) as $i) {
                $tEts[$location_arr[$i]->getVar('id')] = $location_arr[$i]->getVar('nom');
                //            $tEts[$location_arr[$i]['id']] = $location_arr[$i]['nom'];
            }
            //array_unshift($tEts, _MD_EXTCAL_NONE);

            $location_select->addOptionArray($tEts);
            $form->addElement($location_select, true);
        } else {
            $form->addElement(new \XoopsFormHidden('event_location', $event_location), false);
        }

        //-----------------------------------------------------------

        // Start and end
        new Form\FormDateTime($form, $startDateValue, $endDateValue); //mb

        global $xoopsUser, $xoopsModule;
        $isAdmin = false;
        if (\is_object($xoopsUser)) {
            $isAdmin = $xoopsUser->isAdmin($helper->getModule()->getVar('mid'));
        }

        // Description
        if (\class_exists('XoopsFormEditor')) {
            $options['name']   = 'event_desc';
            $options['value']  = $desc;
            $options['rows']   = 5;
            $options['cols']   = '100%';
            $options['width']  = '100%';
            $options['height'] = '200px';
            if ($isAdmin) {
                $descEditor = new \XoopsFormEditor(\_MD_EXTCAL_DESCRIPTION, $helper->getConfig('editorAdmin'), $options, $nohtml = false, $onfailure = 'textarea');
            } else {
                $descEditor = new \XoopsFormEditor(\_MD_EXTCAL_DESCRIPTION, $helper->getConfig('editorUser'), $options, $nohtml = false, $onfailure = 'textarea');
            }
        } else {
            $descEditor = new \XoopsFormDhtmlTextArea(\_MD_EXTCAL_DESCRIPTION, 'event_desc', $desc);
        }
        $form->addElement($descEditor);

        // Max registered member for this event
        if (1 == $helper->getConfig('formShowMemberLimit', 1)) {
            $nbMemberElement = new \XoopsFormText(\_MD_EXTCAL_NBMEMBER, 'event_nbmember', 6, 6, $nbMember);
            $nbMemberElement->setDescription(\_MD_EXTCAL_NBMEMBER_DESC);
            $form->addElement($nbMemberElement, false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_nbmember', $nbMember), false);
        }

        //Price and monnaie
        if (1 == $helper->getConfig('formShowPrice', 1)) {
            $monnaie_price = new \XoopsFormElementTray(\_MD_EXTCAL_PRICE, '');
            //price
            $monnaie_price->addElement(new \XoopsFormText('', 'event_price', 20, 255, $event_price));
            //monnaie
            $monnaie = new \XoopsFormLabel(\_MD_EXTCAL_DEVISE2, '');
            $monnaie_price->addElement($monnaie);
            $form->addElement($monnaie_price);
        } else {
            $form->addElement(new \XoopsFormHidden('event_price', $event_price), false);
        }
        //----------------------------------------------------------------
        if (1 == $helper->getConfig('formShowOrganizer', 1)) {
            $form->addElement(new \XoopsFormText(\_MD_EXTCAL_ORGANISATEUR, 'event_organisateur', 80, 255, $organisateur), false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_organisateur', $organisateur), false);
        }
        // Contact
        if (1 == $helper->getConfig('formShowContact', 1)) {
            $form->addElement(new \XoopsFormText(\_MD_EXTCAL_CONTACT, 'event_contact', 80, 255, $contact), false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_contact', $contact), false);
        }
        // Url
        if (1 == $helper->getConfig('formShowUrl', 1)) {
            $form->addElement(new \XoopsFormText(\_MD_EXTCAL_URL, 'event_url', 80, 255, $url), false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_url', $url), false);
        }
        // Email
        if (1 == $helper->getConfig('formShowEmail', 1)) {
            $form->addElement(new \XoopsFormText(\_MD_EXTCAL_EMAIL, 'event_email', 80, 255, $email), false);
        } else {
            $form->addElement(new \XoopsFormHidden('event_email', $email), false);
        }

        // Address
        if (1 == $helper->getConfig('formShowAddress', 1)) {
            if (\class_exists('XoopsFormEditor')) {
                $options['name']   = 'event_address';
                $options['value']  = $event_address;
                $options['rows']   = 5;
                $options['cols']   = '100%';
                $options['width']  = '100%';
                $options['height'] = '200px';
                if ($isAdmin) {
                    $addressEditor = new \XoopsFormEditor(\_MD_EXTCAL_ADDRESS, $helper->getConfig('editorAdmin'), $options, $nohtml = false, $onfailure = 'textarea');
                } else {
                    $addressEditor = new \XoopsFormEditor(\_MD_EXTCAL_ADDRESS, $helper->getConfig('editorUser'), $options, $nohtml = false, $onfailure = 'textarea');
                }
            } else {
                $addressEditor = new \XoopsFormDhtmlTextArea(\_MD_EXTCAL_ADDRESS, 'event_address', $event_address);
            }
            $form->addElement($addressEditor);
        } else {
            $form->addElement(new \XoopsFormHidden('event_address', $event_address), false);
        }

        // Recurence form
        if (1 == $helper->getConfig('formShowRecurence', 1)) {
            $form->addElement(new Form\FormRecurRules($reccurOptions));
        }
        // File attachement
        if (1 == $helper->getConfig('formShowFile', 1)) {
            $fileElmtTray = new \XoopsFormElementTray(\_MD_EXTCAL_FILE_ATTACHEMENT, '<br>');

            // If they are attached file to this event
            if (\count($files) > 0) {
                $eventFiles = new Form\FormFileCheckBox('', 'filetokeep');
                foreach ($files as $file) {
                    $name = $file['file_nicename'] . ' (<i>' . $file['file_mimetype'] . '</i>) ' . $file['formated_file_size'];
                    $eventFiles->addOption($file['file_id'], $name);
                }
                $fileElmtTray->addElement($eventFiles);
            }
            $fileElmtTray->addElement(new \XoopsFormFile('', 'event_file', 3145728));
            $form->addElement($fileElmtTray);
        }
        if (!empty($data['event_id'])) {
            $form->addElement(new \XoopsFormHidden('event_id', $data['event_id']), false);
        }
        //Hack Kraven0
        ///////////////////////////////////////////////////////////////////////////////
        if (1 == $helper->getConfig('formShowPicture', 1)) {
            //Picture1
            $file_tray = new \XoopsFormElementTray(\sprintf(\_MD_EXTCAL_FORM_IMG, 1), '');
            if (!empty($event_picture1)) {
                $file_tray->addElement(new \XoopsFormLabel('', "<img src='" . XOOPS_URL . '/uploads/extcal/' . $event_picture1 . "' name='image' id='image' alt=''><br><br>"));
                $check_del_img = new \XoopsFormCheckBox('', 'delimg_1');
                $check_del_img->addOption(1, \_MD_EXTCAL_DEL_IMG);
                $file_tray->addElement($check_del_img);
                $file_img = new \XoopsFormFile(\_MD_EXTCAL_IMG, 'attachedimage1', 2145728);
                unset($check_del_img);
            } else {
                $file_img = new \XoopsFormFile('', 'attachedimage1', 2145728);
            }
            $file_img->setExtra("size ='40'");
            $file_tray->addElement($file_img);
            $msg        = \sprintf(\_MD_EXTCAL_IMG_CONFIG, (int)(400728 / 1000), 500);
            $file_label = new \XoopsFormLabel('', '<br>' . $msg);
            $file_tray->addElement($file_label);
            $form->addElement($file_tray);
            $form->addElement(new \XoopsFormHidden('file1', $event_picture1));
            unset($file_img, $file_tray);
            //Picture2
            $file_tray = new \XoopsFormElementTray(\sprintf(\_MD_EXTCAL_FORM_IMG, 2), '');
            if (!empty($event_picture2)) {
                $file_tray->addElement(new \XoopsFormLabel('', "<img src='" . XOOPS_URL . '/uploads/extcal/' . $event_picture2 . "' name='image' id='image' alt=''><br><br>"));
                $check_del_img = new \XoopsFormCheckBox('', 'delimg_2');
                $check_del_img->addOption(1, \_MD_EXTCAL_DEL_IMG);
                $file_tray->addElement($check_del_img);
                $file_img = new \XoopsFormFile(\_MD_EXTCAL_IMG, 'attachedimage2', 2145728);
                unset($check_del_img);
            } else {
                $file_img = new \XoopsFormFile('', 'attachedimage2', 2145728);
            }
            $file_img->setExtra("size ='40'");
            $file_tray->addElement($file_img);
            $msg        = \sprintf(\_MD_EXTCAL_IMG_CONFIG, (int)(400728 / 1000), 500);
            $file_label = new \XoopsFormLabel('', '<br>' . $msg);
            $file_tray->addElement($file_label);
            $form->addElement($file_tray);
            $form->addElement(new \XoopsFormHidden('file2', $event_picture2));
            unset($file_img, $file_tray);
        }
        ///////////////////////////////////////////////////////////////////////////////

        $buttonElmtTray = new \XoopsFormElementTray('', '&nbsp;');
        $buttonElmtTray->addElement(new \XoopsFormButton('', 'form_submit', \_SUBMIT, 'submit'), false);
        if ('user' === $siteSide) {
            $buttonElmtTray->addElement(new \XoopsFormButton('', 'form_preview', \_MD_EXTCAL_PREVIEW, 'submit'), false);
        }
        $form->addElement($buttonElmtTray);

        return $form;
    }

    /**
     * @param $parm
     *
     * @return bool
     */
    public function getIsRecur($parm)
    {
        $recurFreq = ['daily', 'weekly', 'monthly', 'yearly'];

        return \in_array($parm['rrule_freq'] ?? '', $recurFreq, true);
    }

    /**
     * @param $parm
     *
     * @return string
     */
    public function getRecurRules($parm)
    {
        //Utility::echoArray($parm);exit;

        // If this isn't a reccuring event
        if (!$this->getIsRecur($parm)) {
            return '';
        }

        $recurRules = '';

        $recurFreq = $parm['rrule_freq'];

        switch ($recurFreq) {
            case 'daily':
                if (!isset($parm['rrule_daily_interval'])) {
                    $parm['rrule_daily_interval'] = 0;
                }
                $recurRules = 'daily|';
                $recurRules .= $parm['rrule_daily_interval'];

                break;
            case 'weekly':
                if (!isset($parm['rrule_weekly_interval'])) {
                    $parm['rrule_weekly_interval'] = 0;
                }
                $recurRules = 'weekly|';
                $recurRules .= $parm['rrule_weekly_interval'];
                foreach (\array_intersect((array)($parm['rrule_weekly_bydays'] ?? []), ['MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU']) as $day) {
                    $recurRules .= '|' . $day;
                }

                break;
            case 'monthly':
                if (!isset($parm['rrule_monthly_interval'])) {
                    $parm['rrule_monthly_interval'] = 0;
                }
                $recurRules = 'monthly|';
                $recurRules .= $parm['rrule_monthly_interval'] . '|';
                if ('' != $parm['rrule_monthly_byday']) {
                    $recurRules .= $parm['rrule_monthly_byday'];
                } else {
                    $recurRules .= 'MD' . $parm['rrule_bymonthday'];
                }

                break;
            case 'yearly':
                //JJD - to valid modif
                //
                //                 if ($parm['rrule_yearly_byday'] == "") {
                //                     list($year, $month, $day) = explode("-", $parm['event_start']['date']);
                //                     $parm['rrule_yearly_byday'] = date("j", mktime(0, 0, 0, $month, $day, $year));
                //                 }
                //
                //                 $recurRules = 'yearly|';
                //                 $recurRules .= $parm['rrule_yearly_interval'];
                //                 $recurRules .= '|' . $parm['rrule_yearly_byday'];
                //                 foreach (
                //                     $parm['rrule_yearly_bymonths'] as $month
                //) {
                //                     $recurRules .= '|' . $month;
                //                 }
                //
                //                 break;

                if (!isset($parm['rrule_yearly_interval'])) {
                    $parm['rrule_yearly_interval'] = 0;
                }
                if ('' == $parm['rrule_yearly_byday']) {
                    $time                       = self::dateArrayToTimestamp($parm['event_start'] ?? null);
                    $parm['rrule_yearly_byday'] = \date('j', (int)$time);
                }

                $recurRules = 'yearly|';
                $recurRules .= $parm['rrule_yearly_interval'];
                $recurRules .= '|' . $parm['rrule_yearly_byday'];
                foreach (\array_intersect(\array_map('intval', (array)($parm['rrule_yearly_bymonths'] ?? [])), \range(1, 12)) as $month) {
                    $recurRules .= '|' . $month;
                }

                break;
        }

        return (string)\preg_replace('/[^a-zA-Z0-9|-]/', '', $recurRules);
    }

    /**
     * @param $data
     * @param $parm
     *
     * @return int
     */
    public function getRecurStart($data, $parm)
    {
        // If this isn't a reccuring event
        if (!$this->getIsRecur($parm)) {
            return 0;
        }

        return $data['event_start'];
    }

    /**
     * @param $data
     * @param $parm
     *
     * @return int
     */
    public function getRecurEnd($data, $parm)
    {
        if (!$this->getIsRecur($parm)) {
            return 0;
        }

        $recurFreq = $parm['rrule_freq'] ?? '';
        // posted intervals are strings, possibly '' for the frequencies not selected
        $interval = (int)($parm['rrule_' . $recurFreq . '_interval'] ?? 0);

        $recurStart = $this->getRecurStart($data, $parm);
        $recurEnd   = 0;

        switch ($recurFreq) {
            case 'daily':
                $recurEnd = $recurStart + ($interval * \_EXTCAL_TS_DAY) - 1;

                break;
            case 'weekly':
                // Getting the first weekday TS
                $startWeekTS = \strtotime('midnight', (int)$data['event_recur_start']);
                $offset      = (int)\date('w', $startWeekTS) - (int)Helper::getInstance()->getConfig('week_start_day');
                $startWeekTS -= ($offset * \_EXTCAL_TS_DAY);

                $recurEnd = $startWeekTS + ($interval * \_EXTCAL_TS_WEEK) - 1;

                break;
            case 'monthly':
                $recurEnd = $recurStart + ($interval * 2678400) - 1;

                break;
            case 'yearly':
                $recurEnd = $recurStart + ($interval * 32140800) - 1;

                break;
        }

        return $recurEnd;
    }

    //-----------------------------------------------------------------

    //-----------------------------------------------------------

    //-----------------------------------------------------------
    //-------------------------------------------------

    /**
     * May the visitor change this event? Administrators may, and members with the right to edit in the category for their own events.
     *
     * @param int|null $catId the category it is to be moved to; null for the one it is in
     */
    public function mayChange(int $eventId, ?int $catId = null): bool
    {
        $user = $GLOBALS['xoopsUser'] ?? null;
        if (!$user instanceof \XoopsUser) {
            return false;
        }
        $event = $this->getEventWithNotApprove($eventId);
        if (!$event) {
            return false;
        }
        if ($user->isAdmin(Helper::getInstance()->getModule()->getVar('mid'))) {
            return true;
        }

        return (int)$event->getVar('event_submitter') === (int)$user->getVar('uid')
               && $this->extcalPerm->isAllowed($user, 'extcal_cat_edit', $catId ?? (int)$event->getVar('cat_id'));
    }

    /**
     * For the search of the site: the approved events the visitor may see.
     *
     * @param string[]|null $words  the words as the search of XOOPS gives them
     * @param int           $userId only events this member entered
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchEvents(?array $words, string $andor, int $limit, int $offset, int $userId): array
    {
        $where = new \CriteriaCompo(new \Criteria('event_approved', 1));
        $this->addCatPermCriteria($where, $GLOBALS['xoopsUser'] ?? null);
        if ($userId > 0) {
            $where->add(new \Criteria('event_submitter', $userId));
        }
        $all = new \CriteriaCompo();
        foreach (\array_filter($words ?? []) as $word) {
            $one     = new \CriteriaCompo();
            $pattern = '%' . \addcslashes(\stripslashes('exact' === $andor ? \implode(' ', $words) : (string)$word), '%_') . '%';
            foreach (['event_title', 'event_desc', 'event_contact', 'event_address'] as $column) {
                $one->add(new \Criteria($column, $pattern, 'LIKE'), 'OR');
            }
            $all->add($one, 'OR' === \strtoupper($andor) ? 'OR' : 'AND');
        }
        if ($all->criteriaElements) {
            $where->add($all);
        }
        $where->setSort('event_id');
        $where->setOrder('DESC');
        $where->setLimit($limit);
        $where->setStart($offset);
        $found = [];
        foreach ($this->getObjects($where) as $event) {
            $found[] = [
                'image' => 'assets/images/icons/extcal.gif',
                'link'  => 'event.php?event=' . $event->getVar('event_id'),
                'title' => $event->getVar('event_title', 'n'),
                'time'  => $event->getVar('event_submitdate'),
                'uid'   => $event->getVar('event_submitter'),
            ];
        }

        return $found;
    }
}
