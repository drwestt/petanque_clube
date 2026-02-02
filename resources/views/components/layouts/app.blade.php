<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Prendre Rendez-vous' }}</title>
    <!-- Tailwind CSS pour le style -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-900 font-sans antialiased">
    
    <div class="min-h-screen flex items-center justify-center py-10">
        <!-- C'est ici que le composant Livewire sera injecté -->
        {{ $slot }}
    </div>

</body>
</html>
