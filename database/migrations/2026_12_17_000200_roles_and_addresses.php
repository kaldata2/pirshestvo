<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Роли: admin (всичко), editor (всичко без потребители и настройки), customer (клиент).
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('password')->index();
            $table->boolean('newsletter')->default(false)->after('locale');
        });
        DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60)->nullable(); // "Вкъщи", "Офис"
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address');
            $table->string('phone', 40)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        // Данни за фактура, запазени в профила.
        Schema::table('users', fn (Blueprint $table) => $table->json('invoice')->nullable()->after('newsletter'));
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
            $table->dropColumn(['role', 'newsletter', 'invoice']);
        });
    }
};
