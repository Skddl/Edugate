<?php
include("../db.php"); // db.php already creates $conn
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pre-Registration</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="pre_reg.css">
</head>
<body>


<?php if (isset($_GET['status'])): ?>
    <div class="notice-box <?= $_GET['status'] == 'success' ? 'success' : 'error' ?>" id="noticeBox">
        <?php if ($_GET['status'] == 'success'): ?>
            ✅ Your pre-registration has been submitted and is pending approval. Please wait for further updates via email.
        <?php elseif ($_GET['status'] == 'error'): ?>
            ❌ An error occurred: <?= htmlspecialchars($_GET['msg']); ?>
        <?php endif; ?>
    </div>

    <script>
    // Auto-hide after 7 seconds
    setTimeout(() => {
        const box = document.getElementById('noticeBox');
        if(box) box.style.display = 'none';
    }, 7000);
    </script>
<?php endif; ?>


<div class="section">   
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="text-primary">Pre Registration</h1>
    <a href="../../index.php" class="btn back-btn">← Back</a>
</div>
<hr>

<form action="submit_prereg.php" method="POST" enctype="multipart/form-data">
    
    <!-- Student Info -->
    <fieldset class="mb-3 border p-3 rounded">
        <legend class="float-none w-auto px-2">Student's Information</legend>
        <div class="mb-3">
            <label for="student_type" class="form-label">Student Type *</label>
            <select name="student_type" id="student_type" class="form-select" required>
                <option value="">--Select--</option>
                <option value="New">New</option>
                <option value="Old">Old</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Full Name *</label>
            <div class="row g-2">
                <div class="col-md-4"><input type="text" name="last_name" placeholder="Family Name" class="form-control" required></div>
                <div class="col-md-4"><input type="text" name="first_name" placeholder="First Name" class="form-control" required></div>
                <div class="col-md-4"><input type="text" name="middle_name" placeholder="Middle Name" class="form-control"></div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Birthdate *</label>
            <input type="date" name="birthdate" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Birthplace *</label>
            <input type="text" name="birthplace" class="form-control" required>
        </div>

        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Sex *</label>
                <select name="sex" class="form-select" required>
                    <option value="">--Select--</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Age *</label>
                <input type="number" name="age" min="1" max="30" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Religion *</label>
                <input type="text" name="religion" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Nationality *</label>
                <input type="text" name="nationality" class="form-control" required>
            </div>
            <div class="mb-3">
                 <label class="form-label">Address *</label>
                 <input type="text" name="address" class="form-control" placeholder="Complete Address" required>
            </div>
        </div>
    </fieldset>

   <!-- Parents Info -->
<fieldset class="mb-3 border p-3 rounded">
    <legend class="float-none w-auto px-2">Parents' Information</legend>
    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <label class="form-label">Father *</label>
            <input type="text" name="father_name" placeholder="Full Name" class="form-control" required>
            <input type="text" name="father_occupation" placeholder="Occupation *" class="form-control mt-2" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Mother *</label>
            <input type="text" name="mother_name" placeholder="Full Name" class="form-control" required>
            <input type="text" name="mother_occupation" placeholder="Occupation *" class="form-control mt-2" required>
        </div>
    </div>
</fieldset>


    <!-- Guardian Info -->
<fieldset class="mb-3 border p-3 rounded">
    <legend class="float-none w-auto px-2">Guardian Information</legend>
    <input type="text" name="guardian_name" placeholder="Guardian's Name *" class="form-control mb-2" required>
    
    <!-- Contact Number -->
    <input type="text" name="guardian_contact" placeholder="Contact Number *" 
           maxlength="11" class="form-control mb-2" required
           pattern="09\d{9}" 
           title="Must be 11 digits starting with 09">

    <!-- Email -->
    <input type="email" name="guardian_email" id="guardian_email"
       placeholder="Email Address *" class="form-control mb-2" required
       pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
       title="Enter a valid email address">
       <div id="emailError" class="invalid-feedback"></div>
</fieldset>

    <!-- Enrollment Info -->
<fieldset class="mb-3 border p-3 rounded">
    <legend class="float-none w-auto px-2">Enrollment Information</legend>
    <div class="mb-3">
        <label class="form-label">Enrolled for *</label>
        <select name="enrolled_for" id="enrolled_for" class="form-select mb-2" required>
            <option value="">--Select--</option>
            <option value="Pre-elem">Pre-Elem</option>
            <option value="Grade">Grade Level</option>
        </select>

        <!-- Dynamic Grade/Level Dropdown -->
        <select name="grade_level" id="grade_level" class="form-select" required>
            <option value="">--Select Level--</option>
        </select>
    </div>
</fieldset>

    <!-- Documents -->
    <fieldset class="mb-3 border p-3 rounded">
        <legend class="float-none w-auto px-2">Documents Submitted</legend>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="docs[]" value="Birth Certificate" id="doc1">
            <label class="form-check-label" for="doc1">Birth Certificate</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="docs[]" value="Baptismal Certificate" id="doc2">
            <label class="form-check-label" for="doc2">Baptismal Certificate</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="docs[]" value="Form 138" id="doc3">
            <label class="form-check-label" for="doc3">Form 138</label>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="docs[]" value="Form 137" id="doc4">
            <label class="form-check-label" for="doc4">Form 137 (if transferee)</label>
        </div>

        <!-- File upload -->
        <label for="docs_files" class="form-label">Upload documents (PDF, DOC/DOCX, Images) (If multiple files to be uploaded in a computer, press ctrl button while clicking each files.)</label>
        <input type="file" name="docs_files[]" id="docs_files" class="form-control" multiple accept=".pdf,.doc,.docx,image/*">
    </fieldset>

  <!-- Agreement -->
