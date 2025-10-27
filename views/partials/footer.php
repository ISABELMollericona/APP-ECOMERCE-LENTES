<?php
// Dynamic footer partial (improved)
if (session_status() === PHP_SESSION_NONE) session_start();
$siteName = 'NOVA VISION';
$year = date('Y');
$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); if ($basePath === '/') $basePath = '';
$company = [
    'name' => $siteName,
    'address' => 'Av. Example 123, Cochabamba, Bolivia',
    'phone' => '+591 70000000',
    'email' => 'info@novavision.example'
];
?>
<footer class="mt-8 text-gray-700">
    <!-- Decorative top stripe -->
    <div class="w-full overflow-hidden">
        <svg class="w-full h-12 md:h-16" viewBox="0 0 100 20" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="g1" x1="0" x2="1">
                    <stop offset="0%" stop-color="#F59E0B" />
                    <stop offset="50%" stop-color="#F97316" />
                    <stop offset="100%" stop-color="#FB923C" />
                </linearGradient>
            </defs>
            <rect width="100" height="20" fill="url(#g1)" />
            <path d="M0 15 C 20 5, 40 25, 60 15 C 80 5, 100 15, 120 8 L 120 20 L 0 20 Z" fill="#ffffff" opacity="0.06" />
        </svg>
    </div>

    <!-- White overlapped panel -->
    <div class="-mt-6 relative">
        <div class="max-w-6xl mx-auto px-6">
            <div class="bg-white rounded-lg shadow -mt-6 p-6 md:p-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
                    <div>
                        <div class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-2 tracking-tight leading-none"><?php echo htmlspecialchars($company['name']); ?></div>
                            <div class="text-base text-gray-600 mb-2 leading-relaxed"><?php echo htmlspecialchars($company['address']); ?></div>
                            <div class="text-sm text-gray-700 mb-1">Tel: <a href="tel:<?php echo htmlspecialchars($company['phone']); ?>" class="text-gray-800 hover:underline font-medium"><?php echo htmlspecialchars($company['phone']); ?></a></div>
                            <div class="text-sm text-gray-700">Email: <a href="mailto:<?php echo htmlspecialchars($company['email']); ?>" class="text-gray-800 hover:underline font-medium"><?php echo htmlspecialchars($company['email']); ?></a></div>
                    </div>

                    <div class="md:flex md:items-center md:justify-center">
                        <div class="text-center">
                            <div class="text-sm text-gray-600">&copy; <?php echo $year; ?> <?php echo htmlspecialchars($siteName); ?></div>
                                <div class="text-xs text-gray-500">Todos los derechos reservados.</div>
                        </div>
                    </div>

                    <div class="flex flex-col items-start md:items-end gap-3">
                        <div class="text-sm font-medium text-gray-800">Enlaces</div>
                        <div class="flex flex-col text-sm space-y-2">
                            <a href="<?php echo $basePath ?: '/'; ?>/contact.php" class="text-gray-700 hover:underline">Contacto</a>
                            <a href="<?php echo $basePath ?: '/'; ?>/terms.php" class="text-gray-700 hover:underline">Términos</a>
                            <a href="<?php echo $basePath ?: '/'; ?>/privacy.php" class="text-gray-700 hover:underline">Privacidad</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
