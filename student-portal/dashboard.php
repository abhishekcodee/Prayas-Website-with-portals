<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Fetch candidate profile details
$profileStmt = $pdo->prepare("SELECT * FROM student_profile WHERE user_id=?");
$profileStmt->execute([$user_id]);
$profile = $profileStmt->fetch(PDO::FETCH_ASSOC);

// Fetch resume details
$resumeStmt = $pdo->prepare("SELECT * FROM resume WHERE user_id=?");
$resumeStmt->execute([$user_id]);
$resume = $resumeStmt->fetch(PDO::FETCH_ASSOC);

// Candidate photo fallback
$candidate_photo = 'assets/images/logo.png';
if (!empty($profile['photo'])) {
    $photo_filename = basename($profile['photo']);
    if (file_exists("uploads/photos/" . $photo_filename)) {
        $candidate_photo = "uploads/photos/" . $photo_filename;
    } elseif (file_exists($profile['photo'])) {
        $candidate_photo = $profile['photo'];
    } elseif (file_exists("student/" . $profile['photo'])) {
        $candidate_photo = "student/" . $profile['photo'];
    }
}

// Cache-busting parameter for browser display
$candidate_photo_url = $candidate_photo;
if ($candidate_photo !== 'assets/images/logo.png' && file_exists($candidate_photo)) {
    $candidate_photo_url .= '?v=' . filemtime($candidate_photo);
} else {
    $candidate_photo_url .= '?v=' . time();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Executive Dashboard | PRAYAS Student Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/main.css">
    <style>
        :root {
            --navy-950: #070e1a;
            --navy-900: #0b1424;
            --navy-800: #0c2d5e;
            --navy-700: #163a70;
            --coral-500: #e8622c;
            --coral-600: #d14d19;
            --coral-soft: rgba(232, 98, 44, 0.10);
            --emerald-500: #10b981;
            --emerald-soft: rgba(16, 185, 129, 0.12);
            --blue-500: #2563eb;
            --indigo-500: #4f46e5;
            --amber-500: #d97706;
            --surface-bg: #f4f6fa;
            --surface-card: #ffffff;
            --surface-subtle: #f8fafc;
            --border-subtle: #e4e8ef;
            --border-strong: #d3d9e3;
            --text-primary: #0b1424;
            --text-secondary: #4b5568;
            --text-muted: #6b7487;
            --shadow-xs: 0 1px 2px rgba(11, 20, 36, 0.04);
            --shadow-sm: 0 4px 14px -2px rgba(11, 20, 36, 0.05), 0 1px 3px rgba(11, 20, 36, 0.03);
            --shadow-md: 0 14px 32px -8px rgba(11, 20, 36, 0.09), 0 4px 10px -2px rgba(11, 20, 36, 0.04);
            --shadow-hero: 0 24px 54px -14px rgba(7, 14, 26, 0.34);
            --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            background-color: var(--surface-bg);
            background-image:
                radial-gradient(circle at 0% 0%, rgba(12, 45, 94, 0.04) 0%, transparent 45%),
                radial-gradient(circle at 100% 10%, rgba(232, 98, 44, 0.04) 0%, transparent 40%);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--text-primary);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        h1, h2, h3, h4 {
            font-family: 'Sora', 'Inter', sans-serif;
        }

        @keyframes fadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.85); }
        }

        @keyframes waveHand {
            0%, 100% { transform: rotate(0deg); }
            20%, 60% { transform: rotate(14deg); }
            40%, 80% { transform: rotate(-10deg); }
        }

        /* Dashboard Layout Container */
        .dash-main {
            max-width: 1260px;
            margin: 28px auto 72px;
            padding: 0 24px;
        }

        .hero-banner { animation: fadeSlideUp 0.55s var(--ease-out) forwards; }
        .kpi-strip { animation: fadeSlideUp 0.55s var(--ease-out) 0.08s both; }
        .modules-section { animation: fadeSlideUp 0.55s var(--ease-out) 0.16s both; }
        .bottom-split-grid { animation: fadeSlideUp 0.55s var(--ease-out) 0.24s both; }

        /* ---------- 1. HERO EXECUTIVE BANNER ---------- */
        .hero-banner {
            background:
                radial-gradient(circle at 88% 15%, rgba(232, 98, 44, 0.22) 0%, transparent 46%),
                radial-gradient(circle at 12% 88%, rgba(37, 99, 235, 0.18) 0%, transparent 46%),
                linear-gradient(135deg, #08101f 0%, #0c2348 58%, #091529 100%);
            border-radius: 24px;
            padding: 40px 44px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-hero);
            margin-bottom: 24px;
            border: 1px solid rgba(255, 255, 255, 0.10);
        }

        /* Subtle architectural engineering grid */
        .hero-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(circle at 75% 40%, black 20%, transparent 80%);
            -webkit-mask-image: radial-gradient(circle at 75% 40%, black 20%, transparent 80%);
            pointer-events: none;
        }

        .hero-content-split {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: 1.25fr 0.78fr;
            gap: 40px;
            align-items: center;
        }

        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(52, 211, 153, 0.30);
            color: #6ee7b7;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .hero-banner h1 {
            font-size: clamp(1.75rem, 3vw, 2.35rem);
            font-weight: 800;
            margin: 0 0 14px 0;
            line-height: 1.18;
            letter-spacing: -0.025em;
            color: #ffffff;
        }

        .hero-name-highlight {
            background: linear-gradient(120deg, #ffffff 10%, #ffb08e 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-banner h1 .wave-emoji {
            display: inline-block;
            -webkit-text-fill-color: initial;
            transition: transform 0.3s ease;
        }

        .hero-banner h1:hover .wave-emoji {
            animation: waveHand 0.8s ease-in-out infinite;
        }

        .hero-banner p {
            font-size: 0.98rem;
            color: #b4c2d8;
            margin: 0 0 28px 0;
            line-height: 1.68;
            max-width: 560px;
        }

        .hero-cta-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-hero-primary {
            background: linear-gradient(180deg, #f27441 0%, #e8622c 60%, #cf4c17 100%);
            color: #ffffff;
            padding: 13px 24px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.92rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 26px -6px rgba(232, 98, 44, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.25);
            transition: transform 0.22s var(--ease-out), box-shadow 0.22s var(--ease-out);
        }

        .btn-hero-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 32px -6px rgba(232, 98, 44, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }

        .btn-hero-secondary {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.20);
            color: #ffffff;
            padding: 12px 22px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.92rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 9px;
            transition: background-color 0.22s ease, border-color 0.22s ease, transform 0.22s var(--ease-out);
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.38);
            transform: translateY(-2px);
            color: #ffffff;
        }

        /* Digital Candidate Pass Card */
        .candidate-pass-card {
            background: linear-gradient(155deg, rgba(255, 255, 255, 0.11) 0%, rgba(255, 255, 255, 0.04) 100%);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 20px;
            padding: 22px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.14);
            transition: transform 0.3s var(--ease-out), border-color 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .candidate-pass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #e8622c 0%, #f59e0b 50%, #10b981 100%);
        }

        .candidate-pass-card:hover {
            transform: translateY(-4px);
            border-color: rgba(255, 255, 255, 0.28);
        }

        .pass-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .pass-brand-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.1em;
            color: rgba(255, 255, 255, 0.72);
            text-transform: uppercase;
        }

        .pass-brand-tag i {
            color: #f59e0b;
        }

        .pass-status-pill {
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(52, 211, 153, 0.35);
            color: #6ee7b7;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .dash-online-dot {
            width: 8px;
            height: 8px;
            background: #10b981;
            border-radius: 50%;
            display: inline-block;
            animation: pulseDot 2s infinite ease-in-out;
        }

        .pass-card-body {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
        }

        .pass-avatar-box {
            position: relative;
            flex-shrink: 0;
        }

        .pass-avatar-img {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.32);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
            display: block;
            background: #1e293b;
        }

        .pass-verified-icon {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #10b981;
            color: #ffffff;
            font-size: 0.65rem;
            display: flex;
            align-items: center;
            justify-content: center;
            position: absolute;
            bottom: -4px;
            right: -4px;
            border: 2px solid #0b1424;
        }

        .pass-user-info {
            min-width: 0;
            flex: 1;
        }

        .pass-user-name {
            font-size: 1.08rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 3px 0;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .pass-user-role {
            font-size: 0.78rem;
            color: #a9b8d0;
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .pass-reg-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(7, 14, 26, 0.45);
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .pass-reg-badge label {
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #94a3b8;
            margin: 0;
        }

        .pass-reg-badge code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.8rem;
            font-weight: 700;
            color: #ffb08e;
        }

        .pass-readiness-bar {
            background: rgba(7, 14, 26, 0.35);
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .readiness-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.75rem;
            margin-bottom: 7px;
        }

        .readiness-meta span {
            color: #a9b8d0;
            font-weight: 600;
        }

        .readiness-meta strong {
            color: #6ee7b7;
            font-weight: 700;
        }

        .readiness-track {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.12);
            border-radius: 999px;
            overflow: hidden;
        }

        .readiness-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981, #34d399);
            border-radius: 999px;
        }

        /* ---------- 2. TELEMETRY KPI STRIP ---------- */
        .kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 36px;
        }

        .kpi-card {
            background: var(--surface-card);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: var(--shadow-xs);
            transition: transform 0.25s var(--ease-out), box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
            border-color: var(--border-strong);
        }

        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .kpi-icon.coral { background: #fdeee8; color: var(--coral-500); }
        .kpi-icon.emerald { background: #ecfdf5; color: #059669; }
        .kpi-icon.navy { background: #e8eef8; color: var(--navy-800); }
        .kpi-icon.amber { background: #fef3c7; color: #b45309; }

        .kpi-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
            margin-bottom: 3px;
        }

        .kpi-val {
            display: block;
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ---------- 3. SECTION HEADINGS ---------- */
        .section-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .grid-section-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 11px;
            letter-spacing: -0.015em;
        }

        .title-icon-tag {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--coral-soft);
            color: var(--coral-500);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
        }

        .section-subtitle {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* ---------- 4. PORTAL MODULE CARDS ---------- */
        .modules-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 36px;
        }

        .module-card {
            background: var(--surface-card);
            border-radius: 20px;
            padding: 24px;
            border: 1px solid var(--border-subtle);
            box-shadow: var(--shadow-sm);
            transition: transform 0.28s var(--ease-out), box-shadow 0.28s var(--ease-out), border-color 0.28s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .module-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
            border-color: rgba(232, 98, 44, 0.38);
        }

        .module-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .module-icon-wrap {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            transition: transform 0.28s var(--ease-out);
        }

        .module-card:hover .module-icon-wrap {
            transform: scale(1.06);
        }

        .icon-wrap-navy { background: #e8eef8; color: var(--navy-800); border: 1px solid #d5e0f2; }
        .icon-wrap-emerald { background: #ecfdf5; color: #059669; border: 1px solid #ccf3e2; }
        .icon-wrap-coral { background: #fdeee8; color: var(--coral-500); border: 1px solid #fbd5c6; }
        .icon-wrap-indigo { background: #eef2ff; color: #4f46e5; border: 1px solid #dbe2fe; }

        .module-step-badge {
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--text-muted);
            background: var(--surface-subtle);
            border: 1px solid var(--border-subtle);
            padding: 4px 9px;
            border-radius: 999px;
            letter-spacing: 0.04em;
        }

        .module-card h3 {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 8px 0;
            letter-spacing: -0.01em;
        }

        .module-card p {
            font-size: 0.87rem;
            color: var(--text-secondary);
            line-height: 1.58;
            margin: 0 0 22px 0;
        }

        .btn-module-link {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            background: var(--surface-subtle);
            color: var(--text-primary);
            padding: 12px 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.86rem;
            text-decoration: none;
            border: 1px solid var(--border-subtle);
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }

        .btn-module-link i {
            font-size: 0.8rem;
            color: var(--text-muted);
            transition: transform 0.2s ease, color 0.2s ease;
        }

        .module-card:hover .btn-module-link {
            background: var(--navy-800);
            color: #ffffff;
            border-color: var(--navy-800);
        }

        .module-card:hover .btn-module-link i {
            color: #ffffff;
            transform: translateX(3px);
        }

        /* ---------- 5. BOTTOM SPLIT PANELS ---------- */
        .bottom-split-grid {
            display: grid;
            grid-template-columns: 1.3fr 0.7fr;
            gap: 24px;
            align-items: stretch;
        }

        .panel-box {
            background: var(--surface-card);
            border-radius: 20px;
            padding: 28px;
            border: 1px solid var(--border-subtle);
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-subtle);
            flex-wrap: wrap;
        }

        .panel-head h3 {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .panel-badge-green {
            font-size: 0.75rem;
            font-weight: 700;
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .panel-link {
            color: var(--coral-500);
            font-size: 0.84rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.15s ease;
        }

        .panel-link:hover {
            color: var(--coral-600);
        }

        /* Hardware Competency Matrix */
        .competency-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            flex: 1;
        }

        .competency-item {
            background: var(--surface-subtle);
            border: 1px solid var(--border-subtle);
            padding: 15px 16px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s var(--ease-out), box-shadow 0.2s ease;
        }

        .competency-item:hover {
            background: #ffffff;
            border-color: var(--navy-800);
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .competency-badge {
            width: 40px;
            height: 40px;
            min-width: 40px;
            border-radius: 11px;
            background: #ffffff;
            border: 1px solid var(--border-subtle);
            color: var(--navy-800);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            box-shadow: var(--shadow-xs);
        }

        .competency-info {
            min-width: 0;
            flex: 1;
        }

        .competency-info label {
            font-size: 0.68rem;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.06em;
            display: block;
            margin-bottom: 2px;
        }

        .competency-info span {
            font-size: 0.89rem;
            font-weight: 700;
            color: var(--text-primary);
            display: block;
            line-height: 1.3;
        }

        .competency-check {
            color: #10b981;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        /* Executive Account Metadata Ledger */
        .profile-quick-grid {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }

        .info-pill-item {
            background: var(--surface-subtle);
            padding: 13px 16px;
            border-radius: 12px;
            border: 1px solid var(--border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: background-color 0.18s ease;
        }

        .info-pill-item:hover {
            background: #f1f5f9;
        }

        .info-pill-label {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 0.82rem;
            color: var(--text-secondary);
            font-weight: 600;
            flex-shrink: 0;
        }

        .info-pill-label i {
            color: var(--text-muted);
            width: 14px;
            text-align: center;
        }

        .info-pill-value {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-primary);
            text-align: right;
            word-break: break-word;
        }

        .info-pill-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.83rem;
        }

        .copy-id-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fdeee8;
            color: var(--coral-500);
            border: 1px solid #fbd5c6;
            padding: 4px 10px;
            border-radius: 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .copy-id-btn:hover {
            background: var(--coral-500);
            color: #ffffff;
            border-color: var(--coral-500);
        }

        .placement-badge-online {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        /* ---------- RESPONSIVE BREAKPOINTS ---------- */
        @media (max-width: 1120px) {
            .modules-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .kpi-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 960px) {
            .hero-content-split {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .bottom-split-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 640px) {
            .dash-main {
                margin: 20px auto 52px;
                padding: 0 16px;
            }
            .hero-banner {
                padding: 26px 20px;
                border-radius: 20px;
            }
            .kpi-strip {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .modules-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .competency-list {
                grid-template-columns: 1fr;
            }
            .panel-box {
                padding: 22px 18px;
            }
            .info-pill-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
            .info-pill-value {
                text-align: left;
            }
        }
    </style>
</head>
<body>

<!-- Header Navbar (Matches Official Website Header) -->
<?php require_once __DIR__ . '/includes/nav_header.php'; ?>

<!-- Main Content Area -->
<main class="dash-main">

    <!-- Hero Executive Welcome Banner -->
    <section class="hero-banner">
        <div class="hero-content-split">
            <!-- Left Column: Welcome Text & CTA Buttons -->
            <div class="hero-text-col">
                <div class="hero-pill">
                    <i class="fa-solid fa-circle-check"></i> Registration Verified &amp; Active
                </div>
                <h1>Welcome Back, <span class="hero-name-highlight"><?php echo htmlspecialchars($user['full_name']); ?></span> <span class="wave-emoji">👋</span></h1>
                <p>Your industrial automation candidate profile is verified in the PRAYAS Student Recruitment Portal. Build your official industrial resume, verify your credentials, and track placement readiness below.</p>
                
                <div class="hero-cta-group">
                    <a href="student/resume.php" class="btn-hero-primary">
                        <span>Open Resume Builder</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="student/candidate-summary.php?from=dashboard" class="btn-hero-secondary">
                        <i class="fa-solid fa-address-card"></i>
                        <span>View Profile Summary</span>
                    </a>
                </div>
            </div>

            <!-- Right Column: Digital Candidate Executive Pass Card -->
            <div class="hero-badge-col">
                <div class="candidate-pass-card">
                    <div class="pass-card-header">
                        <span class="pass-brand-tag"><i class="fa-solid fa-shield-halved"></i> PRAYAS Digital Pass</span>
                        <span class="pass-status-pill"><span class="dash-online-dot"></span> Active</span>
                    </div>

                    <div class="pass-card-body">
                        <div class="pass-avatar-box">
                            <img src="<?php echo htmlspecialchars($candidate_photo_url); ?>" alt="Candidate Photo" class="pass-avatar-img">
                            <div class="pass-verified-icon" title="Identity Verified"><i class="fa-solid fa-check"></i></div>
                        </div>
                        <div class="pass-user-info">
                            <h4 class="pass-user-name"><?php echo htmlspecialchars($user['full_name']); ?></h4>
                            <span class="pass-user-role">Industrial Automation Candidate</span>
                            <div class="pass-reg-badge">
                                <label>REG ID</label>
                                <code><?php echo htmlspecialchars($user['registration_no']); ?></code>
                            </div>
                        </div>
                    </div>

                    <div class="pass-card-footer">
                        <div class="pass-readiness-bar">
                            <div class="readiness-meta">
                                <span>Shop-Floor Readiness</span>
                                <strong>100% Day-One Ready</strong>
                            </div>
                            <div class="readiness-track">
                                <div class="readiness-fill" style="width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Telemetry KPI Strip -->
    <section class="kpi-strip" aria-label="Candidate Status Overview">
        <div class="kpi-card">
            <div class="kpi-icon coral"><i class="fa-solid fa-id-badge"></i></div>
            <div>
                <span class="kpi-label">Candidate ID</span>
                <span class="kpi-val"><?php echo htmlspecialchars($user['registration_no']); ?></span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon emerald"><i class="fa-solid fa-user-shield"></i></div>
            <div>
                <span class="kpi-label">Account Status</span>
                <span class="kpi-val"><?php echo htmlspecialchars(ucfirst((string)$user['status'])); ?></span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon navy"><i class="fa-solid fa-file-lines"></i></div>
            <div>
                <span class="kpi-label">Resume Profile</span>
                <span class="kpi-val"><?php echo !empty($resume) ? 'Ready for Employers' : 'Ready to Build'; ?></span>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon amber"><i class="fa-solid fa-industry"></i></div>
            <div>
                <span class="kpi-label">Target Sector</span>
                <span class="kpi-val">MSME &amp; Automation</span>
            </div>
        </div>
    </section>

    <!-- 4 Main Portal Action Modules -->
    <section class="modules-section">
        <div class="section-header-row">
            <h2 class="grid-section-title">
                <span class="title-icon-tag"><i class="fa-solid fa-layer-group"></i></span>
                Candidate Portal Modules
            </h2>
            <span class="section-subtitle">Complete each module to stay placement-ready</span>
        </div>

        <div class="modules-grid">
            <!-- Module 1: Candidate Summary -->
            <div class="module-card">
                <div>
                    <div class="module-card-top">
                        <div class="module-icon-wrap icon-wrap-navy">
                            <i class="fa-solid fa-address-card"></i>
                        </div>
                        <span class="module-step-badge">01 · Profile</span>
                    </div>
                    <h3>Candidate Summary</h3>
                    <p>View, update, and manage your personal details, academic history, and photo verification.</p>
                </div>
                <a href="student/candidate-summary.php?from=dashboard" class="btn-module-link">
                    <span>View Full Summary</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <!-- Module 2: Resume Builder -->
            <div class="module-card">
                <div>
                    <div class="module-card-top">
                        <div class="module-icon-wrap icon-wrap-emerald">
                            <i class="fa-solid fa-file-invoice"></i>
                        </div>
                        <span class="module-step-badge">02 · Resume</span>
                    </div>
                    <h3>Resume Builder</h3>
                    <p>Create and customize your official industrial resume formatted to PRAYAS Academy standards.</p>
                </div>
                <a href="student/resume.php" class="btn-module-link">
                    <span>Open Resume Builder</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <!-- Module 3: Face & Photo Verification -->
            <div class="module-card">
                <div>
                    <div class="module-card-top">
                        <div class="module-icon-wrap icon-wrap-coral">
                            <i class="fa-solid fa-camera"></i>
                        </div>
                        <span class="module-step-badge">03 · Identity</span>
                    </div>
                    <h3>Photo Verification</h3>
                    <p>Verify or capture your official passport photo for plant placement credentials and records.</p>
                </div>
                <a href="student/camera.php?from=dashboard" class="btn-module-link">
                    <span>Manage Candidate Photo</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <!-- Module 4: Aptitude & Control Exam -->
            <div class="module-card">
                <div>
                    <div class="module-card-top">
                        <div class="module-icon-wrap icon-wrap-indigo">
                            <i class="fa-solid fa-brain"></i>
                        </div>
                        <span class="module-step-badge">04 · Assessment</span>
                    </div>
                    <h3>Aptitude &amp; Technical Exam</h3>
                    <p>Complete or review your 415V control schematics, PLC logic, and diagnostic root-cause test.</p>
                </div>
                <a href="aptitude/start-exam.php" class="btn-module-link">
                    <span>Start Aptitude Exam</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Bottom Split Section: Hardware Competencies & Profile Summary -->
    <div class="bottom-split-grid">
        
        <!-- Hardware Competencies -->
        <div class="panel-box">
            <div class="panel-head">
                <h3><i class="fa-solid fa-microchip" style="color: var(--coral-500);"></i> Practical Hardware Competencies</h3>
                <span class="panel-badge-green"><i class="fa-solid fa-circle-check"></i> 100% Practical Exposure</span>
            </div>

            <div class="competency-list">
                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-bolt"></i></div>
                    <div class="competency-info">
                        <label>Module 01</label>
                        <span>415V Control Panel Wiring</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>

                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-code-branch"></i></div>
                    <div class="competency-info">
                        <label>Module 02</label>
                        <span>PLC Programming &amp; Logic</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>

                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-gauge-high"></i></div>
                    <div class="competency-info">
                        <label>Module 03</label>
                        <span>VFD &amp; Motor Speed Control</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>

                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-wind"></i></div>
                    <div class="competency-info">
                        <label>Module 04</label>
                        <span>Pneumatic Actuator Systems</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>

                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-shield-halved"></i></div>
                    <div class="competency-info">
                        <label>Module 05</label>
                        <span>LOTO &amp; Workplace Safety</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>

                <div class="competency-item">
                    <div class="competency-badge"><i class="fa-solid fa-magnifying-glass-chart"></i></div>
                    <div class="competency-info">
                        <label>Module 06</label>
                        <span>Fault Isolation &amp; Diagnostics</span>
                    </div>
                    <i class="fa-solid fa-circle-check competency-check" title="Verified"></i>
                </div>
            </div>
        </div>

        <!-- Quick Profile Card -->
        <div class="panel-box">
            <div class="panel-head">
                <h3><i class="fa-solid fa-user-gear" style="color: var(--navy-800);"></i> Account Metadata</h3>
                <a href="student/candidate-summary.php?from=dashboard" class="panel-link">View Summary <i class="fa-solid fa-arrow-right" style="font-size: 0.72rem;"></i></a>
            </div>

            <div class="profile-quick-grid">
                <div class="info-pill-item">
                    <span class="info-pill-label"><i class="fa-regular fa-user"></i> Full Name</span>
                    <span class="info-pill-value"><?php echo htmlspecialchars($user['full_name']); ?></span>
                </div>

                <div class="info-pill-item">
                    <span class="info-pill-label"><i class="fa-regular fa-envelope"></i> Registered Email</span>
                    <span class="info-pill-value info-pill-mono"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>

                <div class="info-pill-item">
                    <span class="info-pill-label"><i class="fa-solid fa-phone"></i> Mobile Number</span>
                    <span class="info-pill-value info-pill-mono"><?php echo htmlspecialchars($user['mobile']); ?></span>
                </div>

                <div class="info-pill-item">
                    <span class="info-pill-label"><i class="fa-solid fa-fingerprint"></i> Registration ID</span>
                    <button type="button" class="copy-id-btn" id="copyRegIdBtn" data-reg-id="<?php echo htmlspecialchars($user['registration_no']); ?>" title="Copy Registration ID">
                        <span><?php echo htmlspecialchars($user['registration_no']); ?></span>
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>

                <div class="info-pill-item">
                    <span class="info-pill-label"><i class="fa-solid fa-award"></i> Placement Status</span>
                    <span class="placement-badge-online">
                        <span class="dash-online-dot"></span>
                        Verified Candidate
                    </span>
                </div>
            </div>
        </div>

    </div>

</main>

<script>
    localStorage.setItem('prayas_student_user', JSON.stringify({
        loggedIn: true,
        name: <?php echo json_encode($user['full_name']); ?>,
        regNo: <?php echo json_encode($user['registration_no']); ?>,
        photo: <?php echo json_encode($candidate_photo === 'assets/images/logo.png' ? '' : 'student-portal/' . $candidate_photo_url); ?>
    }));

    const copyBtn = document.getElementById('copyRegIdBtn');
    if (copyBtn && navigator.clipboard) {
        copyBtn.addEventListener('click', () => {
            const regId = copyBtn.dataset.regId || '';
            navigator.clipboard.writeText(regId).then(() => {
                const icon = copyBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fa-solid fa-check';
                    setTimeout(() => { icon.className = 'fa-regular fa-copy'; }, 1500);
                }
            });
        });
    }
</script>
<script src="../js/app.js"></script>
</body>
</html>