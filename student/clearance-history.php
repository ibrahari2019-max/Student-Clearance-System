
<?php
/**
 * Student Clearance History
 * NILEST Student Clearance & Result Processing System
 */

$pageTitle = 'Clearance History';

require_once __DIR__ . '/../includes/header.php';

requireRole('student');

$db = getDBConnection();

$user = getCurrentUser();
$student = $user['profile'] ?? [];

$studentId = (int)($student['id'] ?? 0);

$clearance = null;
$history = [];
$errorMessage = '';

/*
|--------------------------------------------------------------------------
| Status labels and CSS classes
|--------------------------------------------------------------------------
*/

$statusLabels = [
    'pending'     => 'Pending',
    'in_progress' => 'In Progress',
    'approved'    => 'Approved',
    'rejected'    => 'Rejected',
    'completed'   => 'Completed'
];

$statusClasses = [
    'pending'     => 'pending',
    'in_progress' => 'progress',
    'approved'    => 'approved',
    'rejected'    => 'rejected',
    'completed'   => 'completed'
];

/*
|--------------------------------------------------------------------------
| Fetch clearance information
|--------------------------------------------------------------------------
*/

try {

    if ($studentId <= 0) {
        throw new Exception(
            'Your student profile could not be identified. Please log in again.'
        );
    }

    /*
     * Fetch the latest clearance request.
     *
     * clearance_requests does not contain semester_id.
     */

    $clearanceSql = "
        SELECT
            cr.id,
            cr.student_id,
            cr.session_id,
            cr.overall_status,
            cr.final_completion_date,
            cr.student_note,
            cr.submitted_at,
            cr.updated_at,

            ses.session_name,

            s.matric_no,
            s.first_name,
            s.middle_name,
            s.last_name,
            s.gender,
            s.phone,
            s.email,

            d.name AS dept_name,
            p.name AS prog_name,
            l.level_code AS level_name

        FROM clearance_requests cr

        LEFT JOIN students s
            ON cr.student_id = s.id

        LEFT JOIN departments d
            ON s.department_id = d.id

        LEFT JOIN programmes p
            ON s.programme_id = p.id

        LEFT JOIN academic_levels l
            ON s.level_id = l.id

        LEFT JOIN academic_sessions ses
            ON cr.session_id = ses.id

        WHERE cr.student_id = :student_id

        ORDER BY cr.submitted_at DESC

        LIMIT 1
    ";

    $clearanceStmt = $db->prepare($clearanceSql);

    $clearanceStmt->execute([
        ':student_id' => $studentId
    ]);

    $clearance = $clearanceStmt->fetch(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | Fetch clearance history
    |--------------------------------------------------------------------------
    */

    if ($clearance) {

        $historySql = "
            SELECT
                ch.id,
                ch.request_id,
                ch.unit_id,
                ch.officer_id,
                ch.status,
                ch.remarks,
                ch.processed_at,
                ch.updated_at,

                cu.unit_name,
                cu.unit_code,
                cu.description,
                cu.display_order,

                co.staff_no,
                co.first_name AS officer_first_name,
                co.last_name AS officer_last_name,
                co.designation

            FROM clearance_history ch

            LEFT JOIN clearance_units cu
                ON ch.unit_id = cu.id

            LEFT JOIN clearance_officers co
                ON ch.officer_id = co.id

            WHERE ch.request_id = :request_id

            ORDER BY
                cu.display_order ASC,
                ch.processed_at DESC,
                ch.id DESC
        ";

        $historyStmt = $db->prepare($historySql);

        $historyStmt->execute([
            ':request_id' => $clearance['id']
        ]);

        $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {

    error_log(
        'Clearance History Database Error: ' . $e->getMessage()
    );

    $errorMessage = 'A database error occurred while loading your clearance history. Please try again later.';

} catch (Exception $e) {

    $errorMessage = $e->getMessage();
}

/*
|--------------------------------------------------------------------------
| Prepare student and clearance information
|--------------------------------------------------------------------------
*/

$studentName = '';

if ($clearance) {

    $studentName = trim(
        ($clearance['first_name'] ?? '') . ' ' .
        ($clearance['middle_name'] ?? '') . ' ' .
        ($clearance['last_name'] ?? '')
    );
}

$overallStatus = $clearance['overall_status'] ?? 'pending';

$isCompleted = ($overallStatus === 'completed');

/*
|--------------------------------------------------------------------------
| Calculate clearance statistics
|--------------------------------------------------------------------------
*/

$totalUnits = count($history);

$approvedUnits = 0;
$rejectedUnits = 0;
$pendingUnits = 0;

foreach ($history as $record) {

    $unitStatus = $record['status'] ?? 'pending';

    if ($unitStatus === 'approved') {

        $approvedUnits++;

    } elseif ($unitStatus === 'rejected') {

        $rejectedUnits++;

    } else {

        $pendingUnits++;
    }
}

$progress = $totalUnits > 0
    ? round(($approvedUnits / $totalUnits) * 100)
    : 0;

?>

<style>

/* Main page */

.clearance-page {
    padding: 25px;
}

.page-heading {
    margin-bottom: 25px;
}

.page-heading h2 {
    font-weight: 700;
    color: #172554;
    margin-bottom: 6px;
}

.page-heading p {
    color: #64748b;
    margin: 0;
}

/* Cards */

.clearance-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
}

.clearance-card h5 {
    color: #172554;
    font-weight: 700;
    margin-bottom: 18px;
}

/* Student information */

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
}

.info-item small {
    display: block;
    color: #64748b;
    margin-bottom: 5px;
}

.info-item strong {
    color: #1e293b;
    font-size: 14px;
}

/* Status badges */

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
}

