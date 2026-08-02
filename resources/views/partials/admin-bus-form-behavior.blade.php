<script>
    document.addEventListener('DOMContentLoaded', function () {
        const plateNumberInput = document.getElementById('plate_number');
        if (!plateNumberInput) return;

        const normalizePlateInput = function (value) {
            return value.toUpperCase().replace(/[^A-Z0-9 -]/g, '').replace(/\s+/g, ' ').replace(/-+/g, '-').replace(/\s*-\s*/g, '-');
        };

        plateNumberInput.addEventListener('input', function () { this.value = normalizePlateInput(this.value); });
        plateNumberInput.addEventListener('paste', function (event) {
            event.preventDefault();
            this.value = normalizePlateInput((event.clipboardData || window.clipboardData).getData('text'));
        });
    });
</script>
