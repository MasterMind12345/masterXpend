    </main>
    
    <footer class="bg-dark-purple text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">&copy; <?= date('Y') ?> <?= APP_NAME ?>. Tous droits réservés.</p>
        </div>
    </footer>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/script.js"></script>
    <script src="assets/js/chart.js"></script>
    
    <?php if (isset($success_message)): ?>
    <script>
        Swal.fire({
            title: 'Succès!',
            text: '<?= $success_message ?>',
            icon: 'success',
            confirmButtonColor: '<?= APP_COLOR_PRIMARY ?>'
        });
    </script>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
    <script>
        Swal.fire({
            title: 'Erreur!',
            text: '<?= $error_message ?>',
            icon: 'error',
            confirmButtonColor: '<?= APP_COLOR_PRIMARY ?>'
        });
    </script>
    <?php endif; ?>
</body>
</html>