.status-progress {
    background: #dbeafe;
    color: #1e40af;
}

.status-approved,
.status-completed {
    background: #dcfce7;
    color: #166534;
}

.status-rejected {
    background: #fee2e2;
    color: #991b1b;
}

/* Statistics */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.stat-box {
    padding: 18px;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
}

.stat-box h3 {
    font-size: 26px;
    font-weight: 700;
    margin: 0 0 5px;
    color: #172554;
}

.stat-box p {
    color: #64748b;
    margin: 0;
    font-size: 13px;
}

/* Progress bar */

.progress-track {
    background: #e5e7eb;
    height: 10px;
    border-radius: 20px;
    overflow: hidden;
    margin-top: 12px;
}

.progress-fill {
    background: #2563eb;
    height: 100%;
    border-radius: 20px;
}

/* History table */

.history-table {
    width: 100%;
    border-collapse: collapse;
}

.history-table th,
.history-table td {
    padding: 14px 12px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    font-size: 13px;
    vertical-align: top;
}

.history-table th {
    color: #64748b;
    background: #f8fafc;
    font-weight: 700;
}

.unit-name {
    font-weight: 700;
    color: #172554;
}

.unit-code {
    display: block;
    font-size: 11px;
    color: #64748b;
    margin-top: 4px;
}

.remarks {
    color: #64748b;
    max-width: 250px;
    white-space: normal;
}

/* Empty state */

.empty-state {
    padding: 40px 20px;
    text-align: center;
    color: #64748b;
}

.empty-state i {
    font-size: 38px;
    margin-bottom: 12px;
    color: #94a3b8;
}

/* Notifications */

.notice {
    padding: 16px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.notice-success {
    background: #dcfce7;
    color: #166534;
}

.notice-warning {
    background: #fef3c7;
    color: #92400e;
}

.notice-danger {
    background: #fee2e2;
    color: #991b1b;
}

/* Print button */

.btn-print {
    background: #172554;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 10px 18px;
    font-weight: 600;
    cursor: pointer;
}

.btn-print:hover {
    background: #1e40af;
    color: #fff;
}

/* Certificate */

.certificate {
    display: none;
}

/* Responsive design */

@media(max-width: 768px) {

    .clearance-page {
        padding: 15px;
    }

    .table-responsive {
        overflow-x: auto;
    }

    .history-table {
        min-width: 750px;
    }
}

/* Print styling */

@media print {

    body * {
        visibility: hidden;
    }

    #clearanceCertificate,
    #clearanceCertificate * {
        visibility: visible;
    }

    #clearanceCertificate {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 35px;
        color: #111827;
        background: #fff;
    }

    .certificate-border {
        border: 5px double #172554;
        padding: 35px;
        min-height: 90vh;
    }

    .certificate-header {
        text-align: center;
        margin-bottom: 35px;
    }

    .certificate-header h1 {
        font-size: 25px;
        color: #172554;
        font-weight: 800;
    }

    .certificate-header h2 {
        font-size: 20px;
        margin-top: 15px;
    }

    .certificate-body {
        font-size: 15px;
        line-height: 2;
    }

    .certificate-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 25px;
    }

    .certificate-table th,
    .certificate-table td {
        border: 1px solid #999;
        padding: 10px;
        text-align: left;
    }

    .certificate-footer {
        margin-top: 70px;
        display: flex;
        justify-content: space-between;
    }

    .signature {
        width: 200px;
        border-top: 1px solid #111;
        padding-top: 8px;
        text-align: center;
    }

}

</style>


