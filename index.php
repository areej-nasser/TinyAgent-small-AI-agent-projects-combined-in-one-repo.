<?php
session_start();

// Load API key from .env
require_once __DIR__ . '/vendor/autoload.php';
use Dotenv\Dotenv;
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$GOOGLE_AI_API_KEY = $_ENV['GOOGLE_AI_API_KEY'] ?? '';
$answer = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['question'])) {
    $question = trim($_POST['question']);

    // Context can be dynamic or static as in your JS example
    $context = "
    Name: Areej Eid
    Profession: Software Developer
    Skills: Web development, PHP, JavaScript, Laravel, Angular, problem solving, and basic AI integrations
    Interests: Educational technology, software development, AI-powered tools, and learning new technologies
    Location: Egypt
    Languages: Arabic (native), English (professional working proficiency)
    General Information:
    Areej is passionate about building practical software solutions and learning how AI can improve everyday workflows. She enjoys working on small automation tools, educational platforms, and personal productivity projects. Areej values clean code, simplicity, and continuous improvement.
    ";

    // Prepare prompt
    $prompt = <<<PROMPT
You are a helpful assistant. Use the following context to answer the question. If the answer is not in the context, say "I don't know".

Context:
$context

Question:
$question

Answer:
PROMPT;

    // Call Gemini API
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$GOOGLE_AI_API_KEY}";

    $payload = json_encode([
        "contents" => [
            ["parts" => [["text" => $prompt]]]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $json = json_decode($res, true);
        $answer = '';
        if (!empty($json['candidates'][0]['content']['parts'])) {
            foreach ($json['candidates'][0]['content']['parts'] as $part) {
                if (!empty($part['text'])) {
                    $answer .= $part['text'];
                }
            }
        } else {
            $answer = "No answer generated.";
        }
    } else {
        $answer = "API Error ($httpCode): $res";
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Simple Q&A with Google Gemini</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
    body {
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        background: #f0f2f5;
        display: flex;
        justify-content: center;
        padding: 50px 20px;
    }

    .container {
        background: #fff;
        max-width: 600px;
        width: 100%;
        border-radius: 12px;
        padding: 30px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }

    h1 {
        color: #667eea;
        margin-bottom: 20px;
        text-align: center;
    }

    input[type="text"] {
        /* width: 100%; */
        width: -webkit-fill-available;
        padding: 14px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        font-size: 1rem;
        margin-bottom: 15px;
    }

    input[type="text"]:focus {
        outline: none;
        border-color: #667eea;
    }

    button {
        padding: 12px 24px;
        background: #667eea;
        color: #fff;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
    }

    button:hover {
        background: #5568d3;
    }

    .answer-box {
        margin-top: 20px;
        padding: 20px;
        background: #f9fafb;
        border-left: 4px solid #667eea;
        border-radius: 8px;
        white-space: pre-wrap;
    }
    </style>
</head>

<body>
    <div class="container">
        <h1>📄 Q&A Assistant</h1>

        <form method="post">
            <input type="text" name="question" placeholder="Ask a question..." required>
            <button type="submit">Ask</button>
        </form>

        <?php if (!empty($answer)): ?>
        <div class="answer-box">
            <?= htmlspecialchars($answer) ?>
        </div>
        <?php endif; ?>
    </div>
</body>

</html>