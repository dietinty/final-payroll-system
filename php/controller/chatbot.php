<?php
session_start();
header('Content-Type: application/json');

require_once '../config/apiconfig.php';

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = $input['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['error' => 'No message provided']);
    exit();
}

$role = $_SESSION['role'] ?? 'Employee';

$systemPrompt = "You are a helpful assistant embedded in a payroll and attendance system called the Payroll System. "
    . "Answer questions only about how this system works: logging in, timing in/out, requesting salary, "
    . "viewing payroll history and   receipts, and (if the user is an Admin) adding/updating/deleting employees, "
    . "managing job position rates, and computing payroll. "
    . "The current user's role is: {$role}. "   
    . "Keep answers short, friendly, and specific to this system. If asked something unrelated to the payroll system, "
    . "politely say you can only help with questions about this system.";

$payload = [
    'model' => GROQ_MODEL,
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $userMessage]
    ]
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . GROQ_API_KEY
]); 

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode(['error' => 'Connection error: ' . $curlError]);
    exit();
}

$data = json_decode($response, true);

if ($httpCode !== 200) {
    echo json_encode(['error' => $data['error']['message'] ?? 'API error occurred']);
    exit();
}

$reply = $data['choices'][0]['message']['content'] ?? 'Sorry, I could not generate a response.';

echo json_encode(['reply' => $reply]);
?>