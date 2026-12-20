<?php
// views/layout/header.php
// Variables from the page view: $title, $active, $action (optional)

$cssUrl = asset('css/style.css');
$cssFile = dirname(__DIR__, 2) . '/public/assets/css/style.css';
if (is_file($cssFile)) {
    $sep = str_contains((string) $cssUrl, '?') ? '&' : '?';
    $cssUrl = (string) $cssUrl . $sep . 'v=' . filemtime($cssFile);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(!empty($title) ? $title . ' – ' . APP_NAME : APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e($cssUrl) ?>">
</head>
<body>
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" data-nav-close></div>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="nav-toggle" data-nav-toggle
                        aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka menu">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M3 5h14M3 10h14M3 15h14"/>
                    </svg>
                </button>
                <h1><?= e($title ?? '') ?></h1>
            </div>
            <div class="topbar-right">
                <?php if (!empty($action)): ?>
                    <a class="btn btn-primary" href="<?= e(url($action['href'])) ?>"><?= e($action['label']) ?></a>
                <?php endif; ?>
                <span class="user-pill"><?= e(Auth::name() ?: '[Nama Usaha]') ?></span>
            </div>
        </header>

        <?php foreach (flash_all() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
