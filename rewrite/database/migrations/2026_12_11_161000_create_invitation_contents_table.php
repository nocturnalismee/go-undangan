<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->string('section', 50);
            $table->json('data');

            $table->unique(['invitation_id', 'section']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_contents');
    }
};
