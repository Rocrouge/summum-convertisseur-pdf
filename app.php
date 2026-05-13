<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['summum_auth']) || $_SESSION['summum_auth'] !== true) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SUMMUM — Convertisseur PDF</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- PDF.js -->
    <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js"></script>
    <!-- JSZip -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

    <style>
        /* ─── Design Tokens ─────────────────────────────────────── */
        :root {
            --c-accent:        #E8571A;
            --c-accent-hover:  #C94A12;
            --c-accent-light:  rgba(232, 87, 26, 0.07);
            --c-accent-glow:   rgba(232, 87, 26, 0.22);
            --c-primary:       #2C2C2C;
            --c-muted:         #8A8A85;
            --c-muted-light:   #B5B5B0;
            --c-bg:            #F7F7F5;
            --c-surface:       #FFFFFF;
            --c-border:        #E4E4E0;
            --c-border-hover:  #D0D0CA;
            --c-success:       #1D7A4F;
            --c-success-bg:    #EDF7F2;
            --c-error:         #B83225;
            --c-error-bg:      #FEF0EE;

            --shadow-sm:  0 1px 4px rgba(0,0,0,0.07);
            --shadow-md:  0 4px 20px rgba(0,0,0,0.08);
            --shadow-lg:  0 12px 48px rgba(0,0,0,0.10);
            --shadow-card: 0 2px 8px rgba(0,0,0,0.06);

            --radius-sm:  6px;
            --radius-md:  12px;
            --radius-lg:  20px;

            --transition: 0.2s ease;
            --header-h:   68px;
        }

        /* ─── Reset & Base ──────────────────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Raleway', sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: var(--c-primary);
            background: var(--c-bg);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        /* Geometric background */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(var(--c-border) 1px, transparent 1px),
                linear-gradient(90deg, var(--c-border) 1px, transparent 1px);
            background-size: 48px 48px;
            opacity: 0.35;
            pointer-events: none;
            z-index: 0;
        }

        /* ─── Header ────────────────────────────────────────────── */
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            height: var(--header-h);
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--c-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
        }

        .logo {
            height: 36px;
            width: auto;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .badge-tool {
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--c-accent);
            background: var(--c-accent-light);
            border: 1px solid rgba(232,87,26,0.20);
            border-radius: 20px;
            padding: 4px 12px;
        }

        .btn-logout {
            display: flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--c-muted);
            background: none;
            border: none;
            cursor: pointer;
            letter-spacing: 0.03em;
            padding: 8px 4px;
            border-radius: var(--radius-sm);
            transition: color var(--transition);
            text-decoration: none;
        }
        .btn-logout:hover { color: var(--c-primary); }
        .btn-logout:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 2px; }

        /* ─── Main Layout ───────────────────────────────────────── */
        .main {
            position: relative;
            z-index: 1;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 48px 24px 64px;
        }

        .content {
            width: 100%;
            max-width: 780px;
        }

        /* ─── Hero Text ─────────────────────────────────────────── */
        .hero {
            text-align: center;
            margin-bottom: 36px;
        }

        .hero-title {
            font-size: clamp(26px, 4vw, 34px);
            font-weight: 300;
            letter-spacing: -0.01em;
            color: var(--c-primary);
            line-height: 1.25;
            margin-bottom: 10px;
        }

        .hero-title strong {
            font-weight: 600;
            color: var(--c-accent);
        }

        .hero-sub {
            font-size: 14.5px;
            font-weight: 400;
            color: var(--c-muted);
            letter-spacing: 0.01em;
        }

        /* ─── Card ──────────────────────────────────────────────── */
        .card {
            background: var(--c-surface);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        /* ─── State: IDLE ───────────────────────────────────────── */
        #state-idle { display: flex; flex-direction: column; }

        .drop-zone {
            position: relative;
            margin: 32px;
            border: 2px dashed var(--c-border);
            border-radius: var(--radius-md);
            padding: 52px 32px;
            text-align: center;
            cursor: pointer;
            transition:
                border-color var(--transition),
                background var(--transition),
                transform 0.15s ease;
            outline: none;
        }

        .drop-zone:hover,
        .drop-zone:focus-visible {
            border-color: var(--c-accent);
            background: var(--c-accent-light);
        }

        .drop-zone.drag-over {
            border-color: var(--c-accent);
            background: var(--c-accent-light);
            transform: scale(1.01);
        }

        .drop-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 20px;
            color: var(--c-accent);
            opacity: 0.85;
            transition: transform 0.2s ease, opacity 0.2s;
        }
        .drop-zone:hover .drop-icon,
        .drop-zone.drag-over .drop-icon {
            transform: translateY(-4px);
            opacity: 1;
        }

        .drop-title {
            font-size: 17px;
            font-weight: 500;
            color: var(--c-primary);
            margin-bottom: 6px;
        }

        .drop-sub {
            font-size: 13.5px;
            color: var(--c-muted);
            margin-bottom: 24px;
        }

        .drop-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 auto 24px;
            max-width: 200px;
            color: var(--c-muted-light);
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        .drop-divider::before,
        .drop-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--c-border);
        }

        .btn-browse {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 24px;
            border: 1.5px solid var(--c-accent);
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--c-accent);
            background: transparent;
            cursor: pointer;
            transition: background var(--transition), color var(--transition), box-shadow var(--transition);
        }
        .btn-browse:hover {
            background: var(--c-accent);
            color: #fff;
            box-shadow: 0 4px 16px var(--c-accent-glow);
        }
        .btn-browse:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 3px; }

        .drop-hint {
            margin-top: 20px;
            font-size: 12px;
            color: var(--c-muted-light);
            letter-spacing: 0.02em;
        }
        .drop-hint span {
            display: inline-block;
            background: var(--c-bg);
            border: 1px solid var(--c-border);
            border-radius: 4px;
            padding: 2px 7px;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: var(--c-muted);
            margin: 0 2px;
        }

        .format-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 18px 32px;
            border-top: 1px solid var(--c-border);
        }

        .format-label {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            color: var(--c-muted);
        }

        .format-pills {
            display: flex;
            gap: 6px;
            background: var(--c-bg);
            border: 1.5px solid var(--c-border);
            border-radius: 8px;
            padding: 4px;
        }

        .format-pill {
            padding: 6px 18px;
            border-radius: 6px;
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.06em;
            color: var(--c-muted);
            cursor: pointer;
            transition: background var(--transition), color var(--transition), box-shadow var(--transition);
        }
        .format-pill:hover { color: var(--c-primary); }
        .format-pill.active {
            background: var(--c-accent);
            color: #fff;
            box-shadow: 0 2px 8px var(--c-accent-glow);
        }
        .format-pill:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 2px; }

        .format-hint {
            font-size: 11.5px;
            color: var(--c-muted-light);
        }

        .idle-footer {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            padding: 16px 32px;
            border-top: 1px solid var(--c-border);
            background: #FAFAF8;
        }

        .idle-stat {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--c-muted);
        }
        .idle-stat svg { color: var(--c-accent); opacity: 0.8; flex-shrink: 0; }

        /* ─── State: CONVERTING ─────────────────────────────────── */
        #state-converting { display: none; }

        .converting-inner {
            padding: 52px 44px;
            text-align: center;
        }

        .spinner-wrap {
            width: 64px;
            height: 64px;
            margin: 0 auto 28px;
            position: relative;
        }

        .spinner-ring {
            width: 64px;
            height: 64px;
            border: 3px solid var(--c-border);
            border-top-color: var(--c-accent);
            border-radius: 50%;
            animation: spin 0.85s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .converting-title {
            font-size: 18px;
            font-weight: 500;
            color: var(--c-primary);
            margin-bottom: 8px;
        }

        #progress-text {
            font-size: 13.5px;
            color: var(--c-muted);
            margin-bottom: 28px;
            min-height: 22px;
        }

        .progress-track {
            background: var(--c-border);
            border-radius: 99px;
            height: 6px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        #progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--c-accent), #F07540);
            border-radius: 99px;
            width: 0%;
            transition: width 0.35s ease;
        }

        #progress-pct {
            font-size: 12px;
            font-weight: 600;
            color: var(--c-accent);
            text-align: right;
        }

        .converting-footer {
            padding: 20px 44px;
            border-top: 1px solid var(--c-border);
            background: #FAFAF8;
        }

        .converting-file {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: var(--c-muted);
        }
        .converting-file svg { flex-shrink: 0; color: var(--c-accent); }
        #converting-filename {
            font-weight: 500;
            color: var(--c-primary);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ─── State: DONE ───────────────────────────────────────── */
        #state-done { display: none; }

        .done-header {
            padding: 28px 36px 24px;
            border-bottom: 1px solid var(--c-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
        }

        .done-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .success-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--c-success-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .success-badge svg { color: var(--c-success); }

        .done-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--c-success);
            margin-bottom: 3px;
        }

        #done-count {
            font-size: 15px;
            font-weight: 500;
            color: var(--c-primary);
        }

        .done-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-download {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 13px 28px;
            background: var(--c-accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background var(--transition), box-shadow var(--transition), transform 0.1s;
            white-space: nowrap;
        }
        .btn-download:hover {
            background: var(--c-accent-hover);
            box-shadow: 0 6px 20px var(--c-accent-glow);
        }
        .btn-download:active { transform: scale(0.98); }
        .btn-download:disabled {
            opacity: 0.65;
            cursor: wait;
            box-shadow: none;
        }
        .btn-download:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 3px; }

        .btn-reset {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 13px 18px;
            background: transparent;
            color: var(--c-muted);
            border: 1.5px solid var(--c-border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: border-color var(--transition), color var(--transition), background var(--transition);
            white-space: nowrap;
        }
        .btn-reset:hover {
            border-color: var(--c-border-hover);
            color: var(--c-primary);
            background: var(--c-bg);
        }
        .btn-reset:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 3px; }

        /* ─── Thumbnail Grid ────────────────────────────────────── */
        #thumbnails {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 16px;
            padding: 28px 32px;
        }

        .thumb-card {
            background: var(--c-bg);
            border-radius: var(--radius-sm);
            overflow: hidden;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--c-border);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            animation: fadeIn 0.3s ease both;
        }
        .thumb-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .thumb-img-wrap {
            position: relative;
            width: 100%;
            aspect-ratio: 210 / 297;
            overflow: hidden;
            background: #F0F0EE;
        }

        .thumb-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .thumb-badge {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(44, 44, 44, 0.75);
            backdrop-filter: blur(4px);
            color: #fff;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.06em;
            padding: 3px 8px;
            border-radius: 20px;
        }

        .thumb-name {
            padding: 8px 10px;
            font-size: 11px;
            font-weight: 400;
            color: var(--c-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .thumb-group {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0 4px;
            font-size: 12.5px;
            font-weight: 500;
            color: var(--c-primary);
        }
        .thumb-group:not(:first-child) { margin-top: 12px; border-top: 1px solid var(--c-border); padding-top: 20px; }
        .thumb-group-icon { color: var(--c-accent); flex-shrink: 0; }
        .thumb-group-pages {
            margin-left: auto;
            font-size: 11px;
            font-weight: 400;
            color: var(--c-muted);
            background: var(--c-bg);
            border: 1px solid var(--c-border);
            border-radius: 20px;
            padding: 2px 10px;
        }

        /* ─── Error Toast ───────────────────────────────────────── */
        #toast {
            position: fixed;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: #2C2C2C;
            color: #fff;
            font-size: 13.5px;
            font-weight: 400;
            padding: 14px 24px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.20);
            max-width: 420px;
            width: calc(100% - 48px);
            text-align: center;
            z-index: 200;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.3s ease;
            opacity: 0;
        }
        #toast.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }
        #toast.error { background: var(--c-error); }
        #toast.success { background: var(--c-success); }

        /* ─── Footer ────────────────────────────────────────────── */
        .page-footer {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 28px 24px;
            font-size: 12px;
            color: var(--c-muted-light);
            letter-spacing: 0.03em;
        }

        /* ─── Hidden input ──────────────────────────────────────── */
        #file-input { display: none; }

        /* ─── Responsive ────────────────────────────────────────── */
        @media (max-width: 640px) {
            .header { padding: 0 20px; }
            .badge-tool { display: none; }
            .main { padding: 32px 16px 48px; }
            .drop-zone { margin: 20px; padding: 40px 20px; }
            .converting-inner { padding: 40px 24px; }
            .done-header { padding: 20px 20px 18px; }
            #thumbnails { grid-template-columns: repeat(2, 1fr); padding: 20px; gap: 12px; }
            .done-actions { flex-direction: column; align-items: stretch; width: 100%; }
            .btn-download, .btn-reset { justify-content: center; }
            .idle-footer { flex-wrap: wrap; gap: 12px; padding: 16px 20px; }
        }

        @media (max-width: 400px) {
            #thumbnails { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

    <!-- ─── Header ──────────────────────────────────────────────── -->
    <header class="header">
        <img src="SUMMUM-logo-v1.2-jet-806-1.png" alt="SUMMUM Immobilier" class="logo">
        <div class="header-right">
            <span class="badge-tool">Outil interne</span>
            <a href="logout.php" class="btn-logout" aria-label="Se déconnecter">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Déconnexion
            </a>
        </div>
    </header>

    <!-- ─── Main ─────────────────────────────────────────────────── -->
    <main class="main">
        <div class="content">

            <!-- Hero -->
            <div class="hero">
                <h1 class="hero-title">Convertir un PDF en <strong>JPEG</strong></h1>
                <p class="hero-sub">Optimisé pour Homegate · ImmoScout24 · Acheter-louer.ch — 150 DPI · Qualité 85%</p>
            </div>

            <!-- Conversion Card -->
            <div class="card" id="conversion-card">

                <!-- STATE: IDLE -->
                <div id="state-idle">
                    <div
                        class="drop-zone"
                        id="drop-zone"
                        role="button"
                        tabindex="0"
                        aria-label="Zone de dépôt pour fichier PDF"
                        onclick="document.getElementById('file-input').click()"
                        onkeydown="if(event.key==='Enter'||event.key===' ')document.getElementById('file-input').click()"
                    >
                        <!-- Cloud Upload Icon -->
                        <svg class="drop-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="16 16 12 12 8 16"/>
                            <line x1="12" y1="12" x2="12" y2="21"/>
                            <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>
                        </svg>

                        <p class="drop-title">Glissez vos PDFs ici</p>
                        <p class="drop-sub">Un ou plusieurs fichiers · Toutes pages converties automatiquement</p>

                        <div class="drop-divider">ou</div>

                        <button
                            type="button"
                            class="btn-browse"
                            onclick="event.stopPropagation(); document.getElementById('file-input').click()"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            Parcourir
                        </button>

                        <p class="drop-hint">
                            <span>PDF</span> uniquement · Sélection multiple autorisée · Traitement local
                        </p>
                    </div>

                    <!-- Format selector -->
                    <div class="format-bar">
                        <span class="format-label">Format de sortie</span>
                        <div class="format-pills" role="group" aria-label="Format de sortie">
                            <button type="button" class="format-pill active" id="pill-jpeg" onclick="setFormat('jpeg')" aria-pressed="true">JPEG</button>
                            <button type="button" class="format-pill" id="pill-png" onclick="setFormat('png')" aria-pressed="false">PNG</button>
                        </div>
                        <span class="format-hint" id="format-hint">Recommandé pour les plateformes</span>
                    </div>

                    <div class="idle-footer">
                        <div class="idle-stat">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            Conversion rapide
                        </div>
                        <div class="idle-stat">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            150 DPI · Qualité 85%
                        </div>
                        <div class="idle-stat">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                            Téléchargement en ZIP
                        </div>
                    </div>
                </div>

                <!-- STATE: CONVERTING -->
                <div id="state-converting">
                    <div class="converting-inner">
                        <div class="spinner-wrap" aria-hidden="true">
                            <div class="spinner-ring"></div>
                        </div>
                        <p class="converting-title">Conversion en cours…</p>
                        <p id="progress-text" role="status" aria-live="polite">Initialisation…</p>
                        <div class="progress-track" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" aria-label="Progression de la conversion">
                            <div id="progress-bar"></div>
                        </div>
                        <p id="progress-pct">0%</p>
                    </div>
                    <div class="converting-footer">
                        <div class="converting-file">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span id="converting-filename"></span>
                        </div>
                    </div>
                </div>

                <!-- STATE: DONE -->
                <div id="state-done">
                    <div class="done-header">
                        <div class="done-info">
                            <div class="success-badge" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <div>
                                <p class="done-label">Conversion réussie</p>
                                <p id="done-count"></p>
                            </div>
                        </div>
                        <div class="done-actions">
                            <button
                                type="button"
                                class="btn-download"
                                id="dl-btn"
                                onclick="downloadZip()"
                                aria-label="Télécharger toutes les pages en ZIP"
                            >
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Télécharger le ZIP
                            </button>
                            <button
                                type="button"
                                class="btn-reset"
                                onclick="resetApp()"
                                aria-label="Convertir un autre fichier PDF"
                            >
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-3.5"/></svg>
                                Nouveau lot
                            </button>
                        </div>
                    </div>

                    <div id="thumbnails" role="list" aria-label="Aperçus des pages converties"></div>
                </div>

            </div>
            <!-- /card -->

        </div>
    </main>

    <!-- ─── Toast ─────────────────────────────────────────────────── -->
    <div id="toast" role="alert" aria-live="assertive"></div>

    <!-- ─── Footer ───────────────────────────────────────────────── -->
    <footer class="page-footer">
        © <?= date('Y') ?> Eric Moreau · SUMMUM Immobilier · Sion, Valais · Outil interne v<?= APP_VERSION ?>
    </footer>

    <!-- ─── Hidden file input ────────────────────────────────────── -->
    <input type="file" id="file-input" accept=".pdf,application/pdf" multiple aria-hidden="true">

    <!-- ─── JavaScript ───────────────────────────────────────────── -->
    <script>
        // ── PDF.js Worker ──────────────────────────────────────────
        pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

        // ── State ──────────────────────────────────────────────────
        // allFiles: [{name, folderName, pages: [{number, blob, url, name}]}]
        let allFiles = [];
        let toastTimer = null;
        let outputFormat = 'jpeg'; // 'jpeg' | 'png'

        // ── DOM refs ───────────────────────────────────────────────
        const dropZone     = document.getElementById('drop-zone');
        const fileInput    = document.getElementById('file-input');
        const progressBar  = document.getElementById('progress-bar');
        const progressText = document.getElementById('progress-text');
        const progressPct  = document.getElementById('progress-pct');
        const progressRole = progressBar.closest('[role="progressbar"]');

        // ── State switcher ─────────────────────────────────────────
        function setState(s) {
            ['idle', 'converting', 'done'].forEach(id => {
                const el = document.getElementById('state-' + id);
                el.style.display = id === s ? (id === 'idle' ? 'flex' : 'block') : 'none';
            });
        }

        // ── Drag & Drop ────────────────────────────────────────────
        ['dragenter', 'dragover'].forEach(evt =>
            dropZone.addEventListener(evt, e => {
                e.preventDefault();
                dropZone.classList.add('drag-over');
            })
        );

        ['dragleave', 'dragend'].forEach(evt =>
            dropZone.addEventListener(evt, () => dropZone.classList.remove('drag-over'))
        );

        dropZone.addEventListener('drop', e => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            if (e.dataTransfer.files.length) processFiles(e.dataTransfer.files);
        });

        fileInput.addEventListener('change', e => {
            if (e.target.files.length) processFiles(e.target.files);
            fileInput.value = '';
        });

        document.addEventListener('dragover', e => e.preventDefault());
        document.addEventListener('drop', e => {
            e.preventDefault();
            if (document.getElementById('state-idle').style.display !== 'none') {
                if (e.dataTransfer.files.length) processFiles(e.dataTransfer.files);
            }
        });

        // ── Files Processor ────────────────────────────────────────
        async function processFiles(fileList) {
            const files = [...fileList].filter(f =>
                f.type.includes('pdf') || f.name.toLowerCase().endsWith('.pdf')
            );

            if (files.length === 0) {
                showToast('Veuillez sélectionner au moins un fichier PDF valide.', 'error');
                return;
            }

            const oversized = files.filter(f => f.size > 200 * 1024 * 1024);
            if (oversized.length > 0) {
                showToast(`"${oversized[0].name}" dépasse 200 Mo. Fichier ignoré.`, 'error');
            }

            const validFiles = files.filter(f => f.size <= 200 * 1024 * 1024);
            if (validFiles.length === 0) return;

            setState('converting');
            allFiles = [];
            document.getElementById('thumbnails').innerHTML = '';

            let totalPagesAll = 0;

            for (let fi = 0; fi < validFiles.length; fi++) {
                const file = validFiles[fi];
                const folderName = file.name
                    .replace(/\.pdf$/i, '')
                    .replace(/[^\w\s\-À-ÿ]/g, '')
                    .trim() || 'document';

                document.getElementById('converting-filename').textContent =
                    validFiles.length > 1
                        ? `Fichier ${fi + 1} / ${validFiles.length} — ${file.name}`
                        : file.name;

                try {
                    const fileEntry = { name: file.name, folderName, pages: [] };
                    await convertPDF(file, folderName, fi, validFiles.length, fileEntry);
                    allFiles.push(fileEntry);
                    totalPagesAll += fileEntry.pages.length;
                } catch (err) {
                    console.error('[SUMMUM Convertisseur]', err);
                    const msg = err.name === 'PasswordException'
                        ? `"${file.name}" est protégé par un mot de passe — ignoré.`
                        : `Erreur sur "${file.name}". Fichier ignoré.`;
                    showToast(msg, 'error');
                }
            }

            if (allFiles.length === 0) { setState('idle'); return; }

            const nFiles = allFiles.length;
            const nPages = totalPagesAll;
            document.getElementById('done-count').textContent =
                (nFiles > 1 ? `${nFiles} fichiers` : `1 fichier`) +
                ` · ${nPages} page${nPages > 1 ? 's' : ''} converties — prêtes pour les plateformes d'annonces`;
            setState('done');
        }

        // ── Core Conversion ────────────────────────────────────────
        async function convertPDF(file, folderName, fileIdx, totalFiles, fileEntry) {
            const buffer = await file.arrayBuffer();
            const pdf = await pdfjsLib.getDocument({ data: buffer }).promise;
            const totalPages = pdf.numPages;

            // Ajouter le header de groupe dans la grille
            addGroupHeader(folderName, totalPages);

            for (let i = 1; i <= totalPages; i++) {
                // Progression globale : (fichiers déjà finis + progression fichier en cours) / total fichiers
                const globalPct = Math.round(
                    ((fileIdx + (i / totalPages)) / totalFiles) * 100
                );
                updateProgress(globalPct, fileIdx + 1, totalFiles, i, totalPages);

                const page = await pdf.getPage(i);
                const scale    = 150 / 72;
                const viewport = page.getViewport({ scale });

                const canvas = document.createElement('canvas');
                canvas.width  = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);

                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;

                const mime = outputFormat === 'png' ? 'image/png' : 'image/jpeg';
                const quality = outputFormat === 'png' ? 1 : 0.85;
                const ext  = outputFormat === 'png' ? 'png' : 'jpg';
                const blob = await canvasToBlob(canvas, mime, quality);
                const url  = URL.createObjectURL(blob);
                const name = `${folderName}-page-${String(i).padStart(2, '0')}.${ext}`;

                fileEntry.pages.push({ number: i, blob, url, name });
                addThumbnail(i, totalPages, url, name);

                canvas.width = 0;
                canvas.height = 0;
            }
        }

        function canvasToBlob(canvas, type, quality) {
            return new Promise(resolve => canvas.toBlob(resolve, type, quality));
        }

        // ── Progress ───────────────────────────────────────────────
        function updateProgress(globalPct, fileIdx, totalFiles, pageIdx, totalPages) {
            progressBar.style.width = globalPct + '%';
            progressRole.setAttribute('aria-valuenow', globalPct);
            progressPct.textContent = globalPct + '%';
            progressText.textContent = totalFiles > 1
                ? `Fichier ${fileIdx}/${totalFiles} · Page ${pageIdx} sur ${totalPages}`
                : `Page ${pageIdx} sur ${totalPages}`;
        }

        // ── Thumbnails ─────────────────────────────────────────────
        function addGroupHeader(folderName, totalPages) {
            if (allFiles.length === 0) return; // Ne pas afficher si un seul fichier
            const grid = document.getElementById('thumbnails');
            const header = document.createElement('div');
            header.className = 'thumb-group';
            header.innerHTML = `
                <svg class="thumb-group-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                ${folderName}
                <span class="thumb-group-pages">${totalPages} page${totalPages > 1 ? 's' : ''}</span>
            `;
            grid.appendChild(header);
        }

        function addThumbnail(num, total, url, name) {
            const grid = document.getElementById('thumbnails');
            const card = document.createElement('div');
            card.className = 'thumb-card';
            card.setAttribute('role', 'listitem');
            card.style.animationDelay = Math.min(num * 40, 300) + 'ms';
            card.innerHTML = `
                <div class="thumb-img-wrap">
                    <img src="${url}" alt="Page ${num}" loading="lazy">
                    <span class="thumb-badge">${num} / ${total}</span>
                </div>
                <p class="thumb-name" title="${name}">${name}</p>
            `;
            grid.appendChild(card);
        }

        // ── ZIP Download ───────────────────────────────────────────
        async function downloadZip() {
            if (allFiles.length === 0) return;
            const btn = document.getElementById('dl-btn');
            btn.disabled = true;
            btn.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-3.5"/></svg>
                Préparation…
            `;

            try {
                const zip = new JSZip();
                const multiFile = allFiles.length > 1;

                allFiles.forEach(f => {
                    const target = multiFile ? zip.folder(f.folderName) : zip;
                    f.pages.forEach(p => target.file(p.name, p.blob));
                });

                const zipBlob = await zip.generateAsync({
                    type: 'blob',
                    compression: 'DEFLATE',
                    compressionOptions: { level: 1 }
                });

                const fmt = outputFormat.toUpperCase();
                const zipName = multiFile
                    ? `SUMMUM-${fmt}-${allFiles.length}-fichiers.zip`
                    : `${allFiles[0].folderName}-${fmt}.zip`;

                const link = document.createElement('a');
                link.href = URL.createObjectURL(zipBlob);
                link.download = zipName;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(link.href);

                showToast('ZIP téléchargé avec succès !', 'success');
            } catch (err) {
                console.error(err);
                showToast('Erreur lors de la création du ZIP. Réessayez.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Télécharger le ZIP
                `;
            }
        }

        // ── Reset ──────────────────────────────────────────────────
        function resetApp() {
            allFiles.forEach(f => f.pages.forEach(p => URL.revokeObjectURL(p.url)));
            allFiles = [];
            document.getElementById('thumbnails').innerHTML = '';
            progressBar.style.width = '0%';
            progressPct.textContent = '0%';
            setState('idle');
        }

        // ── Toast ──────────────────────────────────────────────────
        function showToast(message, type = 'info') {
            const toast = document.getElementById('toast');
            const icon = type === 'error'
                ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>'
                : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';

            toast.className = `show ${type}`;
            toast.innerHTML = icon + message;

            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.className = toast.className.replace('show', '').trim();
            }, 4000);
        }

        // ── Format selector ────────────────────────────────────────
        function setFormat(fmt) {
            outputFormat = fmt;
            document.getElementById('pill-jpeg').classList.toggle('active', fmt === 'jpeg');
            document.getElementById('pill-jpeg').setAttribute('aria-pressed', fmt === 'jpeg');
            document.getElementById('pill-png').classList.toggle('active', fmt === 'png');
            document.getElementById('pill-png').setAttribute('aria-pressed', fmt === 'png');
            document.getElementById('format-hint').textContent = fmt === 'jpeg'
                ? 'Recommandé pour les plateformes'
                : 'Sans perte · Idéal pour plans et documents';
        }

        // ── Init ───────────────────────────────────────────────────
        setState('idle');
    </script>
</body>
</html>
