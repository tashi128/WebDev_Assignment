<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["account"])) {
    header('Location: login.php');
    exit();
}

// Improved query to check book availability
$sql = "SELECT b.isbn, b.title, b.author, c.description as category, b.copies,
               (SELECT COUNT(*) FROM Reserved_Books rb WHERE rb.isbn = b.isbn) as reserved_count
        FROM Books b 
        JOIN Category c ON b.category_code = c.category_code";
$result = $conn->query($sql);
?>

<?php require_once "header.php"; ?>

<div class="card">
    <h1>Book Reservation System</h1>
    
    <?php
    if (isset($_SESSION["success"])) {
        echo '<div class="success">' . $_SESSION["success"] . '</div>';
        unset($_SESSION["success"]);
    }
    if (isset($_SESSION["error"])) {
        echo '<div class="error">' . $_SESSION["error"] . '</div>';
        unset($_SESSION["error"]);
    }
    ?>
    
    <p>Welcome <strong><?php echo htmlspecialchars($_SESSION["account"]); ?></strong></p>
    
    <?php if ($result->num_rows > 0): ?>
        <table>
            <tr>
                <th>ISBN</th>
                <th>Title</th>
                <th>Author</th>
                <th>Category</th>
                <th>Available</th>
                <th>Action</th>
            </tr>
            <?php while($row = $result->fetch_assoc()): 
                $available = $row["copies"] - $row["reserved_count"];
            ?>
            <tr>
                <td><?php echo htmlspecialchars($row["isbn"]); ?></td>
                <td><?php echo htmlspecialchars($row["title"]); ?></td>
                <td><?php echo htmlspecialchars($row["author"]); ?></td>
                <td><?php echo htmlspecialchars($row["category"]); ?></td>
                <td><?php echo $available; ?></td>
                <td>
                    <?php if ($available > 0): ?>
                        <a href="reserve.php?id=<?php echo htmlspecialchars($row["isbn"]); ?>" class="btn">
                            Reserve
                        </a>
                    <?php else: ?>
                        <span style="color: #999;">Not Available</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No books available</p>
    <?php endif; ?>
    
    <br>
    <div>
        <a href="search.php" class="btn">Search Books</a>
        <a href="my_reservations.php" class="btn">My Reservations</a>
        <a href="logout.php" class="btn">Logout</a>
    </div>
</div>

<?php 
$conn->close();
require_once "footer.php"; 
?>