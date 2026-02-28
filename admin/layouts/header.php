<div class="top-header">
    <div class="d-flex align-items-center">
        
        <button type="button" class="btn btn-link d-lg-none me-3 p-0 text-decoration-none" 
                onclick="toggleSidebar()" 
                style="z-index: 1050; color: var(--text-main);">
            <i class="fa-solid fa-bars fs-4"></i>
        </button>

        <div>
            <h5 class="fw-bold mb-0" style="color: var(--text-main);">
                <?php 
                    $page_title = basename($_SERVER['PHP_SELF'], ".php");
                    echo ($page_title == 'index') ? "Dashboard" : ucfirst($page_title);
                ?>
            </h5>
            <small class="text-muted">Poltekkes Kemenkes Yogyakarta</small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        
        <!-- <button type="button" class="btn btn-link text-decoration-none" 
                onclick="toggleTheme()" 
                title="Ganti Tema" 
                style="z-index: 1050;">
            <i id="icon-theme" class="fa-solid fa-moon fs-5" style="color: var(--text-main);"></i>
        </button> -->

        <div class="d-none d-md-block text-end">
            <div class="fw-bold small" style="color: var(--text-main);"><?= date('l, d F Y') ?></div>
            <div id="live-clock" class="badge border rounded-pill px-3" style="color: var(--text-main); border-color: var(--border-color) !important;">
                <?= date('H:i:s') ?> WIB
            </div>
        </div>

        <script>
            function startNavbarClock() {
                // Ambil waktu server dari PHP saat load
                // Format YYYY/MM/DD H:i:s agar kompatibel di semua browser
                var serverTime = new Date("<?= date('Y/m/d H:i:s') ?>").getTime();

                setInterval(function() {
                    serverTime += 1000; // Tambah 1 detik
                    var date = new Date(serverTime);
                    
                    // Format HH:MM:SS
                    var h = date.getHours().toString().padStart(2, '0');
                    var m = date.getMinutes().toString().padStart(2, '0');
                    var s = date.getSeconds().toString().padStart(2, '0');
                    
                    var clockElement = document.getElementById('live-clock');
                    if(clockElement) {
                        clockElement.innerHTML = h + ":" + m + ":" + s + " WIB";
                    }
                }, 1000);
            }
            // Jalankan saat load
            document.addEventListener('DOMContentLoaded', startNavbarClock);
        </script>

        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <div class="bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                    <?= substr($_SESSION['nama'], 0, 1) ?>
                </div>
                <div class="d-none d-lg-block text-start lh-sm">
                    <div class="fw-bold small" style="color: var(--text-main);"><?= $_SESSION['nama'] ?></div>
                    <small class="text-muted" style="font-size: 11px;">Administrator</small>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow mt-2" style="background-color: var(--bg-card); border-color: var(--border-color);">
                <li><a class="dropdown-item" style="color: var(--text-main);" href="pengaturan.php"><i class="fa-solid fa-gear me-2"></i> Pengaturan</a></li>
                <li><hr class="dropdown-divider" style="border-color: var(--border-color);"></li>
                <li><a class="dropdown-item text-danger" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>