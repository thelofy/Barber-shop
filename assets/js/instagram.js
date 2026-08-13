/**
 * ARON — Instagram deep-link (mobile app → web fallback)
 */
(function () {
  const MOBILE = /iPhone|iPad|iPod|Android/i;

  function openInstagram(username, webUrl) {
    const appUrl = 'instagram://user?username=' + encodeURIComponent(username);

    if (!MOBILE.test(navigator.userAgent || '')) {
      window.open(webUrl, '_blank', 'noopener,noreferrer');
      return;
    }

    let left = false;
    const onHide = () => {
      left = true;
    };
    document.addEventListener('visibilitychange', onHide, { once: true });
    window.addEventListener('pagehide', onHide, { once: true });

    window.location.href = appUrl;

    window.setTimeout(() => {
      document.removeEventListener('visibilitychange', onHide);
      window.removeEventListener('pagehide', onHide);
      if (!left && !document.hidden) {
        window.open(webUrl, '_blank', 'noopener,noreferrer');
      }
    }, 900);
  }

  document.addEventListener('click', (e) => {
    const link = e.target.closest('[data-ig-deep-link]');
    if (!link) return;

    const user = link.getAttribute('data-ig-user') || 'aron_barber';
    const web = link.href || ('https://instagram.com/' + user);

    e.preventDefault();
    openInstagram(user, web);
  });
})();
