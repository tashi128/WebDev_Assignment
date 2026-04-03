<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["account"])) {
    header('Location: login.php');
    exit();
}

if (!isset($_GET['id'])) {
    $_SESSION["error"] = "No book specified.";
    header('Location: index.php');
    exit();
}

$isbn = $_GET['id'];
$username = $_SESSION["account"];

// Check if book exists
$check_book_sql = "SELECT b.copies, 
                   (SELECT COUNT(*) FROM Reserved_Books WHERE isbn = b.isbn) as reserved_count
                   FROM Books b WHERE b.isbn = ?";
$stmt = $conn->prepare($check_book_sql);
$stmt->bind_param("s", $isbn);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION["error"] = "Book not found.";
    header('Location: index.php');
    exit();
}

$book = $result->fetch_assoc();
$available_copies = $book["copies"] - $book["reserved_count"];

// Check if book is available
if ($available_copies <= 0) {
    $_SESSION["error"] = "Sorry, this book is not available for reservation.";
    header('Location: index.php');
    exit();
}

// Check if user already reserved this book
$check_reservation_sql = "SELECT * FROM Reserved_Books WHERE isbn = ? AND username = ?";
$stmt = $conn->prepare($check_reservation_sql);
$stmt->bind_param("ss", $isbn, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $_SESSION["error"] = "You have already reserved this book.";
    header('Location: index.php');
    exit();
}

// Reserve the book using prepared statement
$reserved_date = date('Y-m-d');
$insert_sql = "INSERT INTO Reserved_Books (isbn, username, reserved_date) 
               VALUES (?, ?, ?)";
               
$stmt = $conn->prepare($insert_sql);
$stmt->bind_param("sss", $isbn, $username, $reserved_date);

if ($stmt->execute()) {
    $_SESSION["success"] = "Book reserved successfully!";
} else {
    $_SESSION["error"] = "Error reserving book. Please try again.";
}

header('Location: index.php');
exit();
?>