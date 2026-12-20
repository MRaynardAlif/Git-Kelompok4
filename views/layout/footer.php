</main>
</div>

<?php foreach (($scripts ?? []) as $src): ?>
    <script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
