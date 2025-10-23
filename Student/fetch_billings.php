<?php
header('Content-Type: application/json');
session_start();
include __DIR__ . '/../db/connection.php';
include __DIR__ . '/billings_function.php';

if (!isset($_POST['billing_id'])) {
  echo json_encode(['error' => 'Missing billing ID']);
  exit;
}

$billing_id = intval($_POST['billing_id']);

// fetch info from your DB
$stmt = $conn->prepare("SELECT payment_mode, total_amount, downpayment, book_fee, amount_paid, balance FROM billings WHERE id = ?");
$stmt->bind_param("i", $billing_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$result) {
  echo json_encode(['error' => 'Billing not found']);
  exit;
}

echo json_encode([
  'payment_mode' => $result['payment_mode'],
  'total_amount' => (float)$result['total_amount'],
  'downpayment'  => (float)$result['downpayment'],
  'book_fee'     => (float)$result['book_fee'],
  'amount_paid'  => (float)$result['amount_paid'],
  'balance'      => (float)$result['balance']
]);
