<?php
header('Content-Type: text/html; charset=UTF-8');

// อัตราค่าลงทะเบียนฝั่ง Server (Allowlist และราคาต่อวัน)
$courseRates = [
    'Web Development' => 500,
    'Data Analytics' => 700,
    'Artificial Intelligence' => 900,
    'Cybersecurity' => 800
];

$values = [
    'applicant_code' => '',
    'full_name' => '',
    'email' => '',
    'course' => '',
    'days' => ''
];

$errors = [];
$isValid = false;
$totalFee = 0;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    // 1. รับค่า ตรวจชนิดข้อมูล (Type Check) และตัดช่องว่างหัวท้าย (Normalization)
    foreach (array_keys($values) as $key) {
        $raw = $_POST[$key] ?? '';
        if (!is_string($raw)) {
            $errors[$key] = 'ชนิดข้อมูลไม่ถูกต้อง';
        } else {
            $values[$key] = trim($raw);
        }
    }

    // 2. ตรวจสอบรหัสผู้สมัคร (TR ตัวพิมพ์ใหญ่ ตามด้วยตัวเลข 3 หลัก)
    if (!isset($errors['applicant_code'])) {
        if ($values['applicant_code'] === '') {
            $errors['applicant_code'] = 'กรุณากรอกรหัสผู้สมัคร';
        } elseif (preg_match('/\ATR[0-9]{3}\z/', $values['applicant_code']) !== 1) {
            $errors['applicant_code'] = 'รหัสผู้สมัครต้องขึ้นต้นด้วย TR ตามด้วยตัวเลข 3 หลัก';
        }
    }

    // 3. ตรวจสอบชื่อ-นามสกุล (ไม่ว่าง, UTF-8, ไม่เกิน 100 จุดรหัส Unicode)
    if (!isset($errors['full_name'])) {
        $fullName = $values['full_name'];
        if ($fullName === '') {
            $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
        } elseif (preg_match('//u', $fullName) !== 1) {
            $errors['full_name'] = 'ข้อความต้องเป็น UTF-8 ที่ถูกต้อง';
        } else {
            if (function_exists('mb_strlen')) {
                $length = mb_strlen($fullName, 'UTF-8');
            } else {
                $length = preg_match_all('/./us', $fullName);
            }
            if ($length === false || $length > 100) {
                $errors['full_name'] = 'ชื่อ-นามสกุลต้องไม่เกิน 100 อักขระ';
            }
        }
    }

    // 4. ตรวจสอบอีเมล (ไม่ว่าง และรูปแบบถูกต้อง)
    if (!isset($errors['email'])) {
        $email = $values['email'];
        if ($email === '') {
            $errors['email'] = 'กรุณากรอกอีเมล';
        } elseif (preg_match('//u', $email) !== 1 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
        }
    }

    // 5. ตรวจสอบหลักสูตรด้วย Allowlist
    if (!isset($errors['course'])) {
        $allowedCourses = array_keys($courseRates);
        if (!in_array($values['course'], $allowedCourses, true)) {
            $errors['course'] = 'กรุณาเลือกหลักสูตรที่กำหนด';
        }
    }

    // 6. ตรวจสอบจำนวนวัน (จำนวนเต็ม 1-3 วัน)
    if (!isset($errors['days'])) {
        $days = $values['days'];
        if ($days === '') {
            $errors['days'] = 'กรุณากรอกจำนวนวันที่อบรม';
        } elseif (preg_match('/\A-?[0-9]+\z/', $days) !== 1) {
            $errors['days'] = 'จำนวนวันต้องเป็นจำนวนเต็ม';
        } elseif ((int) $days < 1 || (int) $days > 3) {
            $errors['days'] = 'จำนวนวันต้องอยู่ระหว่าง 1-3 วัน';
        }
    }

    // 7. ตัดสินผล Validation และคำนวณค่าลงทะเบียนฝั่ง Server เฉพาะเมื่อผ่านทุกเงื่อนไข
    $isValid = count($errors) === 0;
    if ($isValid) {
        $ratePerDay = $courseRates[$values['course']];
        $totalFee = $ratePerDay * (int) $values['days'];
    }
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container">
    <h1>ลงทะเบียนเข้าร่วมกิจกรรมอบรม</h1>

    <div class="layout">
        <!-- ฝั่งซ้าย: ฟอร์มลงทะเบียน -->
        <section class="card">
            <form action="index.php" method="post" novalidate>
                <div class="form-group">
                    <label for="applicant_code">รหัสผู้สมัคร</label>
                    <input type="text"
                           id="applicant_code"
                           name="applicant_code"
                           placeholder="เช่น TR001"
                           value="<?php echo e($values['applicant_code']); ?>">
                    <?php if (isset($errors['applicant_code'])) { ?>
                        <p class="error"><?php echo e($errors['applicant_code']); ?></p>
                    <?php } ?>
                </div>

                <div class="form-group">
                    <label for="full_name">ชื่อ-นามสกุล</label>
                    <input type="text"
                           id="full_name"
                           name="full_name"
                           placeholder="เช่น สมชาย ใจดี"
                           value="<?php echo e($values['full_name']); ?>">
                    <?php if (isset($errors['full_name'])) { ?>
                        <p class="error"><?php echo e($errors['full_name']); ?></p>
                    <?php } ?>
                </div>

                <div class="form-group">
                    <label for="email">อีเมล</label>
                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="เช่น somchai@example.com"
                           value="<?php echo e($values['email']); ?>">
                    <?php if (isset($errors['email'])) { ?>
                        <p class="error"><?php echo e($errors['email']); ?></p>
                    <?php } ?>
                </div>

                <div class="form-group">
                    <label for="course">หลักสูตรอบรม</label>
                    <select id="course" name="course">
                        <option value="">-- เลือกหลักสูตร --</option>
                        <?php foreach ($courseRates as $courseName => $rate) { ?>
                            <option value="<?php echo e($courseName); ?>"
                                <?php if ($values['course'] === $courseName) { echo 'selected'; } ?>>
                                <?php echo e($courseName . ' (' . number_format($rate) . ' บาท/วัน)'); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php if (isset($errors['course'])) { ?>
                        <p class="error"><?php echo e($errors['course']); ?></p>
                    <?php } ?>
                </div>

                <div class="form-group">
                    <label for="days">จำนวนวันที่อบรม (1-3 วัน)</label>
                    <input type="text"
                           id="days"
                           name="days"
                           inputmode="numeric"
                           placeholder="1 - 3"
                           value="<?php echo e($values['days']); ?>">
                    <?php if (isset($errors['days'])) { ?>
                        <p class="error"><?php echo e($errors['days']); ?></p>
                    <?php } ?>
                </div>

                <button type="submit">ลงทะเบียน</button>
            </form>
        </section>

        <!-- ฝั่งขวา: แสดงสถานะและผลการลงทะเบียน -->
        <section class="status-panel">
            <?php if ($isPost && !$isValid) { ?>
                <div class="alert-error">
                    <h2>กรุณาแก้ไขข้อมูลที่ไม่ถูกต้อง</h2>
                    <p>ข้อมูลเดิมยังคงอยู่ในแบบฟอร์ม กรุณาตรวจสอบข้อความแจ้งเตือนใต้แต่ละช่อง</p>
                </div>
            <?php } elseif ($isValid) { ?>
                <div class="notice">
                    <h2>ข้อมูลลงทะเบียนผ่านการตรวจสอบ</h2>
                    <dl class="summary-list">
                        <dt>รหัสผู้สมัคร</dt>
                        <dd><?php echo e($values['applicant_code']); ?></dd>

                        <dt>ชื่อ-นามสกุล</dt>
                        <dd><?php echo e($values['full_name']); ?></dd>

                        <dt>อีเมล</dt>
                        <dd><?php echo e($values['email']); ?></dd>

                        <dt>หลักสูตร</dt>
                        <dd><?php echo e($values['course']); ?></dd>

                        <dt>จำนวนวัน</dt>
                        <dd><?php echo e($values['days']); ?> วัน</dd>
                    </dl>
                    <div class="total-box">
                        <span>ค่าลงทะเบียนทั้งหมด</span>
                        <strong><?php echo e(number_format($totalFee, 2)); ?> บาท</strong>
                    </div>
                </div>
            <?php } else { ?>
                <div class="info-box">
                    <h2>อัตราค่าลงทะเบียน</h2>
                    <ul>
                        <?php foreach ($courseRates as $courseName => $rate) { ?>
                            <li>
                                <span><?php echo e($courseName); ?></span>
                                <strong><?php echo e(number_format($rate)); ?> บาท/วัน</strong>
                            </li>
                        <?php } ?>
                    </ul>
                    <p class="hint">กรอกข้อมูลทางด้านซ้ายให้ครบถ้วนแล้วกดปุ่มลงทะเบียน</p>
                </div>
            <?php } ?>
        </section>
    </div>
</main>
</body>
</html>