<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE email_templates MODIFY COLUMN type ENUM(
                'order_confirmation',
                'payment_reminder',
                'payment_received',
                'checkin_confirmation',
                'speaker_invite',
                'transfer_notification',
                'attendee_ticket'
            ) NOT NULL");
        } elseif ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::rename('email_templates', 'email_templates_legacy');

            Schema::create('email_templates', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('event_id')->nullable()->constrained('events')->cascadeOnDelete();
                $table->string('type', 64);
                $table->string('subject', 255);
                $table->longText('body_html');
                $table->boolean('is_active')->default(true);
                $table->unique(['event_id', 'type'], 'email_templates_event_id_type_uq_v2');
                $table->timestamps();
            });

            if (Schema::hasTable('email_templates_legacy')) {
                DB::statement('INSERT INTO email_templates (id, event_id, type, subject, body_html, is_active, created_at, updated_at)
                    SELECT id, event_id, type, subject, body_html, is_active, created_at, updated_at FROM email_templates_legacy');
                Schema::drop('email_templates_legacy');
            }

            Schema::enableForeignKeyConstraints();
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->timestamp('payment_reminder_sent_at')->nullable()->after('expires_at');
            $table->unsignedSmallInteger('payment_reminder_count')->default(0)->after('payment_reminder_sent_at');
        });
    }

    public function down(): void
    {
        $orderCols = array_values(array_filter(
            ['payment_reminder_sent_at', 'payment_reminder_count'],
            static fn (string $c): bool => Schema::hasColumn('orders', $c),
        ));
        if ($orderCols !== []) {
            Schema::table('orders', static function (Blueprint $table) use ($orderCols): void {
                $table->dropColumn($orderCols);
            });
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE email_templates MODIFY COLUMN type ENUM(
                'order_confirmation',
                'payment_reminder',
                'payment_received',
                'checkin_confirmation',
                'speaker_invite',
                'transfer_notification'
            ) NOT NULL");
        } elseif ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();
            Schema::rename('email_templates', 'email_templates_legacy');

            Schema::create('email_templates', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('event_id')->nullable()->constrained('events')->cascadeOnDelete();
                $table->enum('type', [
                    'order_confirmation',
                    'payment_reminder',
                    'payment_received',
                    'checkin_confirmation',
                    'speaker_invite',
                    'transfer_notification',
                ]);
                $table->string('subject', 255);
                $table->longText('body_html');
                $table->boolean('is_active')->default(true);
                $table->unique(['event_id', 'type'], 'email_templates_event_id_type_uq_v2');
                $table->timestamps();
            });

            DB::statement("INSERT INTO email_templates (id, event_id, type, subject, body_html, is_active, created_at, updated_at)
                SELECT id, event_id, type, subject, body_html, is_active, created_at, updated_at FROM email_templates_legacy
                WHERE type IN (
                    'order_confirmation','payment_reminder','payment_received','checkin_confirmation','speaker_invite','transfer_notification'
                )");

            Schema::drop('email_templates_legacy');
            Schema::enableForeignKeyConstraints();
        }
    }
};
