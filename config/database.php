<?php
// DATABASE CONNECTION (MySQLi). Halkan oo keliya ayaa password-ka lagu qoraa.
const DB_HOST = 'localhost';   // haddii "socket" error soo baxo: '127.0.0.1'
const DB_PORT = 3306;
const DB_NAME = 'hotel_management_system';
const DB_USER = 'Daud';
const DB_PASS = '123';

global $conn;
try {
    // Tallaabada 1: ku xirnow database-ka
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
    $conn->options(MYSQLI_OPT_INT_AND_FLOAT_NATIVE, 1);   // tirooyinku ha ahaadaan tiro
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $db_error = $e->getMessage();
    if (!defined('DB_CHECK_PAGE')) {          // check_connection.php isaga ayaa error-ka muujiya
        http_response_code(500);
        die(json_encode(['status' => false, 'message' => 'Connection failed']));
    }
}
