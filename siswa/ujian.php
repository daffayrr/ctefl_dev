<?php
session_start();
require_once '../config/database.php';
require_once 'func_render_soal.php'; // <--- MEMANGGIL FUNGSI YANG BARU KITA BUAT

// HEADERS ANTI CACHE
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// 1. CEK SESSION
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'peserta' || !isset($_SESSION['ujian_id'])) {
    header("Location: index.php"); exit;
}

$id_user   = $_SESSION['id_user'];
$id_ujian  = $_SESSION['ujian_id'];
$section   = isset($_GET['section']) ? $_GET['section'] : 'listening';

// Validasi Section
$allowed = ['listening', 'structure', 'reading'];
if (!in_array($section, $allowed)) { header("Location: dashboard.php"); exit; }

// 2. DATA UJIAN & DURASI
$q_ujian_info = mysqli_query($koneksi, "SELECT id_paket, durasi_listening, durasi_structure, durasi_reading, waktu_selesai FROM ujian WHERE id='$id_ujian'");
$d_ujian_info = mysqli_fetch_assoc($q_ujian_info);
$id_paket_fix = $d_ujian_info['id_paket'];

// Durasi
$durasi_menit = 0;
if ($section == 'listening') $durasi_menit = $d_ujian_info['durasi_listening']; 
elseif ($section == 'structure') $durasi_menit = $d_ujian_info['durasi_structure'];
elseif ($section == 'reading') $durasi_menit = $d_ujian_info['durasi_reading'];

// 3. DATA SESI
$q_sesi = mysqli_query($koneksi, "SELECT * FROM sesi_peserta WHERE user_id='$id_user' AND ujian_id='$id_ujian'");
$sesi   = mysqli_fetch_assoc($q_sesi);

if (!$sesi) { header("Location: dashboard.php"); exit; }
if ($sesi['status_'.$section] == 'selesai') { echo "<script>window.location='dashboard.php';</script>"; exit; }
if ($sesi['status_'.$section] == 'belum') { 
    mysqli_query($koneksi, "UPDATE sesi_peserta SET status_$section = 'sedang' WHERE id = {$sesi['id']}"); 
}

// LOGIKA TIMER
date_default_timezone_set('Asia/Jakarta');
$now = time();
$deadline_ts = strtotime($d_ujian_info['waktu_selesai']);

if ($d_ujian_info['waktu_selesai'] != '0000-00-00 00:00:00' && $now >= $deadline_ts) {
    header("Location: simpan_ujian.php?modul=$section&auto=1"); exit;
}

$col_mulai = "waktu_mulai_" . $section;
if ($sesi[$col_mulai] == NULL) {
    $waktu_db = date('Y-m-d H:i:s');
    mysqli_query($koneksi, "UPDATE sesi_peserta SET $col_mulai = '$waktu_db' WHERE id = {$sesi['id']}");
    $sisa_durasi = $durasi_menit * 60;
} else {
    $start_time = strtotime($sesi[$col_mulai]);
    $sisa_durasi = ($start_time + ($durasi_menit * 60)) - $now;
}

$sisa_detik = $sisa_durasi;
if ($d_ujian_info['waktu_selesai'] != '0000-00-00 00:00:00') {
    $sisa_jadwal = $deadline_ts - $now;
    if ($sisa_jadwal < $sisa_durasi) $sisa_detik = $sisa_jadwal;
}

if ($sisa_detik <= 0) { header("Location: simpan_ujian.php?modul=$section&auto=1"); exit; }

// 4. LOAD LOG AUDIO
$played_audios = [];
if ($section == 'listening') {
    $q_log = mysqli_query($koneksi, "SELECT kelompok_soal_id FROM log_audio_peserta WHERE user_id='$id_user' AND ujian_id='$id_ujian'");
    while($l = mysqli_fetch_assoc($q_log)) { $played_audios[] = $l['kelompok_soal_id']; }
}

// 5. QUERY SOAL & SEED ACAK
// Seed ini penting agar urutan acak konsisten per user
$seed_acak = crc32($id_user . 'modular_v1' . $id_paket_fix . $id_ujian);

