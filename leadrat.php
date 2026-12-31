<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['phone'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Mobile number is required.']);
    exit;
}

// Replace with your exact API-Key from the Leadrat Excel sheet (Header row)
$apiKey = 'OTA4ZjU0ZGMtYjdjZC00NTFmLWIyMzMtNmE3MDIxMDJmNTM2
';
$endpoint = 'https://connect.leadrat.com/api/v1/integration/Website';

// Format current IST date & time matching Leadrat Website API: dd-mm-yy & hh:mm:ss
date_default_timezone_set('Asia/Kolkata');
$submittedDate = date('d-m-y');
$submittedTime = date('H:i:s');

// Clean mobile number (last 10 digits)
$mobile = substr(preg_replace('/\D/', '', (string)$data['phone']), -10);
$name = !empty(trim($data['name'] ?? '')) ? trim($data['name']) : 'Lodha Kasturi Chowk Enquiry';
$email = trim($data['email'] ?? '');
$config = trim($data['config'] ?? '2 BHK Luxury');
$requestType = trim($data['source'] ?? 'Website Enquiry');

// Map configuration dropdown to indicative budget & BHK count
if (stripos($config, '4 BHK') !== false) {
    $numericBudget = '25000000';
    $noOfBhk = '4';
} elseif (stripos($config, '3.5 BHK') !== false) {
    $numericBudget = '20000000';
    $noOfBhk = '3.5';
} elseif (stripos($config, '3 BHK') !== false) {
    $numericBudget = '14000000';
    $noOfBhk = '3';
} else {
    $numericBudget = '11500000';
    $noOfBhk = '2';
}

// Match the exact Project name saved in your Leadrat CRM dropdown
$projectName = 'Lodha Kasturi Chowk';

$notes = "Request: $requestType | Config: $config";

// Leadrat Website API requires a JSON array [ { ... } ]
$payload = [
    [
        'name' => $name,
        'state' => 'Maharashtra',
        'city' => 'Pune',
        'location' => 'Hinjewadi Phase 1',
        'budget' => $numericBudget,
        'notes' => $notes,
        'email' => $email,
        'countryCode' => '91',
        'mobile' => $mobile,
        'project' => $projectName,
        'property' => 'Apartment',
        'leadExpectedBudget' => $numericBudget,
        'propertyType' => 'Flat',
        'submittedDate' => $submittedDate,
        'submittedTime' => $submittedTime,
        'source' => $projectName,
        'subSource' => !empty($data['utmSource']) ? $data['utmSource'] : $requestType,
        'CampaignName' => !empty($data['utmCampaign']) ? $data['utmCampaign'] : $projectName,
        'additionalProperties' => [
            'EnquiredFor' => 'Buy',
            'BHKType' => 'Others',
            'NoOfBHK' => $noOfBhk,
            'RequestType' => $requestType,
            'SourceUrl' => $data['sourceUrl'] ?? ''
        ]
    ]
];

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'API-Key: ' . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 15
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $curlError]);
    exit;
}

http_response_code($httpCode >= 200 && $httpCode < 300 ? 200 : $httpCode);
echo json_encode([
    'success' => ($httpCode >= 200 && $httpCode < 300),
    'status' => $httpCode,
    'response' => $response
]);
