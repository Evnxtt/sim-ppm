<?php
// partials/footer.php
?>
</div><!-- /.container -->
<div class="modal fade" id="confirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Konfirmasi</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="confirmText">Yakin melakukan aksi ini?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="confirmYes">Ya, lanjut</button>
            </div>
        </div>
    </div>
</div>
<script>
    // gunakan dengan: data-confirm="Pesan..." pada tombol submit
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('button[data-confirm]');
        if (!btn) return;
        e.preventDefault();
        const form = btn.closest('form');
        if (!form) return;
        document.getElementById('confirmText').textContent = btn.getAttribute('data-confirm') || 'Yakin?';
        const yes = document.getElementById('confirmYes');
        const h = () => {
            yes.removeEventListener('click', h);
            form.submit();
        };
        yes.addEventListener('click', h, {
            once: true
        });
        new bootstrap.Modal(document.getElementById('confirmModal')).show();
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/public/js/app.js"></script>
</body>

</html>