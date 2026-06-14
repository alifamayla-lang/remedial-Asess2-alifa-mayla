<?php if (!isset($_SESSION)) session_start(); ?>

<!-- Navbar SmartWaste Monitor -->
<nav class="navbar">
    <!-- Brand -->
    <div class="nav-brand">
        <span class="nav-icon">🗑️</span>
        <span>SmartWaste Monitor</span>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Nav Links -->
        <ul class="nav-links">
            <li>
                <a href="dashboard.php"
                   class="<?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
                   📊 Dashboard
                </a>
            </li>
            <li>
                <a href="monitoring.php"
                   class="<?= basename($_SERVER['PHP_SELF']) === 'monitoring.php' ? 'active' : '' ?>">
                   📋 Monitoring
                </a>
            </li>
            <li>
                <a href="tambah_monitoring.php"
                   class="<?= basename($_SERVER['PHP_SELF']) === 'tambah_monitoring.php' ? 'active' : '' ?>">
                   ➕ Tambah Data
                </a>
            </li>
        </ul>

        <!-- User Info + Logout -->
        <div class="nav-user">
            <span>👤 <?= htmlspecialchars($_SESSION['user_nama'] ?? 'Operator') ?></span>
            <a href="../controller/logout.php" class="btn-logout">Logout</a>
        </div>

    <?php else: ?>
        <ul class="nav-links">
            <li><a href="login.php" class="<?= basename($_SERVER['PHP_SELF']) === 'login.php' ? 'active' : '' ?>">Login</a></li>
            <li><a href="register.php" class="<?= basename($_SERVER['PHP_SELF']) === 'register.php' ? 'active' : '' ?>">Register</a></li>
        </ul>
    <?php endif; ?>
</nav>
