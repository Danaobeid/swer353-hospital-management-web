<nav aria-label="Main navigation">
    <a href="dashboard.php">Dashboard</a>

    <?php if ($_SESSION['role'] === 'Administrator'): ?>
        <a href="users.php">Manage Users</a>
    <?php endif; ?>

    <form action="logout.php" method="post">
        <button type="submit">Log out</button>
    </form>
</nav>