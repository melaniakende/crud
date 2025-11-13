<?php
namespace Src\Config;

use PDO;
use PDOException;

class Database
{
    private static $instance = null;

    public static function conn()
    {
        if (self::$instance === null) {
            $host = "localhost";
            $dbname = "db_api"; // ganti sesuai nama database kamu
            $username = "root";
            $password = "";

            try {
                self::$instance = new PDO(
                    "mysql:host=$host;dbname=$dbname;charset=utf8",
                    $username,
                    $password
                );
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                die(json_encode(["error" => "Koneksi gagal: " . $e->getMessage()]));
            }
        }
        return self::$instance;
    }
}
