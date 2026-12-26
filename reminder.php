<?php

require_once("db.php");
require_once("config.php");

require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';
require 'phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$todayDay = date('d');
$todayDate = date('Y-m-d');

$sql = "
SELECT
    l.loan_id,
    l.customerID,
    l.loanDate,
    l.payAmount,
    l.remainingAmount,
    c.customerFullName,
    u.id AS user_id,
    u.full_name,
    u.email

FROM loans l

INNER JOIN customers c
ON c.customerID = l.customerID
AND c.userID = l.userID

INNER JOIN users u
ON u.id = l.userID

WHERE l.status='active'
AND u.email_reminder_enabled=1
AND DAY(l.loanDate)=?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $todayDay);
$stmt->execute();

$result = $stmt->get_result();

$users = [];

while($row = $result->fetch_assoc()){

    $check = $conn->prepare("
        SELECT id
        FROM reminder_logs
        WHERE loan_id=?
        AND reminder_date=?
    ");

    $check->bind_param(
        "is",
        $row['loan_id'],
        $todayDate
    );

    $check->execute();

    if($check->get_result()->num_rows > 0){
        continue;
    }

    $userId = $row['user_id'];

    if(!isset($users[$userId])){

        $users[$userId] = [
            'name' => $row['full_name'],
            'email' => $row['email'],
            'customers' => []
        ];
    }

    $users[$userId]['customers'][] = $row;
}

foreach($users as $user){

    $body = "
    <h2>Today's Due Customers</h2>
    <br>
    ";

    $i = 1;

    foreach($user['customers'] as $customer){

        $monthlyInstallment =
        round(
            $customer['payAmount'] / 12,
            2
        );

        $loanDate =
        date(
            'd/m/Y',
            strtotime($customer['loanDate'])
        );

        $body .= "

        <p>

        <strong>
        {$i}. {$customer['customerFullName']}
        ({$customer['customerID']})
        </strong>

        <br>

        Loan Date:
        {$loanDate}

        <br>

        Monthly Installment:
        ₹{$monthlyInstallment}

        <br>

        Remaining Balance:
        ₹{$customer['remainingAmount']}

        </p>

        <hr>

        ";

        $i++;
    }

    $body .= "

    <p>
    Total Due Customers:
    ".count($user['customers'])."
    </p>

    <br>

    <p>
    Please follow up and collect today's installments.
    </p>

    <p>
    Regards,<br>
    RinSathi Portal
    </p>

    ";

    try{

        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USER;
        $mail->Password = MAIL_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom(
            MAIL_USER,
            'RinSathi Portal'
        );

        $mail->addAddress(
            $user['email'],
            $user['name']
        );

        $mail->isHTML(true);

        $mail->Subject =
        "Today's Due Customers";

        $mail->Body = $body;

        $mail->send();

        foreach(
            $user['customers']
            as $customer
        ){

            $insert = $conn->prepare("
                INSERT INTO reminder_logs
                (
                    loan_id,
                    reminder_date
                )
                VALUES
                (?,?)
            ");

            $insert->bind_param(
                "is",
                $customer['loan_id'],
                $todayDate
            );

            $insert->execute();
        }

        echo "Email sent to: "
        .$user['email']
        ."<br>";

    }catch(Exception $e){

        echo "Email Error: "
        .$mail->ErrorInfo
        ."<br>";
    }
}

echo "<br><b>Reminder process completed.</b>";

$conn->close();

?>