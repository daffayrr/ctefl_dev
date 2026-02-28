<?php
// siswa/func_render_soal.php

/**
 * Fungsi untuk merender satu butir soal beserta opsinya.
 * * @param array   $soal         Data soal dari database (id, pertanyaan, opsi_a, dll)
 * @param boolean $is_listening Jika TRUE, jawaban TIDAK AKAN diacak.
 * @param int     $seed_global  Angka unik per user untuk mengunci posisi acak (agar tidak berubah saat refresh).
 */
function renderItemSoal($soal, $is_listening = false, $seed_global = 0) {
    $nomor = isset($soal['nomor_tampil']) ? $soal['nomor_tampil'] : $soal['nomor_urut']; 
    $id = $soal['id']; 
    $ans = $soal['jawaban_dipilih'];
    
    echo '<div class="soal-card" id="soal_'.$nomor.'" data-nomor="'.$nomor.'"><div class="d-flex"><div class="nomor-badge flex-shrink-0 me-3">'.$nomor.'</div><div class="flex-grow-1">';
    
    // Instruksi Spesifik Per Soal (Jika ada)
    if(!empty($soal['instruksi'])) {
        echo '<div class="alert alert-warning py-1 px-2 small mb-2 border-0 fw-bold" style="color:#856404; background:#fff3cd"><i class="fa-solid fa-circle-info me-1"></i> '.$soal['instruksi'].'</div>';
    }
    
    // Pertanyaan (Tanpa Bold agar nyaman dibaca di Reading)
    if(!empty($soal['pertanyaan'])) {
        echo '<div class="mb-2" style="font-weight: 500;">'.$soal['pertanyaan'].'</div>';
    } else {
        echo '<div class="mb-2 text-muted small">(Listen carefully)</div>';
    }
    
    // Gambar
    if(!empty($soal['gambar'])) echo '<img src="../assets/img/soal/'.$soal['gambar'].'" style="max-height:200px">';

    // 1. SIAPKAN DATA OPSI
    $opsi = [ 
        ['key'=>'A', 'val'=>$soal['opsi_a']], 
        ['key'=>'B', 'val'=>$soal['opsi_b']], 
        ['key'=>'C', 'val'=>$soal['opsi_c']], 
        ['key'=>'D', 'val'=>$soal['opsi_d']] 
    ];
    
    // 2. LOGIKA ACAK JAWABAN (PURE SHUFFLE)
    // Hapus 'srand' agar setiap refresh posisi berubah
    if (!$is_listening) {
        shuffle($opsi); 
    }
    
    echo '<div class="row g-2">';
    $visual_labels = ['A', 'B', 'C', 'D']; // Label yang tampil di layar selalu urut
    
    foreach($opsi as $i => $o) {
        $real_key = $o['key']; // Kunci Jawaban Asli (A/B/C/D di database)
        $text_val = $o['val']; // Teks Jawaban
        $vis_lbl  = $visual_labels[$i]; // Label Visual (A/B/C/D di layar)

        $chk = ($ans == $real_key) ? 'checked' : '';
        
        echo '<div class="col-md-6">
                <input type="radio" class="form-check-input save-answer" name="jawaban['.$id.']" id="opt_'.$id.'_'.$i.'" value="'.$real_key.'" '.$chk.'>
                <label class="option-label w-100" for="opt_'.$id.'_'.$i.'" data-key="'.$vis_lbl.'">'.$text_val.'</label>
              </div>';
    }
    echo '</div></div></div></div>';
}

/**
 * Fungsi untuk merender grup soal (digunakan di Listening & Structure).
 * Menangani Audio Player & Instruksi Kelompok.
 */
function renderSoalFull($grouped_data, $is_listening = false, $seed_global = 0) {
    foreach ($grouped_data as $group) {
        
        // 1. RENDER AUDIO (Jika ada)
        if (!empty($group['info']['audio_file'])) {
            $kid = $group['info']['id_kelompok'];
            
            // Cek apakah audio sudah pernah diputar (Logika 1x Play)
            if ($group['info']['is_played']) {
                echo '<div class="audio-expired"><i class="fa-solid fa-ban me-2"></i> Audio Selesai (1x Play Only)</div>';
            } else {
                // Tampilkan Custom Player
                echo '<div class="custom-audio-player" id="wrap_'.$kid.'">
                        <button type="button" id="btn_'.$kid.'" class="btn-play-audio" onclick="playCustomAudio(\''.$kid.'\')"><i class="fa-solid fa-play"></i></button>
                        <div class="player-controls">
                            <div class="audio-status-text">
                                <span>Audio Playback</span>
                                <span id="time_'.$kid.'">00:00</span>
                            </div>
                            <div class="progress-container"><div id="prog_'.$kid.'" class="progress-fill"></div></div>
                        </div>
                        <audio id="audio_'.$kid.'" data-id="'.$kid.'" class="hidden-audio"><source src="../assets/audio/'.$group['info']['audio_file'].'" type="audio/mpeg"></audio>
                      </div>';
            }
        }
        
        // 2. RENDER INSTRUKSI KELOMPOK (Dari Database)
        if (!empty($group['info']['instruksi_group'])) {
             echo '<div class="alert alert-info py-2 px-3 mb-3 small" style="border-left: 4px solid #0dcaf0;">'.nl2br($group['info']['instruksi_group']).'</div>';
        }

        // 3. RENDER BUTIR SOAL
        foreach ($group['items'] as $soal) {
            renderItemSoal($soal, $is_listening, $seed_global);
        }
    }
}
?>