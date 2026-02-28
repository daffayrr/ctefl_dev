<?php
$page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar d-flex flex-column">
    <a href="index.php" class="text-decoration-none">
        <div class="sidebar-brand">
        <img src="<?= base_url('assets/img/'.$app_logo) ?>" alt="Logo" height="30" class="me-2">
        <span></span>
    </div>
    </a>
    
    <ul class="nav flex-column mb-auto">
        <li class="px-4 mt-2 mb-2 text-uppercase small text-muted fw-bold" style="font-size: 0.7rem;">Main Menu</li>
        
        <li class="nav-item">
            <a class="nav-link <?= ($page == 'index.php') ? 'active' : '' ?>" href="index.php">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link <?= ($page == 'ujian.php') ? 'active' : '' ?>" href="ujian.php">
                <i class="fa-solid fa-calendar-check"></i> Manajemen Ujian
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link <?= ($page == 'peserta.php') ? 'active' : '' ?>" href="peserta.php">
                <i class="fa-solid fa-users-line"></i> Manajemen Peserta
            </a>
        </li>

        <li class="px-4 mt-4 mb-2 text-uppercase small text-muted fw-bold" style="font-size: 0.7rem;">Bank Data</li>

        <li class="nav-item">
            <a class="nav-link <?= ($page == 'paket_soal.php' || $page == 'soal.php' || $page == 'soal_input.php') ? 'active' : '' ?>" href="paket_soal.php">
                <i class="fa-solid fa-box-archive"></i> Bank Soal (Paket)
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link <?= ($page == 'nilai.php') ? 'active' : '' ?>" href="nilai.php">
                <i class="fa-solid fa-medal"></i> Rekap Nilai
            </a>
        </li>
        
        <li class="px-4 mt-4 mb-2 text-uppercase small text-muted fw-bold" style="font-size: 0.7rem;">Sistem</li>

        <li class="nav-item">
            <a class="nav-link <?= ($page == 'pengaturan.php') ? 'active' : '' ?>" href="pengaturan.php">
                <i class="fa-solid fa-gear me-2"></i> Pengaturan Aplikasi
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= ($page == 'proktor.php' || $page == 'proktor_input.php') ? 'active' : '' ?>" href="proktor.php">
                <i class="fa-solid fa-user-tie"></i> Kelola Proktor
            </a>
        </li>
    </ul>

    <div class="px-3 pb-4 mt-4">
        <a href="../logout.php" class="nav-link text-danger fw-bold border border-danger rounded-3 justify-content-center">
            <i class="fa-solid fa-right-from-bracket"></i> Keluar
        </a>
    </div>
</div>