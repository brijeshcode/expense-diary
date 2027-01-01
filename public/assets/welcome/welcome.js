// Welcome page only: the theme switch. getTheme/applyTheme come from layouts.head; the choice is the app's own 'theme' key.
document.querySelectorAll('[data-theme-toggle]').forEach((b) => b.addEventListener('click', () => {
  const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
  try { localStorage.setItem('theme', next); } catch (e) { /* private mode: the choice lasts for this visit */ }
  window.applyTheme ? window.applyTheme() : document.documentElement.classList.toggle('dark', next === 'dark');
}));
