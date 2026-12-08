<?php
/**
 * config/Database.php
 *
 * Class koneksi database MySQL memakai PDO dengan pola Singleton.
 * Singleton artinya koneksi hanya dibuat satu kali, lalu dipakai bersama
 * oleh semua class lain.
 *
 * Cara pakai:
 *   $pdo = Database::getInstance()->getConnection();
 */

class Database
{
    // ------------------------------------------------------------------
    // Pengaturan koneksi.
    // Sesuaikan dengan MySQL di komputer masing-masing.
    // Laragon/XAMPP biasanya: user "root" tanpa password.
    // ------------------------------------------------------------------
    private const HOST    = 'localhost';
    private const PORT    = '3306';
    private const DBNAME  = 'db_peminjaman_lab';
    private const USER    = 'root';
    private const PASS    = '';
    private const CHARSET = 'utf8mb4';

    // Tempat menyimpan satu-satunya objek Database.
    private static $instance = null;

    // Objek koneksi PDO.
    private $connection;

    /**
     * Constructor dibuat private supaya class ini tidak bisa dibuat
     * dengan "new Database()" dari luar. Gunakan getInstance().
     */
    private function __construct()
    {
        $dsn = 'mysql:host=' . self::HOST . ';port=' . self::PORT
             . ';dbname=' . self::DBNAME . ';charset=' . self::CHARSET;

        try {
            $this->connection = new PDO($dsn, self::USER, self::PASS, [
                // Kesalahan SQL akan dilempar sebagai exception.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Hasil query otomatis berbentuk array asosiatif.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Pakai prepared statement asli dari MySQL.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Koneksi database gagal: ' . $e->getMessage());
        }
    }

    /**
     * Mengambil objek Database. Kalau belum ada, buat satu kali saja.
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Mengambil koneksi PDO untuk menjalankan query.
     */
    public function getConnection()
    {
        return $this->connection;
    }
}
