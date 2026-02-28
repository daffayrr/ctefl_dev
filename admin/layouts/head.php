<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CTEFL</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* 2. DEFINISI VARIABEL WARNA */
        :root {
            --sidebar-width: 260px;
            --header-height: 70px;
            --footer-height: 60px; /* Tinggi Footer Tetap */

            /* Light Mode */
            --primary-navy: #0d2141; 
            --active-blue: #e3f2fd;
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --bg-sidebar: #ffffff;
            --text-main: #343a40;
            --text-muted: #6c757d;
            --border-color: #e9ecef;
            --input-bg: #ffffff;
            --input-border: #dee2e6;
            --table-hover: #f8f9fa;
            --shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        /* Dark Mode */
        [data-theme="dark"] {
            --primary-navy: #4e89e8;
            --bg-body: #121212;
            --bg-card: #1e1e1e;
            --bg-sidebar: #1e1e1e;
            --text-main: #e0e0e0;
            --text-muted: #a0a0a0;
            --border-color: #333333;
            --input-bg: #2c2c2c;
            --input-border: #444444;
            --table-hover: #2c2c2c;
            --shadow: 0 4px 6px rgba(0,0,0,0.3);
        }

        /* 3. GLOBAL RESET */
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-body); 
            color: var(--text-main);
            font-size: 0.9rem;
            transition: background-color 0.3s, color 0.3s;
            overflow-x: hidden;
        }
        a { text-decoration: none; }

        /* 4. LAYOUT SIDEBAR (FIXED LEFT - LAYER TERTINGGI) */
        .sidebar { 
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0; 
            left: 0;
            background-color: var(--bg-sidebar); 
            border-right: 1px solid var(--border-color); 
            z-index: 1040; /* Paling Atas */
            padding: 20px 15px;
            display: flex; flex-direction: column;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .sidebar-brand { font-weight: 800; font-size: 1.25rem; color: var(--primary-navy); margin-bottom: 30px; padding-left: 10px; display: flex; align-items: center; gap: 10px; }
        .nav-link { color: var(--text-muted); font-weight: 500; padding: 12px 15px; margin-bottom: 5px; border-radius: 8px; transition: all 0.2s; display: flex; align-items: center; }
        .nav-link i { margin-right: 10px; width: 20px; text-align: center; }
        .nav-link:hover { background-color: var(--table-hover); color: var(--primary-navy); }
        .nav-link.active { background-color: #0d2141; color: white !important; box-shadow: 0 4px 6px rgba(13, 33, 65, 0.2); }

        /* 5. LAYOUT HEADER (FIXED TOP - SEBELAH KANAN SIDEBAR) */
        .top-header { 
            position: fixed;
            top: 0;
            left: var(--sidebar-width); 
            width: calc(100% - var(--sidebar-width)); 
            height: var(--header-height);
            background-color: var(--bg-card); 
            border-bottom: 1px solid var(--border-color); 
            display: flex; align-items: center; justify-content: space-between; padding: 0 30px;
            z-index: 1030; /* Di bawah Sidebar */
            transition: left 0.3s, width 0.3s;
        }

        /* 6. LAYOUT FOOTER (FIXED BOTTOM - SEBELAH KANAN SIDEBAR) */
        .app-footer {
            position: fixed;
            bottom: 0;
            left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            height: var(--footer-height);
            background-color: var(--bg-card);
            border-top: 1px solid var(--border-color);
            display: flex; align-items: center; justify-content: center;
            z-index: 1030; /* Setara Header */
            color: var(--text-muted);
            font-size: 0.85rem;
            transition: left 0.3s, width 0.3s;
        }

        /* 7. MAIN CONTENT (WRAPPER) */
        .main-content {
            margin-top: var(--header-height); 
            margin-left: var(--sidebar-width); 
            padding: 30px; 
            min-height: calc(100vh - var(--header-height));
            padding-bottom: calc(var(--footer-height) + 30px); /* Ruang agar tidak tertutup footer */
            transition: margin-left 0.3s;
        }

        /* 8. KOMPONEN UI */
        .card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: var(--shadow); }
        .card-header { background-color: var(--bg-card); border-bottom: 1px solid var(--border-color); color: var(--text-main); }
        .card-footer { background-color: var(--bg-card); border-top: 1px solid var(--border-color); }
        
        .form-control, .form-select { background-color: var(--input-bg); border-color: var(--input-border); color: var(--text-main); }
        .form-control:focus, .form-select:focus { background-color: var(--input-bg); color: var(--text-main); border-color: var(--primary-navy); }
        
        .table { color: var(--text-main); }
        .table thead th { background-color: var(--table-hover); color: var(--text-main); border-bottom: 2px solid var(--border-color); }
        .table td { border-bottom: 1px solid var(--border-color); }
        .table-hover tbody tr:hover { background-color: var(--table-hover); color: var(--text-main); }

        .btn-navy { background-color: #0d2141; color: white; }
        .btn-navy:hover { background-color: #1a3a6c; color: white; }
        
        .btn-quick { background-color: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-main); padding: 15px; border-radius: 8px; text-align: left; transition: all 0.2s ease; display: block; font-weight: 500; }
        .btn-quick:hover { border-color: var(--primary-navy); background-color: var(--table-hover); color: var(--primary-navy); transform: translateX(5px); }

        .card-stat { background-color: var(--bg-card); border: none; border-radius: 10px; box-shadow: var(--shadow); height: 100%; transition: transform 0.2s; }
        .card-stat:hover { transform: translateY(-3px); }
        .icon-box { width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }

        /* Helpers */
        .text-dark { color: var(--text-main) !important; }
        .bg-white { background-color: var(--bg-card) !important; }
        .bg-light { background-color: var(--table-hover) !important; }
        .text-muted { color: var(--text-muted) !important; }

        /* 9. MOBILE RESPONSIVE */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            
            /* Header & Footer & Content jadi Full Width */
            .top-header { left: 0; width: 100%; }
            .app-footer { left: 0; width: 100%; }
            .main-content { margin-left: 0; }
            
            /* Sidebar Muncul */
            .sidebar.show { transform: translateX(0); box-shadow: 0 0 15px rgba(0,0,0,0.5); }
        }
    </style>

    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
</head>
<body>