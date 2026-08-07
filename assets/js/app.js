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
});
