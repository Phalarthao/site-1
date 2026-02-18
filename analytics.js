(function () {
  const endpoint = document.currentScript?.dataset?.endpoint || 'https://admin.phalarthao.ro/track.php';
  const payload = {
    domain: window.location.hostname,
    path: window.location.pathname,
    referrer: document.referrer || ''
  };

  function send(data) {
    if (navigator.sendBeacon) {
      const blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
      navigator.sendBeacon(endpoint, blob);
      return;
    }

    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
      keepalive: true
    }).catch(() => {});
  }

  send(payload);
})();
