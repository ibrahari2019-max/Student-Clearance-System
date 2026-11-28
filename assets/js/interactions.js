/**
 * NILEST Student's Clearance & Result Processing System
 * Dynamic Result Entry, Score Calculations, Form Interactivity & Print
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Automatic Live Score Calculation for Lecturer Result Entry
  const scoreInputs = document.querySelectorAll('.ca-score-input, .exam-score-input');

  const calculateRowScore = (row) => {
    const caInput = row.querySelector('.ca-score-input');
    const examInput = row.querySelector('.exam-score-input');
    const totalEl = row.querySelector('.total-score-val');
    const gradeEl = row.querySelector('.grade-letter-val');
    const pointsEl = row.querySelector('.quality-points-val');
    const unit = parseFloat(row.getAttribute('data-course-unit') || 2);

    let ca = parseFloat(caInput ? caInput.value : 0) || 0;
    let exam = parseFloat(examInput ? examInput.value : 0) || 0;

    // Bounds check
    const maxCa = parseFloat(caInput?.getAttribute('max') || 40);
    const maxExam = parseFloat(examInput?.getAttribute('max') || 60);

    if (ca > maxCa) {
      ca = maxCa;
      caInput.value = maxCa;
      if (typeof iziToast !== 'undefined') {
        iziToast.warning({ title: 'Notice', message: `CA score cannot exceed ${maxCa}.`, position: 'topRight' });
      }
    }
    if (exam > maxExam) {
      exam = maxExam;
      examInput.value = maxExam;
      if (typeof iziToast !== 'undefined') {
        iziToast.warning({ title: 'Notice', message: `Exam score cannot exceed ${maxExam}.`, position: 'topRight' });
      }
    }

    const total = ca + exam;
    if (totalEl) totalEl.textContent = total.toFixed(1);

    // Grading Scale logic:
    // 70-100: A (4.00)
    // 60-69: B (3.00)
    // 50-59: C (2.00)
    // 45-49: D (1.00)
    // 40-44: E (0.50)
    // 0-39: F (0.00)
    let grade = 'F';
    let gp = 0.0;

    if (total >= 70) {
      grade = 'A';
      gp = 4.00;
    } else if (total >= 60) {
      grade = 'B';
      gp = 3.00;
    } else if (total >= 50) {
      grade = 'C';
      gp = 2.00;
    } else if (total >= 45) {
      grade = 'D';
      gp = 1.00;
    } else if (total >= 40) {
      grade = 'E';
      gp = 0.50;
    } else {
      grade = 'F';
      gp = 0.00;
    }

    if (gradeEl) {
      gradeEl.textContent = grade;
      gradeEl.className = 'grade-letter-val badge ' + 
        (grade === 'A' || grade === 'B' ? 'badge-success' :
        (grade === 'C' || grade === 'D' ? 'badge-info' :
        (grade === 'E' ? 'badge-warning' : 'badge-danger')));
    }

    if (pointsEl) {
      pointsEl.textContent = (gp * unit).toFixed(2);
    }
  };

  scoreInputs.forEach(input => {
    input.addEventListener('input', () => {
      const row = input.closest('tr');
      if (row) calculateRowScore(row);
    });
  });

  // 2. Global Print Buttons Trigger
  document.querySelectorAll('[data-action="print"]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.print();
    });
  });

  // 3. Client Form Validation with iziToast
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', (e) => {
      const requiredInputs = form.querySelectorAll('[required]');
      let hasError = false;

      requiredInputs.forEach(input => {
        if (!input.value.trim()) {
          hasError = true;
          input.classList.add('is-invalid');
          const label = form.querySelector(`label[for="${input.id}"]`)?.textContent.replace('*', '').trim() || input.name;
          if (typeof iziToast !== 'undefined') {
            iziToast.error({
              title: 'Validation Error',
              message: `Please complete required field: ${label}`,
              position: 'topRight'
            });
          }
        } else {
          input.classList.remove('is-invalid');
        }
      });

      if (hasError) {
        e.preventDefault();
      }
    });
  });
});
