const root = document.documentElement;
const locale = root.lang === 'ar' ? 'ar-u-nu-latn' : 'en';
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

const leaf = document.querySelector('.window svg');
const wheel = document.querySelector('.wheel');
const view = document.querySelector('.view');
const photo = document.querySelector('[data-photo]');
const caption = document.querySelector('[data-now]');
const opening = document.querySelector('[data-opening]');
const placeList = document.querySelector('.places');
const tourButton = document.querySelector('[data-tour]');
const places = [...document.querySelectorAll('[data-place]')];

const CLOSE = 560;
const TRAVEL = 1500;
const STAY = 8000;

let selected = places.find((place) => place.getAttribute('aria-pressed') === 'true') ?? places[0];
let journey = 0;
let travelling = false;
let touring = false;
let tourTimer;

const wait = (time) => new Promise((resolve) => setTimeout(resolve, time));

const fill = (template, values) =>
    Object.entries(values).reduce((text, [key, value]) => text.replace(`:${key}`, value), template);

const setText = (element, text) => {
    if (element.textContent !== text) element.textContent = text;
};

const clock = new Intl.DateTimeFormat(locale, {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true,
    timeZone: 'UTC',
});

const formatHour = (hour) =>
    clock
        .format(new Date(Math.round((((hour % 24) + 24) % 24) * 60) * 60000))
        .replace('AM', 'am')
        .replace('PM', 'pm');

/** Local time as a number of hours, such as 6.5 for 6:30 am. */
const hourAt = (place) => {
    const parts = new Intl.DateTimeFormat('en', {
        hour: 'numeric',
        minute: 'numeric',
        hourCycle: 'h23',
        timeZone: place.dataset.timezone,
    }).formatToParts(new Date());
    const read = (type) => Number(parts.find((part) => part.type === type).value);

    return read('hour') + read('minute') / 60;
};

// Keep these hours the same as ComingSoonService::lightAt().
const lightAt = (hour) => {
    if (hour < 5 || hour >= 20) return 'night';
    if (hour < 8) return 'dawn';
    return hour < 17 ? 'day' : 'dusk';
};

/** Put the clock, the sun and the sky at one hour. It may run past 24 or below 0 while travelling. */
const showHour = (hour, place) => {
    wheel.style.setProperty('--hour', hour);
    root.dataset.light = lightAt(((hour % 24) + 24) % 24);
    setText(caption, fill(caption.dataset.template, { time: formatHour(hour), place: place.dataset.name }));
};

const loadPhoto = (place) =>
    new Promise((resolve) => {
        const image = new Image();
        image.onload = image.onerror = resolve;
        image.src = place.dataset.image;
    });

const runClock = (from, to, place, isCurrent) =>
    new Promise((resolve) => {
        // Take the shorter way round the day.
        const distance = ((((to - from + 12) % 24) + 24) % 24) - 12;
        const start = performance.now();

        const step = (now) => {
            if (!isCurrent()) return resolve();
            const progress = Math.min(1, Math.max(0, (now - start) / TRAVEL));
            const eased = progress < 0.5 ? 4 * progress ** 3 : 1 - (-2 * progress + 2) ** 3 / 2;
            showHour(from + distance * eased, place);
            return progress < 1 ? requestAnimationFrame(step) : resolve();
        };

        requestAnimationFrame(step);
    });

const travelTo = async (place) => {
    const from = Number(wheel.style.getPropertyValue('--hour'));
    const trip = ++journey;
    const isCurrent = () => trip === journey;

    selected = place;
    places.forEach((other) => other.setAttribute('aria-pressed', String(other === place)));

    if (calm) {
        photo.setAttribute('href', place.dataset.image);
        showHour(hourAt(place), place);
        return;
    }

    travelling = true;
    leaf.classList.add('has-opened', 'is-closed');

    await Promise.all([
        runClock(from, hourAt(place), place, isCurrent),
        Promise.all([loadPhoto(place), wait(CLOSE)]).then(() => {
            if (isCurrent()) photo.setAttribute('href', place.dataset.image);
        }),
    ]);

    if (!isCurrent()) return;
    leaf.classList.remove('is-closed');
    travelling = false;
};

const nextPlace = () => places[(places.indexOf(selected) + 1) % places.length];

const planNextStop = () => {
    clearTimeout(tourTimer);
    if (!touring || document.hidden) return;

    loadPhoto(nextPlace());
    tourTimer = setTimeout(async () => {
        await travelTo(nextPlace());
        planNextStop();
    }, STAY);
};

const setTouring = (value) => {
    touring = value;
    placeList.classList.toggle('is-touring', value);
    setText(tourButton, value ? tourButton.dataset.pause : tourButton.dataset.play);
    planNextStop();
};

const showCountdown = () => {
    if (!opening) return;

    const minutes = Math.ceil((new Date(opening.dataset.opening) - Date.now()) / 60000);
    if (minutes <= 0) {
        setText(opening, opening.dataset.passed);
        return;
    }

    const parts = [
        [Math.floor(minutes / 1440), 'day'],
        [Math.floor((minutes % 1440) / 60), 'hour'],
        [minutes % 60, 'minute'],
    ]
        .filter(([amount]) => amount > 0)
        .map(([amount, unit]) =>
            new Intl.NumberFormat(locale, { style: 'unit', unit, unitDisplay: 'long' }).format(amount),
        );

    const time = new Intl.ListFormat(locale, { style: 'long', type: 'conjunction' }).format(parts);
    setText(opening, fill(opening.dataset.template, { time }));
};

const refresh = () => {
    places.forEach((place) => setText(place.querySelector('[data-time]'), formatHour(hourAt(place))));
    if (!travelling) showHour(hourAt(selected), selected);
    showCountdown();
};

places.forEach((place) => {
    place.addEventListener('click', () => {
        setTouring(false);
        if (place !== selected) travelTo(place);
    });
});

/** Lean the view with the mouse, easing towards it so it never jumps. */
const followPointer = () => {
    const target = { x: 0, y: 0 };
    const lean = { x: 0, y: 0 };
    let moving = false;

    const step = () => {
        lean.x += (target.x - lean.x) * 0.07;
        lean.y += (target.y - lean.y) * 0.07;
        view.style.setProperty('--lean-x', lean.x.toFixed(4));
        view.style.setProperty('--lean-y', lean.y.toFixed(4));
        moving = Math.abs(target.x - lean.x) + Math.abs(target.y - lean.y) > 0.002;
        if (moving) requestAnimationFrame(step);
    };

    addEventListener('pointermove', (event) => {
        target.x = (event.clientX / innerWidth) * 2 - 1;
        target.y = (event.clientY / innerHeight) * 2 - 1;
        if (!moving) {
            moving = true;
            requestAnimationFrame(step);
        }
    });
};

refresh();
setInterval(refresh, 1000);

if (!calm) {
    placeList.style.setProperty('--stay', `${STAY}ms`);
    tourButton.hidden = false;
    tourButton.addEventListener('click', () => setTouring(!touring));

    if (matchMedia('(hover: hover) and (pointer: fine)').matches) followPointer();

    document.addEventListener('visibilitychange', planNextStop);
    setTouring(true);
}
