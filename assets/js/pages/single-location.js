document.addEventListener('DOMContentLoaded', function () {
    function toggleSections() {
        document.querySelectorAll('.near-project-section').forEach(function (section) {
            var empty = section.querySelector('.e-loop-nothing-found-message') !== null;
            section.style.display = empty ? 'none' : '';

            document.querySelectorAll('.cta-section').forEach(function (cta) {
                cta.style.display = empty ? 'none' : '';
            });
        });
    }

    toggleSections();

    new MutationObserver(toggleSections).observe(document.body, {
        childList: true,
        subtree: true
    });
});