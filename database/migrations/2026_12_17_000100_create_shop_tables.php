<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('locale', 5)->default('bg')->after('phone');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug', 160)->unique();
            $table->string('sku', 60)->nullable();
            $table->json('name');
            $table->json('short')->nullable();
            $table->json('description')->nullable();
            $table->json('ingredients')->nullable();
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('compare_at_cents')->nullable(); // стара цена при намаление
            $table->unsignedSmallInteger('pieces')->nullable();      // брой хапки в платото
            $table->unsignedSmallInteger('serves_min')->nullable();  // за колко души
            $table->unsignedSmallInteger('serves_max')->nullable();
            $table->unsignedInteger('weight_g')->nullable();
            $table->json('allergens')->nullable();
            $table->json('diets')->nullable();
            $table->unsignedSmallInteger('min_qty')->default(1);
            $table->unsignedSmallInteger('lead_hours')->default(24); // поръчва се поне толкова часа предварително
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_new')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'category_id', 'sort_order']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('credit')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedInteger('fee_cents')->default(0);
            $table->unsignedInteger('free_from_cents')->nullable();
            $table->unsignedInteger('min_order_cents')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 10)->default('percent'); // percent | fixed | delivery
            $table->unsignedInteger('value')->default(0);    // проценти или центове
            $table->unsignedInteger('min_order_cents')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('first_order_only')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('new'); // new, confirmed, preparing, delivering, done, cancelled
            $table->string('locale', 5)->default('bg');
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40);
            $table->boolean('wants_invoice')->default(false);
            $table->json('invoice')->nullable(); // фирма, ЕИК, ДДС, МОЛ, адрес
            $table->string('delivery_method', 10)->default('delivery'); // delivery | pickup
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->date('delivery_date');
            $table->string('delivery_slot', 20);
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('discount_cents')->default(0);
            $table->unsignedInteger('delivery_cents')->default(0);
            $table->unsignedInteger('total_cents');
            $table->string('coupon_code', 40)->nullable();
            $table->string('payment_method', 20)->default('card'); // card | cash | bank
            $table->string('payment_status', 20)->default('pending'); // pending | paid | refunded | failed
            $table->string('payment_ref')->nullable();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'delivery_date']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedSmallInteger('qty');
            $table->unsignedInteger('total_cents');
            $table->timestamps();
        });

        Schema::create('event_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->default('new'); // new, offer_sent, accepted, declined, done
            $table->string('locale', 5)->default('bg');
            $table->string('event_type', 30);
            $table->string('service_style', 30)->nullable(); // фуршет, коктейл, банкет, кафе пауза
            $table->unsignedSmallInteger('guests');
            $table->date('event_date')->nullable();
            $table->string('event_time', 5)->nullable();
            $table->string('venue')->nullable();
            $table->unsignedInteger('budget_per_guest_cents')->nullable();
            $table->unsignedInteger('estimate_cents')->nullable();
            $table->json('extras')->nullable(); // персонал, напитки, оборудване, декорация
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40);
            $table->string('company')->nullable();
            $table->text('message')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 5)->default('bg');
            $table->string('source', 30)->nullable(); // footer, checkout, popup
            $table->string('token', 64)->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['newsletter_subscribers', 'event_inquiries', 'order_items', 'orders', 'coupons', 'delivery_zones', 'product_images', 'products', 'categories', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_admin', 'phone', 'locale']));
    }
};
