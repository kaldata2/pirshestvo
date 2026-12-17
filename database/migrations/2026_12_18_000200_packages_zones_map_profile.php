<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Готови менюта за N души със замяна на позиции.
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->json('name');
            $table->json('short')->nullable();
            $table->json('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('price_per_person_cents');
            $table->unsignedSmallInteger('persons')->default(20);     // предложен брой хора
            $table->unsignedSmallInteger('min_persons')->default(10);
            $table->unsignedSmallInteger('max_persons')->default(300);
            $table->unsignedSmallInteger('lead_hours')->default(48);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('package_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->json('name');               // "Студено предястие"
            $table->json('note')->nullable();   // "3 хапки на човек"
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_slot_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('extra_cents')->default(0); // доплащане на човек при замяна
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Пакетът в поръчката: какво е избрано, за да се приготви и да се поръча отново.
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('package_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->json('details')->nullable()->after('total_cents');
        });

        // Зоните са кръгове около кухнята: до толкова км по права линия.
        Schema::table('delivery_zones', function (Blueprint $table) {
            $table->decimal('radius_km', 5, 1)->nullable()->after('min_order_cents');
        });

        // Точката на адреса и бележка за куриера (вход, етаж, звънец).
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('details', 255)->nullable()->after('address');
            $table->decimal('lat', 9, 6)->nullable()->after('details');
            $table->decimal('lng', 9, 6)->nullable()->after('lat');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->string('address_details', 255)->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('address_details'));
        Schema::table('addresses', fn (Blueprint $t) => $t->dropColumn(['details', 'lat', 'lng']));
        Schema::table('delivery_zones', fn (Blueprint $t) => $t->dropColumn('radius_km'));
        Schema::table('order_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('package_id');
            $t->dropColumn('details');
        });
        Schema::dropIfExists('package_slot_options');
        Schema::dropIfExists('package_slots');
        Schema::dropIfExists('packages');
    }
};
