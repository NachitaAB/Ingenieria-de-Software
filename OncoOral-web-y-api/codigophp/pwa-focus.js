(() => {
  'use strict';

  if (!document.body.classList.contains('access-page')) return;

  let focusedField = null;
  let timers = [];

  function clearTimers() {
    timers.forEach(window.clearTimeout);
    timers = [];
  }

  function revealFocusedField() {
    const field = focusedField;
    if (!field || !field.isConnected || document.activeElement !== field) return;

    const viewport = window.visualViewport;
    const visibleTop = viewport ? viewport.offsetTop + 12 : 12;
    const visibleBottom = viewport
      ? viewport.offsetTop + viewport.height - 20
      : window.innerHeight - 20;
    const rect = field.getBoundingClientRect();

    if (rect.top < visibleTop || rect.bottom > visibleBottom) {
      field.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
    }
  }

  document.addEventListener('focusin', (event) => {
    if (!(event.target instanceof HTMLElement) || !event.target.matches('.access-page input')) return;
    focusedField = event.target;
    clearTimers();
    // Recheck after the on-screen keyboard has finished resizing the viewport.
    timers = [180, 450, 800].map((delay) => window.setTimeout(revealFocusedField, delay));
  });

  document.addEventListener('focusout', (event) => {
    if (event.target === focusedField) {
      focusedField = null;
      clearTimers();
    }
  });

  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', () => {
      if (focusedField) window.setTimeout(revealFocusedField, 80);
    });
  }
})();
