<?php
/** Standalone page (no layout, no database): shown when the database cannot be reached. */
$nonce = function_exists('csp_nonce') ? ' nonce="' . htmlspecialchars((string) csp_nonce(), ENT_QUOTES, 'UTF-8') . '"' : '';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Busy right now | Skoolyst MCQs</title>
    <style<?= $nonce ?>>
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f8f9fa;color:#212529;text-align:center;padding:1.5rem}
        h1{font-size:1.5rem;margin:0 0 .75rem}
        p{margin:0 0 1.25rem;color:#6c757d}
        a{display:inline-block;padding:.6rem 1.2rem;border-radius:.5rem;background:#212529;color:#fff;text-decoration:none}
    </style>
</head>
<body>
    <main>
        <h1>We're a bit busy right now</h1>
        <p>Too many people are using the site at the same moment. Please try again in a few seconds.</p>
        <a href="">Try again</a>
    </main>
</body>
</html>
