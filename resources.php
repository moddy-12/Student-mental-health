<?php
include 'includes/auth.php';
include 'includes/db.php';
requireLogin(); // User must be logged in
include 'includes/header.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Load from database
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM resources WHERE title LIKE ? OR description LIKE ? ORDER BY category, title");
    $like = "%$search%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query("SELECT * FROM resources ORDER BY category, title");
}
$resources = $stmt->fetchAll();

// Group by category
$categories = [];
foreach ($resources as $r) {
    $categories[$r['category']][] = $r;
}
?>

<div class="page-container">
    <div class="text-center mb-8">
        <h1 class="section-title">Mental Health Resources</h1>
        <p class="text-muted">Curated educational materials to support your well-being</p>
    </div>

    <!-- Search -->
    <div style="max-width: 28rem; margin: 0 auto 2rem;">
        <form method="GET" action="resources.php">
            <input class="form-input" name="search" placeholder="Search resources..." value="<?= htmlspecialchars($search) ?>">
        </form>
    </div>

    <!-- Resource Categories -->
    <?php foreach ($categories as $catName => $items): ?>
        <div class="mb-8">
            <h2 style="font-size: 1.25rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem; margin-bottom: 1rem;">
                <?= htmlspecialchars($catName) ?>
            </h2>
            <div class="grid grid-3">
                <?php foreach ($items as $item): ?>
                    <div class="card">
                        <h3 class="font-semibold mb-2"><?= htmlspecialchars($item['title']) ?></h3>
                        <p class="text-sm text-muted" style="margin-bottom: 0.75rem;"><?= htmlspecialchars($item['description']) ?></p>
                        <a href="<?= htmlspecialchars($item['link']) ?>" style="color: var(--primary); font-size: 0.875rem;">Read More &rarr;</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($categories)): ?>
        <p class="text-center text-muted">No resources found.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
