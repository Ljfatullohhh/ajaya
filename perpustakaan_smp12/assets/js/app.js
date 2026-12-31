document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggle = document.getElementById('menuToggle');
  if (!sidebar || !backdrop || !toggle) return;

  function closeSidebar() {
    sidebar.classList.remove('show');
    backdrop.classList.remove('show');
  }
  toggle.addEventListener('click', () => {
    sidebar.classList.toggle('show');
    backdrop.classList.toggle('show');
  });
  backdrop.addEventListener('click', closeSidebar);
  window.addEventListener('resize', () => {
    if (window.innerWidth > 991) closeSidebar();
  });
});
