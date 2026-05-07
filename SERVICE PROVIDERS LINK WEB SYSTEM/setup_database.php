<?php
// setup_database.php - Run this once to set up the categories database

require_once 'config.php';

try {
    // Create categories table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(100) NOT NULL UNIQUE,
            icon VARCHAR(50) DEFAULT 'fa-tools',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Create subcategories table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS subcategories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
            UNIQUE KEY unique_subcategory (category_id, name)
        )
    ");

    // Insert main categories
    $categories = [
        ['Home & Property Services', 'fa-home'],
        ['Event & Personal Services', 'fa-calendar-alt'],
        ['Moving & Logistics', 'fa-truck'],
        ['Technical & IT Services', 'fa-laptop-code'],
        ['Automotive Services', 'fa-car'],
        ['Skilled Labor Services', 'fa-tools']
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (category_name, icon) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $stmt->execute($cat);
    }

    // Get category IDs
    $catIds = [];
    $stmt = $pdo->query("SELECT id, category_name FROM categories");
    while ($row = $stmt->fetch()) {
        $catIds[$row['category_name']] = $row['id'];
    }

    // Insert subcategories
    $subcategories = [
        'Home & Property Services' => [
            'Borehole Drilling', 'CCTV Installation', 'Plumbing', 'Roofing Services'
        ],
        'Event & Personal Services' => [
            'Catering Services', 'Photography & Videography', 'Event Planning',
            'Makeup Artist Services', 'DJ Services'
        ],
        'Moving & Logistics' => [
            'Moving Services', 'Courier & Delivery Services', 'Transport Services'
        ],
        'Technical & IT Services' => [
            'Computer Repair & Maintenance', 'Network Installation', 'Software Development',
            'Graphic Design', 'Software Installation', 'Cybersecurity Services', 'Phone Repair services'
        ],
        'Automotive Services' => [
            'Car Repair / Mechanic', 'Car Wash Services', 'Car Towing Services', 'Vehicle Inspection'
        ],
        'Skilled Labor Services' => [
            'Welding Services', 'Aluminum & Glass Fitting', 'Furniture Making', 'Tailoring Services',
            'Installation & Repair Services', 'Blacksmith Services', 'Shoe Repair (Cobbler)'
        ]
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO subcategories (category_id, name) VALUES (?, ?)");
    foreach ($subcategories as $catName => $subs) {
        if (isset($catIds[$catName])) {
            foreach ($subs as $sub) {
                $stmt->execute([$catIds[$catName], $sub]);
            }
        }
    }

    // Add category_id to providers if it doesn't exist
    $result = $pdo->query("SHOW COLUMNS FROM providers LIKE 'category_id'");
    if ($result->rowCount() == 0) {
        $pdo->exec("ALTER TABLE providers ADD COLUMN category_id INT NULL");
        $pdo->exec("ALTER TABLE providers ADD FOREIGN KEY (category_id) REFERENCES categories(id)");
    }

    // Display the data
    echo "<h3>Categories Overview:</h3>";
    $stmt = $pdo->query("
        SELECT c.category_name as category, c.icon, GROUP_CONCAT(s.name SEPARATOR ', ') as subcategories
        FROM categories c
        LEFT JOIN subcategories s ON c.id = s.category_id
        GROUP BY c.id, c.category_name, c.icon
        ORDER BY c.category_name
    ");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Category</th><th>Icon</th><th>Subcategories</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['category']) . "</td>";
        echo "<td>" . htmlspecialchars($row['icon']) . "</td>";
        echo "<td>" . htmlspecialchars($row['subcategories']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

} catch (PDOException $e) {
    echo "<h2>Error setting up database:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>