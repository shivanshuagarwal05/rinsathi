<?php
session_start();
require_once("db.php");

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "unauthorized"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["searchInput"])) {

    $user_id = $_SESSION['user_id'];
   $search = isset($_POST["searchInput"]) ? trim($_POST["searchInput"]) : '';
   if ($search === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Please enter search value"
    ]);
    exit;
}

  $stmt = $conn->prepare("
    SELECT * FROM customers 
    WHERE userID=? AND 
    (customerID=? 
    OR customerFullName LIKE ? 
    OR customerAadhar=? 
    OR customerMobile=?)
");

$like = "%$search%";

$stmt->bind_param("issss", $user_id, $search, $like, $search, $search);
$stmt->execute();
$result = $stmt->get_result();
    

    if ($result->num_rows >= 1) {

        $row = $result->fetch_assoc();
        $customerID = $row["customerID"];

        // 🔥 STEP 1: ACTIVE LOAN FETCH
      
        $stmt2 = $conn->prepare("
    SELECT * FROM loans 
    WHERE customerID=? AND userID=?
    ORDER BY loan_id DESC
    LIMIT 1
");
$stmt2->bind_param("si", $customerID, $user_id);
$stmt2->execute();
$loanRes = $stmt2->get_result();
$loan = $loanRes->fetch_assoc();
            

        

      if (!$loan) {
    $loan = [
        "loan_id" => 0,
        "loanAmount" => 0,
        "givenAmount" => 0,
        "loanDate" => "",
        "payAmount" => 0,
        "remainingAmount" => 0
    ];
}
        $installments = [];

        // 🔥 STEP 3: INSTALLMENT (ONLY IF REAL LOAN)
        if ($loan["loan_id"] != 0) {

            $loanID = $loan['loan_id'];

           $stmt3 = $conn->prepare("
    SELECT month, amount, date 
    FROM loaninstallment 
    WHERE loan_id=? 
    ORDER BY month ASC
");

$stmt3->bind_param("i", $loanID);
$stmt3->execute();
$instResult = $stmt3->get_result();

           while ($instRow = $instResult->fetch_assoc()) {
    $installments[] = [
        "month" => (int)$instRow["month"],
        "amount" => (float)$instRow["amount"],
        "date" => (!empty($instRow["date"]) && $instRow["date"] != '0000-00-00' && strtotime($instRow["date"]))
    ? date("d/m/Y", strtotime($instRow["date"]))
    : ""
    ];
}
        }

 // 🔥 LOAN DATE
$loanDateFormatted = "";
if (!empty($loan["loanDate"]) && $loan["loanDate"] != '0000-00-00' && strtotime($loan["loanDate"])) {
    $loanDateFormatted = date("d/m/Y", strtotime($loan["loanDate"]));
}

// 🔥 CUSTOMER DOB
$customerDOBFormatted = "";
if (!empty($row["customerDOB"]) && $row["customerDOB"] != '0000-00-00' && strtotime($row["customerDOB"])) {
    $customerDOBFormatted = date("d/m/Y", strtotime($row["customerDOB"]));
}

// 🔥 WITNESS DOB
$witnessDOBFormatted = "";
if (!empty($row["witnessDOB"]) && $row["witnessDOB"] != '0000-00-00' && strtotime($row["witnessDOB"])) {
    $witnessDOBFormatted = date("d/m/Y", strtotime($row["witnessDOB"]));
}
        

        $response = [
            "status" => "success",
            "customer" => [
                "id" => $row["id"],
                "customerDOB" => $customerDOBFormatted,
"witnessDOB" => $witnessDOBFormatted,
                "customerID" => $row["customerID"],
                "name" => $row["customerFullName"],
                "fatherName" => $row["customerFatherName"],
                "photo" => $row["customerPhoto"],
                "receiptPhoto" => $row["receiptPhoto"],
"witnessPhoto" => $row["witnessPhoto"],
                "mobile" => $row["customerMobile"],
                "witnessName" => $row["witnessFullName"],
                "witnessFatherName" => $row["witnessFatherName"],

                "loan_id" => $loan["loan_id"], // 🔥 IMPORTANT

                "loanAmount" => (float)$loan["loanAmount"],
                "givenAmount" => (float)$loan["givenAmount"],
                "loanDate" => $loanDateFormatted,
                "customerPayAmount" => (float)$loan["payAmount"],
                "remainingBalance" => (float)$loan["remainingAmount"]
            ],
            "installments" => $installments
        ];

    } else {
        $response = ["status" => "not_found"];
    }

    echo json_encode($response);
    exit;
}
?>