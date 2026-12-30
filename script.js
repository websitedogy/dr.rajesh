const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const PHONE = '919908696930'; // appointment WhatsApp number
let lang = 'en';

/* Language toggle */
function setLang(next) {
  lang = next;
  document.documentElement.lang = next;
  $$('[data-te]').forEach(el => {
    el.dataset.en ??= el.innerHTML;
    el.innerHTML = el.dataset[next];
  });
  $$('[data-te-ph]').forEach(el => {
    el.dataset.enPh ??= el.placeholder;
    el.placeholder = next === 'te' ? el.dataset.tePh : el.dataset.enPh;
  });
  $$('[data-lang]').forEach(b => b.classList.toggle('on', b.dataset.lang === next));
}
$$('[data-lang]').forEach(b => b.addEventListener('click', () => setLang(b.dataset.lang)));

/* Mobile menu */
const nav = $('nav'), burger = $('.burger');
burger.addEventListener('click', () => burger.setAttribute('aria-expanded', nav.classList.toggle('open')));
nav.addEventListener('click', e => { if (e.target.closest('a')) nav.classList.remove('open'); });

/* Active menu item on scroll */
const links = $$('nav > a, nav .drop > a');
addEventListener('scroll', () => {
  let current = 'home';
  ['practice', 'about', 'blog'].forEach(id => {
    if (document.getElementById(id).getBoundingClientRect().top < innerHeight * 0.4) current = id;
  });
  links.forEach(a => a.classList.toggle('active', a.hash === '#' + current));
}, { passive: true });

/* Toast */
let timer;
function toast(msg) {
  const t = $('.toast');
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(timer);
  timer = setTimeout(() => t.classList.remove('show'), 2500);
}
$$('.read').forEach(a => a.addEventListener('click', e => {
  e.preventDefault();
  toast(lang === 'te' ? 'వ్యాసం త్వరలో వస్తుంది' : 'Article coming soon');
}));

/* Patient testimonial carousel */
const testimonialSlides = $$('.testimonial-slide');
const testimonialDots = $$('.testimonial-pagination button');
if (testimonialSlides.length) {
  let testimonialIndex = 0;
  const showTestimonial = index => {
    testimonialIndex = (index + testimonialSlides.length) % testimonialSlides.length;
    testimonialSlides.forEach((slide, i) => {
      slide.hidden = i !== testimonialIndex;
      slide.setAttribute('aria-label', `${i + 1} of ${testimonialSlides.length}`);
    });
    testimonialDots.forEach((dot, i) => {
      if (i === testimonialIndex) dot.setAttribute('aria-current', 'true');
      else dot.removeAttribute('aria-current');
    });
  };
  $('.testimonial-control.previous').addEventListener('click', () => showTestimonial(testimonialIndex - 1));
  $('.testimonial-control.next').addEventListener('click', () => showTestimonial(testimonialIndex + 1));
  testimonialDots.forEach((dot, i) => dot.addEventListener('click', () => showTestimonial(i)));
}

/* Appointment form */
const form = $('#appointment');
const { date, time, mobile } = form.elements;

// Show text placeholder like the design, switch to native picker on focus
[[date, 'date'], [time, 'time']].forEach(([input, type]) => {
  input.addEventListener('focus', () => {
    input.type = type;
    if (type === 'date') {
      const d = new Date();
      d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
      input.min = d.toISOString().slice(0, 10);
    }
  });
  input.addEventListener('blur', () => { if (!input.value) input.type = 'text'; });
});
mobile.addEventListener('input', () => mobile.value = mobile.value.replace(/\D/g, ''));
form.addEventListener('invalid', e => e.target.closest('label').classList.add('bad'), true);
form.addEventListener('input', e => e.target.closest('label').classList.remove('bad'));

form.addEventListener('submit', e => {
  e.preventDefault();
  const f = Object.fromEntries(new FormData(form));
  const out = $('output', form);
  const day = new Date(f.date + 'T00:00').getDay();
  if (day === 0 || f.time < '10:00' || f.time > '19:00') {
    out.textContent = lang === 'te' ? 'సోమ–శని, 10 AM – 7 PM మధ్య ఎంచుకోండి' : 'Please choose Mon–Sat, 10 AM – 7 PM';
    return;
  }

  out.textContent = lang === 'te' ? 'Location permission కోసం అనుమతి ఇవ్వండి...' : 'Please allow location access...';

  const buildWhatsAppUrl = locationText => {
    const msg = `Appointment Request\nName: ${f.name}\nMobile: ${f.mobile}\nDate: ${f.date}\nTime: ${f.time}\nReason: ${f.reason}\nLocation: ${locationText}`;
    return `https://wa.me/${PHONE}?text=${encodeURIComponent(msg)}`;
  };

  const whatsappWindow = window.open('', '_blank');

  const finishWhatsApp = locationText => {
    const url = buildWhatsAppUrl(locationText);
    if (whatsappWindow) whatsappWindow.location.href = url;
    else window.location.href = url;
    out.textContent = lang === 'te' ? 'WhatsApp లో Send నొక్కండి' : 'Press Send in WhatsApp to submit your request';
  };

  if (!navigator.geolocation) {
    finishWhatsApp(lang === 'te' ? 'Location access available లేదు' : 'Location unavailable');
    return;
  }

  navigator.geolocation.getCurrentPosition(
    position => {
      const { latitude, longitude, accuracy } = position.coords;
      finishWhatsApp(`https://www.google.com/maps?q=${latitude},${longitude}\nCoordinates: ${latitude}, ${longitude}\nAccuracy: ${Math.round(accuracy)} metres`);
    },
    () => finishWhatsApp(lang === 'te' ? 'User location permission ఇవ్వలేదు లేదా location అందలేదు' : 'Location permission denied or unavailable'),
    { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
  );
});
