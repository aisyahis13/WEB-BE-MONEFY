<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $header) {
            $header->id();
            $header->foreignId('user_id')->constrained()->onDelete('cascade');
            $header->string('provider');
            $header->string('account_number');
            $header->decimal('amount', 15, 2);
            $header->date('due_date');
            $header->string('cycle')->default('monthly'); // e.g., monthly, yearly
            $header->string('status')->default('unpaid'); // e.g., unpaid, paid
            $header->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
