/**
 * Snakes & Ladders Quiz — Shared JS Utilities
 * Additional helper functions used across game pages.
 */

/**
 * Animate element with CSS class, then remove it.
 * @param {HTMLElement} el
 * @param {string} className
 * @param {number} duration - ms
 */
function animateClass(el, className, duration = 600) {
  el.classList.add(className);
  setTimeout(() => el.classList.remove(className), duration);
}

/**
 * Smoothly scroll a tile into view on the board.
 * @param {number} tileNum
 */
function scrollToTile(tileNum) {
  const tile = document.getElementById('tile-' + tileNum);
  if (tile) {
    tile.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
  }
}

/**
 * Display a temporary toast notification.
 * @param {string} message
 * @param {'info'|'success'|'error'} type
 * @param {number} duration - ms
 */
function showToast(message, type = 'info', duration = 2500) {
  // Remove any existing toast
  const existing = document.querySelector('.toast-notification');
  if (existing) existing.remove();

  const toast = document.createElement('div');
  toast.className = 'toast-notification toast-' + type;
  toast.textContent = message;
  document.body.appendChild(toast);

  // Animate in
  setTimeout(() => toast.classList.add('toast-visible'), 10);
  setTimeout(() => {
    toast.classList.remove('toast-visible');
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ── Toast Styles (injected dynamically) ─────────────────────────────────────
(function injectToastStyles() {
  if (document.getElementById('toast-styles')) return;
  const style = document.createElement('style');
  style.id = 'toast-styles';
  style.textContent = `
    .toast-notification {
      position: fixed;
      bottom: 1.5rem;
      left: 50%;
      transform: translateX(-50%) translateY(20px);
      padding: 0.7rem 1.4rem;
      border-radius: 30px;
      font-family: 'Nunito', sans-serif;
      font-weight: 700;
      font-size: 0.9rem;
      color: white;
      z-index: 9999;
      opacity: 0;
      transition: opacity 0.3s, transform 0.3s;
      box-shadow: 0 4px 20px rgba(0,0,0,0.25);
      pointer-events: none;
    }
    .toast-visible { opacity: 1; transform: translateX(-50%) translateY(0); }
    .toast-info    { background: #6c63ff; }
    .toast-success { background: #2ecc71; }
    .toast-error   { background: #e74c3c; }
  `;
  document.head.appendChild(style);
})();
