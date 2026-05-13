<?php
require_once 'config.php';
session_start();

if (isset($_SESSION['summum_auth']) && $_SESSION['summum_auth'] === true) {
    header('Location: app.php');
    exit;
}

$error = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = trim($_POST['password'] ?? '');
    if ($submitted === APP_PASSWORD) {
        $_SESSION['summum_auth'] = true;
        session_regenerate_id(true);
        header('Location: app.php');
        exit;
    }
    $error = true;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SUMMUM — Accès</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --c-accent:       #E8571A;
            --c-accent-hover: #C94A12;
            --c-primary:      #2C2C2C;
            --c-muted:        #8A8A85;
            --c-bg:           #F7F7F5;
            --c-surface:      #FFFFFF;
            --c-border:       #E4E4E0;
            --c-error-bg:     #FEF0EE;
            --c-error-border: #F5BFB3;
            --c-error-text:   #B83225;
            --radius:         12px;
            --shadow:         0 8px 48px rgba(0,0,0,0.10);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Raleway', sans-serif;
            background: var(--c-bg);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* Subtle geometric background motif */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(var(--c-border) 1px, transparent 1px),
                linear-gradient(90deg, var(--c-border) 1px, transparent 1px);
            background-size: 48px 48px;
            opacity: 0.4;
            pointer-events: none;
            z-index: 0;
        }

        .card {
            position: relative;
            z-index: 1;
            background: var(--c-surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 52px 44px 44px;
            width: 100%;
            max-width: 420px;
            text-align: center;
        }

        .logo {
            max-width: 180px;
            height: auto;
            margin-bottom: 28px;
        }

        .accent-bar {
            width: 36px;
            height: 3px;
            background: var(--c-accent);
            border-radius: 2px;
            margin: 0 auto 28px;
        }

        .card-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--c-muted);
            margin-bottom: 28px;
        }

        .error-msg {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--c-error-bg);
            border: 1px solid var(--c-error-border);
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 13.5px;
            font-weight: 400;
            color: var(--c-error-text);
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group { margin-bottom: 18px; text-align: left; }

        label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            color: var(--c-muted);
            margin-bottom: 8px;
        }

        .input-wrap { position: relative; }

        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 14px 48px 14px 16px;
            border: 1.5px solid var(--c-border);
            border-radius: 8px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 400;
            color: var(--c-primary);
            background: #FAFAF8;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        input:focus {
            border-color: var(--c-accent);
            box-shadow: 0 0 0 3px rgba(232, 87, 26, 0.12);
            background: #fff;
        }

        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--c-muted);
            padding: 4px;
            display: flex;
            align-items: center;
            border-radius: 4px;
            transition: color 0.2s;
        }
        .toggle-pw:hover { color: var(--c-primary); }
        .toggle-pw:focus-visible { outline: 2px solid var(--c-accent); }

        .btn-primary {
            display: block;
            width: 100%;
            padding: 15px;
            background: var(--c-accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s, transform 0.1s, box-shadow 0.2s;
        }
        .btn-primary:hover {
            background: var(--c-accent-hover);
            box-shadow: 0 4px 16px rgba(232, 87, 26, 0.30);
        }
        .btn-primary:active { transform: scale(0.99); }
        .btn-primary:focus-visible { outline: 2px solid var(--c-accent); outline-offset: 2px; }

        .footer-note {
            position: relative;
            z-index: 1;
            margin-top: 28px;
            font-size: 12px;
            color: var(--c-muted);
            letter-spacing: 0.02em;
        }

        @media (max-width: 480px) {
            .card { padding: 40px 28px 36px; }
        }
    </style>
</head>
<body>
    <div class="card">
        <img src="SUMMUM-logo-v1.2-jet-806-1.png" alt="SUMMUM Immobilier" class="logo">
        <div class="accent-bar"></div>
        <p class="card-label">Accès réservé à l'équipe</p>

        <?php if ($error): ?>
        <div class="error-msg" role="alert">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            Mot de passe incorrect. Veuillez réessayer.
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off" novalidate>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        autofocus
                        required
                        autocomplete="current-password"
                        aria-label="Mot de passe d'accès équipe SUMMUM"
                    >
                    <button
                        type="button"
                        class="toggle-pw"
                        onclick="togglePw(this)"
                        aria-label="Afficher le mot de passe"
                    >
                        <svg id="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-primary">Accéder</button>
        </form>
    </div>

    <p class="footer-note">© <?= date('Y') ?> Eric Moreau · SUMMUM Immobilier · Sion, Valais</p>

    <script>
        function togglePw(btn) {
            const input = document.getElementById('password');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        }
    </script>
</body>
</html>
