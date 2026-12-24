<?php
use App\Core\Helpers;

$pageTitle = $pageTitle ?? 'lelang.maka.id — Katalog Lelang (Marketplace)';
$bodyClass = $bodyClass ?? 'min-h-screen bg-white text-on-surface font-body antialiased selection:bg-cold-blue selection:text-on-cold-blue';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= Helpers::e(Helpers::csrfToken()) ?>">
  <title><?= Helpers::e($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="<?= Helpers::e(Helpers::baseUrl('uploads/assets/Logo-Maka.png')) ?>">
  <link rel="preconnect" href="https://use.typekit.net" crossorigin>
  <link rel="stylesheet" href="https://use.typekit.net/jgv7oko.css">
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            'primary': '#111827',
            'on-primary': '#FFFFFF',
            'ink': '#111827',
            'on-ink': '#FFFFFF',
            'ink-hover': '#1F2937',
            'cold-blue': '#6A5C56',
            'on-cold-blue': '#FFFFFF',
            'cold-blue-hover': '#544843',
            'cold-blue-tint': '#F3EFEC',
            'on-cold-blue-tint': '#3F3531',
            'deep-blue': '#1B1E28',
            'on-deep-blue': '#FFFFFF',
            'on-deep-blue-muted': '#CBD5E1',
            'white-canvas': '#FFFFFF',
            'on-white-canvas': '#111827',
            'surface': '#F5F3F1',
            'on-surface': '#111827',
            'surface-elevated': '#FFFFFF',
            'on-surface-elevated': '#111827',
            'surface-highlight': '#F5F3F1',
            'on-surface-highlight': '#111827',
            'on-surface-variant': '#6B7280',
            'gray-caption': '#6B7280',
            'border-subtle': '#E5E7EB',
            'border-warm': '#E5E7EB',
            'border-strong': '#D1D5DB',
            'success': '#16A34A',
            'on-success': '#FFFFFF',
            'success-tint': '#DCFCE7',
            'on-success-tint': '#166534',
            'urgent': '#EF4444',
            'on-urgent': '#FFFFFF',
            'urgent-tint': '#FEE2E2',
            'on-urgent-tint': '#991B1B',
            'terracotta': '#9E5B2B',
            'on-terracotta': '#FFFFFF',
            'terracotta-hover': '#7D451E',
          },
          borderRadius: {
            'sm': '4px',
            'DEFAULT': '6px',
            'md': '8px',
            'lg': '12px',
            'xl': '16px',
            'full': '9999px',
          },
          spacing: {
            'xs': '4px',
            'sm': '8px',
            'md': '12px',
            'lg': '16px',
            'xl': '20px',
            '2xl': '24px',
            '3xl': '32px',
            'section': '64px',
            'page-x': '48px',
          },
          fontFamily: {
            'display': ['"lato"', 'sans-serif'],
            'headline': ['"lato"', 'sans-serif'],
            'title': ['"lato"', 'sans-serif'],
            'body': ['"lato"', 'sans-serif'],
            'label': ['"lato"', 'sans-serif'],
            'sans': ['"lato"', 'sans-serif'],
          },
          fontWeight: {
            'thin': '200',
            'normal': '400',
            'medium': '500',
            'semibold': '500',
            'bold': '700',
          },
          fontSize: {
            'display-lg': ['56px', { lineHeight: '54px', letterSpacing: '-0.03em', fontWeight: '700' }],
            'display-lg-mobile': ['32px', { lineHeight: '34px', letterSpacing: '-0.025em', fontWeight: '700' }],
            'headline-lg': ['32px', { lineHeight: '36px', letterSpacing: '-0.025em', fontWeight: '700' }],
            'headline-md': ['24px', { lineHeight: '28px', letterSpacing: '-0.02em', fontWeight: '700' }],
            'title-lg': ['18px', { lineHeight: '23px', letterSpacing: '-0.015em', fontWeight: '500' }],
            'title-md': ['15px', { lineHeight: '20px', letterSpacing: '-0.01em', fontWeight: '500' }],
            'body-lg': ['16px', { lineHeight: '22px', letterSpacing: '-0.01em', fontWeight: '400' }],
            'body-md': ['14px', { lineHeight: '19px', letterSpacing: '-0.005em', fontWeight: '400' }],
            'label-lg': ['14px', { lineHeight: '18px', letterSpacing: '0.01em', fontWeight: '500' }],
            'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.015em', fontWeight: '500' }],
            'label-sm': ['12px', { lineHeight: '15px', letterSpacing: '0.03em', fontWeight: '500' }],
          },
          transitionDuration: {
            'state-change': '150ms',
            'card-hover': '200ms',
          },
          transitionTimingFunction: {
            'state-change': 'ease-out',
            'card-hover': 'cubic-bezier(0.2, 0, 0, 1)',
          },
        },
      },
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <style>
    html, body {
      font-family: "lato", sans-serif;
      font-weight: 400;
      font-style: normal;
    }
    .lato-thin { font-family: "lato", sans-serif; font-weight: 200; font-style: normal; }
    .lato-regular { font-family: "lato", sans-serif; font-weight: 400; font-style: normal; }
    .lato-semibold { font-family: "lato", sans-serif; font-weight: 500; font-style: normal; }
    .lato-bold { font-family: "lato", sans-serif; font-weight: 700; font-style: normal; }
    .material-symbols-outlined {
      display: inline-block;
      width: 1em;
      height: 1em;
      line-height: 1 !important;
      box-sizing: content-box;
      overflow: hidden;
      white-space: nowrap;
      direction: ltr;
      vertical-align: middle;
    }
    .tabular-nums {
      font-variant-numeric: tabular-nums;
    }
    .rich-content p { margin-bottom: 0.5rem; }
    .rich-content p:last-child { margin-bottom: 0; }
    .rich-content ul { list-style-type: disc; padding-left: 1.35rem; margin: 0.45rem 0; }
    .rich-content ol { list-style-type: decimal; padding-left: 1.35rem; margin: 0.45rem 0; }
    .rich-content ul.rich-checklist { list-style: none; padding-left: 0; }
    .rich-content ul.rich-checklist li { position: relative; padding-left: 1.4rem; margin-bottom: 0.25rem; }
    .rich-content ul.rich-checklist li::before { content: "✓"; position: absolute; left: 0; top: 0; color: #16A34A; font-weight: 700; }
    .rich-content b, .rich-content strong { font-weight: 700; }
    .rich-content i, .rich-content em { font-style: italic; }
    .rich-content u { text-decoration: underline; }
    [hidden] { display: none !important; }
  </style>
</head>
<body class="relative <?= Helpers::e($bodyClass) ?>">
