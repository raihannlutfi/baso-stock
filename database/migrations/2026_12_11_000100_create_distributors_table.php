<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distributors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('location', 255)->nullable();
            $table->string('contact', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->foreignId('distributor_id')->nullable()->after('unit_id')
                ->constrained('distributors')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('distributor_id');
        });

        Schema::dropIfExists('distributors');
    }
};
