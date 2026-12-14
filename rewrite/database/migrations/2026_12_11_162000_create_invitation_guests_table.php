<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('phone', 32)->nullable();
            $table->string('group_name', 60)->nullable();
            $table->unsignedSmallInteger('pax')->default(1);
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->unsignedInteger('open_count')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['invitation_id', 'group_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_guests');
    }
};
