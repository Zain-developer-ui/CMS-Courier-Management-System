<!-- SweetAlert2 Toast — include this in any dashboard page -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script>
const Toast = Swal.mixin({
    toast: true, position: 'top-end', showConfirmButton: false,
    timer: 3000, timerProgressBar: true,
    didOpen: function(t){ t.addEventListener('mouseenter', Swal.stopTimer); t.addEventListener('mouseleave', Swal.resumeTimer); }
});
<?php if(!empty($success)): ?>
Toast.fire({ icon: 'success', title: '<?= addslashes($success) ?>' });
<?php endif; ?>
<?php if(!empty($error)): ?>
Toast.fire({ icon: 'error', title: '<?= addslashes($error) ?>' });
<?php endif; ?>
</script>
