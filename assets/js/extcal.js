/* extCal: starts FullCalendar on the calendar page. Without it the list of the month stays visible. */
(() => {
    'use strict';
    const place = document.querySelector('.xc-calendar');
    if (!place || !window.FullCalendar) {
        return;
    }
    const settings = JSON.parse(place.dataset.settings);
    const list = document.querySelector('.xc-list');
    const problem = document.querySelector('.xc-problem');
    const links = [...document.querySelectorAll('.xc-cats a[data-cat]')];
    const small = matchMedia('(max-width: 600px)').matches;
    let cat = Number(place.dataset.cat);

    const remember = () => {
        const query = new URLSearchParams();
        const view = settings.names[calendar.view.type];
        query.set('view', view);
        const middle = calendar.getDate();
        query.set('date', middle.toISOString().slice(0, 10));
        if (cat) {
            query.set('cat', cat);
        }
        history.replaceState(null, '', `calendar.php?${query}`);
    };

    place.hidden = false;
    list.hidden = true;
    const calendar = new FullCalendar.Calendar(place, {
        // the server already gives the times in the time zone of the visitor
        timeZone: 'UTC',
        now: `${settings.now}Z`,
        locale: settings.locale || 'en',
        firstDay: settings.firstDay,
        initialDate: settings.date,
        initialView: small && !settings.chosen ? 'listMonth' : settings.view,
        headerToolbar: small
            ? {start: 'prev,next', center: 'title', end: 'dayGridMonth,listMonth'}
            : {start: 'prev,next today', center: 'title', end: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth,multiMonthYear'},
        height: 'auto',
        navLinks: true,
        dayMaxEvents: true,
        nowIndicator: true,
        events: {
            url: settings.feed,
            extraParams: () => (cat ? {cat} : {}),
            success: () => { problem.hidden = true; },
            failure: () => {
                problem.textContent = settings.failed;
                problem.hidden = false;
            },
        },
        eventTitleClass: ({event}) => (event.extendedProps.icon ? 'xc-with-icon' : ''),
        eventDidMount: ({event, el}) => {
            if (event.extendedProps.icon) {
                el.style.setProperty('--xc-icon', `url("${event.extendedProps.icon}")`);
            }
            el.title = [event.title, event.extendedProps.place, event.extendedProps.text].filter(Boolean).join('\n');
        },
        datesSet: () => queueMicrotask(remember),
    });
    calendar.render();

    for (const link of links) {
        link.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }
            event.preventDefault();
            cat = Number(link.dataset.cat);
            links.forEach((other) => (other === link ? other.setAttribute('aria-current', 'true') : other.removeAttribute('aria-current')));
            calendar.refetchEvents();
            remember();
        });
    }
})();
