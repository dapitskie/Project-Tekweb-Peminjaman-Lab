<?php
/**
 * config/Database.php
 *
 * Class koneksi database MySQL berbasis PDO dengan pola Singleton.
 * Seluruh class pada folder classes/ menggunakan class ini agar koneksi
 * terpusat dan tidak membuat koneksi baru di setiap request.
 *
 * Penggunaan:
 *   $pdo = Database::getInstance()->getConnection();
 */

class Database
{
    /* ------------------------------------------------------------------
     * Konfigurasi koneksi
     * Sesuaikan DB_USER / DB_PASS dengan pengaturan MySQL di komputer
     * masing-masing (Laragon/XAMPP default: root tanpa password).
     * ------------------------------------------------------------------ */
    private const DB_HOST    = 'localhost';
    private const DB_PORT    = '3306';
    private const DB_NAME    = 'db_peminjaman_lab';
    private const DB_USER    = 'root';
    private const DB_PASS    = '';
    private const DB_CHARSET = 'utf8mb4';

    /** @var Database|null Satu-satunya instance class Database. */
    private static ?Database $instance = null;

    /** @var PDO Objek koneksi PDO yang dipakai bersama. */
    private PDO $connection;

    /**
     * Constructor dibuat private agar class tidak dapat diinstansiasi
     * langsung dari luar (Singleton).
     */
    private function __construct()
    {
        $dsn = 'mysql:host=' . self::DB_HOST
             . ';port=' . self::DB_PORT
             . ';dbname=' . self::DB_NAME
             . ';charset=' . self::DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->connection = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Koneksi database gagal: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Mencegah pembuatan instance baru melalui proses clone.
     */
    private function __clone(): void
    {
    }

    /**
     * Mencegah pembuatan instance baru melalui proses unserialize.
     */
    public function __wakeup(): void
    {
        throw new RuntimeException('Unserialize pada class Database tidak diizinkan.');
    }

    /**
     * Mengambil satu-satunya instance Database.
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Mengambil objek koneksi PDO.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
