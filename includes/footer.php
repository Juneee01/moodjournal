</main>
<footer class="site-footer">
  <p>This is a self-reflection tool, not medical advice. <a href="<?= BASE_URL ?>/resources.php">Need support? View crisis resources.</a></p>
</footer>
<script>
function toggleTheme() {
  const root = document.documentElement;
  const isDark = root.getAttribute('data-theme') === 'dark';
  if (isDark) {
    root.removeAttribute('data-theme');
    localStorage.setItem('mj-theme', 'light');
  } else {
    root.setAttribute('data-theme', 'dark');
    localStorage.setItem('mj-theme', 'dark');
  }
}

<?php if (is_logged_in()): ?>
(function reminderLoop() {
  function check() {
    const enabled = localStorage.getItem('mj-reminder-enabled') === '1';
    const time = localStorage.getItem('mj-reminder-time') || '20:00';
    const now = new Date();
    const today = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    const current = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
    const lastNotified = localStorage.getItem('mj-last-notified');
    const loggedToday = localStorage.getItem('mj-logged-today') === '1';

    if (enabled && !loggedToday && lastNotified !== today && current >= time) {
      if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('Mood Journal', {
          body: "Gentle nudge: take a minute to log how you're feeling today."
        });
        localStorage.setItem('mj-last-notified', today);
      }
    }
  }
  check();
  setInterval(check, 30000);
})();
<?php endif; ?>

if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(() => {});
  });
}
</script>
</body>
</html>