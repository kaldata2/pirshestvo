<?php

namespace App\Filament\Widgets;

use App\Models\EventInquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $month = Order::where('status', '!=', 'cancelled')->where('created_at', '>=', now()->startOfMonth());

        return [
            Stat::make('Нови поръчки', Order::where('status', 'new')->count())
                ->description('Доставки днес: '.Order::whereDate('delivery_date', today())->where('status', '!=', 'cancelled')->count())
                ->url(\App\Filament\Resources\Orders\OrderResource::getUrl('index')),
            Stat::make('Оборот този месец', Money::format((int) (clone $month)->sum('total_cents'), 'bg'))
                ->description('Поръчки: '.(clone $month)->count()),
            Stat::make('Нови запитвания за събития', EventInquiry::where('status', 'new')->count())
                ->url(\App\Filament\Resources\EventInquiries\EventInquiryResource::getUrl('index')),
            Stat::make('Абонати за бюлетин', NewsletterSubscriber::whereNull('unsubscribed_at')->count()),
        ];
    }
}