<div class="mb-3 form-check">
    <input type="checkbox" class="form-check-input" name="agree_terms" id="agreeTerms" required>
    <label class="form-check-label" for="agreeTerms">
        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions *</a>
    </label>
</div>

<div class="mb-3 form-check">
    <input type="checkbox" class="form-check-input" name="agree_privacy" id="agreePrivacy" required>
    <label class="form-check-label" for="agreePrivacy">
        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Data Privacy Policy *</a>
    </label>
</div>

<!-- Captcha -->
<fieldset class="mb-3 border p-3 rounded">
    <legend class="px-2">Captcha Verification</legend>

    <!-- Image Captcha -->
    <div class="mb-3 text-center">
        <label class="form-label d-block mb-2">Image Captcha</label>
        <img id="captchaImage" src="" alt="Captcha Image" class="mb-2 border rounded" style="height:80px;">
        <input type="text" name="captcha_image_input" class="form-control mb-2" placeholder="Type what you see in the image" required>
        <button type="button" id="refreshCaptcha" class="btn btn-sm btn-secondary">🔄 Refresh Captcha</button>
    </div>

    <!-- Math Captcha -->
    <div class="mb-3">
        <label id="mathCaptchaLabel" class="form-label">Solve the Math Captcha</label>
        <input type="number" name="captcha_math_input" class="form-control" placeholder="Enter the result" required>
    </div>
</fieldset>

    <button type="submit" class="btn submit-btn">Proceed</button>
</form>
</div>

<!-- Bootstrap Modals -->
<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
        <p><strong>Terms and Conditions for Online Enrollment</strong></p>
        <p>By enrolling your child through this system, you agree to the following:</p>
        
        <h6>Purpose</h6>
        <p>This online enrollment system is provided by <strong>Madre Giuditta Martelli School</strong> to make the enrollment process easier and more accessible.</p>
        
        <h6>Accuracy of Information</h6>
        <p>All details provided must be true and correct. Any false or misleading information may result in the cancellation of enrollment.</p>
        
        <h6>Enrollment Process</h6>
        <ul>
            <li>Online registration serves as a pre-enrollment step.</li>
            <li>Admission is only confirmed once all requirements are submitted and verified by the school.</li>
            <li>The school may request original documents (e.g., birth certificate, report card) for validation.</li>
        </ul>
        
        <h6>Responsibilities of Parents/Guardians</h6>
        <ul>
            <li>Ensure all required fields are filled accurately.</li>
            <li>Submit necessary documents within the given deadline.</li>
        </ul>
        
        <h6>System Use</h6>
        <ul>
            <li>The school may update or suspend the system for maintenance at any time.</li>
            <li>The school is not responsible for technical issues beyond its control (e.g., internet interruptions).</li>
        </ul>
        
        <h6>In Particular</h6>
        <p>We agree to the following terms and conditions:</p>
        <ul>
            <li>We enroll our child for one school year.</li>
            <li>We agree to pay all the school and tuition fees on the designated dates.</li>
            <li>We agree with the School's Vision-Mission statement, policies, and objectives stated in the Student's Handbook and of those that the School will implement throughout the year.</li>
            <li>We fully support the School Administration and the Faculty in implementing school programs.</li>
            <li>We pledge to refrain from any action whatsoever that will tarnish the good name and reputation of the School as a private and Catholic School.</li>
            <li>We shall attend parent's meeting every grading period as well as other assembly meetings called by the Administration anytime of the school year.</li>
            <li>We shall follow-up the activities of our child at home including the development of his/her study habits and the preparation of homework and school projects.</li>
            <li>We agree that the School has the right not to release any documents of our child for not paying our dues and account.</li>
            <li>We fully accept the right of MGMS to refuse the admission of our child at anytime of the school year if we fail to abide by the provisions of this Contract of Agreement.</li>
        </ul>
        
        <h6>Acceptance</h6>
        <p>By submitting this form, you acknowledge that you understand and agree to these Terms and Conditions.</p>
      </div>
    </div>
  </div>
</div>


<!-- Privacy Modal -->
<div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="privacyModalLabel">Data Privacy Policy</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
        <p><strong>Data Privacy Policy for Online Enrollment</strong></p>
        <p>Your privacy is important to us. This policy explains how <strong>Madre Giuditta Martelli School</strong> collects, uses, and protects the personal data submitted during online enrollment.</p>
        <h6>Information Collected</h6>
        <ul>
            <li>Personal details of the student (e.g., full name, birth date, gender, address).</li>
            <li>Parent/guardian contact information.</li>
            <li>Previous school records and academic history.</li>
            <li>Uploaded supporting documents (e.g., birth certificate, report card).</li>
        </ul>
        <h6>Purpose of Collection</h6>
        <ul>
            <li>To process student enrollment and admission.</li>
            <li>To maintain accurate student records for school operations.</li>
            <li>To communicate official school announcements and enrollment updates.</li>
        </ul>
        <h6>Data Protection</h6>
        <ul>
            <li>All information submitted will be kept strictly confidential.</li>
            <li>Only authorized school personnel have access to enrollment records.</li>
            <li>Data will not be shared with third parties unless required by law.</li>
        </ul>
        <h6>Rights of Parents/Guardians</h6>
        <ul>
            <li>You have the right to access, update, or request correction of your child’s information.</li>
            <li>You may withdraw your consent to data processing by submitting a written request to the school.</li>
        </ul>
        <h6>Retention of Data</h6>
        <p>Enrollment data will be stored only as long as necessary for academic and legal purposes, in compliance with the Data Privacy Act of 2012 (RA 10173).</p>
        <h6>Consent</h6>
        <p>By proceeding with the online enrollment, you acknowledge that you have read and understood this Data Privacy Policy and agree to the collection and use of information as stated above.</p>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="pre_reg.js"></script>

</body>
</html>
