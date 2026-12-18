<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Писмо за отзив след доставката: кога е пратено; отзивът знае от коя поръчка е.
        Schema::table('orders', fn (Blueprint $t) => $t->timestamp('review_asked_at')->nullable());
        Schema::table('reviews', fn (Blueprint $t) => $t->foreignId('order_id')->nullable()->unique()->after('id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('reviews', fn (Blueprint $t) => $t->dropConstrainedForeignId('order_id'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('review_asked_at'));
    }
};
