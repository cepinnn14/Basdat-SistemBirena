        </div> <!-- Tutup content-wrapper -->
    </div> <!-- Tutup main-content -->
</div> <!-- Tutup wrapper -->

<footer class="text-center text-muted py-4 border-top" style="border-color: #E5D8C8 !important; font-size: 0.9rem; background: var(--white);">
    &copy; <?= date('Y') ?> Sistem Basis Data Terintegrasi UKM Birena IPB
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        const toggleBtn = document.getElementById('sidebarToggle');
        
        // Cek status sidebar di localStorage
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('collapsed');
        }

        // Fungsi klik tombol toggle
        toggleBtn.addEventListener('click', function() {
            // Cek apakah ini mobile atau desktop
            if (window.innerWidth <= 768) {
                // Jika di HP, sidebar jadi drawer
                sidebar.classList.toggle('active');
            } else {
                // Jika di Desktop, sidebar mengecil
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('collapsed');
                // Simpan status
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }
        });
    });
</script>
</body>
</html>