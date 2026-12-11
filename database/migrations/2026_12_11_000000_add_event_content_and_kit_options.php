<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('cover_image')->nullable()->after('route_image');
            $table->boolean('jersey_available')->default(false);
            $table->text('jersey_info')->nullable();
            $table->boolean('medal_available')->default(false);
            $table->text('medal_info')->nullable();
            $table->boolean('trophy_available')->default(false);
            $table->text('trophy_info')->nullable();
            $table->boolean('merchandise_available')->default(false);
            $table->text('merchandise_info')->nullable();
        });

        Schema::table('participants', function (Blueprint $table): void {
            $table->string('jersey_size', 10)->nullable()->change();
        });

        Schema::create('event_sponsors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('tier', 80)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('website_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['event_id', 'sort_order']);
        });

        Schema::create('event_agenda', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('location', 200)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['event_id', 'starts_at']);
        });

        Schema::create('event_gallery', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->string('caption', 200)->nullable();
            $table->string('alt_text', 200)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['event_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_gallery');
        Schema::dropIfExists('event_agenda');
        Schema::dropIfExists('event_sponsors');

        DB::table('participants')->whereNull('jersey_size')->update(['jersey_size' => 'N/A']);
        Schema::table('participants', function (Blueprint $table): void {
            $table->string('jersey_size', 10)->nullable(false)->change();
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn([
                'cover_image', 'jersey_available', 'jersey_info', 'medal_available', 'medal_info',
                'trophy_available', 'trophy_info', 'merchandise_available', 'merchandise_info',
            ]);
        });
    }
};
