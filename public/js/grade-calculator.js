const percent = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1, style: 'percent' });

for (const form of document.querySelectorAll('[data-grade-form]')) {
    const attendanceWeight = Number(form.dataset.attendanceWeight);
    const examWeight = 100 - attendanceWeight;
    const midtermInput = form.querySelector('[data-midterm-share]');
    const finalInput = form.querySelector('[data-final-share]');
    const midtermWeightLabel = form.querySelector('[data-midterm-weight]');
    const finalWeightLabel = form.querySelector('[data-final-weight]');
    const rows = form.querySelectorAll('[data-grade-row]');

    function currentShare() {
        if (!midtermInput) {
            return Number(form.dataset.fixedMidtermShare);
        }

        return midtermInput.validity.valid ? midtermInput.valueAsNumber : NaN;
    }

    function updateRow(row, share) {
        const scores = [...row.querySelectorAll('[data-grade-component]')].map(input =>
            input.validity.valid ? Math.round(input.valueAsNumber * 100) : NaN
        );
        const [attendance, midterm, final] = scores;
        const weighted = attendance * attendanceWeight * 100
            + examWeight * (midterm * share + final * (100 - share));
        row.querySelector('[data-grade-overall]').value = Number.isFinite(weighted)
            ? (Math.round(weighted / 10000) / 100).toFixed(2)
            : '';
    }

    function updateWeights() {
        const share = currentShare();
        if (midtermWeightLabel && finalWeightLabel) {
            midtermWeightLabel.textContent = Number.isFinite(share)
                ? percent.format(examWeight * share / 10000) : '—';
            finalWeightLabel.textContent = Number.isFinite(share)
                ? percent.format(examWeight * (100 - share) / 10000) : '—';
        }

        for (const row of rows) {
            updateRow(row, share);
        }
    }

    form.addEventListener('input', event => {
        const input = event.target;
        if (input === midtermInput || input === finalInput) {
            const other = input === midtermInput ? finalInput : midtermInput;
            other.value = input.validity.valid ? 100 - input.valueAsNumber : '';
            updateWeights();
        } else if (input.matches('[data-grade-component]')) {
            updateRow(input.closest('[data-grade-row]'), currentShare());
        }
    });

    updateWeights();
}
