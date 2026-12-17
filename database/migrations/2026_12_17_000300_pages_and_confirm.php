<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Текстови страници (общи условия, поверителност, за нас...), редактират се в админ панела.
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('title');
            $table->json('body')->nullable();
            $table->boolean('in_footer')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20)->default('new'); // new | done
            $table->string('locale', 5)->default('bg');
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        // Капаро: колко се иска предварително при плащане при доставка (0 = няма).
        Schema::table('orders', fn (Blueprint $table) => $table->unsignedInteger('deposit_cents')->default(0)->after('total_cents'));
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
