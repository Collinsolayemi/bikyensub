<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hlt_user_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('preferred_language', 10)->default('en');
            $table->boolean('auto_translate')->default(false);
            $table->string('ringtone_id')->default('default');
            $table->boolean('notify_incoming_calls')->default(true);
            $table->boolean('notify_missed_calls')->default(true);
            $table->boolean('notify_call_ended')->default(true);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hlt_blocked_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'blocked_user_id']);
        });

        Schema::create('hlt_conversations', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['direct', 'group', 'business'])->default('direct');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('photo_url')->nullable();
            $table->string('invite_code', 32)->nullable()->unique();
            $table->enum('privacy', ['members_only', 'public'])->default('members_only');
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->boolean('translation_enabled')->default(false);
            $table->string('source_lang', 10)->default('en');
            $table->string('target_lang', 10)->default('en');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hlt_conversation_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('hlt_conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['admin', 'member'])->default('member');
            $table->boolean('is_muted')->default(false);
            $table->unsignedInteger('unread_count')->default(0);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('hlt_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('hlt_conversations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reply_to_id')->nullable()->constrained('hlt_messages')->nullOnDelete();
            $table->enum('type', ['text', 'image', 'video', 'document', 'audio', 'cart', 'system'])->default('text');
            $table->text('body')->nullable();
            $table->text('translated_body')->nullable();
            $table->string('source_lang', 10)->nullable();
            $table->string('target_lang', 10)->nullable();
            $table->json('attachments')->nullable();
            $table->json('cart_payload')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('hlt_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('media_type', ['camera', 'gallery', 'text'])->default('text');
            $table->string('media_url')->nullable();
            $table->text('text')->nullable();
            $table->string('background_color', 20)->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['expires_at', 'created_at']);
        });

        Schema::create('hlt_status_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_id')->constrained('hlt_statuses')->cascadeOnDelete();
            $table->foreignId('viewer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('viewed_at');
            $table->unique(['status_id', 'viewer_id']);
        });

        Schema::create('hlt_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->string('photo_url')->nullable();
            $table->enum('type', ['public', 'private'])->default('public');
            $table->string('category', 60)->default('Community');
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->enum('who_can_post', ['admins', 'everyone'])->default('admins');
            $table->enum('who_can_comment', ['everyone', 'followers', 'none'])->default('everyone');
            $table->unsignedInteger('follower_count')->default(0);
            $table->timestamps();
        });

        Schema::create('hlt_channel_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained('hlt_channels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['admin', 'follower'])->default('follower');
            $table->timestamps();
            $table->unique(['channel_id', 'user_id']);
        });

        Schema::create('hlt_channel_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('channel_id')->constrained('hlt_channels')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->string('media_url')->nullable();
            $table->string('media_type', 30)->nullable();
            $table->unsignedInteger('likes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('hlt_business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->unique()->constrained('vendors')->cascadeOnDelete();
            $table->boolean('is_verified')->default(false);
            $table->string('cover_url')->nullable();
            $table->string('whatsapp_phone', 30)->nullable();
            $table->json('business_hours')->nullable();
            $table->json('payment_methods')->nullable();
            $table->json('trust_badges')->nullable();
            $table->unsignedInteger('follower_count')->default(0);
            $table->timestamps();
        });

        Schema::create('hlt_business_followers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['vendor_id', 'user_id']);
        });

        Schema::create('hlt_business_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->enum('type', ['photo', 'post'])->default('post');
            $table->text('caption')->nullable();
            $table->string('media_url')->nullable();
            $table->timestamps();
        });

        Schema::create('hlt_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->enum('status', ['draft', 'sent'])->default('draft');
            $table->foreignId('conversation_id')->nullable()->constrained('hlt_conversations')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('hlt_messages')->nullOnDelete();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('hlt_cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('hlt_carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('image_url')->nullable();
            $table->timestamps();
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::create('hlt_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('hlt_conversations')->nullOnDelete();
            $table->enum('type', ['voice', 'video', 'group'])->default('voice');
            $table->enum('status', ['ringing', 'active', 'ended', 'missed', 'declined'])->default('ringing');
            $table->boolean('translation_enabled')->default(false);
            $table->string('source_lang', 10)->nullable();
            $table->string('target_lang', 10)->nullable();
            $table->enum('recording_status', ['none', 'pending_consent', 'recording', 'completed'])->default('none');
            $table->foreignId('recording_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recording_url')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_sec')->default(0);
            $table->timestamps();
        });

        Schema::create('hlt_call_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('call_id')->constrained('hlt_calls')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['invited', 'joined', 'declined', 'left'])->default('invited');
            $table->boolean('recording_consent')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
            $table->unique(['call_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hlt_call_participants');
        Schema::dropIfExists('hlt_calls');
        Schema::dropIfExists('hlt_cart_items');
        Schema::dropIfExists('hlt_carts');
        Schema::dropIfExists('hlt_business_posts');
        Schema::dropIfExists('hlt_business_followers');
        Schema::dropIfExists('hlt_business_profiles');
        Schema::dropIfExists('hlt_channel_posts');
        Schema::dropIfExists('hlt_channel_members');
        Schema::dropIfExists('hlt_channels');
        Schema::dropIfExists('hlt_status_views');
        Schema::dropIfExists('hlt_statuses');
        Schema::dropIfExists('hlt_messages');
        Schema::dropIfExists('hlt_conversation_participants');
        Schema::dropIfExists('hlt_conversations');
        Schema::dropIfExists('hlt_blocked_contacts');
        Schema::dropIfExists('hlt_user_settings');
    }
};
