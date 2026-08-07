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
    document.querySelectorAll('.fa-date.is-open, .fa-time.is-open').forEach((el) => el.classList.remove('is-open'));
  }

  function parseHm(v) {
    if (!v || !/^\d{1,2}:\d{2}$/.test(v)) return null;
    const [h, m] = v.split(':').map(Number);
    if (h < 0 || h > 23 || m < 0 || m > 59) return null;
    return [h, m];
  }

  function formatHm(h, m) {
    return `${pad(h)}:${pad(m)}`;
  }

  function openTimePicker(wrap) {
    closePop();
    const hidden = wrap.querySelector('[data-fa-time-value]');
    const label = wrap.querySelector('[data-fa-time-label]');
    const step = Math.max(5, Number(wrap.dataset.step || 30));
    const parsed = parseHm(hidden.value) || [10, 0];
    let hour = parsed[0];
    let minute = Math.round(parsed[1] / step) * step;
    if (minute >= 60) {
      minute = 0;
      hour = (hour + 1) % 24;
    }

    const pop = document.createElement('div');
    pop.className = 'fa-time-pop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-label', 'انتخاب ساعت');

    const cols = document.createElement('div');
    cols.className = 'fa-time-pop__cols';

    const hourCol = document.createElement('div');
    hourCol.className = 'fa-time-pop__col';
    const hourTitle = document.createElement('div');
    hourTitle.className = 'fa-time-pop__title';
    hourTitle.textContent = 'ساعت';
    hourCol.appendChild(hourTitle);
    const hourList = document.createElement('div');
    hourList.className = 'fa-time-pop__list';
    for (let h = 0; h < 24; h++) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fa-time-pop__opt' + (h === hour ? ' is-selected' : '');
      btn.textContent = toFa(pad(h));
      btn.dataset.hour = String(h);
      btn.addEventListener('click', () => {
        hour = h;
        hourList.querySelectorAll('.fa-time-pop__opt').forEach((el) => el.classList.toggle('is-selected', Number(el.dataset.hour) === hour));
        commitTime(false);
      });
      hourList.appendChild(btn);
    }
    hourCol.appendChild(hourList);

    const minCol = document.createElement('div');
    minCol.className = 'fa-time-pop__col fa-time-pop__col--min';
    const minTitle = document.createElement('div');
    minTitle.className = 'fa-time-pop__title';
    minTitle.textContent = 'دقیقه';
    minCol.appendChild(minTitle);
    const minList = document.createElement('div');
    minList.className = 'fa-time-pop__list';
    for (let m = 0; m < 60; m += step) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'fa-time-pop__opt' + (m === minute ? ' is-selected' : '');
      btn.textContent = toFa(pad(m));
      btn.dataset.min = String(m);
      btn.addEventListener('click', () => {
        minute = m;
        minList.querySelectorAll('.fa-time-pop__opt').forEach((el) => el.classList.toggle('is-selected', Number(el.dataset.min) === minute));
        commitTime(true);
      });
      minList.appendChild(btn);
    }
    minCol.appendChild(minList);

    cols.appendChild(hourCol);
    cols.appendChild(minCol);
    pop.appendChild(cols);

    const foot = document.createElement('div');
    foot.className = 'fa-time-pop__foot';
    const okBtn = document.createElement('button');
    okBtn.type = 'button';
    okBtn.className = 'btn btn-sm';
    okBtn.textContent = 'تایید';
    okBtn.addEventListener('click', () => commitTime(true));
    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'btn btn-sm btn-ghost';
    clearBtn.textContent = hidden.required ? 'بستن' : 'پاک کردن';
    clearBtn.addEventListener('click', () => {
      if (!hidden.required) {
        hidden.value = '';
        if (label) label.textContent = 'انتخاب ساعت';
        hidden.dispatchEvent(new Event('change', { bubbles: true }));
      }
      closePop();
    });
    foot.appendChild(okBtn);
    foot.appendChild(clearBtn);
    pop.appendChild(foot);

    function commitTime(close) {
      const val = formatHm(hour, minute);
      hidden.value = val;
      if (label) label.textContent = toFa(val);
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      if (close) closePop();
    }

    wrap.appendChild(pop);
    openPop = pop;
    wrap.classList.add('is-open');

    const selectedHour = hourList.querySelector('.is-selected');
    if (selectedHour) {
      selectedHour.scrollIntoView({ block: 'center' });
    }
  }

  function initTimePickers(root = document) {
    root.querySelectorAll('[data-fa-time]').forEach((wrap) => {
      if (wrap.dataset.ready) return;
      wrap.dataset.ready = '1';
      const hidden = wrap.querySelector('[data-fa-time-value]');
      const label = wrap.querySelector('[data-fa-time-label]');
      const btn = wrap.querySelector('[data-fa-time-btn]');
      if (hidden && label && hidden.value) {
        label.textContent = toFa(hidden.value);
      }
      btn?.addEventListener('click', (e) => {
        e.preventDefault();
        if (wrap.classList.contains('is-open')) closePop();
        else openTimePicker(wrap);
      });
    });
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
    if (openPop && !e.target.closest('[data-fa-date], [data-fa-time]')) closePop();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closePop();
  });

  document.addEventListener('DOMContentLoaded', () => {
    initDatePickers();
    initTimePickers();
    document.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', (e) => {
        const missingDate = [...form.querySelectorAll('[data-fa-date-value][required]')].find((inp) => !inp.value);
        if (missingDate) {
          e.preventDefault();
          const wrap = missingDate.closest('[data-fa-date]');
          wrap?.querySelector('[data-fa-date-btn]')?.focus();
          alert('لطفاً تاریخ شمسی را انتخاب کنید.');
          return;
        }
        const missingTime = [...form.querySelectorAll('[data-fa-time-value][required]')].find((inp) => !inp.value);
        if (missingTime) {
          e.preventDefault();
          const wrap = missingTime.closest('[data-fa-time]');
          wrap?.querySelector('[data-fa-time-btn]')?.focus();
          alert('لطفاً ساعت را انتخاب کنید.');
        }
      });
    });
  });
  window.AronFaDate = { init: initDatePickers, formatLabel, close: closePop };
  window.AronFaTime = { init: initTimePickers, close: closePop };
})();
