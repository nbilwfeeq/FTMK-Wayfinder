<?php
require_once __DIR__ . '/../config/app.php';

$footerBaseUrl = $baseUrl;
$footerExplore = [
    ['label' => t('home'), 'url' => 'index.php'],
    ['label' => t('facilities'), 'url' => 'pages/facilities.php'],
    ['label' => t('interactive_map'), 'url' => 'pages/map.php']
];
$footerQuickLinks = [
    ['label' => t('footer_sign_in'), 'url' => 'pages/login.php'],
    ['label' => t('footer_register'), 'url' => 'pages/register.php'],
    ['label' => t('footer_explore_rooms'), 'url' => 'pages/facilities.php?type=lecture']
];
?>

<footer class="wf-public-footer bg-[#111111] text-white">
    <div class="mx-auto max-w-7xl px-5 pt-16 pb-8 sm:px-8 sm:pt-20 lg:px-12">
        <!-- Main Footer Content -->
        <div class="wf-footer-grid grid gap-12 lg:grid-cols-12 lg:gap-8">
            <!-- Brand Information -->
            <div class="wf-footer-brand lg:col-span-5">
                <a href="<?php echo e($footerBaseUrl); ?>index.php" class="inline-flex items-center gap-3">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-ftmk-yellow text-ftmk-black">
                        <i data-lucide="map-pinned" class="h-6 w-6"></i>
                    </div>
                    <div>
                        <span class="block text-xl font-bold tracking-tight"><?= e(APP_NAME) ?></span>
                        <span class="block text-[10px] font-medium tracking-[0.1em] text-white/50">FTMK CAMPUS NAVIGATION</span>
                    </div>
                </a>
                <p class="mt-6 max-w-sm text-sm leading-8 text-white/60">
                    <?php echo e(t('footer_description')); ?>
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs text-white/70">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 text-ftmk-yellow"></i>
                        FTMK, UTeM
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs text-white/70">
                        <i data-lucide="navigation" class="h-3.5 w-3.5 text-ftmk-yellow"></i>
                        <?php echo e(t('footer_campus_navigation')); ?>
                    </span>
                </div>
            </div>
            <!-- Explore Links -->
            <div class="lg:col-span-2 lg:col-start-7">
                <h3 class="mb-6 text-sm font-semibold text-white"><?php echo e(t('footer_explore')); ?></h3>
                <ul class="space-y-4">
                    <?php foreach ($footerExplore as $link): ?>
                        <li>
                            <a href="<?php echo e($footerBaseUrl . $link['url']); ?>" class="text-sm text-white/55 transition-colors duration-200 hover:text-ftmk-yellow">
                                <?php echo e($link['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <!-- Quick Access Links -->
            <div class="lg:col-span-3">
                <h3 class="mb-6 text-sm font-semibold text-white"><?php echo e(t('footer_quick_access')); ?></h3>
                <ul class="space-y-4">
                    <?php foreach ($footerQuickLinks as $link): ?>
                        <li>
                            <a href="<?php echo e($footerBaseUrl . $link['url']); ?>" class="text-sm text-white/55 transition-colors duration-200 hover:text-ftmk-yellow">
                                <?php echo e($link['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <!-- University Branding -->
        <div class="mt-14 border-t border-white/10 pt-10">
            <div class="flex flex-col gap-8 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-white"><?php echo e(t('footer_faculty_name')); ?></p>
                    <p class="mt-2 text-xs leading-6 text-white/50">Universiti Teknikal Malaysia Melaka (UTeM)</p>
                </div>
                <div class="flex flex-wrap items-center gap-6">
                    <!-- FTMK White Logo -->
                    <img src="<?php echo e($footerBaseUrl); ?>assets/images/branding/ftmk-white.png"
                         alt="FTMK Logo" class="h-12 w-auto max-w-[140px] object-contain sm:h-14" loading="lazy">
                    <div class="hidden h-10 w-px bg-white/15 sm:block"></div>
                    <!-- UTeM White Logo -->
                    <img src="<?php echo e($footerBaseUrl); ?>assets/images/branding/utem-white.png"
                         alt="Universiti Teknikal Malaysia Melaka Logo"
                         class="h-12 w-auto max-w-[160px] object-contain sm:h-14" loading="lazy">
                </div>
            </div>
        </div>
        <!-- Bottom Footer -->
        <div class="mt-10 flex flex-col gap-4 border-t border-white/10 pt-7 text-xs text-white/40 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; <?php echo date('Y'); ?> <?= e(APP_NAME) ?>. <?php echo e(t('footer_rights_reserved')); ?></p>
            <p><?php echo e(t('footer_designed_for')); ?></p>
        </div>
    </div>
</footer>

<?php require_once __DIR__ . '/wayfinder-chatbot.php'; ?>
