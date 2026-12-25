<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Кога са върнати ваучерът и кодът за отстъпка на отказана поръчка (за да не се върнат два пъти).
        Schema::table('orders', fn (Blueprint $t) => $t->timestamp('holds_released_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('holds_released_at'));
    }
};
