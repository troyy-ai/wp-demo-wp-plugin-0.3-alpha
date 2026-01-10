document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.read-more').forEach(function (element) {
        element.addEventListener('click', function (event) {
            event.preventDefault();
            this.parentElement.style.display = 'none';
            this.parentElement.nextElementSibling.style.display = 'inline';
        });
    });

    document.querySelectorAll('.show-less').forEach(function (element) {
        element.addEventListener('click', function (event) {
            event.preventDefault();
            this.parentElement.style.display = 'none';
            this.parentElement.previousElementSibling.style.display = 'inline';
        });
    });

    const selectAllBtn = document.getElementById('mrdtv-select-all');
    const deselectAllBtn = document.getElementById('mrdtv-deselect-all');
    const checkboxes = document.querySelectorAll('.mrdtv-column-checkbox');

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            checkboxes.forEach(function (checkbox) {
                checkbox.checked = true;
            });
        });
    }

    if (deselectAllBtn) {
        deselectAllBtn.addEventListener('click', function () {
            checkboxes.forEach(function (checkbox) {
                checkbox.checked = false;
            });
        });
    }
});
