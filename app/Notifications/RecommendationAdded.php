<?php

namespace App\Notifications;

use App\Models\Recommendation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RecommendationAdded extends Notification
{
    use Queueable;

    public function __construct(public Recommendation $recommendation)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $recommendation = $this->recommendation->loadMissing(['car', 'author']);
        $car = $recommendation->car;

        return [
            'kind' => 'recommendation',
            'recommendation_id' => $recommendation->id,
            'car_id' => $recommendation->car_id,
            'car' => $car ? trim($car->brand.' '.$car->model).' ('.($car->license_plate ?: 'без номера').')' : null,
            'category' => $recommendation->category,
            'title' => 'Новая рекомендация по обслуживанию вашего автомобиля',
            'body' => $recommendation->title,
            'author' => $recommendation->author?->full_name,
            'url' => route('cars.detail', $recommendation->car_id),
        ];
    }
}
