document.addEventListener('DOMContentLoaded', () => {

    // 1. Back button functionality
    const backBtn = document.querySelector('.back-btn');
    if (backBtn) {
        backBtn.addEventListener('click', () => history.back());
    }

    // 2. Animate body on load
    document.body.classList.add('animate-body');

    // 3. Auto-hide the notice box after 5 seconds
    setTimeout(() => {
        const notice = document.querySelector('.notice-box');
        if (notice) notice.style.display = 'none';
    }, 5000);



    // 5. Form validation
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            let valid = true;

            // Checkbox validation
            const terms = document.querySelector('input[name="agree_terms"]');
            const privacy = document.querySelector('input[name="agree_privacy"]');
            terms?.classList.remove('checkbox-error');
            privacy?.classList.remove('checkbox-error');

            if (!terms?.checked) {
                terms?.classList.add('checkbox-error');
                valid = false;
            }
            if (!privacy?.checked) {
                privacy?.classList.add('checkbox-error');
                valid = false;
            }

            // File validation
            const filesInput = document.getElementById('docs_files');
            if (filesInput && filesInput.files.length > 0) {
                for (let file of filesInput.files) {
                    const allowedTypes = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'image/jpeg',
                        'image/png',
                        'image/gif'
                    ];
                    if (!allowedTypes.includes(file.type)) {
                        alert(`File "${file.name}" is not a valid type. Allowed: PDF, DOC/DOCX, JPG, PNG, GIF`);
                        valid = false;
                        break;
                    }
                }
            }

            if (!valid) {
                e.preventDefault();
                alert('Please fix the errors before submitting.');
            }
        });
    }

    // 6. Bootstrap modal hooks (optional)
    const termsModal = document.getElementById('termsModal');
    const privacyModal = document.getElementById('privacyModal');

    termsModal?.addEventListener('shown.bs.modal', () => console.log('Terms modal opened'));
    privacyModal?.addEventListener('hidden.bs.modal', () => console.log('Privacy modal closed'));
});


document.querySelector('form').addEventListener('submit', function(e){
    const email = document.querySelector('input[name="guardian_email"]').value;
    const contact = document.querySelector('input[name="guardian_contact"]').value;

    // Email check
    const emailRegex = /^[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$/i;
    if(!emailRegex.test(email)){
        alert("Enter a valid email address for guardian.");
        e.preventDefault();
        return;
    }

    // Contact number check
    const contactRegex = /^09\d{9}$/;
    if(!contactRegex.test(contact)){
        alert("Enter a valid 11-digit Philippine mobile number starting with 09.");
        e.preventDefault();
        return;
    }

    // Optionally, validate name fields
});

const enrolledSelect = document.getElementById('enrolled_for');
const gradeLevelSelect = document.getElementById('grade_level');

// Define options
const preElemOptions = ['Pre-Kinder', 'Kinder'];
const gradeOptions = ['Grade-1','Grade-2','Grade-3','Grade-4','Grade-5','Grade-6'];

enrolledSelect.addEventListener('change', () => {
    const selected = enrolledSelect.value;
    gradeLevelSelect.innerHTML = '<option value="">--Select Level--</option>'; // Reset options

    if (selected === 'Pre-elem') {
        preElemOptions.forEach(level => {
            const opt = document.createElement('option');
            opt.value = level; // keep as capitalized
            opt.textContent = level;
            gradeLevelSelect.appendChild(opt);
        });
    } else if (selected === 'Grade') {
        gradeOptions.forEach(level => {
            const opt = document.createElement('option');
            opt.value = level; // keep as capitalized
            opt.textContent = level;
            gradeLevelSelect.appendChild(opt);
        });
    }
});


document.addEventListener("DOMContentLoaded", function() {
    const form = document.querySelector('form');
    const captchaImage = document.getElementById("captchaImage");
    const mathLabel = document.getElementById("mathCaptchaLabel");
    const refreshBtn = document.getElementById("refreshCaptcha");
    const imageInput = document.querySelector('input[name="captcha_image_input"]');
    const mathInput = document.querySelector('input[name="captcha_math_input"]');

    function loadCaptcha() {
        fetch("captcha.php")
        .then(res => res.json())
        .then(data => {
            captchaImage.src = data.image;
            mathLabel.textContent = "Solve the Math Captcha: " + data.math_question;

            // Clear previous input and styles
            imageInput.value = '';
            mathInput.value = '';
            imageInput.classList.remove('input-error', 'input-success');
            mathInput.classList.remove('input-error', 'input-success');
        })
        .catch(err => console.error("Captcha load error:", err));
    }

    // Refresh button
    refreshBtn.addEventListener("click", loadCaptcha);

    function validateField(field, type) {
    let value = field.value.trim();
    if (!value) {
        field.classList.remove('input-success');
        field.classList.add('input-error');
        return;
    }

    let postData = new FormData();
    if(type === 'image') postData.append('captcha_image_input', value);
    if(type === 'math') postData.append('captcha_math_input', value);

    fetch('validate_captcha.php', { method: 'POST', body: postData })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            // Both correct → show green
            field.classList.remove('input-error');
            field.classList.add('input-success');
        } else {
            // Only the wrong field → red
            if(data.errors.includes(type)) {
                field.classList.add('input-error');
                field.classList.remove('input-success');
            } else {
                field.classList.add('input-success');
                field.classList.remove('input-error');
            }
        }
    })
    .catch(err => console.error(err));
}

    // Real-time blur validation
    imageInput.addEventListener('blur', () => validateField(imageInput, 'image'));
    mathInput.addEventListener('blur', () => validateField(mathInput, 'math'));

    // Form submit with final validation
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(form);

        fetch('validate_captcha.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                // Hidden field to indicate captcha verified
                let hidden = document.querySelector('input[name="captcha_verified"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'captcha_verified';
                    hidden.value = '1';
                    form.appendChild(hidden);
                }

                form.submit(); // finally submit
            } else {
                alert(data.msg);
                loadCaptcha(); // reload captcha on failure
            }
        })
        .catch(err => console.error(err));
    });

    // Initial load
    loadCaptcha();
});
document.addEventListener("DOMContentLoaded", () => {
    const emailInput = document.getElementById("guardian_email");
    const errorDiv = document.getElementById("emailError");

    emailInput.addEventListener("blur", () => {
        const email = emailInput.value.trim();
        if (!email) {
            emailInput.classList.remove("is-invalid");
            errorDiv.textContent = "";
            errorDiv.classList.remove("error-active");
            return;
        }

        fetch(`check_email.php?email=${encodeURIComponent(email)}`)
            .then(res => res.json())
            .then(data => {
                if (data.exists) {
                    emailInput.classList.add("is-invalid");
                    errorDiv.textContent = "This email is already registered.";
                    errorDiv.classList.add("error-active");
                } else {
                    emailInput.classList.remove("is-invalid");
                    errorDiv.textContent = "";
                    errorDiv.classList.remove("error-active");
                }
            })
            .catch(() => {
                errorDiv.textContent = "Error checking email. Try again.";
                errorDiv.classList.add("error-active");
            });
    });
});
