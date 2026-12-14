<?php

use App\Livewire\Concerns\WithCompleteOrderConfirmation;
use App\Livewire\Concerns\WithDeleteConfirmation;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\WithPagination;

?>

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-[0.18em] text-teal-700">Работа</div>
            <h1 class="mt-1 text-2xl font-extrabold text-stone-900 sm:text-3xl">Заказы</h1>
            <p class="mt-1 muted">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isClient()): ?> Ваши записи и заказы.
                <?php elseif($user->isMechanic()): ?> Заказы, назначенные на вас.
                <?php else: ?> Все записи сервиса, оплаты и статусы.
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </p>
        </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isAdmin() || $user->isManager()): ?>
            <a href="<?php echo e(route('orders.detail', ['id' => 'new'])); ?>" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-800">
                <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'plus','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'plus','class' => 'h-4 w-4']); ?>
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
<?php endif; ?> Создать заказ
            </a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session()->has('order_error')): ?>
        <div class="mb-5 alert-error"><?php echo e(session('order_error')); ?></div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div class="card overflow-hidden">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4 md:flex-row md:items-center md:justify-between">
            <div class="flex w-full gap-2 overflow-x-auto pb-1 md:w-auto md:pb-0">
                <button wire:click="setFilter('')" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold <?php echo e($filterStatus === '' ? 'bg-stone-800 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50'); ?>">Все</button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                    <button wire:click="setFilter('<?php echo e($key); ?>')" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold <?php echo e($filterStatus === $key ? 'bg-teal-700 text-white' : 'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50'); ?>"><?php echo e($status['label']); ?></button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
            <div class="relative w-full md:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'search','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'search','class' => 'h-4 w-4']); ?>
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
<?php endif; ?></span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="№, клиент, мастер, номер…" class="field pl-9">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-modern">
                <thead>
                    <tr>
                        <th>Заказ</th>
                        <th>Клиент / авто</th>
                        <th>Запись</th>
                        <th>Мастер / филиал</th>
                        <th>Статус</th>
                        <th>Оплата</th>
                        <th class="text-right">Итого</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoop($loop->index); ?><?php endif; ?>
                        <tr>
                            <td>
                                <div class="font-bold text-stone-900">#<?php echo e($order->id); ?></div>
                                <div class="text-[11px] text-stone-400"><?php echo e($order->created_at->format('d.m.Y')); ?></div>
                            </td>
                            <td>
                                <div class="text-sm font-semibold text-stone-800"><?php echo e($order->client?->full_name ?? $order->client?->name ?? 'Неизвестен'); ?></div>
                                <div class="text-[11px] text-stone-500"><?php echo e($order->car?->brand); ?> <?php echo e($order->car?->model); ?> · <?php echo e($order->car?->license_plate ?? 'б/н'); ?></div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="text-sm font-medium text-stone-700"><?php echo e($order->ordered_at?->format('d.m.Y')); ?></div>
                                <div class="text-[11px] text-stone-400"><?php echo e($order->ordered_at?->format('H:i')); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->deadline): ?>–<?php echo e($order->deadline->format('H:i')); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></div>
                            </td>
                            <td>
                                <div class="text-sm text-stone-700"><?php echo e($order->employee?->full_name ?? '—'); ?></div>
                                <div class="text-[11px] text-stone-400"><?php echo e($order->branch?->name ?? 'Филиал не указан'); ?></div>
                            </td>
                            <td><span class="badge <?php echo e($statuses[$order->status]['color'] ?? 'bg-stone-100 text-stone-600'); ?>"><?php echo e($statuses[$order->status]['label'] ?? $order->status); ?></span></td>
                            <td>
                                <span class="badge <?php echo e($order->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->payment_status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700')); ?>">
                                    <?php echo e(Order::paymentStatusLabel($order->payment_status)); ?>

                                </span>
                            </td>
                            <td class="whitespace-nowrap text-right font-bold text-stone-900"><?php echo e(number_format($order->total_amount, 0, '.', ' ')); ?> ₽</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="<?php echo e(route('orders.detail', $order->id)); ?>" class="text-xs font-semibold text-teal-700 hover:underline">Открыть</a>

                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isMechanic() && $order->employee_id === $user->id): ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(in_array($order->status, ['new', 'accepted'])): ?>
                                        <button wire:click="changeStatus(<?php echo e($order->id); ?>, 'in_progress')" class="ml-3 text-xs font-semibold text-amber-700 hover:underline">В работу</button>
                                    <?php elseif($order->status === 'in_progress'): ?>
                                        <button wire:click="changeStatus(<?php echo e($order->id); ?>, 'ready')" class="ml-3 text-xs font-semibold text-violet-700 hover:underline">Готово</button>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php elseif($user->isAdmin() || $user->isManager()): ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->status === 'new'): ?>
                                        <button wire:click="changeStatus(<?php echo e($order->id); ?>, 'accepted')" class="ml-3 text-xs font-semibold text-sky-700 hover:underline">Принять</button>
                                    <?php elseif($order->status === 'accepted'): ?>
                                        <button wire:click="changeStatus(<?php echo e($order->id); ?>, 'in_progress')" class="ml-3 text-xs font-semibold text-amber-700 hover:underline">В работу</button>
                                    <?php elseif($order->status === 'in_progress'): ?>
                                        <button wire:click="changeStatus(<?php echo e($order->id); ?>, 'ready')" class="ml-3 text-xs font-semibold text-violet-700 hover:underline">Готов</button>
                                    <?php elseif($order->status === 'ready'): ?>
                                        <button wire:click="askCompleteOrder(<?php echo e($order->id); ?>, <?php echo \Illuminate\Support\Js::from('заказ #'.$order->id)->toHtml() ?>)" class="ml-3 text-xs font-semibold text-emerald-700 hover:underline">Завершить</button>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->isAdmin()): ?>
                                        <button wire:click="askDelete(<?php echo e($order->id); ?>, <?php echo \Illuminate\Support\Js::from('заказ #'.$order->id)->toHtml() ?>)" class="ml-3 text-xs font-semibold text-rose-500 hover:underline">Удалить</button>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </td>
                        </tr>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <tr><td colspan="8" class="py-12 text-center text-stone-400">Заказов пока нет</td></tr>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="p-4"><?php echo e($orders->links()); ?></div>
    </div>

    <?php echo $__env->make('livewire.partials.complete-order-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('livewire.partials.delete-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div><?php /**PATH C:\Users\1\php_project\crm\resources\views\livewire/order-list.blade.php ENDPATH**/ ?>