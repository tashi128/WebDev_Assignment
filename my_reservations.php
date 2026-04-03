<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["account"])) {
    header('Location: login.php');
    exit();
}

$username = $_SESSION["account"];

// Handle removal
if (isset($_GET['remove'])) {
    $remove_isbn = $_GET['remove'];
    
    // Delete the reservation
    $sql = "DELETE FROM Reserved_Books WHERE isbn = '$remove_isbn' AND username = '$username'";
    
    if ($conn->query($sql) === TRUE) {
        $_SESSION["success"] = "Reservation removed successfully!";
    } else {
        $_SESSION["error"] = "Error removing reservation.";
    }
    
    header('Location: my_reservations.php');
    exit();
}

// Get user's reservations
$sql = "SELECT rb.isbn, rb.reserved_date, b.title, b.author 
        FROM Reserved_Books rb 
        JOIN Books b ON rb.isbn = b.isbn 
        WHERE rb.username = '$username'
        ORDER BY rb.reserved_date DESC";
        
$result = $conn->query($sql);
?>

<?php require_once "header.php"; ?>

<div class="card">
    <h1>My Reservations</h1>
    
    <?php
    // Show messages
    if (isset($_SESSION["success"])) {
        echo '<div class="success">' . $_SESSION["success"] . '</div>';
        unset($_SESSION["success"]);
    }
    
    if (isset($_SESSION["error"])) {
        echo '<div class="error">' . $_SESSION["error"] . '</div>';
        unset($_SESSION["error"]);
    }
    ?>
    
    <?php if ($result && $result->num_rows > 0): ?>
        <table>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Reserved Date</th>
                <th>Action</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row["title"]); ?></td>
                <td><?php echo htmlspecialchars($row["author"]); ?></td>
                <td><?php echo htmlspecialchars($row["isbn"]); ?></td>
                <td><?php echo htmlspecialchars($row["reserved_date"]); ?></td>
                <td>
                    <a href="my_reservations.php?remove=<?php echo $row["isbn"]; ?>" 
                       class="btn btn-danger"
                       onclick="return confirm('Remove this reservation?')">
                        Remove
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>You have no book reservations.</p>
        <p><a href="index.php" class="btn">Browse books to reserve</a></p>
    <?php endif; ?>
    
    <br>
    <a href="index.php" class="btn">← Back to Main</a>
</div>

<?php 
$conn->close();
require_once "footer.php"; 
?>