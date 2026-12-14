<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

        <title><?php echo e(config('app.name', 'АвтоМастер')); ?></title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800&display=swap" rel="stylesheet" />

        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    </head>
    <body class="font-sans antialiased">
        <div x-data="{ mobileNav: false }" class="min-h-screen">
            <header class="sticky top-0 z-40 border-b border-stone-200/80 bg-[#f4f6f2]/90 backdrop-blur">
                <?php echo $__env->make('layouts.navigation', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </header>

            
            <div x-cloak x-show="mobileNav" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-stone-900/40 backdrop-blur-sm" @click="mobileNav = false"></div>
                <div x-show="mobileNav"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="-translate-y-4 opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="translate-y-0 opacity-100"
                     x-transition:leave-end="-translate-y-4 opacity-0"
                     class="relative mx-3 mt-3 max-h-[85vh] overflow-y-auto rounded-3xl bg-white p-4 shadow-2xl">
                    <?php echo $__env->make('layouts.navigation', ['mobile' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>

            <main class="mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('message')): ?>
                    <div class="mb-5 alert-success"><?php echo e(session('message')); ?></div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <?php echo e($slot); ?>

            </main>
        </div>
    </body>
</html>
<?php /**PATH C:\Users\1\php_project\crm\resources\views/layouts/app.blade.php ENDPATH**/ ?>