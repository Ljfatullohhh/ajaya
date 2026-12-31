</div>
    <footer class="app-footer">© <?= date('Y') ?> Perpustakaan SMP Negeri 12 Way Khilau</footer>
  </main>
</div>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php if ($flash = get_flash()): ?>
<script>
Swal.fire({icon: <?= json_encode($flash['type']) ?>, text: <?= json_encode($flash['message']) ?>, confirmButtonColor: '#a9c83f'});
</script>
<?php endif; ?>
</body>
</html>
