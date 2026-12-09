/**
 * Kalendar Program & Aktiviti (FullCalendar v7)
 * Elemen: #programCalendar. Pustaka dimuatkan melalui jsLibrary('dashboard', 'fullcalendar')
 * dan menyediakan objek global FullCalendar.
 * Data program datang daripada atribut data-events (JSON, lihat ProgramActivityController.php):
 * { title, start, end, extendedProps: { category, location } }
 * Cuti umum ialah acara sepanjang hari dengan extendedProps.type = 'holiday' (warna merah).
 * Klik acara -> popup maklumat ringkas (#eventInfoModal, lihat Program-Activity.php).
 */
const PROGRAM_COLOR = '#386641';
const HOLIDAY_COLOR = '#c93b3b'; // merah yang sama dengan .btn-danger-solid

const DATE_FORMAT = new Intl.DateTimeFormat('ms-MY', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const TIME_FORMAT = new Intl.DateTimeFormat('ms-MY', { hour: 'numeric', minute: '2-digit', hour12: true });

/** Tarikh (dan julat jika lebih sehari) dalam Bahasa Melayu. */
function formatDate(event) {
    const start = event.start;
    if (!event.end) return DATE_FORMAT.format(start);

    // Acara sepanjang hari: tarikh tamat FullCalendar ialah hari selepas hari terakhir
    const end = new Date(event.end);
    if (event.allDay) end.setDate(end.getDate() - 1);

    const sameDay = start.toDateString() === end.toDateString();
    return sameDay ? DATE_FORMAT.format(start) : `${DATE_FORMAT.format(start)} - ${DATE_FORMAT.format(end)}`;
}

function formatTime(event) {
    if (event.allDay) return 'Sepanjang hari';
    return event.end ? `${TIME_FORMAT.format(event.start)} - ${TIME_FORMAT.format(event.end)}` : TIME_FORMAT.format(event.start);
}

/** Isi popup maklumat dan paparkan. */
function showEventInfo(event) {
    const modalEl = document.getElementById('eventInfoModal');
    if (!modalEl || typeof window.bootstrap === 'undefined') return;

    const props = event.extendedProps || {};
    const set = (id, text) => {
        const node = document.getElementById(id);
        if (node) node.textContent = text || '-';
    };

    set('eventInfoTitle', event.title);
    set('eventInfoCategory', props.category);
    const isHoliday = props.type === 'holiday';
    document.getElementById('eventInfoCategory')?.style.setProperty('--badge-color', isHoliday ? HOLIDAY_COLOR : PROGRAM_COLOR);
    set('eventInfoDate', formatDate(event));
    set('eventInfoTime', formatTime(event));
    set('eventInfoLocation', props.location);

    // Cuti umum tiada masa dan lokasi: sembunyikan baris tersebut
    ['eventInfoTime', 'eventInfoLocation'].forEach((id) => {
        document.getElementById(id)?.closest('.event-info-row')?.classList.toggle('d-none', isHoliday);
    });

    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
}


/** Kiraan detik ke program seterusnya. */
function initProgramCountdown(events) {
    const card = document.getElementById('programCountdown');
    if (!card) return;

    const now = Date.now();
    // Cuti umum berada dalam kalendar sahaja, ia bukan "program seterusnya"
    const next = events
        .filter((e) => e.extendedProps?.type !== 'holiday')
        .map((e) => ({ ...e, time: new Date(e.start).getTime() }))
        .filter((e) => e.time > now)
        .sort((a, b) => a.time - b.time)[0];

    const set = (id, text) => {
        const node = document.getElementById(id);
        if (node) node.textContent = text;
    };

    if (!next) {
        set('countdownTitle', 'Tiada program akan datang');
        card.querySelector('.countdown-grid')?.classList.add('d-none');
        card.querySelector('#countdownCategory')?.classList.add('d-none');
        card.querySelector('#countdownDate')?.classList.add('d-none');
        return;
    }

    set('countdownTitle', next.title);
    set('countdownCategory', next.extendedProps.category);
    document.getElementById('countdownCategory')?.style.setProperty('--badge-color', PROGRAM_COLOR);
    const dateText = DATE_FORMAT.format(new Date(next.start));
    const dateNode = document.querySelector('#countdownDate span');
    if (dateNode) dateNode.textContent = dateText;

    const pad = (n) => String(n).padStart(2, '0');
    const tick = () => {
        const diff = Math.max(0, next.time - Date.now());
        const sec = Math.floor(diff / 1000);
        set('cdDays', pad(Math.floor(sec / 86400)));
        set('cdHours', pad(Math.floor((sec % 86400) / 3600)));
        set('cdMinutes', pad(Math.floor((sec % 3600) / 60)));
        set('cdSeconds', pad(sec % 60));
        return diff > 0;
    };
    if (tick()) {
        const timer = setInterval(() => { if (!tick()) clearInterval(timer); }, 1000);
    }
}

export function initProgramCalendar() {
    const el = document.getElementById('programCalendar');
    const events = JSON.parse(el?.dataset.events || '[]');
    initProgramCountdown(events);

    if (!el || typeof window.FullCalendar === 'undefined') return;

    const calendar = new window.FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        locale: 'ms',
        firstDay: 1,
        // Penuhi pembungkus (.program-calendar-wrap) yang meregang sehingga ke bawah kad
        height: '100%',
        navLinks: true,
        dayMaxEvents: true,
        headerToolbar: {
            start: 'title',
            end: 'today prev,next dayGridMonth,timeGridWeek,listMonth',
        },
        events: events.map((e) => (e.extendedProps?.type === 'holiday' ? { ...e, color: HOLIDAY_COLOR } : e)),
        eventColor: PROGRAM_COLOR,
        eventClick: (info) => showEventInfo(info.event),
    });
    calendar.render();
}