<div class="clearance-page">

    <!-- Page Heading -->

    <div class="page-heading">

        <h2>Clearance History</h2>

        <p>
            View the progress and status of your departmental clearance.
        </p>

    </div>


    <?php if (!empty($errorMessage)): ?>

        <!-- Error Message -->

        <div class="notice notice-danger">

            <strong>Unable to load clearance history.</strong>

            <p class="mb-0">
                <?= e($errorMessage) ?>
            </p>

        </div>


    <?php elseif (!$clearance): ?>

        <!-- No Clearance Request -->

        <div class="clearance-card empty-state">

            <i class="fas fa-folder-open"></i>

            <h5>No Clearance Request Found</h5>

            <p>
                You have not submitted a clearance request yet.
            </p>

        </div>


    <?php else: ?>


        <!-- Clearance Overview -->

        <div class="clearance-card">

            <h5>
                <i class="fas fa-clipboard-check me-2"></i>
                Clearance Overview
            </h5>


            <div class="info-grid">

                <div class="info-item">

                    <small>Matriculation Number</small>

                    <strong>
                        <?= e($clearance['matric_no']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Student Name</small>

                    <strong>
                        <?= e($studentName) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Department</small>

                    <strong>
                        <?= e($clearance['dept_name']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Programme</small>

                    <strong>
                        <?= e($clearance['prog_name']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Academic Level</small>

                    <strong>
                        <?= e($clearance['level_name']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Academic Session</small>

                    <strong>
                        <?= e($clearance['session_name']) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Submission Date</small>

                    <strong>
                        <?= e(formatDate($clearance['submitted_at'], true)) ?>
                    </strong>

                </div>


                <div class="info-item">

                    <small>Overall Status</small>

                    <strong>

                        <span class="status-badge status-<?= e($statusClasses[$overallStatus] ?? 'pending') ?>">

                            <?= e($statusLabels[$overallStatus] ?? 'Unknown') ?>

                        </span>

                    </strong>

                </div>

            </div>


            <?php if (!empty($clearance['student_note'])): ?>

                <hr>

                <div class="info-item">

                    <small>Your Submission Note</small>

                    <strong>
                        <?= nl2br(e($clearance['student_note'])) ?>
                    </strong>

                </div>

            <?php endif; ?>

        </div>



        <!-- Clearance Statistics -->

        <div class="stats-grid">

            <div class="stat-box">

                <h3><?= $totalUnits ?></h3>

                <p>Units Processed</p>

            </div>


            <div class="stat-box">

                <h3><?= $approvedUnits ?></h3>

                <p>Approved Units</p>

            </div>


            <div class="stat-box">

                <h3><?= $pendingUnits ?></h3>

                <p>Pending Units</p>

            </div>


            <div class="stat-box">

                <h3><?= $rejectedUnits ?></h3>

                <p>Rejected Units</p>

            </div>

        </div>



        <!-- Clearance Progress -->

        <div class="clearance-card">

            <h5>Clearance Progress</h5>


            <div class="d-flex justify-content-between">

                <span class="text-muted">
                    Approved units
                </span>

                <strong>
                    <?= $progress ?>%
                </strong>

            </div>


            <div class="progress-track">

                <div class="progress-fill"
                     style="width: <?= $progress ?>%;">
                </div>

            </div>


            <small class="text-muted d-block mt-2">

                <?= $approvedUnits ?> out of <?= $totalUnits ?>
                recorded clearance units approved.

            </small>

        </div>



        <!-- Overall Status Notice -->

        <?php if ($isCompleted): ?>

            <div class="notice notice-success">

                <strong>
                    <i class="fas fa-check-circle me-2"></i>
                    Congratulations!
                </strong>

                Your clearance has been marked as completed.

            </div>


        <?php elseif ($overallStatus === 'rejected'): ?>

            <div class="notice notice-danger">

                <strong>Clearance Rejected</strong>

                Please check the remarks below for further information.

            </div>


        <?php else: ?>

            <div class="notice notice-warning">

                <strong>Clearance In Progress</strong>

                Your clearance is still being processed.
                Check the unit history for updates.

            </div>

        <?php endif; ?>



        <!-- Clearance History Table -->

        <div class="clearance-card">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="mb-0">

                    <i class="fas fa-history me-2"></i>
                    Clearance History

                </h5>

            </div>


            <?php if (empty($history)): ?>

                <div class="empty-state">

                    <i class="fas fa-clock"></i>

                    <h6>No Clearance Activity Yet</h6>

                    <p>
                        Your clearance units have not recorded any activity.
                    </p>

                </div>


            <?php else: ?>


                <div class="table-responsive">

                    <table class="history-table">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Clearance Unit</th>

                                <th>Officer</th>

                                <th>Status</th>

                                <th>Remarks</th>

                                <th>Processed Date</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($history as $index => $record): ?>

                                <?php

                                $officerName = trim(
                                    ($record['officer_first_name'] ?? '') . ' ' .
                                    ($record['officer_last_name'] ?? '')
                                );

                                $unitStatus = $record['status'] ?? 'pending';

                                ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>

                                        <span class="unit-name">

                                            <?= e($record['unit_name'] ?? 'Unknown Unit') ?>

                                        </span>


                                        <span class="unit-code">

                                            <?= e($record['unit_code'] ?? '') ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?php if (!empty($officerName)): ?>

                                            <strong>
                                                <?= e($officerName) ?>
                                            </strong>


                                            <?php if (!empty($record['staff_no'])): ?>

                                                <small class="d-block text-muted">

                                                    <?= e($record['staff_no']) ?>

                                                </small>

                                            <?php endif; ?>


                                            <?php if (!empty($record['designation'])): ?>

                                                <small class="d-block text-muted">

                                                    <?= e($record['designation']) ?>

                                                </small>

                                            <?php endif; ?>


                                        <?php else: ?>

                                            <span class="text-muted">
                                                Not assigned
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <span class="status-badge status-<?= e($statusClasses[$unitStatus] ?? 'pending') ?>">

                                            <?= e($statusLabels[$unitStatus] ?? 'Unknown') ?>

                                        </span>

                                    </td>


                                    <td class="remarks">

                                        <?php if (!empty($record['remarks'])): ?>

                                            <?= nl2br(e($record['remarks'])) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                No remarks
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?= e(formatDate($record['processed_at'], true)) ?>

                                    </td>

                                </tr>


                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


            <?php endif; ?>

        </div>



        <!-- Clearance Certificate -->

        <?php if ($isCompleted): ?>


            <div class="clearance-card text-center">

                <h5>Clearance Certificate</h5>

                <p class="text-muted">

                    Your clearance is completed.
                    You can now print your clearance certificate.

                </p>


                <button type="button"
                        class="btn-print"
                        onclick="window.print()">

                    <i class="fas fa-print me-2"></i>

                    Print Clearance Certificate

                </button>

            </div>



            <!-- Printable Certificate -->

            <div id="clearanceCertificate" class="certificate">

                <div class="certificate-border">


                    <div class="certificate-header">

                        <h1>
                            NIGERIAN INSTITUTE OF LEATHER AND SCIENCE TECHNOLOGY
                        </h1>

                        <p>
                            Samaru-Zaria, Kaduna State
                        </p>

                        <h2>
                            STUDENT CLEARANCE CERTIFICATE
                        </h2>

                    </div>



                    <div class="certificate-body">

                        <p>

                            This is to certify that

                            <strong>
                                <?= e($studentName) ?>
                            </strong>,

                            with matriculation number

                            <strong>
                                <?= e($clearance['matric_no']) ?>
                            </strong>,

                            of the Department of

                            <strong>
                                <?= e($clearance['dept_name']) ?>
                            </strong>,

                            has successfully completed the clearance process
                            for the academic session

                            <strong>
                                <?= e($clearance['session_name']) ?>
                            </strong>.

                        </p>


                        <p>

                            The student's clearance record has been marked
                            as completed in the institution's Student
                            Clearance and Result Processing System.

                        </p>

                    </div>



                    <table class="certificate-table">

                        <thead>

                            <tr>

                                <th>S/N</th>

                                <th>Clearance Unit</th>

                                <th>Unit Code</th>

                                <th>Status</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($history as $index => $record): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>
                                        <?= e($record['unit_name'] ?? 'Unknown Unit') ?>
                                    </td>


                                    <td>
                                        <?= e($record['unit_code'] ?? '') ?>
                                    </td>


                                    <td>

                                        <?= e(
                                            strtoupper(
                                                $statusLabels[$record['status'] ?? 'pending']
                                                ?? 'Unknown'
                                            )
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>



                    <div class="certificate-body mt-4">

                        <p>

                            Date of Completion:

                            <strong>

                                <?= e(formatDate(
                                    $clearance['final_completion_date'],
                                    true
                                )) ?>

                            </strong>

                        </p>

                    </div>



                    <div class="certificate-footer">

                        <div class="signature">
                            Student Affairs Officer
                        </div>


                        <div class="signature">
                            Authorized Signature
                        </div>

                    </div>


                </div>

            </div>


        <?php endif; ?>


    <?php endif; ?>

</div>

<?php
/*
 * The header file is assumed to manage the shared layout.
 * If your project has a separate footer file, include it here.
 */
?>
