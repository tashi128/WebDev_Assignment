<?php
session_start();
require_once "database.php";

if (!isset($_SESSION["account"])) {
    header('Location: login.php');
    exit();
}

// Get all categories for dropdown
$category_sql = "SELECT * FROM Category ORDER BY description";
$category_result = $conn->query($category_sql);
$categories = [];
if ($category_result->num_rows > 0) {
    while($row = $category_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Initialize variables
$title = isset($_GET['title']) ? $_GET['title'] : (isset($_POST['title']) ? $_POST['title'] : '');
$author = isset($_GET['author']) ? $_GET['author'] : (isset($_POST['author']) ? $_POST['author'] : '');
$category = isset($_GET['category']) ? $_GET['category'] : (isset($_POST['category']) ? $_POST['category'] : '');
$results = [];

// Pagination settings - MAX 5 ROWS PER PAGE as per requirement
$results_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $results_per_page;

if (!empty($title) || !empty($author) || !empty($category)) {
    // Build search query with prepared statement
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if (!empty($title)) {
        $where_conditions[] = "b.title LIKE ?";
        $params[] = "%" . $title . "%";
        $types .= 's';
    }
    
    if (!empty($author)) {
        $where_conditions[] = "b.author LIKE ?";
        $params[] = "%" . $author . "%";
        $types .= 's';
    }
    
    if (!empty($category)) {
        $where_conditions[] = "b.category_code = ?";
        $params[] = $category;
        $types .= 's';
    }
    
    // Count total results for pagination
    $count_sql = "SELECT COUNT(*) as total 
                  FROM Books b 
                  JOIN Category c ON b.category_code = c.category_code";
    
    if (!empty($where_conditions)) {
        $count_sql .= " WHERE " . implode(" AND ", $where_conditions);
    }
    
    $stmt = $conn->prepare($count_sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $count_result = $stmt->get_result();
    $total_rows = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $results_per_page);
    
    // Get search results with pagination
    $sql = "SELECT b.isbn, b.title, b.author, c.category_code, 
                   c.description as category_name, b.copies, b.price,
                   (SELECT COUNT(*) FROM Reserved_Books rb WHERE rb.isbn = b.isbn) as reserved_count
            FROM Books b 
            JOIN Category c ON b.category_code = c.category_code";
    
    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(" AND ", $where_conditions);
    }
    
    $sql .= " ORDER BY b.title LIMIT ? OFFSET ?";
    
    // Prepare statement for results
    $stmt = $conn->prepare($sql);
    
    // Bind parameters
    if (!empty($params)) {
        // Add pagination parameters to types and params
        $types .= 'ii';
        $params[] = $results_per_page;
        $params[] = $offset;
        $stmt->bind_param($types, ...$params);
    } else {
        // No search parameters, only pagination
        $stmt->bind_param("ii", $results_per_page, $offset);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $results[] = $row;
        }
    }
}
?>

<?php require_once "header.php"; ?>

<div class="card">
    <h1>Search Books</h1>
    
    <form method="get" action="search.php" class="search-form">
        <div class="form-group">
            <label for="title">Book Title:</label>
            <input type="text" id="title" name="title" 
                   value="<?php echo htmlspecialchars($title); ?>"
                   placeholder="Enter book title (partial matches work)">
        </div>
        
        <div class="form-group">
            <label for="author">Author:</label>
            <input type="text" id="author" name="author" 
                   value="<?php echo htmlspecialchars($author); ?>"
                   placeholder="Enter author name">
        </div>
        
        <div class="form-group">
            <label for="category">Category:</label>
            <select id="category" name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat['category_code']); ?>"
                        <?php echo ($category == $cat['category_code']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['description']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group" style="align-self: end;">
            <button type="submit" class="btn">Search Books</button>
            <a href="search.php" class="btn" style="background-color: #95a5a6;">Clear Search</a>
        </div>
    </form>
    
    <?php if (!empty($results)): ?>
        <h2>Search Results</h2>
        <p>Found <?php echo $total_rows; ?> book(s) - Showing page <?php echo $page; ?> of <?php echo $total_pages; ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>ISBN</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): 
                    $available = $row["copies"] - $row["reserved_count"];
                    $is_available = $available > 0;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($row["isbn"]); ?></td>
                    <td><strong><?php echo htmlspecialchars($row["title"]); ?></strong></td>
                    <td><?php echo htmlspecialchars($row["author"]); ?></td>
                    <td><?php echo htmlspecialchars($row["category_name"]); ?></td>
                    <td>€<?php echo number_format($row["price"], 2); ?></td>
                    <td><?php echo $available; ?></td>
                    <td>
                        <span class="book-status <?php echo $is_available ? 'status-available' : 'status-unavailable'; ?>">
                            <?php echo $is_available ? 'Available' : 'Not Available'; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($is_available): ?>
                            <a href="reserve.php?id=<?php echo urlencode($row["isbn"]); ?>" 
                               class="btn btn-success">Reserve</a>
                        <?php else: ?>
                            <span class="btn" disabled style="background-color: #95a5a6; cursor: not-allowed;">
                                Unavailable
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&title=<?php echo urlencode($title); ?>&author=<?php echo urlencode($author); ?>&category=<?php echo urlencode($category); ?>">
                    &laquo; Previous
                </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="current"><?php echo $i; ?></span>
                <?php else: ?>
                    <a href="?page=<?php echo $i; ?>&title=<?php echo urlencode($title); ?>&author=<?php echo urlencode($author); ?>&category=<?php echo urlencode($category); ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page + 1; ?>&title=<?php echo urlencode($title); ?>&author=<?php echo urlencode($author); ?>&category=<?php echo urlencode($category); ?>">
                    Next &raquo;
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
    <?php elseif ($_SERVER['REQUEST_METHOD'] == 'GET' && (!empty($title) || !empty($author) || !empty($category))): ?>
        <div class="empty-state">
            <p>No books found matching your search criteria.</p>
            <p>Try different search terms or <a href="search.php">clear the search</a>.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Enter search criteria to find books.</p>
            <p>You can search by title, author, category, or any combination.</p>
            <p><strong>Tip:</strong> Leave fields empty to see all books.</p>
        </div>
    <?php endif; ?>
</div>

<?php 
$conn->close();
require_once "footer.php"; 
?>