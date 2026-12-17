<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Отзиви от клиенти: излизат на сайта само след одобрение.
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 160)->nullable();
            $table->string('event', 120)->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('text');
            $table->string('locale', 5)->default('bg');
            $table->boolean('is_approved')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('gallery_albums', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug')->unique();
            $table->json('description')->nullable();
            $table->date('event_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_album_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->json('alt')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->json('subject');
            $table->json('body');
            $table->string('status', 20)->default('draft'); // draft, sending, sent
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('token', 48)->unique();
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('balance_cents');
            $table->string('buyer_name', 120);
            $table->string('buyer_email', 160);
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_email', 160)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 5)->default('bg');
            $table->string('status', 20)->default('pending')->index(); // pending, active, used, cancelled
            $table->string('payment_ref')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('voucher_code', 20)->nullable()->after('coupon_code');
            $table->unsignedInteger('voucher_cents')->default(0)->after('voucher_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['voucher_code', 'voucher_cents']));
        foreach (['gift_vouchers', 'newsletter_campaigns', 'gallery_photos', 'gallery_albums', 'reviews'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
