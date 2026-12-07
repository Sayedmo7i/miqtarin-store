<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_assistant_configs')) {
            Schema::create('ai_assistant_configs', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 50)->default('gemini');
                $table->string('model', 120)->default('gemini-2.0-flash');
                $table->string('api_key_reference', 191)->nullable();
                $table->text('api_key_encrypted')->nullable();
                $table->unsignedInteger('max_tokens')->default(800);
                $table->decimal('temperature', 3, 2)->default(0.40);
                $table->string('assistant_name', 120)->default('مساعد مقترن');
                $table->string('assistant_name_en', 120)->default('MUQTARIN Assistant');
                $table->text('welcome_message')->nullable();
                $table->text('welcome_message_en')->nullable();
                $table->text('system_prompt')->nullable();
                $table->string('dialect', 30)->default('msa');
                $table->text('rules')->nullable();
                $table->text('promotions_text')->nullable();
                $table->unsignedInteger('rate_limit_per_minute')->default(10);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_chat_messages')) {
            Schema::create('ai_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->string('session_key', 120)->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('store_id')->nullable()->index();
                $table->string('role', 24)->default('user');
                $table->longText('content');
                $table->string('intent', 64)->nullable();
                $table->string('dialect', 30)->nullable();
                $table->json('products_json')->nullable();
                $table->boolean('is_blocked')->default(false);
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['session_key', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_assistant_configs');
    }
};
