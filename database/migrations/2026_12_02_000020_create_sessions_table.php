<?php

declare(strict_types=1);

use Naluz\Database\Migrations\Migration;
use Naluz\Database\Schema\Blueprint;
use Naluz\Database\Schema\Schema;

// Login sessions in the database (App\Support\DatabaseSessionHandler), used when SESSION_DRIVER=database (Vercel: its containers keep no files).
// Nothing reads this table while SESSION_DRIVER is `file`, so running the migration changes nothing for a server that still uses files.
// `id` is the 40-character hex session id; `payload` is the Store's JSON; `last_activity` is a Unix time in UTC, and the sliding expiry is read from it.
return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('sessions', function (Blueprint $t): void {
            $t->string('id', 40)->unique();
            $t->text('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('sessions');
    }
};
