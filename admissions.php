<?php
/**
 * Online Admissions Portal (2026-27)
 * Nishad Inter College, Vidya Nagar, Civil Lines, Basti
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();

$statusResult = null;
$trackRateLimited = false;
$searchQuery = trim($_GET['track'] ?? '');

if ($searchQuery !== '') {
    if (!check_rate_limit('admission_track', 20, 900)) {
        $trackRateLimited = true;
    } else {
        $stmt = $pdo->prepare("SELECT registration_no, student_name, class_applied, transport_mode, status, created_at FROM admissions WHERE registration_no = :q1 OR phone = :q2 ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([':q1' => $searchQuery, ':q2' => $searchQuery]);
        $statusResult = $stmt->fetch();
    }
}

$collegePhone = get_setting('college_phone', '+91 94150 18920');
$whatsappDigits = preg_replace('/[^0-9]/', '', get_setting('whatsapp_number', '919415018920'));

$pageTitle = 'Online Admissions 2026-27 (Nursery to 12th) | Nishad Inter College Basti';
$pageDesc = 'Apply online for Nursery to Class 12 (Science PCM/PCB, Commerce, Arts) at Nishad Inter College, Vidya Nagar, Civil Lines, Basti. Check eligibility, fees, documents, and status.';

include __DIR__ . '/includes/header.php';
?>

<section class="subpage-hero">
  <div class="container">
    <nav class="breadcrumb-glass" aria-label="Breadcrumb">
      <a href="<?= e(site_url('index.php')) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <span class="current">Admissions 2026-27</span>
    </nav>
    <h1 class="subpage-hero-title">Online Admission Application Portal</h1>
    <p class="subpage-hero-desc">
      Applications are open for Session 2026-27 under U.P. Board Prayagraj across Pre-Primary, Primary, High School, and Intermediate (Science, Commerce, Arts) at Vidya Nagar, Civil Lines, Basti.
    </p>
  </div>
</section>

<div class="subpage-wrap" style="padding-top: 8px;">
  <div class="container">

    <!-- Application Status Lookup Box -->
    <div class="apple-card" style="padding: 28px; margin-bottom: 32px;">
      <h2 style="font-size: 1.3rem; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent);" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        Track Your Application Status
      </h2>
      <p style="font-size: 0.9rem; margin-bottom: 16px;">
        Enter your Registration Number (e.g. <code>NIC-2026-XXXXX</code>) or registered 10-digit mobile number to check verification progress.
      </p>

      <form action="<?= e(site_url('admissions.php')) ?>" method="GET" style="display: flex; gap: 10px; max-width: 580px; flex-wrap: wrap;">
        <input type="text" name="track" value="<?= e($searchQuery) ?>" placeholder="Phone or NIC-2026-XXXXX" class="input-styled" style="flex: 1 1 160px; min-width: 0;" required aria-label="Registration number or phone number">
        <button type="submit" class="btn btn-primary" style="flex: 0 0 auto;">Check Status</button>
      </form>

      <?php if ($searchQuery !== ''): ?>
        <?php if ($trackRateLimited): ?>
          <div class="form-error-banner" role="alert" style="margin-top: 20px; margin-bottom: 0;">
            Too many lookup requests. Please wait a few minutes before searching again.
          </div>
        <?php elseif ($statusResult): ?>
          <?php
            $statusRaw = (string)($statusResult['status'] ?? 'Pending');
            $statusLower = strtolower($statusRaw);
            $isRejected = ($statusLower === 'rejected');
            $step2Done = !$isRejected && in_array($statusLower, ['contacted', 'verified', 'admitted'], true);
            $step3Done = !$isRejected && in_array($statusLower, ['verified', 'admitted'], true);
            $step4Done = !$isRejected && ($statusLower === 'admitted');
          ?>
          <div class="status-cert-card <?= $isRejected ? 'rejected' : '' ?>" style="margin-top: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
              <div>
                <h3 style="font-size: 1.35rem; margin-bottom: 6px;"><?= e($statusResult['student_name']) ?></h3>
                <div style="font-size: 0.9rem; color: var(--text-secondary);">
                  Class: <strong style="color: var(--text-main);"><?= e($statusResult['class_applied']) ?></strong>
                  &middot;
                  Registration: <code style="font-family: var(--font-mono); color: var(--accent); font-weight: 500; background: var(--accent-soft); padding: 2px 8px; border-radius: 6px;"><?= e($statusResult['registration_no']) ?></code>
                </div>
              </div>
              <div>
                <span class="badge-status <?= e($statusLower) ?>">Status: <?= e($statusRaw) ?></span>
              </div>
            </div>

            <?php if (!$isRejected): ?>
            <div style="margin-top: 20px; padding-top: 18px; border-top: 1px solid var(--border-hairline);">
              <div style="font-size: 0.84rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 12px;">Application Timeline</div>
              <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 140px), 1fr)); gap: 12px;">
                <div style="background: var(--positive-soft); border: 1px solid rgba(21, 128, 61, 0.25); border-radius: 8px; padding: 10px; text-align: center;">
                  <div style="font-size: 0.75rem; color: var(--positive); font-weight: 600;">Stage 1</div>
                  <div style="font-size: 0.85rem; font-weight: 500; color: var(--positive);">Submitted</div>
                </div>
                <div style="background: <?= $step2Done ? 'var(--positive-soft)' : 'var(--bg-surface)' ?>; border: 1px solid <?= $step2Done ? 'rgba(21, 128, 61, 0.25)' : 'var(--border-hairline)' ?>; border-radius: 8px; padding: 10px; text-align: center;">
                  <div style="font-size: 0.75rem; color: <?= $step2Done ? 'var(--positive)' : 'var(--text-muted)' ?>; font-weight: 600;">Stage 2</div>
                  <div style="font-size: 0.85rem; font-weight: 500; color: var(--text-main);">Document Review</div>
                </div>
                <div style="background: <?= $step3Done ? 'var(--positive-soft)' : 'var(--bg-surface)' ?>; border: 1px solid <?= $step3Done ? 'rgba(21, 128, 61, 0.25)' : 'var(--border-hairline)' ?>; border-radius: 8px; padding: 10px; text-align: center;">
                  <div style="font-size: 0.75rem; color: <?= $step3Done ? 'var(--positive)' : 'var(--text-muted)' ?>; font-weight: 600;">Stage 3</div>
                  <div style="font-size: 0.85rem; font-weight: 500; color: var(--text-main);">Counseling</div>
                </div>
                <div style="background: <?= $step4Done ? 'var(--positive-soft)' : 'var(--bg-surface)' ?>; border: 1px solid <?= $step4Done ? 'rgba(21, 128, 61, 0.25)' : 'var(--border-hairline)' ?>; border-radius: 8px; padding: 10px; text-align: center;">
                  <div style="font-size: 0.75rem; color: <?= $step4Done ? 'var(--positive)' : 'var(--text-muted)' ?>; font-weight: 600;">Stage 4</div>
                  <div style="font-size: 0.85rem; font-weight: 500; color: var(--text-main);">Admitted</div>
                </div>
              </div>
            </div>
            <?php else: ?>
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-hairline); font-size: 0.88rem; color: var(--negative);">
              This registration record is closed or could not be approved. Contact the admissions office at <?= e($collegePhone) ?> for clarification.
            </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 12px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border-hairline); font-size: 0.86rem; color: var(--text-secondary);">
              <div>Submitted: <strong style="color: var(--text-main);"><?= e(format_date($statusResult['created_at'])) ?></strong></div>
              <div>Facility: <strong style="color: var(--text-main);"><?= e($statusResult['transport_mode'] ?? 'Day Scholar') ?></strong></div>
              <div>Office Helpline: <strong style="color: var(--text-main);" class="tabular-nums"><?= e($collegePhone) ?></strong></div>
            </div>
          </div>
        <?php else: ?>
          <div class="status-cert-card rejected" style="margin-top: 24px;">
            <h3 style="color: var(--negative); font-size: 1.1rem; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
              No Matching Application Found
            </h3>
            <p style="margin: 0; color: var(--text-secondary); font-size: 0.9rem;">
              No application record matched "<strong><?= e($searchQuery) ?></strong>". Verify your registration code or submit a new application form below.
            </p>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- 2 Column Layout: Guidelines & Interactive Application Form -->
    <div class="grid-2col-responsive" style="margin-bottom: 40px;">

      <!-- Left Column: Criteria, Estimator & Documents -->
      <div>
        <div class="apple-card" style="padding: 28px; margin-bottom: 24px;">
          <h2 style="font-size: 1.25rem; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
            Eligibility Criteria
          </h2>
          <ul style="padding-left: 18px; line-height: 1.75; font-size: 0.92rem; color: var(--text-secondary);">
            <li><strong style="color: var(--text-main);">Pre-Primary (Nursery, LKG, UKG):</strong> Minimum age 3 years as of 1 April 2026.</li>
            <li><strong style="color: var(--text-main);">Primary (Classes 1 to 5):</strong> Age-appropriate interaction and prior report card.</li>
            <li><strong style="color: var(--text-main);">Middle Wing (Classes 6 to 8):</strong> Class 5 pass record, Transfer Certificate, and marksheet.</li>
            <li><strong style="color: var(--text-main);">High School (Classes 9 &amp; 10):</strong> Recognized Class 8 pass certificate and countersigned TC.</li>
            <li><strong style="color: var(--text-main);">Intermediate (+2 Science, Commerce, Arts):</strong> U.P. Board, CBSE, or equivalent Class 10 pass certificate.</li>
          </ul>
        </div>

        <div class="apple-card" style="padding: 28px; margin-bottom: 24px;">
          <h2 style="font-size: 1.25rem; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="color: var(--accent);" aria-hidden="true"><path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Fee &amp; Scholarship Estimator
          </h2>
          <p style="font-size: 0.88rem; margin-bottom: 14px;">
            Select a class group to inspect standard monthly tuition and merit waiver thresholds.
          </p>

          <div class="form-group-clean" style="margin-bottom: 14px;">
            <label for="feeEstimatorSelect">Select Class / Wing</label>
            <select id="feeEstimatorSelect" class="input-styled">
              <option value="pre">Pre-Primary (Nursery / LKG / UKG)</option>
              <option value="pri">Primary (Classes 1 to 5)</option>
              <option value="mid">Middle Wing (Classes 6 to 8)</option>
              <option value="high">High School (Classes 9 &amp; 10)</option>
              <option value="inter" selected>Intermediate Classes 11 &amp; 12 (Science / Commerce)</option>
            </select>
          </div>

          <div id="feeEstimatorOutput" style="background: var(--bg-surface); border: 1px solid var(--border-hairline); border-radius: 10px; padding: 16px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.9rem;">
              <span>Estimated Monthly Tuition:</span>
              <strong id="feeTuitionVal" class="tabular-nums" style="color: var(--accent);">Rs. 650 / month</strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.86rem; color: var(--text-secondary);">
              <span>Admission &amp; Registration:</span>
              <span>Subsidized (U.P. Board)</span>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 0.86rem; color: var(--positive); font-weight: 500;">
              <span>Merit Waiver (85%+ Marks):</span>
              <span>Up to 50% Tuition Waiver</span>
            </div>
          </div>
        </div>

        <div class="apple-card" style="padding: 28px;">
          <h2 style="font-size: 1.25rem; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
            Documents Required on Verification
          </h2>
          <ul style="padding-left: 18px; line-height: 1.75; font-size: 0.92rem; color: var(--text-secondary);">
            <li>Original Transfer Certificate (TC) from the previous school.</li>
            <li>Self-attested photocopy of previous class marksheet.</li>
            <li>Photocopies of student and parent Aadhaar Cards.</li>
            <li>Four recent passport-size photographs of the applicant.</li>
            <li>Income or caste certificate (where claiming state scholarship).</li>
          </ul>
        </div>
      </div>

      <!-- Right Column: Online Pre-Registration Form -->
      <div class="apple-card" style="padding: 28px;">
        <h2 style="font-size: 1.35rem; margin-bottom: 6px;">Online Pre-Registration Form</h2>
        <p style="font-size: 0.88rem; margin-bottom: 22px;">
          Complete these three sections to receive a pre-registration acknowledgment slip.
        </p>

        <div id="wizardErrorNotice" class="form-error-banner" role="alert" style="display: none;"></div>

        <!-- 3-Step Wizard Progress -->
        <div class="wizard-progress-bar" role="tablist" aria-label="Application steps">
          <div class="wizard-track-line" aria-hidden="true">
            <div id="wizardTrackFill" class="wizard-track-fill" style="width: 0%;"></div>
          </div>
          <button type="button" class="wizard-step-node active" id="nodeStep1" onclick="goToStep(1)">
            <span class="wizard-node-circle">1</span>
            <span class="wizard-node-label">Student</span>
          </button>
          <button type="button" class="wizard-step-node" id="nodeStep2" onclick="goToStep(2)">
            <span class="wizard-node-circle">2</span>
            <span class="wizard-node-label">Academics</span>
          </button>
          <button type="button" class="wizard-step-node" id="nodeStep3" onclick="goToStep(3)">
            <span class="wizard-node-circle">3</span>
            <span class="wizard-node-label">Contact</span>
          </button>
        </div>

        <form id="dedicatedAdmissionForm" action="<?= e(site_url('api/submit-admission.php')) ?>" method="POST">
          <?= csrf_field() ?>

          <!-- Step 1: Student Identity -->
          <div id="wizardPane1" class="wizard-pane active">
            <h3 style="font-size: 1rem; font-family: var(--font-body); font-weight: 600; color: var(--accent); margin-bottom: 14px;">
              Part 1: Student Identity &amp; Guardian
            </h3>

            <div class="form-group-clean">
              <label for="regStudentName">Student's Full Name *</label>
              <input type="text" id="regStudentName" name="student_name" class="input-styled" placeholder="Full Name" maxlength="120" required>
            </div>

            <div class="form-group-clean">
              <label for="regFatherName">Father's / Guardian's Name *</label>
              <input type="text" id="regFatherName" name="father_name" class="input-styled" placeholder="Guardian Name" maxlength="120" required>
            </div>

            <div class="form-row-2col" style="margin-bottom: 20px;">
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regDob">Date of Birth</label>
                <input type="date" id="regDob" name="dob" class="input-styled">
              </div>
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regGender">Gender</label>
                <select id="regGender" name="gender" class="input-styled">
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>

            <button type="button" class="btn btn-primary" style="width: 100%; min-height: 46px;" onclick="validateStep1AndNext()">
              Next: Academic Program &rarr;
            </button>
          </div>

          <!-- Step 2: Academic Program -->
          <div id="wizardPane2" class="wizard-pane" style="display: none;">
            <h3 style="font-size: 1rem; font-family: var(--font-body); font-weight: 600; color: var(--accent); margin-bottom: 14px;">
              Part 2: Class, Stream &amp; Previous Record
            </h3>

            <div class="form-group-clean">
              <label for="regClass">Applying For Class / Stream *</label>
              <select id="regClass" name="class_applied" class="input-styled" required onchange="updateScholarshipHint()">
                <option value="">Select Class / Stream</option>
                <option value="Pre-Primary (Nursery/LKG/UKG)">Pre-Primary (Nursery / LKG / UKG)</option>
                <option value="Primary Wing (Class 1 to 5)">Primary (Classes 1 to 5)</option>
                <option value="Middle Wing (Class 6 to 8)">Middle (Classes 6 to 8)</option>
                <option value="High School (Class 9 & 10)">High School (Classes 9 &amp; 10 - U.P. Board)</option>
                <option value="Class 11 Science PCM">Class 11 - Science PCM (U.P. Board)</option>
                <option value="Class 11 Science PCB">Class 11 - Science PCB (U.P. Board)</option>
                <option value="Class 11 Commerce">Class 11 - Commerce (U.P. Board)</option>
                <option value="Class 11 Arts">Class 11 - Arts / Humanities (U.P. Board)</option>
                <option value="Class 12 Science PCM">Class 12 - Science PCM (U.P. Board)</option>
                <option value="Class 12 Science PCB">Class 12 - Science PCB (U.P. Board)</option>
                <option value="Class 12 Commerce">Class 12 - Commerce (U.P. Board)</option>
                <option value="Class 12 Arts">Class 12 - Arts / Humanities (U.P. Board)</option>
              </select>
            </div>

            <div class="form-row-2col" style="margin-bottom: 14px;">
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regPrevSchool">Previous School Name</label>
                <input type="text" id="regPrevSchool" name="previous_school" class="input-styled" placeholder="School name" maxlength="160">
              </div>
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regPercentage">Last Marks / Percentage (%)</label>
                <input type="text" id="regPercentage" name="percentage" class="input-styled" placeholder="e.g. 88%" maxlength="20" oninput="updateScholarshipHint()">
              </div>
            </div>

            <div id="scholarshipHintBox" style="display: none; background: var(--positive-soft); border: 1px solid rgba(21, 128, 61, 0.25); border-radius: 8px; padding: 10px 14px; font-size: 0.85rem; color: var(--positive); margin-bottom: 18px; font-weight: 500;">
              Eligible for Merit Tuition Waiver.
            </div>

            <div style="display: flex; gap: 10px;">
              <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="goToStep(1)">&larr; Back</button>
              <button type="button" class="btn btn-primary" style="flex: 2;" onclick="validateStep2AndNext()">Next: Contact Details &rarr;</button>
            </div>
          </div>

          <!-- Step 3: Contact Details -->
          <div id="wizardPane3" class="wizard-pane" style="display: none;">
            <h3 style="font-size: 1rem; font-family: var(--font-body); font-weight: 600; color: var(--accent); margin-bottom: 14px;">
              Part 3: Contact &amp; Facility Preference
            </h3>

            <div class="form-row-2col" style="margin-bottom: 14px;">
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regPhone">Mobile Number (10 digits) *</label>
                <input type="tel" id="regPhone" name="phone" class="input-styled" placeholder="98XXXXXXXX" pattern="[6-9][0-9]{9}" maxlength="10" required>
              </div>
              <div class="form-group-clean" style="margin-bottom: 0;">
                <label for="regEmail">Email (Optional)</label>
                <input type="email" id="regEmail" name="email" class="input-styled" placeholder="name@example.com" maxlength="100">
              </div>
            </div>

            <div class="form-group-clean">
              <label for="regTransport">Transport / Facility Preference</label>
              <select id="regTransport" name="transport_mode" class="input-styled">
                <option value="Day Scholar">Day Scholar (Own transport)</option>
                <option value="College Bus">College Bus Route Required</option>
                <option value="Hostel">Hostel Facility (Boys/Girls)</option>
              </select>
            </div>

            <div class="form-group-clean" style="margin-bottom: 20px;">
              <label for="regAddress">Residential Address / Ward</label>
              <input type="text" id="regAddress" name="address" class="input-styled" placeholder="e.g. Civil Lines, Basti" maxlength="255">
            </div>

            <div style="display: flex; gap: 10px;">
              <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="goToStep(2)">&larr; Back</button>
              <button type="submit" id="btnDedicatedSubmit" class="btn btn-primary" style="flex: 2; min-height: 46px;">
                Submit Admission Pre-Registration
              </button>
            </div>
          </div>

        </form>

        <div id="dedicatedSuccessState" style="display: none; margin-top: 24px;"></div>
      </div>

    </div>

  </div>
</div>

<script>
const whatsappNum = <?= json_encode($whatsappDigits, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const homeUrl = <?= json_encode(site_url('index.php'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let currentStep = 1;

function showWizardError(msg) {
  const errBox = document.getElementById('wizardErrorNotice');
  if (!errBox) return;
  errBox.textContent = msg;
  errBox.style.display = 'flex';
}

function clearWizardError() {
  const errBox = document.getElementById('wizardErrorNotice');
  if (!errBox) return;
  errBox.textContent = '';
  errBox.style.display = 'none';
}

function goToStep(step) {
  clearWizardError();
  if (step === 2 && !validateStep1(false)) return;
  if (step === 3 && (!validateStep1(false) || !validateStep2(false))) return;

  currentStep = step;
  document.getElementById('wizardPane1').style.display = (step === 1) ? 'block' : 'none';
  document.getElementById('wizardPane2').style.display = (step === 2) ? 'block' : 'none';
  document.getElementById('wizardPane3').style.display = (step === 3) ? 'block' : 'none';

  for (let i = 1; i <= 3; i++) {
    const node = document.getElementById('nodeStep' + i);
    node.classList.remove('active', 'completed');
    if (i < step) node.classList.add('completed');
    if (i === step) node.classList.add('active');
  }

  const fill = document.getElementById('wizardTrackFill');
  if (fill) {
    fill.style.width = (step === 1) ? '0%' : (step === 2 ? '50%' : '100%');
  }
}

function validateStep1(showMsg = true) {
  const name = document.getElementById('regStudentName').value.trim();
  const father = document.getElementById('regFatherName').value.trim();
  if (name.length < 2) {
    if (showMsg) showWizardError("Enter the student's full name (at least 2 characters).");
    document.getElementById('regStudentName').focus();
    return false;
  }
  if (father.length < 2) {
    if (showMsg) showWizardError("Enter the father's or guardian's name.");
    document.getElementById('regFatherName').focus();
    return false;
  }
  return true;
}

function validateStep1AndNext() {
  if (validateStep1(true)) goToStep(2);
}

function validateStep2(showMsg = true) {
  const cls = document.getElementById('regClass').value;
  if (!cls) {
    if (showMsg) showWizardError('Select a class or stream to continue.');
    document.getElementById('regClass').focus();
    return false;
  }
  return true;
}

function validateStep2AndNext() {
  if (validateStep2(true)) goToStep(3);
}

function updateScholarshipHint() {
  const pctStr = document.getElementById('regPercentage').value.replace(/[^0-9.]/g, '');
  const pct = parseFloat(pctStr);
  const hint = document.getElementById('scholarshipHintBox');
  if (pct >= 85 && pct <= 100) {
    hint.textContent = `Marks (${pct}%) qualify for up to 50% Merit Tuition Waiver upon verification.`;
    hint.style.display = 'block';
  } else if (pct >= 75 && pct < 85) {
    hint.textContent = `Marks (${pct}%) qualify for academic fee concession review.`;
    hint.style.display = 'block';
  } else {
    hint.style.display = 'none';
  }
}

function buildSlipDom(data) {
  const mk = (tag, attrs = {}, kids = []) => {
    const el = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === 'class') el.className = v;
      else if (k === 'text') el.textContent = v;
      else el.setAttribute(k, String(v));
    });
    kids.forEach(c => el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c));
    return el;
  };

  const pass = mk('div', { class: 'apple-wallet-pass', style: 'max-width: 100%;' });

  const header = mk('div', { class: 'apple-wallet-header' }, [
    mk('div', {}, [
      mk('div', { style: 'font-size: 0.78rem; color: var(--text-on-dark-muted); font-weight: 500;', text: 'Nishad Inter College' }),
      mk('h3', { style: 'font-size: 1.15rem; color: #FFFFFF; margin: 2px 0 0 0;', text: 'Admission Pre-Registration Slip' })
    ]),
    mk('span', { class: 'badge-status verified', text: 'Pre-Registered' })
  ]);

  const body = mk('div', { class: 'apple-wallet-body' });

  const grid = mk('div', { class: 'apple-wallet-grid' }, [
    mk('div', { class: 'apple-wallet-field' }, [
      mk('label', { text: 'Registration Number' }),
      mk('div', { class: 'val tabular-nums', style: 'color: var(--accent); font-family: var(--font-mono); font-size: 1.25rem;', text: data.registration_no || '' })
    ]),
    mk('div', { class: 'apple-wallet-field' }, [
      mk('label', { text: 'Candidate Name' }),
      mk('div', { class: 'val', text: data.student_name || '' })
    ]),
    mk('div', { class: 'apple-wallet-field' }, [
      mk('label', { text: 'Class / Stream' }),
      mk('div', { class: 'val', text: data.class_applied || '' })
    ]),
    mk('div', { class: 'apple-wallet-field' }, [
      mk('label', { text: 'Registered Mobile' }),
      mk('div', { class: 'val tabular-nums', text: data.phone || '' })
    ])
  ]);

  const note = mk('div', {
    style: 'background: var(--bg-surface); border-radius: 8px; padding: 14px; margin-top: 16px; border: 1px solid var(--border-hairline); font-size: 0.86rem; color: var(--text-secondary);',
    text: `Keep Registration Code ${data.registration_no || ''} for physical document verification at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.`
  });

  const printBtn = mk('button', { type: 'button', class: 'btn btn-primary', style: 'flex: 1;', text: 'Print Admission Slip' });
  printBtn.addEventListener('click', () => window.print());

  const waHref = `https://wa.me/${whatsappNum}?text=${encodeURIComponent('Hello Nishad Inter College, registration code ' + (data.registration_no || '') + ' submitted for ' + (data.class_applied || ''))}`;
  const waBtn = mk('a', { href: waHref, target: '_blank', rel: 'noopener noreferrer', class: 'btn btn-secondary', text: 'WhatsApp Desk' });
  const homeBtn = mk('a', { href: homeUrl, class: 'btn btn-glass', text: 'Home' });

  const actions = mk('div', { style: 'display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap;' }, [printBtn, waBtn, homeBtn]);

  body.appendChild(grid);
  body.appendChild(note);
  body.appendChild(actions);
  pass.appendChild(header);
  pass.appendChild(body);
  return pass;
}

document.addEventListener('DOMContentLoaded', () => {
  const feeSelect = document.getElementById('feeEstimatorSelect');
  const feeTuition = document.getElementById('feeTuitionVal');
  const rates = {
    'pre': 'Rs. 350 / month',
    'pri': 'Rs. 450 / month',
    'mid': 'Rs. 550 / month',
    'high': 'Rs. 600 / month',
    'inter': 'Rs. 650 / month'
  };

  if (feeSelect && feeTuition) {
    feeSelect.addEventListener('change', (e) => {
      feeTuition.textContent = rates[e.target.value] || 'Rs. 650 / month';
    });
  }

  const form = document.getElementById('dedicatedAdmissionForm');
  const successState = document.getElementById('dedicatedSuccessState');
  const submitBtn = document.getElementById('btnDedicatedSubmit');

  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      clearWizardError();

      const phone = document.getElementById('regPhone').value.trim();
      if (!/^[6-9]\d{9}$/.test(phone)) {
        showWizardError('Enter a valid 10-digit Indian mobile number.');
        document.getElementById('regPhone').focus();
        return;
      }

      submitBtn.textContent = 'Submitting Registration...';
      submitBtn.disabled = true;

      const formData = new FormData(form);
      fetch(form.action, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
          submitBtn.textContent = 'Submit Admission Pre-Registration';
          submitBtn.disabled = false;

          if (data.success) {
            form.style.display = 'none';
            const bar = document.querySelector('.wizard-progress-bar');
            if (bar) bar.style.display = 'none';
            successState.replaceChildren(buildSlipDom(data));
            successState.style.display = 'block';
          } else {
            showWizardError(data.error || 'Submission failed. Please verify the entered details.');
          }
        })
        .catch(() => {
          submitBtn.textContent = 'Submit Admission Pre-Registration';
          submitBtn.disabled = false;
          showWizardError('Unable to reach the server. Check your connection or call the helpline.');
        });
    });
  }
});
</script>

<?php
include __DIR__ . '/includes/footer.php';
