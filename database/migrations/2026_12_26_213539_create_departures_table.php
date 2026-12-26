<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departures', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('original_user_id')->unique();
            $table->string('username')->nullable();
            $table->string('email');
            $table->string('oidc_sub')->nullable();
            $table->string('reason');
            $table->timestamp('ended_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departures');
    }
};
