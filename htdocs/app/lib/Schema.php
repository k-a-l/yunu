<?php
/**
 * Database migrations + first-run seeding. Runs automatically (cheaply) whenever the
 * dashboard or a write endpoint opens the database — InfinityFree has no cron or CLI.
 */
defined('YD') || exit;

final class Schema
{
    private static bool $checked = false;

    public static function ensure(): void
    {
        if (self::$checked) {
            return;
        }
        self::$checked = true;
        $current = self::version();
        if ($current >= YD_SCHEMA) {
            return;
        }
        for ($v = $current + 1; $v <= YD_SCHEMA; $v++) {
            $method = 'migrate' . $v;
            self::$method();
            Db::upsert('settings', 'k', ['k' => 'schema_version', 'v' => json_encode($v), 'updated_at' => time()]);
        }
        Seed::run();
    }

    public static function version(): int
    {
        try {
            $value = Db::value("SELECT v FROM {settings} WHERE k = 'schema_version'");
            return $value === null ? 0 : (int) json_decode((string) $value, true);
        } catch (Throwable $e) {
            return 0; // table does not exist yet
        }
    }

    private static function id(): string
    {
        return Db::driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    }

    private static function opts(): string
    {
        return Db::driver() === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    }

    private static function long(): string
    {
        return Db::driver() === 'sqlite' ? 'TEXT' : 'MEDIUMTEXT';
    }

    private static function run(array $statements): void
    {
        foreach ($statements as $sql) {
            try {
                Db::query($sql);
            } catch (PDOException $e) {
                // Re-running after a half-finished migration: ignore "already exists".
                if (!preg_match('/exists|duplicate/i', $e->getMessage())) {
                    throw $e;
                }
            }
        }
    }

