document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-select-group]').forEach((group) => {
    const hidden = group.querySelector('input[type="hidden"]');
    group.querySelectorAll('[data-select-value]').forEach((btn) => {
      btn.addEventListener('click', () => {
        group.querySelectorAll('[data-select-value]').forEach((b) => b.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        if (hidden) hidden.value = btn.getAttribute('data-select-value') || '';
      });
    });
  });

  // iOS 26 Liquid Glass — slot picker
  document.querySelectorAll('[data-slot-picker]').forEach((grid) => {
    const date = grid.getAttribute('data-date') || '';
    const cont = document.getElementById('slot-continue');
    const base = cont ? cont.href : '#';

    const setContinue = (time) => {
      if (!cont) return;
      if (!time) {
        cont.classList.add('is-disabled');
        cont.setAttribute('aria-disabled', 'true');
        cont.href = '#';
        return;
      }
      cont.classList.remove('is-disabled');
      cont.setAttribute('aria-disabled', 'false');
      const base = window.ARON_BOOK_BASE || 'book.php';
      const url = new URL(base, window.location.origin);
      url.searchParams.set('step', 'service');
      url.searchParams.set('date', date);
      url.searchParams.set('time', time);
      cont.href = url.pathname + url.search;
    };

    grid.querySelectorAll('.slot-card:not(.is-busy)').forEach((btn) => {
      btn.addEventListener('pointerdown', () => {
        btn.classList.add('is-pressing');
      });
      const clearPress = () => btn.classList.remove('is-pressing');
      btn.addEventListener('pointerup', clearPress);
      btn.addEventListener('pointerleave', clearPress);
      btn.addEventListener('pointercancel', clearPress);

      btn.addEventListener('click', () => {
        const time = btn.getAttribute('data-slot-value') || '';
        const already = btn.classList.contains('is-selected');

        grid.querySelectorAll('.slot-card').forEach((b) => {
          b.classList.remove('is-selected');
          b.setAttribute('aria-pressed', 'false');
        });

        if (!already) {
          btn.classList.add('is-selected');
          btn.setAttribute('aria-pressed', 'true');
          setContinue(time);
          // light haptic-like flash
          btn.classList.add('is-pop');
          window.setTimeout(() => btn.classList.remove('is-pop'), 220);
        } else {
          setContinue('');
        }
      });
    });

    if (cont) {
      cont.addEventListener('click', (e) => {
        if (cont.classList.contains('is-disabled')) {
          e.preventDefault();
        }
      });
    }

    setContinue('');
  });

  // Snappy press feedback for primary actions
  document.querySelectorAll('.btn, .date-card, .service-row').forEach((el) => {
    el.addEventListener('pointerdown', () => el.classList.add('is-pressing'));
    const clear = () => el.classList.remove('is-pressing');
    el.addEventListener('pointerup', clear);
    el.addEventListener('pointerleave', clear);
    el.addEventListener('pointercancel', clear);
  });

  // Reschedule: load free slots for selected day
  const toPersianDigits = (s) => String(s).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

  document.querySelectorAll('[data-reschedule]').forEach((box) => {
    const dateSel = box.querySelector('[data-reschedule-date]') || box.querySelector('[data-fa-date-value]');
    const slotsEl = box.querySelector('[data-reschedule-slots]');
    const timeInput = box.querySelector('[data-reschedule-time]');
    const submitBtn = box.querySelector('[data-reschedule-submit]');
    const durationInput = box.querySelector('[data-reschedule-duration]');
    const slotsUrl = box.getAttribute('data-slots-url') || 'api/slots.php';
    const apptId = box.getAttribute('data-appt-id') || '';
    let loadSeq = 0;

    const getDuration = () => {
      if (durationInput && durationInput.value) return durationInput.value;
      return box.getAttribute('data-duration') || '60';
    };

    const setSubmit = (enabled) => {
      if (!submitBtn) return;
      submitBtn.disabled = !enabled;
      submitBtn.classList.toggle('is-disabled', !enabled);
    };

    const clearTime = () => {
      if (timeInput) timeInput.value = '';
      setSubmit(false);
    };

    const renderSlots = (slots) => {
      if (!slotsEl) return;
      slotsEl.innerHTML = '';
      const free = (slots || []).filter((s) => s.available);
      if (!free.length) {
        const p = document.createElement('p');
        p.className = 'empty';
        p.style.gridColumn = '1 / -1';
        p.style.padding = '0.6rem 0';
        p.textContent = 'برای این روز ساعت خالی نیست.';
        slotsEl.appendChild(p);
        clearTime();
        return;
      }
      free.forEach((s) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-card';
        btn.setAttribute('data-slot-value', s.start);
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML =
          '<span class="slot-card__time">' + toPersianDigits(s.start) + '</span>' +
          '<span class="slot-card__hint">تا ' + toPersianDigits(s.end) + '</span>' +
          '<span class="slot-card__check" aria-hidden="true">' +
          '<svg viewBox="0 0 20 20" width="14" height="14" fill="none"><path d="M4.5 10.5l3.5 3.5 7.5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
          '</span>';
        btn.addEventListener('click', () => {
          const already = btn.classList.contains('is-selected');
          slotsEl.querySelectorAll('.slot-card').forEach((b) => {
            b.classList.remove('is-selected');
            b.setAttribute('aria-pressed', 'false');
          });
          if (already) {
            clearTime();
            return;
          }
          btn.classList.add('is-selected');
          btn.setAttribute('aria-pressed', 'true');
          if (timeInput) timeInput.value = s.start;
          setSubmit(true);
        });
        slotsEl.appendChild(btn);
      });
      clearTime();
    };

    const loadSlots = async () => {
      const date = dateSel ? dateSel.value : '';
      clearTime();
      if (!slotsEl) return;
      if (!date) {
        slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1;padding:0.6rem 0">اول روز را انتخاب کنید.</p>';
        return;
      }
      const seq = ++loadSeq;
      slotsEl.innerHTML = '<p class="muted" style="grid-column:1/-1;padding:0.6rem 0;text-align:center">در حال بارگذاری ساعت‌های خالی…</p>';
      try {
        const url = new URL(slotsUrl, window.location.origin);
        url.searchParams.set('date', date);
        url.searchParams.set('duration', getDuration());
        if (apptId) url.searchParams.set('ignore', apptId);
        const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (seq !== loadSeq) return;
        if (!data.ok) {
          slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1">خطا در دریافت ساعت‌ها.</p>';
          return;
        }
        renderSlots(data.slots || []);
      } catch (err) {
        if (seq !== loadSeq) return;
        slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1">ارتباط برقرار نشد. دوباره تلاش کنید.</p>';
      }
    };

    if (dateSel) {
      dateSel.addEventListener('change', loadSlots);
    }
    if (durationInput) {
      durationInput.addEventListener('change', loadSlots);
    }
    box.addEventListener('toggle', () => {
      if (box.open && dateSel && dateSel.value) loadSlots();
    });
    const form = box.querySelector('.reschedule-form');
    if (form) {
      form.addEventListener('submit', (e) => {
        if (!timeInput || !timeInput.value) {
          e.preventDefault();
          alert('لطفاً یک ساعت خالی انتخاب کنید.');
        }
      });
    }
  });

  // Admin mobile menu sheet
  const adminHeader = document.querySelector('[data-admin-header]');
  const adminBtn = document.querySelector('[data-admin-menu-btn]');
  const adminBackdrop = document.querySelector('[data-admin-backdrop]');
  if (adminHeader && adminBtn) {
    const setOpen = (open) => {
      adminHeader.classList.toggle('is-menu-open', open);
      adminBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (adminBackdrop) {
        adminBackdrop.hidden = !open;
      }
      document.body.classList.toggle('is-admin-menu-open', open);
    };
    adminBtn.addEventListener('click', () => {
      setOpen(!adminHeader.classList.contains('is-menu-open'));
    });
    if (adminBackdrop) {
      adminBackdrop.addEventListener('click', () => setOpen(false));
    }
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setOpen(false);
    });
    window.addEventListener('resize', () => {
      if (window.matchMedia('(min-width: 900px)').matches) setOpen(false);
    });
  }

  // Working hours day closed toggle
  document.querySelectorAll('[data-hours-day]').forEach((day) => {
    const closed = day.querySelector('[data-hours-closed]');
    const times = day.querySelector('[data-hours-times]');
    const hint = day.querySelector('[data-hours-hint]');
    const start = day.querySelector('select[name^="start"]');
    const end = day.querySelector('select[name^="end"]');

    const sync = () => {
      const isClosed = !!(closed && closed.checked);
      day.classList.toggle('is-closed', isClosed);
      if (times) times.hidden = isClosed;
      if (hint) {
        if (isClosed) {
          hint.textContent = 'تعطیل';
        } else if (start && end) {
          const toFa = (s) => String(s).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
          hint.textContent = 'از ' + toFa(start.value) + ' تا ' + toFa(end.value);
        }
      }
      // keep selects enabled so values still submit when reopened
    };

    closed?.addEventListener('change', sync);
    start?.addEventListener('change', sync);
    end?.addEventListener('change', sync);
    sync();
  });

  // Admin manual booking with free slots
  document.querySelectorAll('[data-manual-book]').forEach((box) => {
    const toggle = box.querySelector('[data-manual-toggle]');
    const panel = box.querySelector('[data-manual-panel]');
    const closeBtn = box.querySelector('[data-manual-close]');
    const form = box.querySelector('[data-manual-form]');
    const dateInput = box.querySelector('[data-fa-date-value]');
    const serviceSel = box.querySelector('[data-manual-service]');
    const slotsEl = box.querySelector('[data-manual-slots]');
    const timeInput = box.querySelector('[data-manual-time]');
    const submitBtn = box.querySelector('[data-manual-submit]');
    const slotsUrl = box.getAttribute('data-slots-url') || 'api/slots.php';
    let durations = {};
    try {
      durations = JSON.parse(box.getAttribute('data-durations') || '{}');
    } catch (e) {
      durations = {};
    }
    let loadSeq = 0;
    const toFa = (s) => String(s).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

    const setOpen = (open) => {
      if (panel) panel.hidden = !open;
      if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) {
        window.AronFaDate?.init?.(box);
        loadSlots();
        panel?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    };

    const setSubmit = (on) => {
      if (!submitBtn) return;
      submitBtn.disabled = !on;
      submitBtn.classList.toggle('is-disabled', !on);
    };

    const clearTime = () => {
      if (timeInput) timeInput.value = '';
      setSubmit(false);
    };

    const currentDuration = () => {
      const id = serviceSel?.value || '';
      if (serviceSel?.selectedOptions?.[0]?.dataset?.duration) {
        return Number(serviceSel.selectedOptions[0].dataset.duration) || 60;
      }
      return Number(durations[id] || 60);
    };

    const renderSlots = (slots) => {
      if (!slotsEl) return;
      slotsEl.innerHTML = '';
      const free = (slots || []).filter((s) => s.available);
      if (!free.length) {
        slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1;padding:0.6rem 0">برای این روز ساعت خالی نیست.</p>';
        clearTime();
        return;
      }
      free.forEach((s) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-card';
        btn.setAttribute('data-slot-value', s.start);
        btn.innerHTML =
          '<span class="slot-card__time">' + toFa(s.start) + '</span>' +
          '<span class="slot-card__hint">تا ' + toFa(s.end) + '</span>' +
          '<span class="slot-card__check" aria-hidden="true">' +
          '<svg viewBox="0 0 20 20" width="14" height="14" fill="none"><path d="M4.5 10.5l3.5 3.5 7.5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
          '</span>';
        btn.addEventListener('click', () => {
          const already = btn.classList.contains('is-selected');
          slotsEl.querySelectorAll('.slot-card').forEach((b) => b.classList.remove('is-selected'));
          if (already) {
            clearTime();
            return;
          }
          btn.classList.add('is-selected');
          if (timeInput) timeInput.value = s.start;
          setSubmit(true);
        });
        slotsEl.appendChild(btn);
      });
      clearTime();
    };

    const loadSlots = async () => {
      const date = dateInput?.value || '';
      clearTime();
      if (!date) {
        if (slotsEl) {
          slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1;padding:0.6rem 0">اول تاریخ را انتخاب کنید.</p>';
        }
        return;
      }
      const seq = ++loadSeq;
      if (slotsEl) {
        slotsEl.innerHTML = '<p class="muted" style="grid-column:1/-1;text-align:center;padding:0.6rem 0">در حال بارگذاری ساعت‌های خالی…</p>';
      }
      try {
        const url = new URL(slotsUrl, window.location.origin);
        url.searchParams.set('date', date);
        url.searchParams.set('duration', String(currentDuration()));
        const res = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (seq !== loadSeq) return;
        renderSlots(data.slots || []);
      } catch (err) {
        if (seq !== loadSeq) return;
        if (slotsEl) {
          slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1">خطا در دریافت ساعت‌ها.</p>';
        }
      }
    };

    toggle?.addEventListener('click', () => {
      const open = panel?.hidden !== false ? true : panel.hidden;
      setOpen(!!panel?.hidden);
    });
    closeBtn?.addEventListener('click', () => setOpen(false));
    dateInput?.addEventListener('change', loadSlots);
    serviceSel?.addEventListener('change', loadSlots);
    form?.addEventListener('submit', (e) => {
      if (!timeInput?.value || !dateInput?.value) {
        e.preventDefault();
        alert('تاریخ و یک ساعت خالی را انتخاب کنید.');
      }
    });

    if (panel && !panel.hidden) {
      setOpen(true);
    }
  });

  // Customer photo lightbox
  const lightbox = document.querySelector('[data-photo-lightbox]');
  if (lightbox) {
    const imgEl = lightbox.querySelector('[data-photo-img]');
    const captionEl = lightbox.querySelector('[data-photo-caption-el]');
    const openTab = lightbox.querySelector('[data-photo-open-tab]');
    const download = lightbox.querySelector('[data-photo-download]');

    const closeLightbox = () => {
      lightbox.hidden = true;
      document.body.classList.remove('is-photo-lightbox-open');
      if (imgEl) imgEl.removeAttribute('src');
    };

    const openLightbox = (src, caption) => {
      if (!src || !imgEl) return;
      imgEl.src = src;
      imgEl.alt = caption || 'عکس مشتری';
      if (captionEl) captionEl.textContent = caption || '';
      if (openTab) openTab.href = src;
      if (download) {
        download.href = src;
        const parts = String(src).split('/');
        download.setAttribute('download', parts[parts.length - 1] || 'photo.jpg');
      }
      lightbox.hidden = false;
      document.body.classList.add('is-photo-lightbox-open');
    };

    document.querySelectorAll('[data-photo-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        openLightbox(btn.getAttribute('data-photo-src') || '', btn.getAttribute('data-photo-caption') || '');
      });
    });

    lightbox.querySelectorAll('[data-photo-close]').forEach((el) => {
      el.addEventListener('click', closeLightbox);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !lightbox.hidden) closeLightbox();
    });
  }
});
