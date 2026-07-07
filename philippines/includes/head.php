<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
<title><?= htmlspecialchars($pageTitle ?? 'Philippines Ambassador Program | Thailand 100') ?></title>
<?php if (!empty($pageDescription)): ?>
<meta name="description" content="<?= htmlspecialchars($pageDescription) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= htmlspecialchars($pageTitle ?? 'Philippines Ambassador Program | Thailand 100') ?>">
<meta property="og:description" content="Join the Thailand 100 Baht Shop Philippines Ambassador Program. Share your experience and earn exclusive rewards!">
<meta property="og:type" content="website">
<link rel="canonical" href="https://thailand100baht.com/philippines/<?= basename($_SERVER['PHP_SELF'] ?? 'index.php') ?>">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="assets/philippines.css">
<script>
tailwind.config = {
    darkMode: "class",
    theme: {
        extend: {
            colors: {
                "surface-tint": "#ba1a20", "on-primary": "#ffffff",
                "on-surface-variant": "#5b403d", "surface-variant": "#e1e3e4",
                "on-error-container": "#93000a", "inverse-surface": "#2e3132",
                "surface-container-high": "#e7e8e9", "tertiary-container": "#5e6f9b",
                "secondary-fixed": "#ffe16d", "primary-container": "#d32f2f",
                "on-secondary-fixed": "#221b00", "surface-container-lowest": "#ffffff",
                "on-secondary-container": "#6e5c00", "on-background": "#191c1d",
                "background": "#f8f9fa", "primary": "#af101a", "tertiary": "#455781",
                "outline": "#8f6f6c", "secondary-fixed-dim": "#e9c400",
                "primary-fixed": "#ffdad6", "error-container": "#ffdad6",
                "on-tertiary-fixed": "#041942", "surface-container-highest": "#e1e3e4",
                "surface-dim": "#d9dadb", "on-error": "#ffffff", "error": "#ba1a1a",
                "on-secondary": "#ffffff", "on-primary-container": "#fff2f0",
                "on-primary-fixed": "#410003", "on-primary-fixed-variant": "#930010",
                "secondary-container": "#fcd400", "on-tertiary": "#ffffff",
                "surface": "#f8f9fa", "outline-variant": "#e4beba",
                "tertiary-fixed": "#d9e2ff", "primary-fixed-dim": "#ffb3ac",
                "on-secondary-fixed-variant": "#544600", "secondary": "#705d00",
                "on-tertiary-container": "#f3f4ff", "tertiary-fixed-dim": "#b4c6f7",
                "inverse-primary": "#ffb3ac", "on-surface": "#191c1d",
                "inverse-on-surface": "#f0f1f2", "surface-container": "#edeeef",
                "on-tertiary-fixed-variant": "#34466f", "surface-container-low": "#f3f4f5",
                "surface-bright": "#f8f9fa"
            },
            borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
            spacing: {
                "container-margin": "16px", "section-gap": "32px",
                "element-gap": "8px", "touch-target": "44px", "gutter": "12px"
            },
            fontFamily: {
                "label-md": ["Be Vietnam Pro"], "body-lg": ["Be Vietnam Pro"],
                "headline-sm": ["Plus Jakarta Sans"], "headline-md": ["Plus Jakarta Sans"],
                "headline-lg": ["Plus Jakarta Sans"], "body-md": ["Be Vietnam Pro"],
                "display-lg": ["Plus Jakarta Sans"], "label-sm": ["Be Vietnam Pro"]
            },
            fontSize: {
                "label-md": ["12px", {"lineHeight": "1", "fontWeight": "600"}],
                "body-lg":  ["16px", {"lineHeight": "1.6", "fontWeight": "400"}],
                "headline-sm": ["16px", {"lineHeight": "1.4", "fontWeight": "700"}],
                "headline-md": ["20px", {"lineHeight": "1.2", "fontWeight": "700"}],
                "headline-lg": ["28px", {"lineHeight": "1.2", "fontWeight": "700"}],
                "body-md":  ["14px", {"lineHeight": "1.5", "fontWeight": "400"}],
                "display-lg": ["36px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                "label-sm": ["10px", {"lineHeight": "1", "fontWeight": "500"}]
            }
        }
    }
}
</script>
</head>
