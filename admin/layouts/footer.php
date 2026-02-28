<footer class="app-footer">
    <div>
        &copy; <?= date('Y'); ?> <strong>Poltekkes Kemenkes Yogyakarta</strong>. 
        <span class="d-none d-sm-inline"> - CTEFL CBT System v1.0</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ============================================================
    // 1. DEFINISI FUNGSI GLOBAL
    // ============================================================

    window.toggleSidebar = function() {
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) sidebar.classList.toggle('show');
    };

    window.toggleTheme = function() {
        const icon = document.getElementById('icon-theme');
        const html = document.documentElement;

        if (html.getAttribute('data-theme') === 'dark') {
            html.removeAttribute('data-theme');
            localStorage.setItem('theme', 'light');
            if (icon) { icon.classList.remove('fa-sun'); icon.classList.add('fa-moon'); }
        } else {
            html.setAttribute('data-theme', 'dark');
            localStorage.setItem('theme', 'dark');
            if (icon) { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
        }
    };

    // ============================================================
    // 2. INISIALISASI SAAT LOAD
    // ============================================================
    document.addEventListener('DOMContentLoaded', function() {
        const icon = document.getElementById('icon-theme');
        
        // Cek LocalStorage
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            if (icon) { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
        } else {
            if (icon) { icon.classList.remove('fa-sun'); icon.classList.add('fa-moon'); }
        }

        // Tutup sidebar jika klik di luar (Mobile Only)
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const toggleBtn = document.querySelector('.d-lg-none'); 

            if (sidebar && sidebar.classList.contains('show') &&
                !sidebar.contains(event.target) &&
                (!toggleBtn || !toggleBtn.contains(event.target))) {
                sidebar.classList.remove('show');
            }
        });
    });
</script>

</body>
</html>