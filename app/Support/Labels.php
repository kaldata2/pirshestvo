<?php

namespace App\Support;

/** Етикети за админ панела (само на български). */
class Labels
{
    public const ORDER_STATUS = ['new' => 'Нова', 'confirmed' => 'Потвърдена', 'preparing' => 'Приготвя се', 'delivering' => 'Доставя се', 'done' => 'Изпълнена', 'cancelled' => 'Отказана'];

    public const PAYMENT_STATUS = ['pending' => 'Чака плащане', 'deposit' => 'Платено капаро', 'paid' => 'Платена', 'refunded' => 'Върната', 'failed' => 'Неуспешна'];

    public const PAYMENT_METHOD = ['card' => 'Карта онлайн', 'cash' => 'В брой при доставка', 'bank' => 'Банков превод'];

    public const INQUIRY_STATUS = ['new' => 'Ново', 'offer_sent' => 'Изпратена оферта', 'accepted' => 'Прието', 'declined' => 'Отказано', 'done' => 'Проведено'];

    public const EVENT_TYPES = ['wedding' => 'Сватба', 'birthday' => 'Рожден ден', 'corporate' => 'Фирмено събитие', 'conference' => 'Конференция', 'christening' => 'Кръщене', 'graduation' => 'Бал', 'office' => 'Офис кетъринг', 'private' => 'Частно парти', 'other' => 'Друго'];

    public const SERVICE_STYLES = ['finger' => 'Фуршет', 'cocktail' => 'Коктейл', 'buffet' => 'Блок маса', 'banquet' => 'Банкет със сервиране', 'coffee' => 'Кафе пауза', 'boxes' => 'Индивидуални кутии'];

    public const ALLERGENS = ['gluten' => 'Глутен', 'crustaceans' => 'Ракообразни', 'eggs' => 'Яйца', 'fish' => 'Риба', 'peanuts' => 'Фъстъци', 'soy' => 'Соя', 'milk' => 'Мляко', 'nuts' => 'Ядки', 'celery' => 'Целина', 'mustard' => 'Горчица', 'sesame' => 'Сусам', 'sulphites' => 'Сулфити', 'lupin' => 'Лупина', 'molluscs' => 'Мекотели'];

    public const DIETS = ['vegetarian' => 'Вегетарианско', 'vegan' => 'Веганско', 'gluten_free' => 'Без глутен', 'lactose_free' => 'Без лактоза', 'spicy' => 'Люто'];

    public const COUPON_TYPES = ['percent' => 'Процент отстъпка', 'fixed' => 'Сума отстъпка', 'delivery' => 'Безплатна доставка'];
}
