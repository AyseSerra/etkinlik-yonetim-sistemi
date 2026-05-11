        </div> <!-- /container -->
    </div> <!-- /page-wrapper -->

    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Etkinlik Yönetim Sistemi</h5>
                    <p class="mb-0">Etkinliklerinizi kolayca yönetin ve takip edin.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Tüm hakları saklıdır.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo isset($base_url) ? $base_url : ''; ?>js/script.js"></script>

    <script>
    // Tüm Bootstrap dropdown'larını manuel olarak başlat
    document.addEventListener('DOMContentLoaded', function () {
        var dropdownElements = document.querySelectorAll('[data-bs-toggle="dropdown"]');
        dropdownElements.forEach(function (el) {
            new bootstrap.Dropdown(el);
        });
    });
    (function() {
        const sidebar  = document.getElementById('sidebar');
        const overlay  = document.getElementById('sidebarOverlay');
        const btnOpen  = document.getElementById('sidebarToggle');
        const btnClose = document.getElementById('sidebarClose');

        function openSidebar()  { sidebar.classList.add('open');  overlay.classList.add('active'); document.body.classList.add('sidebar-open'); }
        function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('active'); document.body.classList.remove('sidebar-open'); }

        if (btnOpen)  btnOpen.addEventListener('click',  openSidebar);
        if (btnClose) btnClose.addEventListener('click', closeSidebar);
        if (overlay)  overlay.addEventListener('click',  closeSidebar);

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeSidebar();
        });
    })();
    </script>
</body>
</html>
