document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('[data-toggle-nav]');
    const nav = document.querySelector('#mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => nav.classList.toggle('open'));
    }

    const seatLimitInput = document.querySelector('[data-seat-limit]');
    const seatCounter = document.querySelector('[data-seat-counter]');
    const seatInputs = document.querySelectorAll('.seat input[type="checkbox"]');

    if (seatLimitInput && seatInputs.length) {
        const limit = Number(seatLimitInput.value || 1);
        const updateCounter = () => {
            const checked = Array.from(seatInputs).filter(input => input.checked).length;
            if (seatCounter) {
                seatCounter.textContent = checked + '/' + limit + ' ghế đã chọn';
            }
        };

        seatInputs.forEach(input => {
            input.addEventListener('change', function () {
                const checked = Array.from(seatInputs).filter(item => item.checked);
                if (checked.length > limit) {
                    this.checked = false;
                    alert('Bạn chỉ được chọn đúng ' + limit + ' ghế.');
                }
                updateCounter();
            });
        });
        updateCounter();
    }
});
