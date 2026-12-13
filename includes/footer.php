    </main>
<?php if ($loggedInUser): ?>
</div>
<?php endif; ?>
<footer class="footer">&copy; <?= date('Y') ?> <?= e(get_setting($conn, 'site_name', APP_NAME)) ?>. Academic library management system.</footer>
</body>
</html>
