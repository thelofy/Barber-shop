/**
 * Jalali date picker — stores Gregorian Y-m-d in hidden input
 */
(() => {
  const WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
  const MONTHS = [
    '', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند',
  ];

  const toFa = (s) => String(s).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

  function g2j(gy, gm, gd) {
    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    let gy2 = gm > 2 ? gy + 1 : gy;
    let days = 355666 + 365 * gy + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100)
      + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
    let jy = -1595 + 33 * Math.floor(days / 12053);
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      jy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let jm, jd;
    if (days < 186) {
      jm = 1 + Math.floor(days / 31);
      jd = 1 + (days % 31);
    } else {
      jm = 7 + Math.floor((days - 186) / 30);
      jd = 1 + ((days - 186) % 30);
    }
    return [jy, jm, jd];
  }

  function j2g(jy, jm, jd) {
    jy += 1595;
    let days = -355668 + 365 * jy + Math.floor(jy / 33) * 8 + Math.floor(((jy % 33) + 3) / 4)
      + jd + (jm < 7 ? (jm - 1) * 31 : (jm - 7) * 30 + 186);
    let gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
      gy += 100 * Math.floor(--days / 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      gy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let gd = days + 1;
    const sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || gy % 400 === 0) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 1;
    while (gm <= 12 && gd > sal_a[gm]) {
      gd -= sal_a[gm];
      gm++;
    }
    return [gy, gm, gd];
  }

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function toGregStr(jy, jm, jd) {
    const [gy, gm, gd] = j2g(jy, jm, jd);
    return `${gy}-${pad(gm)}-${pad(gd)}`;
  }

  function fromGregStr(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return null;
    const [gy, gm, gd] = ymd.split('-').map(Number);
    return g2j(gy, gm, gd);
  }

  function monthLength(jy, jm) {
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    // leap: year % 33 in [1,5,9,13,17,22,26,30]
    const breaks = [1, 5, 9, 13, 17, 22, 26, 30];
    return breaks.includes(jy % 33) ? 30 : 29;
  }

  function weekdayJalali(jy, jm, jd) {
    const [gy, gm, gd] = j2g(jy, jm, jd);
    const w = new Date(gy, gm - 1, gd).getDay(); // 0=Sun
    return (w + 1) % 7; // 0=Sat
  }

  function formatLabel(ymd) {
    const parts = fromGregStr(ymd);
    if (!parts) return 'انتخاب تاریخ شمسی';
    const [jy, jm, jd] = parts;
    const wd = WEEKDAYS[weekdayJalali(jy, jm, jd)];
    const names = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    return toFa(`${names[weekdayJalali(jy, jm, jd)]} ${jd} ${MONTHS[jm]} ${jy}`);
  }

  let openPop = null;

  function closePop() {
    if (openPop) {
      openPop.remove();
      openPop = null;
    }
    document.querySelectorAll('.fa-date.is-open').forEach((el) => el.classList.remove('is-open'));
  }

  function renderCalendar(wrap, viewJy, viewJm) {
    const hidden = wrap.querySelector('[data-fa-date-value]');
    const label = wrap.querySelector('[data-fa-date-label]');
    const selected = fromGregStr(hidden.value);

    const pop = document.createElement('div');
    pop.className = 'fa-date-pop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', 'تقویم شمسی');

    const head = document.createElement('div');
    head.className = 'fa-date-pop__head';
    head.innerHTML =
      `<button type="button" class="fa-date-pop__nav" data-nav="-1" aria-label="ماه قبل">›</button>` +
      `<strong>${toFa(MONTHS[viewJm] + ' ' + viewJy)}</strong>` +
      `<button type="button" class="fa-date-pop__nav" data-nav="1" aria-label="ماه بعد">‹</button>`;
    pop.appendChild(head);

    const week = document.createElement('div');
    week.className = 'fa-date-pop__week';
    WEEKDAYS.forEach((w) => {
      const s = document.createElement('span');
      s.textContent = w;
      week.appendChild(s);
    });
    pop.appendChild(week);

    const grid = document.createElement('div');
    grid.className = 'fa-date-pop__grid';
    const firstWd = weekdayJalali(viewJy, viewJm, 1);
    const days = monthLength(viewJy, viewJm);
    for (let i = 0; i < firstWd; i++) {
      const empty = document.createElement('span');
      empty.className = 'fa-date-pop__empty';
      grid.appendChild(empty);
    }
    const today = g2j(new Date().getFullYear(), new Date().getMonth() + 1, new Date().getDate());
    for (let d = 1; d <= days; d++) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fa-date-pop__day';
      btn.textContent = toFa(d);
      if (selected && selected[0] === viewJy && selected[1] === viewJm && selected[2] === d) {
        btn.classList.add('is-selected');
      }
      if (today[0] === viewJy && today[1] === viewJm && today[2] === d) {
        btn.classList.add('is-today');
      }
      btn.addEventListener('click', () => {
        const g = toGregStr(viewJy, viewJm, d);
        hidden.value = g;
        if (label) label.textContent = formatLabel(g);
        hidden.dispatchEvent(new Event('change', { bubbles: true }));
        closePop();
      });
      grid.appendChild(btn);
    }
    pop.appendChild(grid);

    const foot = document.createElement('div');
    foot.className = 'fa-date-pop__foot';
    const todayBtn = document.createElement('button');
    todayBtn.type = 'button';
    todayBtn.className = 'btn btn-sm btn-ghost';
    todayBtn.textContent = 'امروز';
    todayBtn.addEventListener('click', () => {
      const gStr = toGregStr(today[0], today[1], today[2]);
      hidden.value = gStr;
      if (label) label.textContent = formatLabel(gStr);
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      closePop();
    });
    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'btn btn-sm btn-ghost';
    clearBtn.textContent = 'بستن';
    clearBtn.addEventListener('click', closePop);
    foot.appendChild(todayBtn);
    foot.appendChild(clearBtn);
    pop.appendChild(foot);

    head.querySelectorAll('[data-nav]').forEach((btn) => {
      btn.addEventListener('click', () => {
        let jm = viewJm + Number(btn.getAttribute('data-nav'));
        let jy = viewJy;
        if (jm < 1) { jm = 12; jy -= 1; }
        if (jm > 12) { jm = 1; jy += 1; }
        closePop();
        openCalendar(wrap, jy, jm);
      });
    });

    wrap.appendChild(pop);
    openPop = pop;
    wrap.classList.add('is-open');
  }

  function openCalendar(wrap, jy, jm) {
    closePop();
    const hidden = wrap.querySelector('[data-fa-date-value]');
    let viewJy = jy;
    let viewJm = jm;
    if (viewJy == null) {
      const cur = fromGregStr(hidden.value) || g2j(new Date().getFullYear(), new Date().getMonth() + 1, new Date().getDate());
      viewJy = cur[0];
      viewJm = cur[1];
    }
    renderCalendar(wrap, viewJy, viewJm);
  }

  function initDatePickers(root = document) {
    root.querySelectorAll('[data-fa-date]').forEach((wrap) => {
      if (wrap.dataset.ready) return;
      wrap.dataset.ready = '1';
      const hidden = wrap.querySelector('[data-fa-date-value]');
      const label = wrap.querySelector('[data-fa-date-label]');
      const btn = wrap.querySelector('[data-fa-date-btn]');
      if (hidden && label && hidden.value) {
        label.textContent = formatLabel(hidden.value);
      }
      btn?.addEventListener('click', (e) => {
        e.preventDefault();
        if (wrap.classList.contains('is-open')) closePop();
        else openCalendar(wrap);
      });
    });
  }

  document.addEventListener('click', (e) => {
    if (openPop && !e.target.closest('[data-fa-date]')) closePop();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closePop();
  });

  document.addEventListener('DOMContentLoaded', () => {
    initDatePickers();
    document.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        const missing = [...form.querySelectorAll('[data-fa-date-value][required]')].find((inp) => !inp.value);
        if (missing) {
          e.preventDefault();
          const wrap = missing.closest('[data-fa-date]');
          wrap?.querySelector('[data-fa-date-btn]')?.focus();
          alert('لطفاً تاریخ شمسی را انتخاب کنید.');
        }
      });
    });
  });
  window.AronFaDate = { init: initDatePickers, formatLabel, close: closePop };
})();
