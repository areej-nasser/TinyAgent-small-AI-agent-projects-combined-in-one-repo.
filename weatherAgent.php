<?php
/*************************
 * CONFIG
 *************************/
require_once __DIR__ . '/vendor/autoload.php';
use Dotenv\Dotenv;
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

$GOOGLE_AI_API_KEY = $_ENV['GOOGLE_AI_API_KEY'] ?? '';


// Email
$TO_EMAIL   = $_ENV['TO_EMAIL'];
$FROM_EMAIL = $_ENV['FROM_EMAIL'] ?? "weather-agent@localhost";

/*************************
 * 1. GET CAIRO WEATHER (wttr.in)
 *************************/
function getCairoWeather()
{
    $json = file_get_contents("https://wttr.in/Cairo?format=j1");
    $data = json_decode($json, true);

    $current = $data['current_condition'][0];

    return [
        'temp'   => $current['temp_C'],
        'feels' => $current['FeelsLikeC'],
        'desc'  => $current['weatherDesc'][0]['value'],
        'rain'  => ($current['precipMM'] > 0) ? 'Yes' : 'No',
        'wind'  => $current['windspeedKmph']
    ];
}


/*************************
 * 2. ASK GEMINI
 *************************/
function askGemini($prompt, $apiKey)
{
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";

    $payload = json_encode([
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt]
                ]
            ]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_SSL_VERIFYPEER => false
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        die("Gemini error: " . curl_error($ch));
    }

    curl_close($ch);

    $json = json_decode($response, true);
    $answer = '';

    foreach ($json['candidates'][0]['content']['parts'] as $part) {
        if (isset($part['text'])) {
            $answer .= $part['text'];
        }
    }

    return trim($answer);
}


/*************************
 * 3. SEND EMAIL
 *************************/
function sendEmail($to, $subject, $message, $from)
{
    $headers  = "From: {$from}\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8";

    mail($to, $subject, $message, $headers);
}


/*************************
 * MAIN AGENT
 *************************/

$weather = getCairoWeather();

$prompt = "
You are a daily outfit assistant for Cairo.

Weather today:
Temperature: {$weather['temp']}°C
Feels like: {$weather['feels']}°C
Condition: {$weather['desc']}
Rain: {$weather['rain']}
Wind: {$weather['wind']} km/h

Give short, practical clothing advice.
";

$advice = askGemini($prompt, $GOOGLE_AI_API_KEY);

$emailBody = "
Good morning 🌤️

Today's weather in Cairo:
• Temp: {$weather['temp']}°C
• Feels like: {$weather['feels']}°C
• Condition: {$weather['desc']}
• Rain: {$weather['rain']}
• Wind: {$weather['wind']} km/h

👕 What to wear:
{$advice}

Have a great day!
";

sendEmail(
    $TO_EMAIL,
    "Today's Outfit Advice 🌤️",
    $emailBody,
    $FROM_EMAIL
);

echo "✅ Outfit advice email sent successfully.";
echo "\n";
echo $emailBody;
echo "\n";