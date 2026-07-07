<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Campaign not available</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-b from-rose-50 to-white min-h-screen flex items-center justify-center px-4">
<div class="max-w-sm w-full text-center py-16">
    <?php if (isset($logoSrc) && $logoSrc): ?>
    <img src="<?= e($logoSrc) ?>" alt="" class="w-20 h-20 object-contain rounded-full mx-auto mb-4 shadow-sm">
    <?php endif; ?>
    <i class="fas fa-star text-5xl text-gray-200 mb-4 block"></i>
    <h1 class="text-xl font-bold text-gray-700 mb-2">Campaign not available</h1>
    <p class="text-gray-400 text-sm">This review campaign has ended or the link is invalid.</p>
    <p class="text-gray-300 text-xs mt-4">Please ask staff for a new QR code.</p>
</div>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>
