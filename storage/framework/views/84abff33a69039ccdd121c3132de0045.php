<?php if (isset($component)) { $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54 = $attributes; } ?>
<?php $component = App\View\Components\AppLayout::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-layout'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\App\View\Components\AppLayout::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php
        $roleLabel = $user->isAdmin() ? 'Администратор' : ($user->isManager() ? 'Менеджер' : ($user->isMechanic() ? 'Механик' : ($user->isClient() ? 'Клиент' : 'Сотрудник')));
        $hour = (int) now()->format('H');
        $greeting = $hour < 6 ? 'Доброй ночи' : ($hour < 12 ? 'Доброе утро' : ($hour < 18 ? 'Добрый день' : 'Добрый вечер'));
    ?>

    <div class="space-y-6">
        
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700"><?php echo e(now()->translatedFormat('l, d F Y')); ?></div>
                <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl"><?php echo e($greeting); ?>, <?php echo e($user->name); ?>!</h1>
                <p class="mt-1 muted"><?php echo e($user->isClient() ? 'Ваш автомобиль и записи под контролем.' : ($user->isMechanic() ? 'Ваши записи и заказы на сегодня.' : 'Сводка по автосервису и текущим записям.')); ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge bg-teal-100 text-teal-800"><?php echo e($roleLabel); ?></span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->branch): ?>
                    <span class="chip"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'building','class' => 'h-3.5 w-3.5']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'building','class' => 'h-3.5 w-3.5']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> <?php echo e($user->branch->name); ?></span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isClient()): ?>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.4fr_1fr]">
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-teal-800 via-teal-700 to-emerald-800 p-6 text-white shadow-lg">
                    <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="relative flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-100/80">Кошелёк автосервиса</div>
                            <div class="mt-2 text-4xl font-extrabold tracking-tight"><?php echo e(number_format($user->getBalance(), 2, '.', ' ')); ?> ₽</div>
                            <div class="mt-2 flex flex-wrap gap-2 text-xs text-teal-100/80">
                                <span class="rounded-full bg-white/10 px-2.5 py-1">Скидка <?php echo e($user->discount); ?>%</span>
                                <span class="rounded-full bg-white/10 px-2.5 py-1">Промокодов: <?php echo e($clientPromoCount ?? 0); ?></span>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="<?php echo e(route('booking.index')); ?>" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-teal-800 hover:bg-teal-50"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'calendar','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'calendar','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Записаться</a>
                            <a href="<?php echo e(route('wallet.index')); ?>" class="inline-flex items-center gap-2 rounded-xl border border-white/30 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/10"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'wallet','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'wallet','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Пополнить</a>
                        </div>
                    </div>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">Ближайшая запись</h2>
                        <a href="<?php echo e(route('orders.index')); ?>" class="text-xs font-semibold text-teal-700 hover:underline">Все →</a>
                    </div>
                    <?php $next = ($clientUpcoming ?? collect())->first(); ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($next): ?>
                        <div class="mt-3 rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-100">
                            <div class="flex items-center justify-between gap-2">
                                <span class="badge <?php echo e(\App\Models\Order::statusColor($next->status)); ?>"><?php echo e(\App\Models\Order::statusLabel($next->status)); ?></span>
                                <span class="text-xs font-bold text-stone-500">#<?php echo e($next->id); ?></span>
                            </div>
                            <div class="mt-2 text-lg font-extrabold text-stone-900"><?php echo e($next->ordered_at?->translatedFormat('d F, H:i')); ?></div>
                            <div class="mt-1 text-sm text-stone-600"><?php echo e($next->employee?->full_name ?? 'Мастер уточняется'); ?> <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($next->branch): ?>· <?php echo e($next->branch->name); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                            <div class="mt-1 text-xs text-stone-400"><?php echo e($next->car?->brand); ?> <?php echo e($next->car?->model); ?> · <?php echo e($next->items->where('type', 'service')->map(fn ($i) => $i->service?->name)->filter()->join(', ')); ?></div>
                            <a href="<?php echo e(route('orders.detail', $next->id)); ?>" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Подробнее о записи →</a>
                        </div>
                    <?php else: ?>
                        <div class="mt-3 rounded-2xl border border-dashed border-stone-200 py-8 text-center">
                            <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'calendar','class' => 'mx-auto h-8 w-8 text-stone-300']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'calendar','class' => 'mx-auto h-8 w-8 text-stone-300']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                            <p class="mt-2 text-sm text-stone-400">Записей пока нет</p>
                            <a href="<?php echo e(route('booking.index')); ?>" class="mt-2 inline-flex text-xs font-bold text-teal-700 hover:underline">Записаться онлайн →</a>
                        </div>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-700"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'car','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'car','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></span><h2 class="text-sm font-bold text-stone-800">Мои автомобили</h2></div>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $clientCars ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $car): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('cars.detail', $car->id)); ?>" class="flex items-center justify-between rounded-xl bg-stone-50 px-3 py-2 text-sm ring-1 ring-stone-100 hover:bg-stone-100">
                                <span class="font-semibold text-stone-800"><?php echo e($car->brand); ?> <?php echo e($car->model); ?></span>
                                <span class="text-xs text-stone-400"><?php echo e($car->license_plate ?: $car->year); ?></span>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Автомобилей нет</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <a href="<?php echo e(route('cars.index')); ?>" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Управлять гаражом →</a>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'sparkles','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'sparkles','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></span><h2 class="text-sm font-bold text-stone-800">Рекомендации</h2></div>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $clientRecommendations ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $recommendation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('cars.detail', $recommendation->car_id)); ?>" class="block rounded-xl border border-stone-100 px-3 py-2 hover:bg-stone-50">
                                <div class="text-xs font-bold text-stone-800"><?php echo e($recommendation->title); ?></div>
                                <div class="mt-0.5 text-[11px] text-stone-400"><?php echo e($recommendation->car?->brand); ?> <?php echo e($recommendation->car?->model); ?> · <?php echo e($recommendation->created_at->format('d.m.Y')); ?></div>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Пока нет рекомендаций</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="card card-pad">
                    <div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'clipboard','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'clipboard','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></span><h2 class="text-sm font-bold text-stone-800">Активные заказы</h2></div>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $clientActiveOrders ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="block rounded-xl border-l-4 border-teal-500 bg-teal-50/60 px-3 py-2">
                                <div class="flex items-center justify-between"><span class="text-xs font-bold text-stone-800">#<?php echo e($order->id); ?></span><span class="text-[10px] font-semibold text-teal-700"><?php echo e(\App\Models\Order::statusLabel($order->status)); ?></span></div>
                                <div class="mt-0.5 text-[11px] text-stone-500"><?php echo e($order->ordered_at?->format('d.m.Y H:i')); ?> · <?php echo e(number_format($order->total_amount, 0, '.', ' ')); ?> ₽</div>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Активных заказов нет</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-100 p-5">
                    <h2 class="section-title">История заказов</h2>
                    <a href="<?php echo e(route('orders.index')); ?>" class="text-xs font-semibold text-teal-700 hover:underline">Все заказы →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>№</th><th>Дата</th><th>Авто</th><th>Статус</th><th>Оплата</th><th class="text-right">Сумма</th></tr></thead>
                        <tbody>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = ($clientOrders ?? collect())->take(8); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                                <tr>
                                    <td><a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="font-bold text-teal-700 hover:underline">#<?php echo e($order->id); ?></a></td>
                                    <td class="text-stone-500"><?php echo e($order->ordered_at?->format('d.m.Y H:i')); ?></td>
                                    <td class="text-stone-700"><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?></td>
                                    <td><span class="badge <?php echo e(\App\Models\Order::statusColor($order->status)); ?>"><?php echo e(\App\Models\Order::statusLabel($order->status)); ?></span></td>
                                    <td class="text-xs text-stone-500"><?php echo e(\App\Models\Order::paymentStatusLabel($order->payment_status)); ?></td>
                                    <td class="text-right font-bold"><?php echo e(number_format($order->total_amount, 0, '.', ' ')); ?> ₽</td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr><td colspan="6" class="py-8 text-center text-stone-400">Заказов пока нет</td></tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isAdmin()): ?>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <div class="stat"><div class="stat-label">Пользователи</div><div class="stat-value"><?php echo e($usersCount ?? 0); ?></div><div class="mt-1 text-[11px] text-stone-400"><?php echo e($clientsCount ?? 0); ?> клиентов · <?php echo e($employeesCount ?? 0); ?> сотрудников</div></div>
                <div class="stat"><div class="stat-label">Заказы</div><div class="stat-value text-teal-700"><?php echo e($ordersCount ?? 0); ?></div><div class="mt-1 text-[11px] text-stone-400"><?php echo e($activeOrders ?? 0); ?> активных · <?php echo e($ordersToday ?? 0); ?> сегодня</div></div>
                <div class="stat"><div class="stat-label">Выручка за месяц</div><div class="stat-value text-emerald-700"><?php echo e(number_format($revenueMonth ?? 0, 0, '.', ' ')); ?> ₽</div><div class="mt-1 text-[11px] text-stone-400">всего <?php echo e(number_format($paymentsTotal ?? 0, 0, '.', ' ')); ?> ₽</div></div>
                <div class="stat"><div class="stat-label">Запчасти</div><div class="stat-value text-amber-700"><?php echo e($partsCount ?? 0); ?></div><div class="mt-1 text-[11px] text-rose-500"><?php echo e($lowStockCount ?? 0); ?> с малым остатком</div></div>
                <div class="stat"><div class="stat-label">Филиалы</div><div class="stat-value"><?php echo e($branchesCount ?? 0); ?></div><div class="mt-1 text-[11px] text-stone-400"><?php echo e($suppliersCount ?? 0); ?> поставщиков</div></div>
                <div class="stat"><div class="stat-label">Боксы заняты</div><div class="stat-value text-sky-700"><?php echo e($busyWorkplaces ?? 0); ?>/<?php echo e($totalWorkplaces ?? 0); ?></div><div class="mt-1 text-[11px] text-stone-400">сейчас в работе</div></div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $branches ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                    <div class="card card-pad">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-2"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-700"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'building','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'building','class' => 'h-4 w-4']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?></span><div><div class="text-sm font-bold text-stone-900"><?php echo e($branch->name); ?></div><div class="text-[11px] text-stone-400"><?php echo e($branch->address); ?></div></div></div>
                            <span class="badge bg-stone-100 text-stone-600"><?php echo e($branch->working_hours); ?></span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-stone-500">
                            <span class="chip"><?php echo e($branch->workplaces_count); ?> боксов</span>
                            <span class="chip"><?php echo e($branch->mechanics_count); ?> механиков</span>
                            <span class="chip"><?php echo e($branch->managers_count); ?> менеджер</span>
                        </div>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card overflow-hidden xl:col-span-2">
                    <div class="flex items-center justify-between border-b border-stone-100 p-5"><h2 class="section-title">Последние заказы</h2><a href="<?php echo e(route('orders.index')); ?>" class="text-xs font-semibold text-teal-700 hover:underline">Все →</a></div>
                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>№</th><th>Клиент</th><th>Авто</th><th>Статус</th><th class="text-right">Сумма</th></tr></thead>
                            <tbody>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $recentOrders ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                                    <tr>
                                        <td><a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="font-bold text-teal-700 hover:underline">#<?php echo e($order->id); ?></a></td>
                                        <td class="text-stone-700"><?php echo e($order->client?->full_name); ?></td>
                                        <td class="text-stone-500"><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?></td>
                                        <td><span class="badge <?php echo e(\App\Models\Order::statusColor($order->status)); ?>"><?php echo e(\App\Models\Order::statusLabel($order->status)); ?></span></td>
                                        <td class="text-right font-bold"><?php echo e(number_format($order->total_amount, 0, '.', ' ')); ?> ₽</td>
                                    </tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                    <tr><td colspan="5" class="py-8 text-center text-stone-400">Заказов нет</td></tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="card card-pad">
                        <h2 class="section-title">Ближайшие записи</h2>
                        <div class="mt-3 space-y-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $upcomingBookings ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $booking): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                                <a href="<?php echo e(route('orders.detail', $booking->id)); ?>" class="block rounded-xl border border-stone-100 px-3 py-2 hover:bg-stone-50">
                                    <div class="flex items-center justify-between text-xs"><span class="font-bold text-stone-800"><?php echo e($booking->ordered_at?->format('d.m H:i')); ?></span><span class="text-stone-400"><?php echo e($booking->branch?->name); ?></span></div>
                                    <div class="mt-0.5 text-[11px] text-stone-500"><?php echo e($booking->client?->name); ?> · <?php echo e($booking->employee?->name); ?> · <?php echo e($booking->car?->brand); ?> <?php echo e($booking->car?->model); ?></div>
                                </a>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <p class="text-sm text-stone-400">Будущих записей нет</p>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>

                    <div class="card card-pad">
                        <h2 class="section-title">Быстрые действия</h2>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs font-semibold">
                            <a href="<?php echo e(route('users.index')); ?>" class="rounded-xl bg-teal-700 px-3 py-2.5 text-center text-white hover:bg-teal-800">Пользователи</a>
                            <a href="<?php echo e(route('branches.index')); ?>" class="rounded-xl bg-stone-800 px-3 py-2.5 text-center text-white hover:bg-stone-900">Филиалы</a>
                            <a href="<?php echo e(route('parts.index')); ?>" class="rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Запчасти</a>
                            <a href="<?php echo e(route('promo.index')); ?>" class="rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Промокоды</a>
                            <a href="<?php echo e(route('purchases.index')); ?>" class="col-span-2 rounded-xl border border-stone-200 px-3 py-2.5 text-center text-stone-600 hover:bg-stone-50">Закупки у поставщиков</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isEmployee() && $user->isManager()): ?>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-2xl bg-gradient-to-br from-emerald-700 to-teal-800 p-5 text-white shadow-sm"><div class="text-xs text-emerald-100/90">Выручка за сегодня</div><div class="mt-2 text-2xl font-extrabold"><?php echo e(number_format($revenueDay ?? 0, 0, '.', ' ')); ?> ₽</div></div>
                <div class="rounded-2xl bg-gradient-to-br from-teal-700 to-teal-900 p-5 text-white shadow-sm"><div class="text-xs text-teal-100/90">За неделю</div><div class="mt-2 text-2xl font-extrabold"><?php echo e(number_format($revenueWeek ?? 0, 0, '.', ' ')); ?> ₽</div></div>
                <div class="rounded-2xl bg-gradient-to-br from-stone-700 to-stone-900 p-5 text-white shadow-sm"><div class="text-xs text-stone-300">За месяц</div><div class="mt-2 text-2xl font-extrabold"><?php echo e(number_format($revenueMonth ?? 0, 0, '.', ' ')); ?> ₽</div></div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card card-pad">
                    <h2 class="section-title">Заказы по статусам <span class="text-sm font-normal text-stone-400">всего <?php echo e($totalOrders ?? 0); ?></span></h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $ordersByStatus ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <div class="flex items-center justify-between rounded-lg bg-stone-50 px-3 py-2 text-sm">
                                <span class="flex items-center gap-2"><span class="badge <?php echo e(\App\Models\Order::statusColor($status)); ?>"><?php echo e(\App\Models\Order::statusLabel($status)); ?></span></span>
                                <span class="font-bold text-stone-800"><?php echo e($count); ?></span>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Нет данных</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Занятость боксов</h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $workplaceOccupancy ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <div class="flex items-center justify-between rounded-lg px-3 py-2 text-sm <?php echo e($row['busy'] ? 'bg-rose-50' : 'bg-emerald-50'); ?>">
                                <span class="text-stone-700"><?php echo e($row['workplace']->room?->name); ?> · <?php echo e($row['workplace']->name); ?></span>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($row['busy']): ?>
                                    <a href="<?php echo e(route('orders.detail', $row['order']->id)); ?>" class="text-xs font-bold text-rose-700 hover:underline">Занят #<?php echo e($row['order']->id); ?></a>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-emerald-700">Свободен</span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-100 p-5">
                        <h2 class="section-title">Сотрудники и прогресс</h2>
                        <form method="GET" action="<?php echo e(route('dashboard')); ?>" class="flex gap-2 text-sm">
                            <select name="position" class="rounded-lg border-stone-300 text-xs" onchange="this.form.submit()">
                                <option value="all" <?php if(($employeePositionFilter ?? 'all') === 'all'): echo 'selected'; endif; ?>>Все должности</option>
                                <option value="manager" <?php if(($employeePositionFilter ?? '') === 'manager'): echo 'selected'; endif; ?>>Менеджеры</option>
                                <option value="mechanic" <?php if(($employeePositionFilter ?? '') === 'mechanic'): echo 'selected'; endif; ?>>Механики</option>
                            </select>
                            <select name="sort" class="rounded-lg border-stone-300 text-xs" onchange="this.form.submit()">
                                <option value="completed" <?php if(($employeeSort ?? 'completed') === 'completed'): echo 'selected'; endif; ?>>По завершённым</option>
                                <option value="active" <?php if(($employeeSort ?? '') === 'active'): echo 'selected'; endif; ?>>По активным</option>
                                <option value="revenue" <?php if(($employeeSort ?? '') === 'revenue'): echo 'selected'; endif; ?>>По выручке</option>
                                <option value="name" <?php if(($employeeSort ?? '') === 'name'): echo 'selected'; endif; ?>>По имени</option>
                            </select>
                        </form>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-modern">
                            <thead><tr><th>Сотрудник</th><th>Должность</th><th class="text-center">Активных</th><th class="text-center">Завершено</th><th class="text-right">Выручка</th></tr></thead>
                            <tbody>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $employeeRows ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                                    <tr>
                                        <td class="font-medium text-stone-800"><?php echo e($row['employee']->full_name); ?></td>
                                        <td class="text-xs text-stone-500"><?php echo e($row['employee']->staff_role === 'mechanic' ? 'Механик' : ($row['employee']->staff_role === 'manager' ? 'Менеджер' : $row['employee']->position)); ?></td>
                                        <td class="text-center"><?php echo e($row['active_count']); ?></td>
                                        <td class="text-center font-bold"><?php echo e($row['completed_count']); ?></td>
                                        <td class="text-right"><?php echo e(number_format($row['revenue'], 0, '.', ' ')); ?> ₽</td>
                                    </tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                    <tr><td colspan="5" class="py-8 text-center text-stone-400">Сотрудников нет</td></tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title text-rose-800">Критический остаток запчастей</h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $lowStockParts ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $part): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <div class="flex items-center justify-between rounded-lg bg-rose-50/60 px-3 py-2 text-sm">
                                <span class="text-stone-700"><?php echo e($part->name); ?></span>
                                <span class="font-bold text-rose-600"><?php echo e((int) ($part->stock_qty ?? 0)); ?> шт.</span>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Все позиции в норме</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                    <a href="<?php echo e(route('parts.index')); ?>" class="mt-3 inline-flex text-xs font-bold text-teal-700 hover:underline">Каталог запчастей →</a>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isMechanic()): ?>
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card card-pad xl:col-span-2">
                    <div class="flex items-center justify-between">
                        <h2 class="section-title">Расписание на сегодня</h2>
                        <span class="chip"><?php echo e(now()->translatedFormat('d F')); ?></span>
                    </div>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mechanicToday ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="flex flex-wrap items-center gap-3 rounded-xl border border-stone-100 px-3 py-2.5 hover:bg-stone-50">
                                <span class="w-14 shrink-0 text-sm font-extrabold text-teal-800"><?php echo e($order->ordered_at?->format('H:i')); ?></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-stone-800"><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?> · <?php echo e($order->car?->license_plate); ?></span>
                                    <span class="block text-[11px] text-stone-400"><?php echo e($order->client?->full_name); ?> · <?php echo e($order->branch?->name); ?> · <?php echo e($order->workplace?->name ?? 'бокс не назначен'); ?></span>
                                </span>
                                <span class="badge <?php echo e(\App\Models\Order::statusColor($order->status)); ?>"><?php echo e(\App\Models\Order::statusLabel($order->status)); ?></span>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="rounded-xl border border-dashed border-stone-200 py-8 text-center text-sm text-stone-400">На сегодня записей нет</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Мои заказы в работе</h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mechanicActive ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="block rounded-xl border border-amber-100 bg-amber-50/60 px-3 py-2 hover:bg-amber-50">
                                <div class="flex items-center justify-between"><span class="text-sm font-bold text-stone-800">#<?php echo e($order->id); ?></span><span class="text-[10px] font-bold text-amber-700"><?php echo e($order->workplace?->name); ?></span></div>
                                <div class="mt-0.5 text-[11px] text-stone-500"><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?> · <?php echo e($order->client?->name); ?></div>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Нет активных назначений</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="card card-pad">
                    <h2 class="section-title">Ближайшие записи</h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mechanicUpcoming ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="flex items-center justify-between rounded-xl border border-stone-100 px-3 py-2 text-sm hover:bg-stone-50">
                                <span><span class="font-semibold text-stone-800"><?php echo e($order->ordered_at?->format('d.m H:i')); ?></span> · <?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?></span>
                                <span class="text-[11px] text-stone-400"><?php echo e($order->branch?->name); ?></span>
                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Будущих записей нет</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="card card-pad">
                    <h2 class="section-title">Очередь (принятые)</h2>
                    <div class="mt-3 space-y-2">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mechanicQueue ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                            <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="block rounded-xl border border-sky-100 bg-sky-50/50 px-3 py-2 text-sm hover:bg-sky-50">
                                <span class="font-bold text-stone-800">#<?php echo e($order->id); ?></span> · <?php echo e($order->client?->full_name); ?> · <?php echo e($order->car?->license_plate); ?>

                            </a>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <p class="text-sm text-stone-400">Очередь пуста</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-stone-100 p-5"><h2 class="section-title">Недавно завершённые мной</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-modern">
                        <thead><tr><th>№</th><th>Авто</th><th>Дата</th><th class="text-right">Сумма</th></tr></thead>
                        <tbody>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $mechanicCompleted ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                                <tr>
                                    <td><a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="font-bold text-teal-700 hover:underline">#<?php echo e($order->id); ?></a></td>
                                    <td><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?></td>
                                    <td class="text-stone-500"><?php echo e($order->completed_at?->format('d.m.Y')); ?></td>
                                    <td class="text-right font-bold"><?php echo e(number_format($order->total_amount, 0, '.', ' ')); ?> ₽</td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr><td colspan="4" class="py-8 text-center text-stone-400">Пока нет завершённых</td></tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isEmployee() && ! $user->isManager() && ! $user->isMechanic()): ?>
            <div class="card card-pad">
                <h2 class="section-title">Рабочий стол сотрудника</h2>
                <p class="mt-1 muted">Откройте заказы или записи, чтобы начать работу.</p>
                <div class="mt-4 flex gap-2">
                    <a href="<?php echo e(route('orders.index')); ?>" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white">Заказы</a>
                    <a href="<?php echo e(route('booking.index')); ?>" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-600">Записаться</a>
                </div>
            </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $attributes = $__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__attributesOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54)): ?>
<?php $component = $__componentOriginal9ac128a9029c0e4701924bd2d73d7f54; ?>
<?php unset($__componentOriginal9ac128a9029c0e4701924bd2d73d7f54); ?>
<?php endif; ?>
<?php /**PATH C:\Users\1\php_project\crm\resources\views/dashboard.blade.php ENDPATH**/ ?>