$jenis_db = ($section == 'structure') ? "('structure', 'written')" : "('$section')";
$q_soal = "SELECT DISTINCT s.*, 
                  k.id as id_kelompok, k.nama_kelompok, k.audio_file, k.teks_bacaan, k.instruksi as instruksi_group, 
                  j.jawaban_dipilih
           FROM soal s
           LEFT JOIN kelompok_soal k ON s.kelompok_soal_id = k.id
           LEFT JOIN jawaban_peserta j ON (s.id = j.soal_id AND j.sesi_id = {$sesi['id']})
           WHERE s.id_paket = '$id_paket_fix' 
             AND s.jenis_soal IN $jenis_db
           ORDER BY s.nomor_urut ASC, s.id ASC";

$result_soal = mysqli_query($koneksi, $q_soal);
$soal_grouped = [];
$nav_map = [];
$nomor_visual = 1; 

while ($row = mysqli_fetch_assoc($result_soal)) {
    $key = $row['kelompok_soal_id'] ? $row['kelompok_soal_id'] : 'no_group_'.$row['id'];
    $row['nomor_tampil'] = $nomor_visual;
    $row['is_played'] = in_array($row['id_kelompok'], $played_audios);

    $soal_grouped[$key]['info'] = $row;
    $soal_grouped[$key]['items'][] = $row;
    $nav_map[] = ['nomor' => $nomor_visual, 'terjawab' => !empty($row['jawaban_dipilih'])];
    $nomor_visual++;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ujian: <?= ucfirst($section) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* STYLE CSS SAMA SEPERTI SEBELUMNYA */
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f6f9; height: 100vh; overflow: hidden; }
        .top-bar { height: 60px; background: #fff; border-bottom: 1px solid #dee2e6; display: flex; align-items: center; justify-content: space-between; padding: 0 20px; position: fixed; top: 0; width: 100%; z-index: 1030; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .timer-box { background: #0d2141; color: white; padding: 5px 15px; border-radius: 5px; font-weight: 700; font-family: monospace; font-size: 1.2rem; min-width: 110px; text-align: center; }
        .timer-warning { background: #dc3545; animation: pulse 1s infinite; }
        
        .tool-btn { background: #f8f9fa; border: 1px solid #dee2e6; color: #495057; width: 35px; height: 35px; border-radius: 5px; margin-left: 5px; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s; cursor: pointer; }
        .tool-btn:hover { background: #e9ecef; border-color: #adb5bd; }
        .tool-btn.active { background: #0d2141; color: white; border-color: #0d2141; }

        .layout-wrapper { margin-top: 60px; height: calc(100vh - 60px); display: flex; transition: all 0.3s ease; }
        .content-area { flex-grow: 1; height: 100%; display: flex; width: calc(100% - 280px); overflow: hidden; }
        .layout-wrapper.sidebar-closed .content-area { width: 100%; }
        .layout-wrapper.sidebar-closed .nav-sidebar { width: 0; padding: 0; border: none; overflow: hidden; }

        .nav-sidebar { width: 280px; background: #fff; border-left: 1px solid #dee2e6; height: 100%; overflow-y: auto; padding: 20px; flex-shrink: 0; transition: all 0.3s ease; }
        .nav-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
        .btn-nav { width: 100%; aspect-ratio: 1; border: 1px solid #ced4da; background: #fff; font-weight: 600; font-size: 0.9rem; border-radius: 4px; transition: all 0.2s; }
        .btn-nav.answered { background: #198754; color: white; border-color: #198754; }
        .btn-nav.active-soal { border: 2px solid #0d2141; transform: scale(1.1); }

        .soal-card { background: #fff; border: 1px solid #e9ecef; border-radius: 12px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); scroll-margin-top: 10px; transition: font-size 0.2s; }
        .soal-card img, .reading-text-col img { max-width: 100% !important; height: auto !important; border-radius: 5px; cursor: zoom-in; display: block; margin: 10px 0; }
        .nomor-badge { background: #0d2141; color: white; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-weight: bold; margin-bottom: 15px; }
        
        .option-label { display: block; padding: 12px 15px; border: 1px solid #dee2e6; border-radius: 8px; margin-bottom: 10px; cursor: pointer; position: relative; transition: all 0.2s; }
        .option-label:hover { background-color: #f8f9fa; }
        .form-check-input:checked + .option-label { background: #e3f2fd; border-color: #0d6efd; color: #0d2141; font-weight: 600; }
        .form-check-input:checked + .option-label::before { background: #0d6efd; color: white; }
        .option-label::before { content: attr(data-key); display: inline-block; width: 25px; height: 25px; background: #e9ecef; color: #495057; text-align: center; line-height: 25px; border-radius: 50%; margin-right: 10px; font-weight: bold; font-size: 0.8rem; }
        .form-check-input { display: none; }
        
        .instruksi-reading-box { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 15px; border-radius: 8px; margin-bottom: 25px; font-size: 0.95rem; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .custom-audio-player { background: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; border-radius: 10px; margin-bottom: 15px; display: flex; align-items: center; gap: 15px; }
        .player-controls { display: flex; align-items: center; gap: 10px; flex-grow: 1; }
        .btn-play-audio { width: 50px; height: 50px; border-radius: 50%; background: #0f766e; color: white; border: none; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; cursor: pointer; transition: all 0.2s; flex-shrink: 0; }
        .btn-play-audio:hover { background: #115e59; transform: scale(1.05); }
        .btn-play-audio:disabled { background: #cbd5e1; cursor: not-allowed; transform: none; }
        .progress-container { flex-grow: 1; height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; position: relative; }
        .progress-fill { height: 100%; background: #0f766e; width: 0%; transition: width 0.2s linear; pointer-events: none; }
        .audio-status-text { font-size: 0.8rem; font-weight: 600; color: #64748b; min-width: 60px; text-align: right; }
        .hidden-audio { display: none; }
        .audio-expired { background: #ffebeb; border-color: #ffcccc; color: #d63384; padding: 15px; border-radius: 8px; font-weight: bold; text-align: center; margin-bottom: 20px; }
        #status-tr { font-size: 0.85rem; font-weight: 600; color: #6c757d; margin-right: 15px; }
        .st-saving { color: #fd7e14; } .st-saved { color: #198754; } .st-error { color: #dc3545; }
        .reading-text-col { width: 50%; height: 100%; overflow-y: auto; background: white; padding: 25px; border-right: 5px solid #e9ecef; }
        .reading-soal-col { width: 50%; height: 100%; overflow-y: auto; padding: 25px; }
        .full-soal-col { width: 100%; max-width: 900px; margin: 0 auto; height: 100%; overflow-y: auto; padding: 30px; }
        
        #imgModal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.95); z-index: 2000; display: none; }
        #zoomedImg { max-width: 90%; max-height: 85%; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); }
        .close-zoom { position: fixed; top: 20px; right: 30px; font-size: 40px; color: white; cursor: pointer; z-index: 2001; }
    </style>
</head>
<body oncontextmenu="return false;">

    <form action="simpan_ujian.php" method="POST" id="formUjian">
    <input type="hidden" name="modul" value="<?= $section ?>">

    <div class="top-bar">
        <div class="d-flex align-items-center">
            <div class="fw-bold text-dark fs-5 me-4"><span class="badge bg-primary me-2"><?= strtoupper($section) ?></span></div>
            <div class="btn-group shadow-sm me-3">
                <button type="button" class="tool-btn" onclick="resizeText(-1)"><i class="fa-solid fa-minus"></i></button>
                <button type="button" class="tool-btn" style="width:auto; padding:0 10px; font-weight:bold;">A</button>
                <button type="button" class="tool-btn" onclick="resizeText(1)"><i class="fa-solid fa-plus"></i></button>
            </div>
            <span id="status-tr"><i class="fa-solid fa-cloud"></i> Ready</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div id="timer" class="timer-box shadow-sm">00:00:00</div>
            <button type="button" class="tool-btn shadow-sm active" id="btnToggleNav" onclick="toggleNav()"><i class="fa-solid fa-list-ol"></i></button>
            <button type="button" onclick="finishExam()" class="btn btn-success px-4 rounded-pill fw-bold shadow-sm">SELESAI</button>
        </div>
    </div>

    <div class="layout-wrapper" id="layoutWrapper">
        <div class="content-area" id="contentArea">
            
            <?php if($section == 'reading'): ?>
                <div class="reading-text-col custom-scroll">
                    <?php 
                    $passage_count = 1;
                    foreach($soal_grouped as $group) {
                        // Tampilkan instruksi group di kolom kiri (Reading Only)
                        if(!empty($group['info']['instruksi_group'])) {
                            echo '<div class="instruksi-reading-box">';
                            echo '<h6 class="fw-bold text-uppercase mb-2" style="font-size:0.85rem; letter-spacing:1px;"><i class="fa-solid fa-circle-exclamation me-2"></i>Instruksi:</h6>';
                            echo '<div>'.nl2br($group['info']['instruksi_group']).'</div>';
                            echo '</div>';
                        }

                        if(!empty($group['info']['teks_bacaan'])) {
                            echo "<div class='card mb-5 border-0 shadow-sm'>";
                            echo "<div class='card-header bg-dark text-white d-flex justify-content-between align-items-center py-2'>";
                            echo "<span class='fw-bold small text-uppercase'>Passage $passage_count</span>";
                            echo "</div>";
                            echo "<div class='card-body'>";
                            echo "<div class='reading-content'>{$group['info']['teks_bacaan']}</div>";
                            echo "</div></div>";
                            $passage_count++;
                        }
                    }
                    ?>
                    <div style="height: 100px;"></div>
                </div>

                <div class="reading-soal-col custom-scroll">
                    <?php 
                    foreach($soal_grouped as $group) {
                        foreach ($group['items'] as $soal) {
                            // Panggil fungsi render dari file func_render_soal.php
                            // Param: $soal, $is_listening (false), $seed_global
                            renderItemSoal($soal, false, $seed_acak);
                        }
                    } 
                    ?>
                    <div style="height: 100px;"></div>
                </div>

            <?php else: ?>
                <div class="full-soal-col custom-scroll">
                    <?php 
                    // Panggil fungsi render full (termasuk audio & instruksi listening)
                    renderSoalFull($soal_grouped, ($section == 'listening'), $seed_acak); 
                    ?>
                    <div style="height: 100px;"></div>
                </div>
            <?php endif; ?>

        </div>

        <div class="nav-sidebar custom-scroll">
            <h6 class="fw-bold mb-3 border-bottom pb-2">Navigasi Soal</h6>
            <div class="nav-grid">
                <?php foreach($nav_map as $nav): ?>
                    <button type="button" id="btn-nav-<?= $nav['nomor'] ?>" class="btn-nav <?= $nav['terjawab']?'answered':'' ?>" onclick="scrollToSoal(<?= $nav['nomor'] ?>)"><?= $nav['nomor'] ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    </form>

    <div id="imgModal"><div class="close-zoom" onclick="closeZoom()">&times;</div><img id="zoomedImg"></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const TR_KEY = 'ctefl_tr_<?= $id_user ?>_<?= $id_ujian ?>_<?= $section ?>';
        let activeAudioId = null;

        // --- JS LOGIC SAMA DENGAN SEBELUMNYA ---
        $(document).ready(function() {
            const localData = JSON.parse(localStorage.getItem(TR_KEY) || '{}');
            for (const [sid, ans] of Object.entries(localData)) {
                const radio = $(`input[name="jawaban[${sid}]"][value="${ans}"]`);
                if(radio.length > 0 && !radio.is(':checked')) {
                    radio.prop('checked', true);
                    $('#btn-nav-' + radio.closest('.soal-card').data('nomor')).addClass('answered');
                    sendData(sid, ans);
                }
            }
        });

        function sendData(sid, ans) {
            $('#status-tr').html('<i class="fa-solid fa-spinner fa-spin"></i> Saving...').removeClass('st-saved st-error').addClass('st-saving');
            const fd = new FormData();
            fd.append('sesi_id', '<?= $sesi['id'] ?>');
            fd.append('soal_id', sid);
            fd.append('jawaban', ans);
            
            fetch('api_autosave.php', { method: 'POST', body: fd, keepalive: true })
             .then(r => r.json())
             .then(data => {
                 if(data.status === 'success') $('#status-tr').html('<i class="fa-solid fa-check"></i> Saved').removeClass('st-saving st-error').addClass('st-saved');
                 else $('#status-tr').html('DB Error').addClass('st-error');
             })
             .catch(() => $('#status-tr').html('Offline').addClass('st-error'));
        }

        $('.save-answer').change(function() {
            const nmr = $(this).closest('.soal-card').data('nomor');
            $('#btn-nav-' + nmr).addClass('answered');
            const sid = $(this).attr('name').match(/\[(.*?)\]/)[1];
            const ans = $(this).val();
            
            let currentData = JSON.parse(localStorage.getItem(TR_KEY) || '{}');
            currentData[sid] = ans;
            localStorage.setItem(TR_KEY, JSON.stringify(currentData));
            
            sendData(sid, ans);
        });

        function playCustomAudio(id) {
            if (activeAudioId && activeAudioId !== id) {
                const prev = document.getElementById('audio_' + activeAudioId);
                if (prev && !prev.paused && !prev.ended) { Swal.fire({icon:'warning', title:'Satu Audio Saja', text:'Selesaikan audio sebelumnya.', timer:2000, showConfirmButton:false}); return; }
            }
            activeAudioId = id;
            var aud = document.getElementById('audio_'+id);
            var btn = document.getElementById('btn_'+id);
            $('.btn-play-audio').not(btn).prop('disabled', true).css('opacity', 0.5);

            var lastTime = localStorage.getItem('audio_pos_' + id);
            if(lastTime) aud.currentTime = parseFloat(lastTime);

            aud.play();
            btn.innerHTML = '<i class="fa-solid fa-pause"></i>';
            btn.onclick = function() { aud.pause(); btn.innerHTML = '<i class="fa-solid fa-play"></i>'; btn.onclick = function() { playCustomAudio(id); }; }; 

            aud.ontimeupdate = function() {
                localStorage.setItem('audio_pos_' + id, aud.currentTime);
                if(aud.duration) {
                    document.getElementById('prog_'+id).style.width = (aud.currentTime/aud.duration)*100 + "%";
                    let m=Math.floor(aud.currentTime/60), s=Math.floor(aud.currentTime%60);
                    document.getElementById('time_'+id).innerText = (m<10?"0"+m:m)+":"+(s<10?"0"+s:s);
                }
            };

            aud.onended = function() {
                $.post('set_audio_selesai.php', { kelompok_id: id });
                localStorage.removeItem('audio_pos_' + id);
                $('#wrap_'+id).html('<div class="audio-expired"><i class="fa-solid fa-check"></i> Audio Selesai</div>');
                $('.btn-play-audio').prop('disabled', false).css('opacity', 1);
            };
        }

        function toggleNav() { document.getElementById('layoutWrapper').classList.toggle('sidebar-closed'); document.getElementById('btnToggleNav').classList.toggle('active'); }
        
        let currentFontSize = 16;
        function resizeText(amount) {
            currentFontSize += amount;
            if (currentFontSize < 12) currentFontSize = 12;
            if (currentFontSize > 24) currentFontSize = 24;
            document.getElementById('contentArea').style.fontSize = currentFontSize + 'px';
            $('.soal-card, .reading-text-col, .instruksi-reading-box').css('font-size', currentFontSize + 'px');
        }

        let timeLeft = <?= $sisa_detik ?>; 
        function updateTimer() {
            if (timeLeft <= 0) {
                document.getElementById("timer").innerText = "00:00:00";
                localStorage.removeItem(TR_KEY); $('#formUjian').submit(); return;
            }
            const h = Math.floor(timeLeft/3600), m = Math.floor((timeLeft%3600)/60), s = timeLeft%60;
            document.getElementById("timer").innerText = (h<10?"0"+h:h)+":"+(m<10?"0"+m:m)+":"+(s<10?"0"+s:s);
            if(timeLeft<=300) document.getElementById("timer").classList.add("timer-warning");
            timeLeft--;
        }
        setInterval(updateTimer, 1000);

        function scrollToSoal(n) { document.getElementById('soal_'+n).scrollIntoView({behavior:'smooth', block:'center'}); }
        function finishExam() { 
            Swal.fire({title:'Selesai?', text:'Yakin semua sudah terisi?', icon:'question', showCancelButton:true, confirmButtonText:'Ya, Kirim'}).then((r)=>{ if(r.isConfirmed) { localStorage.removeItem(TR_KEY); $('#formUjian').submit(); } }); 
        }

        const modal = document.getElementById('imgModal'), imgEl = document.getElementById('zoomedImg');
        document.addEventListener('click', e => { if(e.target.tagName==='IMG' && e.target.closest('.content-area')) { modal.style.display='block'; imgEl.src=e.target.src; } });
        function closeZoom() { modal.style.display='none'; }
    </script>
</body>
</html>