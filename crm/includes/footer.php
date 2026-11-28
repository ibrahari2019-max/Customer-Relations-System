</main>

<footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500 mt-auto">
    <div class="max-w-7xl mx-auto px-4">
        <p class="font-bold text-slate-700">IAR/ABU Table Water Customer Portal & CRM System</p>
        <p class="mt-1">Institute for Agricultural Research, Ahmadu Bello University, PMB 1044, Samaru, Zaria, Kaduna State, Nigeria</p>
    </div>
</footer>

<!-- Automatic iziToast Flash Messenger -->
<?php if (isset($_SESSION['flash_toast'])): 
    $t = $_SESSION['flash_toast'];
    unset($_SESSION['flash_toast']);
?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    if (window.iziToast) {
        iziToast.<?= in_array($t['type'], ['success', 'info', 'warning', 'error']) ? $t['type'] : 'info' ?>({
            title: <?= json_encode($t['title']) ?>,
            message: <?= json_encode($t['message']) ?>,
            position: 'topRight',
            timeout: 4000
        });
    }
});
</script>
<?php endif; ?>

</body>
</html>
