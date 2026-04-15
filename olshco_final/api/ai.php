<?php
session_start();
header('Content-Type: application/json');
require_once '../includes/config.php';
requireAuth();

// ── ANTHROPIC API KEY ─────────────────────────────────────
// Sign up at https://console.anthropic.com → API Keys → Create Key
// Free tier available (limited credits)
define('ANTHROPIC_KEY', 'YOUR_ANTHROPIC_API_KEY'); // ← palitan

if (ANTHROPIC_KEY === 'YOUR_ANTHROPIC_API_KEY') {
    jsonResponse([
        'success' => false,
        'message' => 'AI not configured. Add your Anthropic API key in api/ai.php'
    ]);
}

// Get enrollment stats
$db = getDB();
$stats = $db->query("SELECT SUM(bsit) as bsit, SUM(bscrim) as bscrim, SUM(bshm) as bshm, SUM(bseduc) as bseduc, SUM(bsoad) as bsoad, SUM(total) as grand_total, COUNT(*) as schools FROM schools WHERE status='active'")->fetch();

$prompt = "You are an enrollment analytics expert for OLSHCO (Our Lady of the Sacred Heart College) in Guimba, Nueva Ecija, Philippines.

Current enrollment data:
- Total Students: {$stats['grand_total']}
- BSIT: {$stats['bsit']}
- BSCRIM: {$stats['bscrim']}
- BSHM: {$stats['bshm']}
- BSEDUC: {$stats['bseduc']}
- BSOAD: {$stats['bsoad']}
- Partner Schools: {$stats['schools']}

Give exactly 3 concise bullet-point insights:
1. Top course analysis (which course is leading and why it might be)
2. One specific marketing recommendation for low-enrollment courses
3. One growth opportunity for next enrollment period

Be direct, practical, and specific to OLSHCO. Use bullet points with **bold** key terms.";

$payload = json_encode([
    'model'      => 'claude-haiku-4-5-20251001',
    'max_tokens' => 500,
    'messages'   => [['role' => 'user', 'content' => $prompt]]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_KEY,
        'anthropic-version: 2023-06-01'
    ],
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_SSL_VERIFYPEER => false,
]);

$res  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (!$res) jsonResponse(['success'=>false,'message'=>'AI request failed. Check server cURL support.']);

$data = json_decode($res, true);
if ($code !== 200 || empty($data['content'])) {
    $err = $data['error']['message'] ?? 'Unknown AI error';
    jsonResponse(['success'=>false,'message'=>$err]);
}

$text = implode('', array_map(fn($b) => $b['text'] ?? '', $data['content']));
jsonResponse(['success'=>true,'text'=>$text]);
?>