    private static function migrate1(): void
    {
        $id = self::id();
        $o = self::opts();
        $long = self::long();
        self::run([
            "CREATE TABLE IF NOT EXISTS {settings} (k VARCHAR(100) NOT NULL PRIMARY KEY, v $long NOT NULL, updated_at INT NOT NULL DEFAULT 0)$o",
            "CREATE TABLE IF NOT EXISTS {photos} (
                id $id, uid VARCHAR(24) NOT NULL, title VARCHAR(190) NOT NULL DEFAULT '', caption VARCHAR(600) NOT NULL DEFAULT '',
                alt VARCHAR(600) NOT NULL DEFAULT '', meta VARCHAR(190) NOT NULL DEFAULT '', tags VARCHAR(600) NOT NULL DEFAULT '[]',
                width INT NOT NULL DEFAULT 0, height INT NOT NULL DEFAULT 0, focal_x SMALLINT NOT NULL DEFAULT 50, focal_y SMALLINT NOT NULL DEFAULT 50,
                lqip TEXT, color VARCHAR(9) NOT NULL DEFAULT '#eadfd6', variants TEXT, master VARCHAR(255) NOT NULL DEFAULT '',
                source VARCHAR(12) NOT NULL DEFAULT 'upload', watermarked SMALLINT NOT NULL DEFAULT 0, visible SMALLINT NOT NULL DEFAULT 1,
                featured SMALLINT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0, updated_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE UNIQUE INDEX {photos}_uid ON {photos} (uid)',
            'CREATE INDEX {photos}_order ON {photos} (sort_order)',
            "CREATE TABLE IF NOT EXISTS {socials} (
                id $id, platform VARCHAR(40) NOT NULL DEFAULT 'link', label VARCHAR(80) NOT NULL DEFAULT '', handle VARCHAR(120) NOT NULL DEFAULT '',
                url VARCHAR(600) NOT NULL DEFAULT '', line VARCHAR(190) NOT NULL DEFAULT '', featured SMALLINT NOT NULL DEFAULT 0,
                visible SMALLINT NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0, updated_at INT NOT NULL DEFAULT 0
            )$o",
            "CREATE TABLE IF NOT EXISTS {admins} (
                id $id, username VARCHAR(60) NOT NULL, pass_hash VARCHAR(255) NOT NULL, totp_secret TEXT, totp_enabled SMALLINT NOT NULL DEFAULT 0,
                session_epoch INT NOT NULL DEFAULT 1, created_at INT NOT NULL DEFAULT 0, last_login_at INT NOT NULL DEFAULT 0, last_login_ip VARCHAR(80) NOT NULL DEFAULT ''
            )$o",
            'CREATE UNIQUE INDEX {admins}_username ON {admins} (username)',
            "CREATE TABLE IF NOT EXISTS {login_attempts} (
                id $id, ip_hash CHAR(64) NOT NULL, username VARCHAR(60) NOT NULL DEFAULT '', success SMALLINT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE INDEX {login_attempts}_ip ON {login_attempts} (ip_hash, created_at)',
            'CREATE INDEX {login_attempts}_user ON {login_attempts} (username, created_at)',
            "CREATE TABLE IF NOT EXISTS {rate_limits} (bucket VARCHAR(160) NOT NULL PRIMARY KEY, hits INT NOT NULL DEFAULT 0, window_start INT NOT NULL DEFAULT 0)$o",
            "CREATE TABLE IF NOT EXISTS {api_keys} (
                id $id, provider VARCHAR(40) NOT NULL, label VARCHAR(80) NOT NULL DEFAULT '', base_url VARCHAR(255) NOT NULL DEFAULT '',
                model VARCHAR(120) NOT NULL DEFAULT '', secret TEXT NOT NULL, hint VARCHAR(16) NOT NULL DEFAULT '',
                created_at INT NOT NULL DEFAULT 0, last_used_at INT NOT NULL DEFAULT 0
            )$o",
            "CREATE TABLE IF NOT EXISTS {notes} (
                id $id, name VARCHAR(80) NOT NULL DEFAULT '', contact VARCHAR(190) NOT NULL DEFAULT '', message TEXT NOT NULL,
                ip_hash CHAR(64) NOT NULL DEFAULT '', is_read SMALLINT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0
            )$o",
            "CREATE TABLE IF NOT EXISTS {audit} (
                id $id, admin_id INT NOT NULL DEFAULT 0, action VARCHAR(60) NOT NULL, detail VARCHAR(500) NOT NULL DEFAULT '',
                ip_hash CHAR(64) NOT NULL DEFAULT '', created_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE INDEX {audit}_created ON {audit} (created_at)',
        ]);
    }

    /** v2: sign in with email; one-time links for password resets and email checks. */
    private static function migrate2(): void
    {
        $id = self::id();
        $o = self::opts();
        self::run([
            "ALTER TABLE {admins} ADD COLUMN email VARCHAR(190) NOT NULL DEFAULT ''",
            'ALTER TABLE {admins} ADD COLUMN email_verified_at INT NOT NULL DEFAULT 0',
            "CREATE TABLE IF NOT EXISTS {tokens} (
                id $id, admin_id INT NOT NULL DEFAULT 0, purpose VARCHAR(20) NOT NULL, token_hash CHAR(64) NOT NULL,
                data VARCHAR(190) NOT NULL DEFAULT '', expires_at INT NOT NULL DEFAULT 0, used_at INT NOT NULL DEFAULT 0,
                created_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE UNIQUE INDEX {tokens}_hash ON {tokens} (token_hash)',
        ]);
    }

    /** v3: visitors may leave an email with a note, and the owner can reply to it by email. */
    private static function migrate3(): void
    {
        $id = self::id();
        $o = self::opts();
        self::run([
            "ALTER TABLE {notes} ADD COLUMN email VARCHAR(190) NOT NULL DEFAULT ''",
            'ALTER TABLE {notes} ADD COLUMN replied_at INT NOT NULL DEFAULT 0',
            "CREATE TABLE IF NOT EXISTS {note_replies} (
                id $id, note_id INT NOT NULL DEFAULT 0, admin_id INT NOT NULL DEFAULT 0, to_email VARCHAR(190) NOT NULL DEFAULT '',
                subject VARCHAR(190) NOT NULL DEFAULT '', body TEXT NOT NULL, created_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE INDEX {note_replies}_note ON {note_replies} (note_id)',
        ]);
        // Older notes with an email typed into "How to reach you" can be answered too.
        foreach (Db::all("SELECT id, contact FROM {notes} WHERE email = '' AND contact LIKE '%@%'") as $row) {
            $email = Auth::normalizeEmail($row['contact']);
            if ($email !== '') {
                Db::update('notes', ['email' => $email], 'id = :id', ['id' => (int) $row['id']]);
            }
        }
    }

    /** v4: likes — a count per item (editable in the dashboard) and one like per visitor. */
    private static function migrate4(): void
    {
        $id = self::id();
        $o = self::opts();
        self::run([
            "CREATE TABLE IF NOT EXISTS {counters} (k VARCHAR(60) NOT NULL PRIMARY KEY, n INT NOT NULL DEFAULT 0, updated_at INT NOT NULL DEFAULT 0)$o",
            "CREATE TABLE IF NOT EXISTS {likes} (id $id, k VARCHAR(60) NOT NULL, visitor CHAR(64) NOT NULL, created_at INT NOT NULL DEFAULT 0)$o",
            'CREATE UNIQUE INDEX {likes}_kv ON {likes} (k, visitor)',
        ]);
    }

    /**
     * Collaborations: companies ({brands}), their products ({products}, one company has many)
     * and the images of both ({collab_images}: a company's logo and cover, a product's photos).
     */
    private static function migrate5(): void
    {
        $id = self::id();
        $o = self::opts();
        $mysql = Db::driver() !== 'sqlite';
        self::run([
            "CREATE TABLE IF NOT EXISTS {brands} (
                id $id, slug VARCHAR(80) NOT NULL, name VARCHAR(120) NOT NULL, tagline VARCHAR(190) NOT NULL DEFAULT '',
                about TEXT, website VARCHAR(600) NOT NULL DEFAULT '', link VARCHAR(600) NOT NULL DEFAULT '',
                label VARCHAR(20) NOT NULL DEFAULT 'collab', code VARCHAR(60) NOT NULL DEFAULT '', code_note VARCHAR(120) NOT NULL DEFAULT '',
                colors VARCHAR(255) NOT NULL DEFAULT '', promoted SMALLINT NOT NULL DEFAULT 0, visible SMALLINT NOT NULL DEFAULT 1,
                starts_at INT NOT NULL DEFAULT 0, ends_at INT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0,
                clicks INT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0, updated_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE UNIQUE INDEX {brands}_slug ON {brands} (slug)',
            "CREATE TABLE IF NOT EXISTS {products} (
                id $id, brand_id INT UNSIGNED NOT NULL, slug VARCHAR(80) NOT NULL, name VARCHAR(160) NOT NULL,
                summary VARCHAR(300) NOT NULL DEFAULT '', details TEXT, price DECIMAL(12,2) NULL, sale_price DECIMAL(12,2) NULL,
                currency VARCHAR(8) NOT NULL DEFAULT 'NPR', link VARCHAR(600) NOT NULL DEFAULT '', code VARCHAR(60) NOT NULL DEFAULT '',
                code_note VARCHAR(120) NOT NULL DEFAULT '', fields TEXT, colors VARCHAR(255) NOT NULL DEFAULT '',
                promoted SMALLINT NOT NULL DEFAULT 0, visible SMALLINT NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 0,
                clicks INT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0, updated_at INT NOT NULL DEFAULT 0"
                . ($mysql ? ', CONSTRAINT {products}_brand_fk FOREIGN KEY (brand_id) REFERENCES {brands} (id) ON DELETE CASCADE' : '') . "
            )$o",
            'CREATE UNIQUE INDEX {products}_brand_slug ON {products} (brand_id, slug)',
            "CREATE TABLE IF NOT EXISTS {collab_images} (
                id $id, uid VARCHAR(24) NOT NULL, owner VARCHAR(10) NOT NULL DEFAULT '', owner_id INT NOT NULL DEFAULT 0,
                role VARCHAR(10) NOT NULL DEFAULT 'image', data TEXT NOT NULL, sort_order INT NOT NULL DEFAULT 0, created_at INT NOT NULL DEFAULT 0
            )$o",
            'CREATE UNIQUE INDEX {collab_images}_uid ON {collab_images} (uid)',
            'CREATE INDEX {collab_images}_owner ON {collab_images} (owner, owner_id)',
        ]);
    }
}
