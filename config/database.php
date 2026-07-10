<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'toko_kelontong';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}

function query($sql) {
    global $conn;
    return $conn->query($sql);
}

function escape($value) {
    global $conn;
    return $conn->real_escape_string($value);
}

function fetch_assoc($result) {
    return $result->fetch_assoc();
}

function fetch_all($result) {
    return $result->fetch_all(MYSQLI_ASSOC);
}

function insert_id() {
    global $conn;
    return $conn->insert_id;
}
